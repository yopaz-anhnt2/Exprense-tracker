import { useEffect, useState } from 'react';
import api from '../api';
import { useAuth } from '../auth';
import Modal from '../components/Modal';

const ICONS = ['💰', '💵', '🎁', '🍜', '🚗', '🛍️', '🧾', '🎬', '🏠', '💊', '📚', '✈️', '🎮', '☕'];
const COLORS = ['#0ea5e9', '#22c55e', '#f97316', '#3b82f6', '#ec4899', '#ef4444', '#a855f7', '#14b8a6'];

const blank = { name: '', type: 'expense', icon: '💰', color: '#0ea5e9' };

export default function Categories() {
  const { currentGroup } = useAuth();
  const [items, setItems] = useState([]);
  const [editing, setEditing] = useState(null); // object | null
  const [form, setForm] = useState(blank);
  const [error, setError] = useState('');

  const load = () => api.get('/categories').then((res) => setItems(res.data));
  useEffect(() => {
    load();
  }, [currentGroup?.id]);

  const openNew = () => {
    setForm(blank);
    setEditing('new');
    setError('');
  };

  const openEdit = (c) => {
    setForm({ name: c.name, type: c.type, icon: c.icon, color: c.color });
    setEditing(c);
    setError('');
  };

  const save = async (e) => {
    e.preventDefault();
    setError('');
    try {
      if (editing === 'new') await api.post('/categories', form);
      else await api.put(`/categories/${editing.id}`, form);
      setEditing(null);
      load();
    } catch (err) {
      setError(err.response?.data?.message || 'Lưu thất bại.');
    }
  };

  const remove = async (id) => {
    if (!confirm('Xóa danh mục này? Giao dịch liên quan sẽ thành "Không phân loại".')) return;
    await api.delete(`/categories/${id}`);
    load();
  };

  const groups = [
    ['expense', 'Chi tiêu'],
    ['income', 'Thu nhập'],
  ];

  return (
    <div className="page">
      <header className="page-head">
        <div>
          <h1>Danh mục</h1>
          <p className="muted">Danh mục dùng chung cho {currentGroup?.name || 'sổ hiện tại'}</p>
        </div>
        <button className="btn btn-primary" onClick={openNew}>
          + Thêm danh mục
        </button>
      </header>

      {groups.map(([type, label]) => {
        const list = items.filter((c) => c.type === type);
        return (
          <section className="card" key={type}>
            <div className="card-head">
              <h2>{label}</h2>
            </div>
            {list.length === 0 ? (
              <div className="empty">Chưa có danh mục.</div>
            ) : (
              <div className="cat-grid">
                {list.map((c) => (
                  <div className="cat-card" key={c.id} style={{ borderColor: c.color + '55' }}>
                    <span className="cat-icon" style={{ background: c.color + '22' }}>
                      {c.icon}
                    </span>
                    <strong>{c.name}</strong>
                    <div className="cat-actions">
                      <button className="icon-btn" onClick={() => openEdit(c)}>
                        ✏️
                      </button>
                      <button className="icon-btn" onClick={() => remove(c.id)}>
                        🗑️
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </section>
        );
      })}

      {editing && (
        <Modal title={editing === 'new' ? 'Thêm danh mục' : 'Sửa danh mục'} onClose={() => setEditing(null)}>
          <form onSubmit={save} className="form">
            {error && <div className="alert">{error}</div>}
            <div className="segmented">
              <button
                type="button"
                className={form.type === 'expense' ? 'active expense' : ''}
                onClick={() => setForm({ ...form, type: 'expense' })}
              >
                Chi tiêu
              </button>
              <button
                type="button"
                className={form.type === 'income' ? 'active income' : ''}
                onClick={() => setForm({ ...form, type: 'income' })}
              >
                Thu nhập
              </button>
            </div>

            <label className="field">
              <span>Tên danh mục</span>
              <input
                type="text"
                value={form.name}
                onChange={(e) => setForm({ ...form, name: e.target.value })}
                required
              />
            </label>

            <div className="field">
              <span>Biểu tượng</span>
              <div className="picker">
                {ICONS.map((i) => (
                  <button
                    type="button"
                    key={i}
                    className={`picker-item ${form.icon === i ? 'active' : ''}`}
                    onClick={() => setForm({ ...form, icon: i })}
                  >
                    {i}
                  </button>
                ))}
              </div>
            </div>

            <div className="field">
              <span>Màu sắc</span>
              <div className="picker">
                {COLORS.map((c) => (
                  <button
                    type="button"
                    key={c}
                    className={`color-dot ${form.color === c ? 'active' : ''}`}
                    style={{ background: c }}
                    onClick={() => setForm({ ...form, color: c })}
                  />
                ))}
              </div>
            </div>

            <div className="form-actions">
              <button type="button" className="btn btn-ghost" onClick={() => setEditing(null)}>
                Hủy
              </button>
              <button className="btn btn-primary">Lưu</button>
            </div>
          </form>
        </Modal>
      )}
    </div>
  );
}
