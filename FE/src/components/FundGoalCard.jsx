import { formatDate, formatMoney } from '../utils';

export default function FundGoalCard({ fund }) {
  if (!fund || fund.target_amount == null) return null;

  const { name, target_amount, due_date, balance, remaining, reached, percent, days_left, overdue } = fund;

  return (
    <section className="card">
      <div className="card-head">
        <h2>🎯 Mục tiêu: {name}</h2>
      </div>

      <div className="goal-bar">
        <span className={`goal-bar-fill ${reached ? 'done' : ''}`} style={{ width: `${percent}%` }} />
      </div>

      <div className="goal-figures">
        <span>
          Đã có <strong>{formatMoney(balance)}</strong> / {formatMoney(target_amount)}
        </span>
        <span className="goal-percent">{percent}%</span>
      </div>

      <div className="goal-status">
        {reached ? (
          <span className="goal-ok">✅ Đã đủ{remaining < 0 ? ` (dư ${formatMoney(-remaining)})` : ''}</span>
        ) : (
          <span className="goal-need">⚠️ Còn thiếu {formatMoney(remaining)}</span>
        )}
        {due_date && (
          <span className={overdue ? 'goal-overdue' : 'goal-due'}>
            {overdue
              ? `⏰ Quá hạn ${Math.abs(days_left)} ngày (${formatDate(due_date)})`
              : `📅 Còn ${days_left} ngày · đến ${formatDate(due_date)}`}
          </span>
        )}
      </div>
    </section>
  );
}
