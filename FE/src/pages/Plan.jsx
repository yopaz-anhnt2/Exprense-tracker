import { useAuth } from '../auth';
import { useFunds } from '../funds';
import FundSelector from '../components/FundSelector';
import FundPlanCard from '../components/FundPlanCard';

export default function Plan() {
  const { currentGroup } = useAuth();
  const { currentFund, loading } = useFunds();

  return (
    <div className="page">
      <header className="page-head">
        <div>
          <h1>Lịch trình</h1>
          <p className="muted">
            Lên kế hoạch chi tiêu theo từng quỹ · {currentGroup?.name || 'Sổ thu chi'}
          </p>
        </div>
      </header>

      <FundSelector />

      {loading ? (
        <div className="empty">Đang tải…</div>
      ) : currentFund ? (
        <FundPlanCard key={currentFund.id} fund={currentFund} defaultOpen />
      ) : (
        <div className="card">
          <div className="empty">Chưa có quỹ nào. Tạo quỹ trong mục Cài đặt → Nhóm.</div>
        </div>
      )}
    </div>
  );
}
