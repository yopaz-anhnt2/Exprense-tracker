import { useState } from 'react';
import { useAuth } from '../auth';

const initialCreate = { name: '' };
const initialJoin = { inviteCode: '' };

export default function Groups() {
  const { groups, currentGroup, createGroup, joinGroup, switchGroup } = useAuth();
  const [createForm, setCreateForm] = useState(initialCreate);
  const [joinForm, setJoinForm] = useState(initialJoin);
  const [busy, setBusy] = useState('');
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  const runAction = async (key, action) => {
    setBusy(key);
    setError('');
    setSuccess('');
    try {
      await action();
    } catch (err) {
      const response = err.response?.data;
      setError(response?.message || Object.values(response?.errors || {})[0]?.[0] || 'Thao tác thất bại.');
      return;
    } finally {
      setBusy('');
    }
  };

  const handleCreate = async (e) => {
    e.preventDefault();
    await runAction('create', async () => {
      await createGroup(createForm.name);
      setCreateForm(initialCreate);
      setSuccess('Đã tạo nhóm mới và chuyển sang nhóm đó.');
    });
  };

  const handleJoin = async (e) => {
    e.preventDefault();
    await runAction('join', async () => {
      await joinGroup(joinForm.inviteCode);
      setJoinForm(initialJoin);
      setSuccess('Đã tham gia nhóm bằng mã mời.');
    });
  };

  const handleSwitch = async (groupId) => {
    await runAction(`switch-${groupId}`, async () => {
      await switchGroup(groupId);
      setSuccess('Đã chuyển nhóm hiện tại.');
    });
  };

  return (
    <div className="page">
      <header className="page-head">
        <div>
          <h1>Nhóm sổ thu chi</h1>
          <p className="muted">Tạo sổ riêng, chia sẻ với gia đình hoặc tham gia bằng mã mời.</p>
        </div>
      </header>

      {(error || success) && <div className={`alert ${success ? 'alert-success' : ''}`}>{success || error}</div>}

      <section className="card">
        <div className="card-head">
          <h2>Nhóm của bạn</h2>
        </div>
        {groups.length === 0 ? (
          <div className="empty">Bạn chưa có nhóm nào.</div>
        ) : (
          <div className="group-list">
            {groups.map((group) => {
              const active = currentGroup?.id === group.id;

              return (
                <div key={group.id} className={`group-card ${active ? 'active' : ''}`}>
                  <div>
                    <strong>{group.name}</strong>
                    <p className="muted">
                      {group.is_owner ? 'Bạn là chủ nhóm' : `Chủ nhóm: ${group.owner_name || 'Không rõ'}`}
                    </p>
                    <code className="invite-code">{group.invite_code}</code>
                  </div>
                  <button
                    className={`btn ${active ? 'btn-ghost' : 'btn-primary'}`}
                    disabled={active || busy === `switch-${group.id}`}
                    onClick={() => handleSwitch(group.id)}
                  >
                    {active ? 'Đang dùng' : busy === `switch-${group.id}` ? 'Đang chuyển…' : 'Chuyển sang'}
                  </button>
                </div>
              );
            })}
          </div>
        )}
      </section>

      <section className="card">
        <div className="card-head">
          <h2>Tạo nhóm mới</h2>
        </div>
        <form className="form" onSubmit={handleCreate}>
          <label className="field">
            <span>Tên nhóm</span>
            <input
              type="text"
              placeholder="Ví dụ: Gia đình Nguyễn, Team đi du lịch"
              value={createForm.name}
              onChange={(e) => setCreateForm({ name: e.target.value })}
              required
            />
          </label>
          <button className="btn btn-primary" disabled={busy === 'create'}>
            {busy === 'create' ? 'Đang tạo…' : 'Tạo nhóm'}
          </button>
        </form>
      </section>

      <section className="card">
        <div className="card-head">
          <h2>Tham gia bằng mã mời</h2>
        </div>
        <form className="form" onSubmit={handleJoin}>
          <label className="field">
            <span>Mã mời</span>
            <input
              type="text"
              placeholder="VD: A1B2C3D4"
              value={joinForm.inviteCode}
              onChange={(e) => setJoinForm({ inviteCode: e.target.value.toUpperCase() })}
              minLength={8}
              maxLength={8}
              required
            />
          </label>
          <button className="btn btn-primary" disabled={busy === 'join'}>
            {busy === 'join' ? 'Đang tham gia…' : 'Tham gia nhóm'}
          </button>
        </form>
      </section>
    </div>
  );
}
