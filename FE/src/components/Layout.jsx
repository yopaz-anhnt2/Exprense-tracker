import { useEffect, useRef, useState } from 'react';
import { NavLink, Outlet } from 'react-router-dom';
import { useAuth } from '../auth';

const links = [
  { to: '/', label: 'Tổng quan', icon: '🏠', end: true },
  { to: '/transactions', label: 'Giao dịch', icon: '💸' },
  { to: '/statistics', label: 'Thống kê', icon: '📊' },
  { to: '/categories', label: 'Danh mục', icon: '🏷️' },
  { to: '/groups', label: 'Nhóm', icon: '👥' },
];

export default function Layout() {
  const { user, currentGroup, logout } = useAuth();
  const [open, setOpen] = useState(false);
  const menuRef = useRef(null);

  // Đóng dropdown khi bấm ra ngoài
  useEffect(() => {
    if (!open) return;
    const onClick = (e) => {
      if (menuRef.current && !menuRef.current.contains(e.target)) setOpen(false);
    };
    document.addEventListener('mousedown', onClick);
    return () => document.removeEventListener('mousedown', onClick);
  }, [open]);

  return (
    <div className="app">
      <header className="topbar">
        <div className="brand">
          <span className="brand-logo">💰</span>
          <span className="brand-name">Sổ Thu Chi</span>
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
