import { useState } from 'react';
import api from '../api';

const MAX_AMOUNT = 100_000_000_000;

export default function FundForm({ initial, onSaved, onCancel }) {
  const [form, setForm] = useState({
    name: '',
    target_amount: '',
    due_date: '',
    ...initial,
  });
  const [error, setError] = useState('');
  const [saving, setSaving] = useState(false);

  const submit = async (e) => {
    e.preventDefault();
    setError('');

    const target = form.target_amount === '' ? null : Number(form.target_amount);
    if (target !== null && target > MAX_AMOUNT) {
      setError('Số tiền mục tiêu quá lớn.');
      return;
    }

    setSaving(true);
    try {
      const payload = {
        name: form.name.trim(),
        target_amount: target,
        due_date: form.due_date || null,
      };
      if (initial?.id) {
        await api.put(`/funds/${initial.id}`, payload);
      } else {
        await api.post('/funds', payload);
      }
      onSaved();
    } catch (err) {
      setError(err.response?.data?.message || 'Lưu thất bại.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <form onSubmit={submit} className="form">
      {error && <div className="alert">{error}</div>}

      <label className="field">
        <span>Tên quỹ</span>
        <input
          type="text"
          placeholder="VD: Đi Sapa"
          value={form.name}
          onChange={(e) => setForm({ ...form, name: e.target.value })}
          required
        />
      </label>

      <label className="field">
        <span>Mục tiêu cần đạt (tuỳ chọn)</span>
        <input
          type="number"
          min="1"
          max={MAX_AMOUNT}
          step="100000"
          placeholder="VD: 8000000"
          value={form.target_amount ?? ''}
          onChange={(e) => setForm({ ...form, target_amount: e.target.value })}
        />
      </label>

      <label className="field">
        <span>Hạn chót (tuỳ chọn)</span>
        <input
          type="date"
          value={form.due_date || ''}
          onChange={(e) => setForm({ ...form, due_date: e.target.value })}
        />
      </label>

      <div className="form-actions">
        <button type="button" className="btn btn-ghost" onClick={onCancel}>
          Hủy
        </button>
        <button className="btn btn-primary" disabled={saving}>
          {saving ? 'Đang lưu…' : 'Lưu'}
        </button>
      </div>
    </form>
  );
}
