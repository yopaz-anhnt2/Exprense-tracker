import { createContext, useContext, useEffect, useRef, useState } from 'react';
import api from './api';
import { useAuth } from './auth';

const NotificationContext = createContext(null);

function isSupported() {
  return typeof window !== 'undefined' && 'Notification' in window;
}

function pushSupported() {
  return isSupported() && 'serviceWorker' in navigator && 'PushManager' in window;
}

function urlBase64ToUint8Array(base64String) {
  const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
  const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
  const raw = atob(base64);
  return Uint8Array.from([...raw].map((char) => char.charCodeAt(0)));
}

// Đăng ký Web Push: lấy VAPID key, subscribe qua service worker, lưu lên server.
async function subscribeToPush() {
  if (!pushSupported() || Notification.permission !== 'granted') {
    return;
  }

  try {
    const registration = await navigator.serviceWorker.ready;
    let subscription = await registration.pushManager.getSubscription();

    if (!subscription) {
      const { data } = await api.get('/push/vapid-public-key');
      if (!data.public_key) return;

      subscription = await registration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(data.public_key),
      });
    }

    await api.post('/push/subscriptions', subscription.toJSON());
  } catch {
    // Bỏ qua lỗi đăng ký push (trình duyệt không hỗ trợ, người dùng từ chối, offline...).
  }
}

async function showBrowserNotification(item) {
  if (!isSupported() || Notification.permission !== 'granted') {
    return;
  }

  if ('serviceWorker' in navigator) {
    const registration = await navigator.serviceWorker.ready;
    await registration.showNotification(item.title, {
      body: item.message,
      tag: `group-notification-${item.id}`,
      data: item.payload,
    });
    return;
  }

  new Notification(item.title, { body: item.message });
}

export function NotificationProvider({ children }) {
  const { user, currentGroup } = useAuth();
  const [items, setItems] = useState([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [loading, setLoading] = useState(false);
  const [permissionState, setPermissionState] = useState(isSupported() ? Notification.permission : 'unsupported');
  const knownIdsRef = useRef(new Set());
  const hydratedGroupRef = useRef(null);
  const itemsRef = useRef([]);

  useEffect(() => {
    itemsRef.current = items;
  }, [items]);

  const loadNotifications = async ({ silent = false, afterId = null } = {}) => {
    if (!user || !currentGroup?.id) {
      setItems([]);
      setUnreadCount(0);
      knownIdsRef.current = new Set();
      hydratedGroupRef.current = null;
      return;
    }

    if (!silent) {
      setLoading(true);
    }

    try {
      const { data } = await api.get('/expense-group-notifications', {
        params: {
          limit: 20,
          ...(afterId ? { after_id: afterId } : {}),
        },
      });

      const nextItems = data.items || [];
      const initialHydration = hydratedGroupRef.current !== currentGroup.id;

      setUnreadCount(data.unread_count || 0);

      if (afterId) {
        const merged = [...nextItems, ...itemsRef.current]
          .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
          .filter((item, index, list) => index === list.findIndex((candidate) => candidate.id === item.id))
          .slice(0, 20);
        setItems(merged);
      } else {
        setItems(nextItems);
      }

      for (const item of nextItems) {
        const alreadyKnown = knownIdsRef.current.has(item.id);
        knownIdsRef.current.add(item.id);

        // Không tự bắn thông báo cho chính hành động của mình.
        if (!initialHydration && !alreadyKnown && item.actor?.id !== user.id) {
          void showBrowserNotification(item);
        }
      }

      hydratedGroupRef.current = currentGroup.id;
    } finally {
      if (!silent) {
        setLoading(false);
      }
    }
  };

  useEffect(() => {
    void loadNotifications();
  }, [user?.id, currentGroup?.id]);

  // Nếu đã cấp quyền từ trước, đảm bảo subscription được đăng ký lại sau khi đăng nhập.
  useEffect(() => {
    if (user?.id && pushSupported() && Notification.permission === 'granted') {
      void subscribeToPush();
    }
  }, [user?.id]);

  useEffect(() => {
    if (!user || !currentGroup?.id) {
      return undefined;
    }

    const intervalId = window.setInterval(() => {
      const maxId = items.reduce((highest, item) => Math.max(highest, item.id), 0);
      void loadNotifications({ silent: true, afterId: maxId || null });
    }, 15000);

    return () => window.clearInterval(intervalId);
  }, [user?.id, currentGroup?.id, items]);

  const markAllRead = async () => {
    await api.post('/expense-group-notifications/read-all');
    setItems((current) => current.map((item) => ({ ...item, read_at: item.read_at || new Date().toISOString() })));
    setUnreadCount(0);
  };

  const remindFund = async () => {
    await api.post('/expense-group-notifications/remind-fund');
    await loadNotifications({ silent: true });
  };

  const requestPermission = async () => {
    if (!isSupported()) {
      return 'unsupported';
    }

    const permission = await Notification.requestPermission();
    setPermissionState(permission);

    if (permission === 'granted') {
      await subscribeToPush();
    }

    return permission;
  };

  return (
    <NotificationContext.Provider
      value={{
        items,
        unreadCount,
        loading,
        supported: isSupported(),
        permission: permissionState,
        refreshNotifications: loadNotifications,
        markAllRead,
        remindFund,
        requestPermission,
      }}
    >
      {children}
    </NotificationContext.Provider>
  );
}

export function useNotifications() {
  return useContext(NotificationContext);
}
