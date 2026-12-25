const API_BASE = import.meta.env.VITE_API_URL || '/api.php';

async function request(route, options = {}, params = {}) {
  const separator = API_BASE.includes('?') ? '&' : '?';
  const query = new URLSearchParams({ route, ...params });
  const url = `${API_BASE}${separator}${query.toString()}`;
  const res = await fetch(url, {
    headers: { 'Content-Type': 'application/json', ...(options.headers || {}) },
    ...options,
  });
  const data = await res.json();
  if (!res.ok || data.ok === false) {
    throw new Error(data.error || `HTTP ${res.status}`);
  }
  return data;
}

export const api = {
  getOverview: () => request('admin/overview'),
  getUsers: () => request('admin/users'),
  toggleUser: (userId) =>
    request('admin/users/toggle', {
      method: 'POST',
      body: JSON.stringify({ user_id: userId }),
    }),
  deleteUser: (userId) =>
    request('admin/users/delete', {
      method: 'POST',
      body: JSON.stringify({ user_id: userId }),
    }),
  deleteInactiveUsers: () =>
    request('admin/users/delete-inactive', {
      method: 'POST',
    }),
  getMedications: () => request('admin/medications'),
  createMedication: (payload) =>
    request('admin/medications', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),
  toggleMedication: (medicationId) =>
    request('admin/medications/toggle', {
      method: 'POST',
      body: JSON.stringify({ medication_id: medicationId }),
    }),
  restockMedication: (medicationId, stockCount) =>
    request('admin/medications/stock', {
      method: 'POST',
      body: JSON.stringify({ medication_id: medicationId, stock_count: stockCount }),
    }),
  deleteMedication: (medicationId) =>
    request('admin/medications/delete', {
      method: 'POST',
      body: JSON.stringify({ medication_id: medicationId }),
    }),
  getCalls: () => request('admin/calls'),
  getLogs: (status = '') =>
    request('admin/logs', {}, status ? { status } : {}),
  runSchedulerNow: () => request('admin/scheduler/run', { method: 'POST' }),
  sendTestReminder: (userId) =>
    request('patient/test-reminder', {
      method: 'POST',
      body: JSON.stringify({ user_id: userId }),
    }),
};
