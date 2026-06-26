import { formatCompact, formatMoney } from '../utils';

const W = 340;
const H = 200;
const PAD = { left: 42, right: 14, top: 14, bottom: 26 };
const plotW = W - PAD.left - PAD.right;
const plotH = H - PAD.top - PAD.bottom;

const INCOME = '#16a34a';
const EXPENSE = '#dc2626';

function Delta({ label, value, prev, goodWhenUp }) {
  let pct = null;
  if (prev > 0) pct = Math.round(((value - prev) / prev) * 100);
  else if (value > 0) pct = 100;

  const up = value > prev;
  const flat = pct === null || value === prev;
  const good = flat ? null : up === goodWhenUp;

  return (
    <div className="trend-delta">
      <small>{label} tháng này</small>
      <strong>{formatMoney(value)}</strong>
      {flat ? (
        <span className="trend-flat">— so tháng trước</span>
      ) : (
        <span className={good ? 'trend-up-good' : 'trend-down-bad'}>
          {up ? '▲' : '▼'} {Math.abs(pct)}% so tháng trước
        </span>
      )}
    </div>
  );
}

export default function TrendChart({ data }) {
  if (!data || data.length === 0) {
    return <div className="empty">Chưa có dữ liệu để vẽ biểu đồ.</div>;
  }

  const n = data.length;
  const max = Math.max(1, ...data.flatMap((d) => [d.income, d.expense]));
  const stepX = n > 1 ? plotW / (n - 1) : 0;
  const x = (i) => PAD.left + i * stepX;
  const y = (v) => PAD.top + plotH - (v / max) * plotH;

  const line = (key) => data.map((d, i) => `${x(i)},${y(d[key])}`).join(' ');
  const gridLevels = [0, 0.5, 1];

  const cur = data[n - 1];
  const prev = data[n - 2] || { income: 0, expense: 0 };

  return (
    <div className="trend">
      <div className="trend-legend">
        <span><i style={{ background: INCOME }} /> Thu</span>
        <span><i style={{ background: EXPENSE }} /> Chi</span>
      </div>

      <svg className="trend-chart" viewBox={`0 0 ${W} ${H}`} role="img" aria-label="Biểu đồ thu chi theo tháng">
        {gridLevels.map((lv) => {
          const gy = y(max * lv);
          return (
            <g key={lv}>
              <line x1={PAD.left} y1={gy} x2={W - PAD.right} y2={gy} stroke="#e2e8f0" strokeWidth="1" />
              <text x={PAD.left - 6} y={gy + 3} textAnchor="end" className="trend-axis">
                {formatCompact(max * lv)}
              </text>
            </g>
          );
        })}

        <polyline points={line('income')} fill="none" stroke={INCOME} strokeWidth="2.5" strokeLinejoin="round" strokeLinecap="round" />
        <polyline points={line('expense')} fill="none" stroke={EXPENSE} strokeWidth="2.5" strokeLinejoin="round" strokeLinecap="round" />

        {data.map((d, i) => (
          <g key={d.month}>
            <circle cx={x(i)} cy={y(d.income)} r="3" fill={INCOME} />
            <circle cx={x(i)} cy={y(d.expense)} r="3" fill={EXPENSE} />
            <text x={x(i)} y={H - 8} textAnchor="middle" className="trend-axis">
              Th{Number(d.month.split('-')[1])}
            </text>
          </g>
        ))}
      </svg>

      <div className="trend-deltas">
        <Delta label="Thu" value={cur.income} prev={prev.income} goodWhenUp />
        <Delta label="Chi" value={cur.expense} prev={prev.expense} goodWhenUp={false} />
      </div>
    </div>
  );
}
