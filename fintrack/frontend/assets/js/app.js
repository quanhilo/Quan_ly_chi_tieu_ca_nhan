const API_BASE = window.FINTRACK_API_BASE || 'http://localhost:3000/api';
const UPLOADS_BASE = window.FINTRACK_UPLOADS_BASE || 'http://localhost:3000';

function getToken() {
  return localStorage.getItem('fintrack_token') || sessionStorage.getItem('fintrack_token');
}

function getUser() {
  const raw = localStorage.getItem('fintrack_user') || sessionStorage.getItem('fintrack_user');
  try { return raw ? JSON.parse(raw) : null; } catch { return null; }
}

function saveSession(token, user, rememberMe = true) {
  clearSession();
  const store = rememberMe ? localStorage : sessionStorage;
  store.setItem('fintrack_token', token);
  store.setItem('fintrack_user', JSON.stringify(user));
}

function clearSession() {
  localStorage.removeItem('fintrack_token');
  localStorage.removeItem('fintrack_user');
  sessionStorage.removeItem('fintrack_token');
  sessionStorage.removeItem('fintrack_user');
}

function logout() {
  clearSession();
  window.location.href = 'login.php';
}

async function apiFetch(endpoint, options = {}) {
  const token = getToken();
  const headers = { ...(options.headers || {}) };
  if (!(options.body instanceof FormData) && !headers['Content-Type']) {
    headers['Content-Type'] = 'application/json';
  }
  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  const res = await fetch(`${API_BASE}${endpoint}`, { ...options, headers });
  const contentType = res.headers.get('content-type') || '';
  const data = contentType.includes('application/json') ? await res.json() : await res.text();

  if (res.status === 401 && !endpoint.startsWith('/auth/login')) {
    clearSession();
    window.location.href = 'login.php?expired=1';
    throw new Error(data.message || 'Phiên đăng nhập hết hạn.');
  }

  if (!res.ok) {
    const err = new Error(data.message || 'Có lỗi xảy ra.');
    err.status = res.status;
    err.data = data;
    throw err;
  }
  return data;
}

function requireAuth(expectedRole = null) {
  const token = getToken();
  const user = getUser();
  if (!token || !user) {
    window.location.href = 'login.php';
    return null;
  }
  if (expectedRole && user.role !== expectedRole) {
    window.location.href = user.role === 'admin' ? 'admin.php' : 'dashboard.php';
    return null;
  }
  return user;
}

function formatMoney(amount, currency = null) {
  const user = getUser();
  const cur = currency || (user && user.currency) || 'VND';
  const num = Number(amount) || 0;
  if (cur === 'VND') {
    return num.toLocaleString('vi-VN') + ' ₫';
  }
  return new Intl.NumberFormat('en-US', { style: 'currency', currency: cur }).format(num);
}

function formatDate(dtStr) {
  if (!dtStr) return '';
  const d = new Date(dtStr);
  return d.toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function formatDateTime(dtStr) {
  if (!dtStr) return '';
  const d = new Date(dtStr);
  return d.toLocaleString('vi-VN', {
    day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit'
  });
}

function showToast(message, type = 'default') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }
  const el = document.createElement('div');
  el.className = `toast ${type === 'success' ? 'toast-success' : type === 'danger' ? 'toast-danger' : ''}`;
  el.innerHTML = `<i class="fa-solid ${type === 'success' ? 'fa-circle-check' : type === 'danger' ? 'fa-circle-exclamation' : 'fa-circle-info'}"></i><span>${escapeHtml(message)}</span>`;
  container.appendChild(el);
  setTimeout(() => el.remove(), 3800);
}

function escapeHtml(str) {
  if (str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function toggleSidebar() {
  const sb = document.getElementById('app-sidebar');
  if (sb) sb.classList.toggle('open');
}

function openModal(id) {
  const m = document.getElementById(id);
  if (m) m.classList.add('open');
}

function closeModal(id) {
  const m = document.getElementById(id);
  if (m) m.classList.remove('open');
}
