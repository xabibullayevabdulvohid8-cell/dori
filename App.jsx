import React, { useCallback, useEffect, useState } from 'react';
import { api } from './api';
import { TickMeter } from './components/TickMeter';
import { WeeklyBarChart } from './components/WeeklyBarChart';
import { AddMedicationModal } from './components/AddMedicationModal';

const STATUS_BADGES = {
  taken: { text: '✅ Ichilgan', cls: 'pill-green' },
  sent: { text: '📩 Yuborilgan', cls: 'pill-amber' },
  snoozed: { text: '⏰ Kechiktirilgan', cls: 'pill-amber' },
  skipped: { text: '❌ Ichilmagan', cls: 'pill-red' },
  missed: { text: '⚠️ Javobsiz', cls: 'pill-red' },
};

export default function App() {
  const [tab, setTab] = useState('overview');
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [toast, setToast] = useState('');
  const [showAddModal, setShowAddModal] = useState(false);
  const [userFilter, setUserFilter] = useState('all');

  const loadOverview = useCallback(async () => {
    try {
      const res = await api.getOverview();
      setData(res);
    } catch (err) {
      setToast('Xatolik: ' + err.message);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadOverview();
    const id = setInterval(loadOverview, 15000);
    return () => clearInterval(id);
  }, [loadOverview]);

  const notify = (msg) => {
    setToast(msg);
    setTimeout(() => setToast(''), 3500);
  };

  const handleRunScheduler = async () => {
    try {
      const res = await api.runSchedulerNow();
      notify(`Tekshirildi: yuborildi=${res.stats.sent}, qayta=${res.stats.retried}`);
      loadOverview();
    } catch (err) {
      notify(err.message);
    }
  };

  const kpis = data?.kpis || {};
  const users = data?.users || [];
  const medications = data?.medications || [];
  const logs = data?.recent_logs || [];
  const calls = data?.recent_calls || [];
  const weekly = data?.weekly_chart || [];

  return (
    <div className="app-shell">
      <header className="topbar">
        <div className="brand">
          <div className="brand-mark">D</div>
          <div>
            <div className="brand-title">Dori Vaqti</div>
            <div className="brand-sub">Admin Boshqaruv Paneli • @dori_time_bot</div>
          </div>
        </div>
        <div className="topbar-actions">
          <button className="icon-pill" onClick={loadOverview}>
            ↻ Yangilash
          </button>
          <button className="icon-pill" onClick={handleRunScheduler}>
            ⚡ Eslatmalarni tekshirish
          </button>
          <button className="btn-dark" onClick={() => setShowAddModal(true)} disabled={users.length === 0}>
            + Dori qo‘shish
          </button>
        </div>
      </header>

      {toast && (
        <div className="card" style={{ marginBottom: 16, padding: '12px 18px', background: '#dff3e7', fontWeight: 700 }}>
          {toast}
        </div>
      )}

      {loading && !data ? (
        <div className="card">Yuklanmoqda...</div>
      ) : (
        <>
          {tab === 'overview' && (
            <div className="dashboard-grid">
              <div>
                <div className="stack-card-wrap" style={{ paddingTop: 0 }}>
                  <div className="hero-card">
                    <div className="hero-top">
                      <span>**** LIVE BOT</span>
                      <span className="hero-badge">{kpis.active_users ?? 0} bemor faol</span>
                    </div>
                    <div className="hero-sub">Bugungi dori ichilish ko‘rsatkichi</div>
                    <div className="hero-metric">{kpis.adherence_rate ?? 0}%</div>
                    <div className="hero-sub">
                      {kpis.today_taken ?? 0} ichildi • {kpis.today_pending ?? 0} kutilmoqda • {kpis.today_missed ?? 0} javobsiz
                    </div>
                  </div>
                </div>

                <div className="quick-actions">
                  <button className="qa-item" onClick={() => setShowAddModal(true)} disabled={users.length === 0}>
                    <span className="qa-circle">＋</span>
                    <span className="qa-label">Qo‘shish</span>
                  </button>
                  <button className="qa-item" onClick={handleRunScheduler}>
                    <span className="qa-circle">⚡</span>
                    <span className="qa-label">Navbat</span>
                  </button>
                  <button className="qa-item" onClick={() => setTab('users')}>
                    <span className="qa-circle">👥</span>
                    <span className="qa-label">Bemorlar</span>
                  </button>
                  <button className="qa-item" onClick={() => setTab('logs')}>
                    <span className="qa-circle">🧾</span>
                    <span className="qa-label">Loglar</span>
                  </button>
                </div>

                <div className="card">
                  <div className="card-title-row">
                    <div className="card-title">Kunlik maqsad</div>
                    <span className="pill pill-green">Auto-sync</span>
                  </div>
                  <TickMeter
                    percent={kpis.adherence_rate ?? 0}
                    leftLabel={`${kpis.today_taken ?? 0} ta ichildi`}
                    rightLabel={`${kpis.today_scheduled ?? 0} ta reja`}
                  />
                  <button
                    className="btn-mint"
                    style={{ width: '100%', marginTop: 16 }}
                    onClick={() => setTab('meds')}
                  >
                    Dorilar jadvalini ko‘rish
                  </button>
                </div>
              </div>

              <div>
                <div className="kpi-strip">
                  <div className="kpi-box">
                    <div className="kpi-label">Jami foydalanuvchi</div>
                    <div className="kpi-val">{kpis.total_users ?? 0}</div>
                  </div>
                  <div className="kpi-box">
                    <div className="kpi-label" style={{ color: '#1b6d3c' }}>Foydalanyapti</div>
                    <div className="kpi-val" style={{ color: '#1b6d3c' }}>{kpis.using_users ?? 0}</div>
                  </div>
                  <div className="kpi-box">
                    <div className="kpi-label" style={{ color: '#9b1c1c' }}>Foydalanmayapti</div>
                    <div className="kpi-val" style={{ color: '#9b1c1c' }}>{kpis.inactive_users ?? 0}</div>
                  </div>
                  <div className="kpi-box">
                    <div className="kpi-label">Faol dorilar</div>
                    <div className="kpi-val">{kpis.active_medications ?? 0}</div>
                  </div>
                </div>

                {(kpis.low_stock_count ?? 0) > 0 && (
                  <div className="card" style={{ marginBottom: 16, padding: '12px 18px', background: '#fde4e4', color: '#9b1c1c', fontWeight: 700, display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                    <span>⚠️ {kpis.low_stock_count} ta dori tugayapti (5 kunlikdan kam qoldi)</span>
                    <button className="icon-pill" onClick={() => setTab('meds')}>Ko‘rish</button>
                  </div>
                )}

                <div className="card" style={{ marginBottom: 20 }}>
                  <div className="card-title-row">
                    <div className="card-title">Haftalik intizom</div>
                    <span className="pill pill-gray">Oxirgi 7 kun</span>
                  </div>
                  <WeeklyBarChart data={weekly} />
                </div>

                <div className="card">
                  <div className="card-title-row">
                    <div className="card-title">Oxirgi eslatmalar</div>
                    <button className="icon-pill" onClick={() => setTab('logs')}>
                      Barchasi →
                    </button>
                  </div>
                  <div className="table-wrap">
                    <table>
                      <thead>
                        <tr>
                          <th>Bemor</th>
                          <th>Vaqt</th>
                          <th>Dorilar</th>
                          <th>Holat</th>
                        </tr>
                      </thead>
                      <tbody>
                        {logs.length === 0 ? (
                          <tr>
                            <td colSpan={4} style={{ color: 'var(--ink-600)' }}>
                              Hali eslatma loglari yo‘q.
                            </td>
                          </tr>
                        ) : (
                          logs.map((log) => {
                            const badge = STATUS_BADGES[log.status] || { text: log.status, cls: 'pill-gray' };
                            return (
                              <tr key={log.id}>
                                <td>
                                  <strong>{log.patient_name || `#${log.telegram_chat_id}`}</strong>
                                </td>
                                <td>
                                  {log.scheduled_date} <b>{log.scheduled_time}</b>
                                </td>
                                <td>{log.medications.map((m) => m.title).join(', ')}</td>
                                <td>
                                  <span className={`pill ${badge.cls}`}>{badge.text}</span>
                                </td>
                              </tr>
                            );
                          })
                        )}
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          )}

          {tab === 'users' && (() => {
            const usingUsers = users.filter((u) => Boolean(u.is_using));
            const inactiveUsers = users.filter((u) => !u.is_using);
            const shownUsers = userFilter === 'using' ? usingUsers : userFilter === 'inactive' ? inactiveUsers : users;
            return (
              <div className="card">
                <div className="card-title-row" style={{ gap: 10, flexWrap: 'wrap' }}>
                  <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
                    <button className={userFilter === 'all' ? 'btn-dark' : 'icon-pill'} onClick={() => setUserFilter('all')}>
                      Barchasi ({users.length})
                    </button>
                    <button className={userFilter === 'using' ? 'btn-dark' : 'icon-pill'} onClick={() => setUserFilter('using')}>
                      🟢 Foydalanyapti ({usingUsers.length})
                    </button>
                    <button className={userFilter === 'inactive' ? 'btn-dark' : 'icon-pill'} onClick={() => setUserFilter('inactive')}>
                      ⚪ Foydalanmayapti ({inactiveUsers.length})
                    </button>
                  </div>
                  {inactiveUsers.length > 0 && (
                    <button
                      className="icon-pill"
                      style={{ background: '#fde4e4', color: '#9b1c1c' }}
                      onClick={async () => {
                        if (!window.confirm(`Foydalanmayotgan ${inactiveUsers.length} ta foydalanuvchini o‘chirishni tasdiqlaysizmi?`)) return;
                        const r = await api.deleteInactiveUsers();
                        notify(`O‘chirildi: ${r.deleted_count} ta nofaol`);
                        loadOverview();
                      }}
                    >
                      🗑 Ishlatmayotganlarni o‘chirish ({inactiveUsers.length})
                    </button>
                  )}
                </div>
                <div className="table-wrap">
                  <table>
                    <thead>
                      <tr>
                        <th>Ism</th>
                        <th>Aloqa</th>
                        <th>Dorilar</th>
                        <th>Oxirgi faollik</th>
                        <th>Holat</th>
                        <th>Amal</th>
                      </tr>
                    </thead>
                    <tbody>
                      {shownUsers.map((u) => (
                        <tr key={u.id}>
                          <td>
                            <strong>{u.patient_name || 'Kiritilmagan'}</strong>
                          </td>
                          <td>{u.telegram_username ? `@${u.telegram_username}` : (u.phone || u.telegram_chat_id)}</td>
                          <td>{u.active_meds_count} ta</td>
                          <td>{u.days_inactive === 0 ? 'Bugun' : `${u.days_inactive} kun oldin`}</td>
                          <td>
                            <span className={`pill ${u.is_using ? 'pill-green' : 'pill-red'}`}>
                              {u.is_using ? 'Foydalanyapti' : 'Foydalanmayapti'}
                            </span>
                            <div style={{ fontSize: 11, color: '#5c6b69' }}>{u.status_reason}</div>
                          </td>
                          <td style={{ display: 'flex', gap: 6 }}>
                            <button
                              className="icon-pill"
                              onClick={async () => {
                                await api.sendTestReminder(u.id);
                                notify('Test eslatma Telegramga yuborildi!');
                              }}
                            >
                              🔔 Test
                            </button>
                            <button
                              className="icon-pill"
                              onClick={async () => {
                                await api.toggleUser(u.id);
                                loadOverview();
                              }}
                            >
                              {u.is_active ? '⏸' : '▶️'}
                            </button>
                            <button
                              className="icon-pill"
                              style={{ color: '#9b1c1c' }}
                              onClick={async () => {
                                if (!window.confirm(`«${u.patient_name || u.id}» foydalanuvchisini o‘chirishni tasdiqlaysizmi?`)) return;
                                await api.deleteUser(u.id);
                                notify('Foydalanuvchi o‘chirildi!');
                                loadOverview();
                              }}
                            >
                              🗑
                            </button>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            );
          })()}

          {tab === 'meds' && (
            <div className="card">
              <div className="card-title-row">
                <div className="card-title">💊 Barcha dorilar jadvali ({medications.length})</div>
                <button className="btn-mint" onClick={() => setShowAddModal(true)} disabled={users.length === 0}>
                  + Yangi dori
                </button>
              </div>
              <div className="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Bemor</th>
                      <th>Dori</th>
                      <th>Kunlar</th>
                      <th>Vaqtlar</th>
                      <th>Qoldiq</th>
                      <th>Holat</th>
                      <th>Amal</th>
                    </tr>
                  </thead>
                  <tbody>
                    {medications.map((m) => (
                      <tr key={m.id}>
                        <td>{m.patient_name || `#${m.telegram_chat_id}`}</td>
                        <td>
                          <strong>{m.title}</strong>
                          {m.dose_text && <div style={{ fontSize: 12, color: 'var(--ink-600)' }}>{m.dose_text}</div>}
                        </td>
                        <td>{m.weekdays_label}</td>
                        <td>{m.times.join(', ')}</td>
                        <td>
                          {m.stock_count !== null && m.stock_count !== undefined ? (
                            <span className={`pill ${m.is_low_stock ? 'pill-red' : 'pill-green'}`}>
                              {m.is_low_stock ? '⚠️' : '📦'} {m.stock_count} dona
                              {m.days_left !== null ? ` (~${m.days_left}k)` : ''}
                            </span>
                          ) : '—'}
                        </td>
                        <td>
                          <span className={`pill ${m.is_active ? 'pill-green' : 'pill-gray'}`}>
                            {m.is_active ? 'Faol' : 'Pauza'}
                          </span>
                        </td>
                        <td style={{ display: 'flex', gap: 8 }}>
                          <button
                            className="icon-pill"
                            onClick={async () => {
                              await api.restockMedication(m.id, Number(m.stock_count ?? 0) + 10);
                              notify('Qoldiq +10 ga oshirildi!');
                              loadOverview();
                            }}
                          >
                            +10
                          </button>
                          <button
                            className="icon-pill"
                            onClick={async () => {
                              await api.toggleMedication(m.id);
                              loadOverview();
                            }}
                          >
                            {m.is_active ? '⏸' : '▶️'}
                          </button>
                          <button
                            className="icon-pill"
                            onClick={async () => {
                              await api.deleteMedication(m.id);
                              loadOverview();
                            }}
                          >
                            🗑
                          </button>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {tab === 'logs' && (
            <>
              <div className="card" style={{ marginBottom: 18 }}>
                <div className="card-title-row">
                  <div className="card-title">🧾 Eslatmalar tarixi</div>
                </div>
                <div className="table-wrap">
                  <table>
                    <thead>
                      <tr>
                        <th>ID</th>
                        <th>Bemor</th>
                        <th>Sana / Vaqt</th>
                        <th>Dorilar</th>
                        <th>Urinish</th>
                        <th>Holat</th>
                      </tr>
                    </thead>
                    <tbody>
                      {logs.map((log) => {
                        const badge = STATUS_BADGES[log.status] || { text: log.status, cls: 'pill-gray' };
                        return (
                          <tr key={log.id}>
                            <td>#{log.id}</td>
                            <td>{log.patient_name || `#${log.telegram_chat_id}`}</td>
                            <td>
                              {log.scheduled_date} <b>{log.scheduled_time}</b>
                            </td>
                            <td>{log.medications.map((m) => m.title).join(', ')}</td>
                            <td>{log.attempt_no}</td>
                            <td>
                              <span className={`pill ${badge.cls}`}>{badge.text}</span>
                            </td>
                          </tr>
                        );
                      })}
                    </tbody>
                  </table>
                </div>
              </div>
              <div className="card">
                <div className="card-title-row">
                  <div className="card-title">AI qo‘ng‘iroqlar tarixi ({calls.length})</div>
                </div>
                <div className="table-wrap">
                  <table>
                    <thead>
                      <tr>
                        <th>ID</th>
                        <th>Bemor</th>
                        <th>Matn</th>
                        <th>Ovoz</th>
                        <th>Vaqt (UTC)</th>
                      </tr>
                    </thead>
                    <tbody>
                      {calls.map((c) => (
                        <tr key={c.id}>
                          <td>#{c.id}</td>
                          <td><strong>{c.patient_name || '—'}</strong></td>
                          <td>{c.script_text}</td>
                          <td><span className="pill pill-green">{c.provider}</span></td>
                          <td>{c.created_at_utc}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            </>
          )}
        </>
      )}

      <nav className="floating-nav">
        <button className={`nav-pill${tab === 'overview' ? ' active' : ''}`} onClick={() => setTab('overview')}>
          🏠 Asosiy
        </button>
        <button className={`nav-pill${tab === 'users' ? ' active' : ''}`} onClick={() => setTab('users')}>
          👥 Bemorlar
        </button>
        <button className={`nav-pill${tab === 'meds' ? ' active' : ''}`} onClick={() => setTab('meds')}>
          💊 Dorilar
        </button>
        <button className={`nav-pill${tab === 'logs' ? ' active' : ''}`} onClick={() => setTab('logs')}>
          📊 Loglar
        </button>
      </nav>

      {showAddModal && (
        <AddMedicationModal
          users={users}
          onClose={() => setShowAddModal(false)}
          onSave={async (payload) => {
            await api.createMedication(payload);
            notify('Dori saqlandi!');
            loadOverview();
          }}
        />
      )}
    </div>
  );
}
