import { createContext, useContext, useEffect, useState } from 'react';
import api from './api';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const token = localStorage.getItem('token');
    if (!token) {
      setLoading(false);
      return;
    }
    api
      .get('/me')
      .then((res) => setUser(res.data))
      .catch(() => localStorage.removeItem('token'))
      .finally(() => setLoading(false));
  }, []);

  const persist = (data) => {
    localStorage.setItem('token', data.token);
    setUser(data.user);
  };

  const refreshProfile = async () => {
    const { data } = await api.get('/me');
    setUser(data);
    return data;
  };

  const login = async (email, password) => {
    const { data } = await api.post('/login', { email, password });
    persist(data);
  };

  const register = async (name, email, password) => {
    const { data } = await api.post('/register', { name, email, password });
    persist(data);
  };

  const logout = async () => {
    try {
      await api.post('/logout');
    } catch {
      // ignore
    }
    localStorage.removeItem('token');
    setUser(null);
  };

  const createGroup = async (name) => {
    await api.post('/expense-groups', { name });
    return refreshProfile();
  };

  const joinGroup = async (inviteCode) => {
    await api.post('/expense-groups/join', { invite_code: inviteCode.trim().toUpperCase() });
    return refreshProfile();
  };

  const switchGroup = async (groupId) => {
    await api.post(`/expense-groups/${groupId}/switch`);
    return refreshProfile();
  };

  const groups = user?.expense_groups || [];
  const currentGroup = user?.current_expense_group || null;

  return (
    <AuthContext.Provider
      value={{
        user,
        groups,
        currentGroup,
        loading,
        login,
        register,
        logout,
        refreshProfile,
        createGroup,
        joinGroup,
        switchGroup,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export const useAuth = () => useContext(AuthContext);
