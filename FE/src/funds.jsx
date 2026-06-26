import { createContext, useContext, useEffect, useState } from 'react';
import api from './api';
import { useAuth } from './auth';

const FundContext = createContext(null);

export function FundProvider({ children }) {
  const { user, currentGroup } = useAuth();
  const [funds, setFunds] = useState([]);
  const [currentFundId, setCurrentFundId] = useState(null);
  const [loading, setLoading] = useState(false);

  const loadFunds = async () => {
    if (!user || !currentGroup?.id) {
      setFunds([]);
      setCurrentFundId(null);
      return [];
    }
    setLoading(true);
    try {
      const { data } = await api.get('/funds');
      const list = data.funds || [];
      setFunds(list);
      setCurrentFundId((prev) => {
        if (prev && list.some((f) => f.id === prev)) return prev;
        const def = list.find((f) => f.is_default) || list[0];
        return def?.id || null;
      });
      return list;
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    void loadFunds();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [user?.id, currentGroup?.id]);

  const currentFund = funds.find((f) => f.id === currentFundId) || null;

  return (
    <FundContext.Provider
      value={{ funds, currentFund, currentFundId, setCurrentFundId, loadFunds, loading }}
    >
      {children}
    </FundContext.Provider>
  );
}

export const useFunds = () => useContext(FundContext);
