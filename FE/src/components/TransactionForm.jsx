import { useEffect, useState } from 'react';
import api from '../api';
import { useAuth } from '../auth';
import { currentMonth } from '../utils';

const today = () => new Date().toISOString().slice(0, 10);

const MAX_AMOUNT = 10_000_000_000; // 10 tỉ

export default function TransactionForm({ initial, fundId, onSaved, onCancel }) {
  const { currentGroup } = useAuth();
  const [categories, setCategories] = useState([]);
  const [form, setForm] = useState({
    type: 'expense',
    amount: '',
    category_id: '',
    note: '',
    date: today(),
    ...initial,
  });
  const [error, setError] = useState('');
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    api.get('/categories').then((res) => setCategories(res.data));
  }, [currentGroup?.id]);

  const filtered = categories.filter((c) => c.type === form.type);

  const submit = async (e) => {
    e.preventDefault();
    setError('');

    const amount = Number(form.amount);
    if (amount > MAX_AMOUNT) {
      setError('Số tiền không được vượt quá 10 tỉ (10.000.000.000 ₫).');
      return;
    }

    setSaving(true);
    try {
      const payload = {
        ...form,
        amount,
        category_id: form.category_id || null,
        fund_id: fundId,
      };
      if (initial?.id) {
        await api.put(`/transactions/${initial.id}`, payload);
      } else {
        await api.post('/transactions', payload);
      }
      onSaved(currentMonth());
    } catch (err) {
      setError(err.response?.data?.message || 'Lưu thất bại.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <form onSubmit={submit} className="form">
      {error && <div className="alert">{error}</div>}

      <div className="segmented">
        <button
          type="button"
          className={form.type === 'expense' ? 'active expense' : ''}
          onClick={() => setForm({ ...form, type: 'expense', category_id: '' })}
        >
          Khoản chi
        </button>
        <button
          type="button"
          className={form.type === 'income' ? 'active income' : ''}
          onClick={() => setForm({ ...form, type: 'income', category_id: '' })}
        >
          Khoản thu
        </button>
      </div>

      <label className="field">
        <span>Số tiền</span>
        <input
          type="number"
          min="0"
          max={MAX_AMOUNT}
          step="1000"
          placeholder="0"
          value={form.amount}
          onChange={(e) => setForm({ ...form, amount: e.target.value })}
          required
        />
      </label>

      <label className="field">
        <span>Danh mục</span>
        <select
          value={form.category_id || ''}
          onChange={(e) => setForm({ ...form, category_id: e.target.value })}
        >
          <option value="">— Không phân loại —</option>
          {filtered.map((c) => (
            <option key={c.id} value={c.id}>
              {c.icon} {c.name}
            </option>
          ))}
        </select>
      </label>

      <label className="field">
        <span>Ngày</span>
        <input
          type="date"
          value={form.date}
          onChange={(e) => setForm({ ...form, date: e.target.value })}
          required
        />
      </label>

      <label className="field">
        <span>Ghi chú</span>
        <input
          type="text"
          placeholder="Mô tả ngắn (tuỳ chọn)"
          value={form.note || ''}
          onChange={(e) => setForm({ ...form, note: e.target.value })}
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
