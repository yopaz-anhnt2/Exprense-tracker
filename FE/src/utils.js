export const formatMoney = (n) =>
  new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND', maximumFractionDigits: 0 }).format(
    Number(n) || 0
  );

export const formatDate = (d) =>
  new Date(d).toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit', year: 'numeric' });

export const currentMonth = () => {
  const now = new Date();
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
};

export const monthLabel = (ym) => {
  const [y, m] = ym.split('-');
  return `Tháng ${Number(m)}/${y}`;
};

// Rút gọn tiền cho nhãn biểu đồ: 8.000.000 -> "8tr", 500.000 -> "500k"
export const formatCompact = (n) => {
  const v = Number(n) || 0;
  const abs = Math.abs(v);
  const trim = (x) => String(Number(x.toFixed(1)));
  if (abs >= 1_000_000_000) return `${trim(v / 1_000_000_000)} tỷ`;
  if (abs >= 1_000_000) return `${trim(v / 1_000_000)}tr`;
  if (abs >= 1_000) return `${Math.round(v / 1_000)}k`;
  return String(Math.round(v));
};
