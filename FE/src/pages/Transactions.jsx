import { useEffect, useState } from 'react';
import api from '../api';
import { useAuth } from '../auth';
import Modal from '../components/Modal';
import TransactionForm from '../components/TransactionForm';
import FundSelector from '../components/FundSelector';
import { useFunds } from '../funds';
import { currentMonth, formatDate, formatMoney, monthLabel } from '../utils';

export default function Transactions() {
  const { currentGroup } = useAuth();
  const { currentFundId, loadFunds } = useFunds();
  const [month, setMonth] = useState(currentMonth());
  const [filter, setFilter] = useState('all');
  const [items, setItems] = useState([]);
  const [editing, setEditing] = useState(null); // object | 'new' | null

  const load = () => {
    if (!currentFundId) return;
    const params = { month, fund_id: currentFundId };
    if (filter !== 'all') params.type = filter;
    api.get('/transactions', { params }).then((res) => setItems(res.data));
  };

  useEffect(load, [month, filter, currentGroup?.id, currentFundId]);

  const remove = async (id) => {
    if (!confirm('Xóa giao dịch này?')) return;
    await api.delete(`/transactions/${id}`);
    load();
    loadFunds();
  };

  const onSaved = () => {
    setEditing(null);
    load();
    loadFunds();
  };

  return (
    <div className="page">
      <header className="page-head">
        <div>
          <h1>Giao dịch</h1>
          <p className="muted">
            {currentGroup?.name || 'Sổ thu chi'} · {monthLabel(month)}
          </p>
        </div>
        <button className="btn btn-primary" onClick={() => setEditing('new')}>
          + Thêm giao dịch
        </button>
      </header>

      <FundSelector />

      <div className="toolbar">
        <input type="month" value={month} onChange={(e) => setMonth(e.target.value)} />
        <div className="segmented sm">
          {[
            ['all', 'Tất cả'],
            ['income', 'Thu'],
            ['expense', 'Chi'],
          ].map(([v, label]) => (
            <button key={v} className={filter === v ? 'active' : ''} onClick={() => setFilter(v)}>
              {label}
            </button>
          ))}
        </div>
      </div>

      <section className="card">
        {items.length === 0 ? (
          <div className="empty">Không có giao dịch nào.</div>
        ) : (
          <ul className="tx-list">
            {items.map((t) => (
              <li key={t.id} className="tx-item">
                <span className="tx-icon" style={{ background: (t.category?.color || '#94a3b8') + '22' }}>
                  {t.category?.icon || '💱'}
                </span>
                <div className="tx-main">
                  <strong>{t.category?.name || 'Không phân loại'}</strong>
                  <small>
                    {formatDate(t.date)}
                    {t.note ? ` · ${t.note}` : ''}
                    {t.user?.name ? ` · ${t.user.name}` : ''}
                  </small>
                </div>
                <span className={`tx-amount ${t.type}`}>
                  {t.type === 'income' ? '+' : '-'}
                  {formatMoney(t.amount)}
                </span>
                <div className="tx-actions">
                  <button className="icon-btn" title="Sửa" onClick={() => setEditing(t)}>
                    ✏️
                  </button>
                  <button className="icon-btn" title="Xóa" onClick={() => remove(t.id)}>
                    🗑️
                  </button>
                </div>
              </li>
            ))}
          </ul>
        )}
      </section>

      {editing && (
        <Modal
          title={editing === 'new' ? 'Thêm giao dịch' : 'Sửa giao dịch'}
          onClose={() => setEditing(null)}
        >
          <TransactionForm
            initial={
              editing === 'new'
                ? undefined
                : {
                    id: editing.id,
                    type: editing.type,
                    amount: editing.amount,
                    category_id: editing.category_id || '',
                    note: editing.note || '',
                    date: editing.date?.slice(0, 10),
                  }
            }
            fundId={currentFundId}
            onSaved={onSaved}
            onCancel={() => setEditing(null)}
          />
        </Modal>
      )}
    </div>
  );
}
