import { useEffect, useState } from 'react';
import api from '../api';
import { formatDate, formatMoney } from '../utils';

const emptyForm = { title: '', plan_date: '', estimated_amount: '', note: '' };

export default function FundPlanCard({ fund, defaultOpen = false }) {
  const [items, setItems] = useState([]);
  const [summary, setSummary] = useState(null);
  const [open, setOpen] = useState(defaultOpen);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [saving, setSaving] = useState(false);
  const [form, setForm] = useState(emptyForm);
  const [editingId, setEditingId] = useState(null); // null = thêm mới

  const applyPayload = (data) => {
    setItems(data.items || []);
    setSummary(data.summary || null);
  };

  const load = async () => {
    setLoading(true);
    setError('');
    try {
      const { data } = await api.get(`/funds/${fund.id}/plan-items`);
      applyPayload(data);
    } catch (err) {
      setError(err.response?.data?.message || 'Không tải được lịch trình.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    void load();
    resetForm();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [fund.id]);

  const resetForm = () => {
    setForm(emptyForm);
    setEditingId(null);
  };

  const startEdit = (item) => {
    setEditingId(item.id);
    setForm({
      title: item.title,
      plan_date: item.plan_date || '',
      estimated_amount: item.estimated_amount ?? '',
      note: item.note || '',
    });
    setOpen(true);
  };

  const submit = async (e) => {
    e.preventDefault();
    setError('');
    const payload = {
      title: form.title.trim(),
      plan_date: form.plan_date || null,
      estimated_amount: form.estimated_amount === '' ? null : Number(form.estimated_amount),
      note: form.note.trim() || null,
    };
    if (!payload.title) return;

    setSaving(true);
    try {
      const { data } = editingId
        ? await api.put(`/funds/${fund.id}/plan-items/${editingId}`, payload)
        : await api.post(`/funds/${fund.id}/plan-items`, payload);
      applyPayload(data);
      resetForm();
    } catch (err) {
      setError(err.response?.data?.message || 'Lưu thất bại.');
    } finally {
      setSaving(false);
    }
  };

  const toggleDone = async (item) => {
    try {
      const { data } = await api.put(`/funds/${fund.id}/plan-items/${item.id}`, { is_done: !item.is_done });
      applyPayload(data);
    } catch (err) {
      setError(err.response?.data?.message || 'Cập nhật thất bại.');
    }
  };

  const remove = async (item) => {
    if (!confirm(`Xóa mục "${item.title}" khỏi lịch trình?`)) return;
    try {
      const { data } = await api.delete(`/funds/${fund.id}/plan-items/${item.id}`);
      applyPayload(data);
      if (editingId === item.id) resetForm();
    } catch (err) {
      setError(err.response?.data?.message || 'Xóa thất bại.');
    }
  };

  const total = summary?.total_estimated ?? 0;
  const target = summary?.target_amount ?? null;
  const percent = summary?.percent ?? 0;
  const overBudget = summary?.over_budget;
  const count = summary?.count ?? 0;

  return (
    <section className="card">
      <div className="card-head">
        <h2>📅 Lịch trình: {fund.name}</h2>
        <button className="btn-link" onClick={() => setOpen((v) => !v)}>
          {open ? 'Thu gọn' : count ? 'Xem chi tiết' : '+ Lên kế hoạch'}
        </button>
      </div>

      {error && <div className="alert">{error}</div>}

      {loading && count === 0 && <div className="empty compact">Đang tải…</div>}

      {count > 0 && (
        <div className="plan-summary">
          <div className="goal-figures">
            <span>
              Tổng dự kiến chi <strong>{formatMoney(total)}</strong>
              {target != null && <> / {formatMoney(target)}</>}
            </span>
            {target != null && <span className={`goal-percent ${overBudget ? 'over' : ''}`}>{percent}%</span>}
          </div>
          {target != null && (
            <div className="goal-bar">
              <span
                className={`goal-bar-fill ${overBudget ? 'over' : ''}`}
                style={{ width: `${Math.min(100, percent)}%` }}
              />
            </div>
          )}
          <div className="plan-summary-meta muted">
            {target == null
              ? `${count} mục · đặt "Mục tiêu / ngân sách" cho quỹ để so sánh.`
              : overBudget
              ? `⚠️ Vượt ngân sách ${formatMoney(total - target)} · ${summary.done_count}/${count} mục đã xong`
              : `Còn lại ${formatMoney(target - total)} trong ngân sách · ${summary.done_count}/${count} mục đã xong`}
          </div>
        </div>
      )}

      {open && (
        <div className="plan">
          {items.length > 0 && (
            <ul className="plan-list">
              {items.map((item) => (
                <li key={item.id} className={`plan-item ${item.is_done ? 'done' : ''}`}>
                  <button
                    className="plan-check"
                    title={item.is_done ? 'Bỏ đánh dấu' : 'Đánh dấu đã xong'}
                    onClick={() => toggleDone(item)}
                  >
                    {item.is_done ? '✅' : '⬜'}
                  </button>
                  <div className="plan-item-main">
                    <div className="plan-item-top">
                      <span className="plan-item-title">{item.title}</span>
                      {item.estimated_amount != null && (
                        <span className="plan-item-amount">{formatMoney(item.estimated_amount)}</span>
                      )}
                    </div>
                    <small className="muted">
                      {item.plan_date ? `📅 ${formatDate(item.plan_date)}` : 'Chưa đặt ngày'}
                      {item.note && ` · ${item.note}`}
                    </small>
                  </div>
                  <div className="fund-row-actions">
                    <button className="icon-btn" title="Sửa" onClick={() => startEdit(item)}>✏️</button>
                    <button className="icon-btn" title="Xóa" onClick={() => remove(item)}>🗑️</button>
                  </div>
                </li>
              ))}
            </ul>
          )}

          <form className="form plan-form" onSubmit={submit}>
            <h4>{editingId ? 'Sửa mục' : 'Thêm việc vào lịch trình'}</h4>
            <label className="field">
              <span>Việc cần làm</span>
              <input
                type="text"
                placeholder="VD: Thuê xe máy, ăn tối, vé tàu…"
                value={form.title}
                onChange={(e) => setForm({ ...form, title: e.target.value })}
                maxLength={160}
                required
              />
            </label>
            <div className="plan-form-row">
              <label className="field">
                <span>Ngày</span>
                <input
                  type="date"
                  value={form.plan_date}
                  onChange={(e) => setForm({ ...form, plan_date: e.target.value })}
                />
              </label>
              <label className="field">
                <span>Tiền dự kiến</span>
                <input
                  type="number"
                  min="0"
                  step="10000"
                  placeholder="VD: 500000"
                  value={form.estimated_amount}
                  onChange={(e) => setForm({ ...form, estimated_amount: e.target.value })}
                />
              </label>
            </div>
            <label className="field">
              <span>Ghi chú (tuỳ chọn)</span>
              <input
                type="text"
                placeholder="Chi tiết thêm"
                value={form.note}
                onChange={(e) => setForm({ ...form, note: e.target.value })}
                maxLength={1000}
              />
            </label>
            <div className="form-actions">
              {editingId && (
                <button type="button" className="btn btn-ghost" onClick={resetForm}>
                  Hủy sửa
                </button>
              )}
              <button className="btn btn-primary" disabled={saving}>
                {saving ? 'Đang lưu…' : editingId ? 'Cập nhật' : '+ Thêm'}
              </button>
            </div>
          </form>
        </div>
      )}
    </section>
  );
}
