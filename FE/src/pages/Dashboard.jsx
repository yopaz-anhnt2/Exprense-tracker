import { useEffect, useState } from 'react';
import api from '../api';
import { useAuth } from '../auth';
import { useFunds } from '../funds';
import Modal from '../components/Modal';
import TransactionForm from '../components/TransactionForm';
import FundSelector from '../components/FundSelector';
import FundGoalCard from '../components/FundGoalCard';
import { currentMonth, formatDate, formatMoney, monthLabel } from '../utils';

export default function Dashboard() {
  const { user, currentGroup } = useAuth();
  const { currentFund, currentFundId, loadFunds } = useFunds();
  const [stats, setStats] = useState(null);
  const [recent, setRecent] = useState([]);
  const [showForm, setShowForm] = useState(false);
  const month = currentMonth();

  const load = () => {
    if (!currentFundId) return;
    const params = { month, fund_id: currentFundId };
    api.get('/statistics', { params }).then((res) => setStats(res.data));
    api.get('/transactions', { params }).then((res) => setRecent(res.data.slice(0, 5)));
  };

  useEffect(load, [currentGroup?.id, currentFundId]);

  const onSaved = () => {
    setShowForm(false);
    load();
    loadFunds(); // cập nhật số dư quỹ
  };

  return (
    <div className="page">
      <header className="page-head">
        <div>
          <h1>Xin chào, {user?.name} 👋</h1>
          <p className="muted">
            {currentGroup?.name || 'Sổ thu chi'} · {monthLabel(month).toLowerCase()}
          </p>
        </div>
        <button className="btn btn-primary" onClick={() => setShowForm(true)}>
          + Thêm giao dịch
        </button>
      </header>

      <FundSelector />

      {currentFund?.type === 'purpose' && <FundGoalCard fund={currentFund} />}

      <div className="stat-grid">
        <div className="stat-card income">
          <span className="stat-icon">📈</span>
          <div>
            <small>Tổng thu</small>
            <strong>{formatMoney(stats?.income)}</strong>
          </div>
        </div>
        <div className="stat-card expense">
          <span className="stat-icon">📉</span>
          <div>
            <small>Tổng chi</small>
            <strong>{formatMoney(stats?.expense)}</strong>
          </div>
        </div>
        <div className="stat-card balance">
          <span className="stat-icon">💼</span>
          <div>
            <small>Số dư tháng</small>
            <strong>{formatMoney(stats?.balance)}</strong>
          </div>
        </div>
      </div>

      <section className="card">
        <div className="card-head">
          <h2>Giao dịch gần đây</h2>
        </div>
        {recent.length === 0 ? (
          <div className="empty">Chưa có giao dịch nào trong tháng này.</div>
        ) : (
          <ul className="tx-list">
            {recent.map((t) => (
              <li key={t.id} className="tx-item">
                <span className="tx-icon" style={{ background: (t.category?.color || '#94a3b8') + '22' }}>
                  {t.category?.icon || '💱'}
                </span>
                <div className="tx-main">
                  <strong>{t.category?.name || 'Không phân loại'}</strong>
                  <small>
                    {t.note || formatDate(t.date)}
                    {t.user?.name ? ` · ${t.user.name}` : ''}
                  </small>
                </div>
                <span className={`tx-amount ${t.type}`}>
                  {t.type === 'income' ? '+' : '-'}
                  {formatMoney(t.amount)}
                </span>
              </li>
            ))}
          </ul>
        )}
      </section>

      {showForm && (
        <Modal title="Thêm giao dịch" onClose={() => setShowForm(false)}>
          <TransactionForm fundId={currentFundId} onSaved={onSaved} onCancel={() => setShowForm(false)} />
        </Modal>
      )}
    </div>
  );
}
