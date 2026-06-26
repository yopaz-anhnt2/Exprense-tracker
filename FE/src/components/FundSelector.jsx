import { useFunds } from '../funds';

export default function FundSelector() {
  const { funds, currentFundId, setCurrentFundId } = useFunds();

  if (funds.length <= 1) return null;

  return (
    <div className="fund-tabs">
      {funds.map((f) => (
        <button
          key={f.id}
          className={`fund-tab ${f.id === currentFundId ? 'active' : ''}`}
          onClick={() => setCurrentFundId(f.id)}
        >
          <span>{f.type === 'purpose' ? '🎯' : '🧾'}</span> {f.name}
        </button>
      ))}
    </div>
  );
}
