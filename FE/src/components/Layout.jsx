import { useEffect, useRef, useState } from 'react';
import { NavLink, Outlet } from 'react-router-dom';
import { useAuth } from '../auth';
import { useNotifications } from '../notifications';

const links = [
  { to: '/', label: 'Tổng quan', icon: '🏠', end: true },
  { to: '/transactions', label: 'Giao dịch', icon: '💸' },
  { to: '/plan', label: 'Lịch trình', icon: '📅' },
  { to: '/statistics', label: 'Thống kê', icon: '📊' },
  { to: '/settings', label: 'Cài đặt', icon: '⚙️' },
];

export default function Layout() {
  const { user, currentGroup, logout } = useAuth();
  const [open, setOpen] = useState(false);
  const [installPrompt, setInstallPrompt] = useState(null);
  const [notificationOpen, setNotificationOpen] = useState(false);
  const menuRef = useRef(null);
  const notificationRef = useRef(null);
  const [fundState, setFundState] = useState('idle'); // idle | sending | sent
  const {
    items,
    unreadCount,
    supported,
    permission,
    markAllRead,
    remindFund,
    requestPermission,
  } = useNotifications();

  // Đóng dropdown khi bấm ra ngoài
  useEffect(() => {
    if (!open && !notificationOpen) return;
    const onClick = (e) => {
      if (menuRef.current && !menuRef.current.contains(e.target)) setOpen(false);
      if (notificationRef.current && !notificationRef.current.contains(e.target)) setNotificationOpen(false);
    };
    document.addEventListener('mousedown', onClick);
    return () => document.removeEventListener('mousedown', onClick);
  }, [open, notificationOpen]);

  useEffect(() => {
    const onBeforeInstallPrompt = (event) => {
      event.preventDefault();
      setInstallPrompt(event);
    };

    window.addEventListener('beforeinstallprompt', onBeforeInstallPrompt);
    return () => window.removeEventListener('beforeinstallprompt', onBeforeInstallPrompt);
  }, []);

  const installApp = async () => {
    if (!installPrompt) return;
    await installPrompt.prompt();
    await installPrompt.userChoice;
    setInstallPrompt(null);
  };

  const openNotifications = async () => {
    setNotificationOpen((value) => !value);
    if (unreadCount > 0) {
      await markAllRead();
    }
  };

  const sendFundReminder = async () => {
    if (fundState === 'sending') return;
    setFundState('sending');
    try {
      await remindFund();
      setFundState('sent');
      window.setTimeout(() => setFundState('idle'), 3000);
    } catch {
      setFundState('idle');
    }
  };

  return (
    <div className="app">
      <header className="topbar">
        <div className="brand">
          <img className="brand-logo-img" src="/favicon.svg" alt="Logo Sổ Thu Chi" />
          <span className="brand-name">Sổ Thu Chi</span>
        </div>

        <div className="topbar-actions">
          {installPrompt && (
            <button className="topbar-action install-btn" onClick={installApp} title="Cài ứng dụng">
              ⬇️
            </button>
          )}

          <div className="user-menu" ref={notificationRef}>
            <button className="topbar-action" onClick={openNotifications} title="Thông báo">
              🔔
              {unreadCount > 0 && <span className="badge">{unreadCount > 9 ? '9+' : unreadCount}</span>}
            </button>

            {notificationOpen && (
              <div className="dropdown notification-dropdown">
                <div className="dropdown-user">
                  <div className="dropdown-meta">
                    <strong>Thông báo nhóm</strong>
                    <small>{currentGroup?.name || 'Chưa chọn nhóm'}</small>
                  </div>
                </div>

                {(currentGroup?.members_count ?? 1) > 1 && (
                  <button
                    className="dropdown-secondary fund-reminder"
                    onClick={sendFundReminder}
                    disabled={fundState === 'sending'}
                  >
                    {fundState === 'sent' ? '✅ Đã gửi nhắc góp quỹ' : '💰 Nhắc cả nhóm góp quỹ'}
                  </button>
                )}

                {supported && permission !== 'granted' && (
                  <button className="dropdown-secondary" onClick={requestPermission}>
                    Bật thông báo trình duyệt
                  </button>
                )}

                <div className="notification-list">
                  {items.length === 0 ? (
                    <div className="empty compact">Chưa có thông báo nào.</div>
                  ) : (
                    items.map((item) => (
                      <div key={item.id} className={`notification-item ${item.read_at ? '' : 'unread'}`}>
                        <strong>{item.title}</strong>
                        <p>{item.message}</p>
                        <small>{new Date(item.created_at).toLocaleString('vi-VN')}</small>
                      </div>
                    ))
                  )}
                </div>
              </div>
            )}
          </div>

          <div className="user-menu" ref={menuRef}>
            <button className="topbar-user" onClick={() => setOpen((v) => !v)} title="Tài khoản">
              <span className="avatar">{user?.name?.[0]?.toUpperCase() || 'U'}</span>
            </button>

            {open && (
              <div className="dropdown">
                <div className="dropdown-user">
                  <span className="avatar">{user?.name?.[0]?.toUpperCase() || 'U'}</span>
                  <div className="dropdown-meta">
                    <strong>{user?.name}</strong>
                    <small>{user?.email}</small>
                  </div>
                </div>
                <div className="dropdown-group">
                  <span className="dropdown-label">Sổ hiện tại</span>
                  <strong>{currentGroup?.name || 'Chưa chọn nhóm'}</strong>
                  {currentGroup?.invite_code && <small>Mã mời: {currentGroup.invite_code}</small>}
                </div>
                <button className="dropdown-item" onClick={logout}>
                  <span>🚪</span> Đăng xuất
                </button>
              </div>
            )}
          </div>
        </div>
      </header>

      <main className="content">
        <Outlet />
      </main>

      <nav className="tabbar">
        {links.map((l) => (
          <NavLink key={l.to} to={l.to} end={l.end} className="tab">
            <span className="tab-icon">{l.icon}</span>
            <span className="tab-label">{l.label}</span>
          </NavLink>
        ))}
      </nav>
    </div>
  );
}
