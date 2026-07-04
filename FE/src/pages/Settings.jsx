import { Link } from 'react-router-dom';
import { useAuth } from '../auth';

const menu = [
  { to: '/categories', icon: '🏷️', label: 'Danh mục', desc: 'Quản lý danh mục thu chi' },
  { to: '/groups', icon: '👥', label: 'Nhóm', desc: 'Nhóm sổ thu chi, quỹ và mã mời' },
];

export default function Settings() {
  const { user, currentGroup, logout } = useAuth();

  return (
    <div className="page">
      <header className="page-head">
        <div>
          <h1>Cài đặt</h1>
          <p className="muted">
            {user?.name} · {currentGroup?.name || 'Chưa chọn nhóm'}
          </p>
        </div>
      </header>

      <section className="card">
        <nav className="settings-menu">
          {menu.map((m) => (
            <Link key={m.to} to={m.to} className="settings-item">
              <span className="settings-icon">{m.icon}</span>
              <span className="settings-text">
                <strong>{m.label}</strong>
                <small className="muted">{m.desc}</small>
              </span>
              <span className="settings-arrow">›</span>
            </Link>
          ))}
        </nav>
      </section>

      <button className="btn btn-ghost" onClick={logout}>
        🚪 Đăng xuất
      </button>
    </div>
  );
}
