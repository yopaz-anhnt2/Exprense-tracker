import { useEffect, useState } from 'react';
import api from '../api';
import { useAuth } from '../auth';
import { useFunds } from '../funds';
import FundSelector from '../components/FundSelector';
import { currentMonth, formatMoney, monthLabel } from '../utils';

export default function Statistics() {
  const { currentGroup } = useAuth();
  const { currentFundId } = useFunds();
  const [month, setMonth] = useState(currentMonth());
  const [stats, setStats] = useState(null);

  useEffect(() => {
    if (!currentFundId) return;
    api.get('/statistics', { params: { month, fund_id: currentFundId } }).then((res) => setStats(res.data));
  }, [month, currentGroup?.id, currentFundId]);

  const expenseCats = (stats?.by_category || [])
    .filter((c) => c.type === 'expense')
    .sort((a, b) => b.total - a.total);
  const incomeCats = (stats?.by_category || [])
    .filter((c) => c.type === 'income')
    .sort((a, b) => b.total - a.total);

  const maxExpense = Math.max(1, ...expenseCats.map((c) => c.total));

  return (
    <div className="page">
      <header className="page-head">
        <div>
          <h1>Thống kê</h1>
          <p className="muted">
            {currentGroup?.name || 'Sổ thu chi'} · {monthLabel(month)}
          </p>
        </div>
        <input type="month" value={month} onChange={(e) => setMonth(e.target.value)} />
      </header>

      <FundSelector />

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
            <small>Số dư</small>
            <strong>{formatMoney(stats?.balance)}</strong>
          </div>
        </div>
      </div>

      <section className="card">
        <div className="card-head">
          <h2>Chi tiêu theo danh mục</h2>
        </div>
        {expenseCats.length === 0 ? (
          <div className="empty">Chưa có khoản chi nào trong tháng.</div>
        ) : (
          <ul className="bar-list">
            {expenseCats.map((c) => (
              <li key={c.category_id ?? 'none'} className="bar-row">
                <div className="bar-label">
                  <span>
                    {c.icon} {c.name}
                  </span>
                  <strong>{formatMoney(c.total)}</strong>
                </div>
                <div className="bar-track">
                  <div
                    className="bar-fill"
                    style={{ width: `${(c.total / maxExpense) * 100}%`, background: c.color }}
                  />
                </div>
                <small className="bar-pct">
                  {stats.expense ? Math.round((c.total / stats.expense) * 100) : 0}% · {c.count} giao dịch
                </small>
              </li>
            ))}
          </ul>
        )}
      </section>

      {incomeCats.length > 0 && (
        <section className="card">
          <div className="card-head">
            <h2>Nguồn thu</h2>
          </div>
          <ul className="bar-list">
            {incomeCats.map((c) => (
              <li key={c.category_id ?? 'none'} className="bar-row">
                <div className="bar-label">
                  <span>
                    {c.icon} {c.name}
                  </span>
                  <strong>{formatMoney(c.total)}</strong>
                </div>
                <div className="bar-track">
                  <div
                    className="bar-fill"
                    style={{
                      width: `${stats.income ? (c.total / stats.income) * 100 : 0}%`,
                      background: c.color,
                    }}
                  />
                </div>
              </li>
            ))}
          </ul>
        </section>
      )}
    </div>
  );
}
