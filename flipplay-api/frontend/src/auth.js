// [MODUL 6 - Bab 2] Sesi login, navigasi sesuai role, dan logout
import { api, getToken, clearToken } from './api.js';
import { el, setLoading } from './ui.js';

// Role diambil dari server (GET /me), BUKAN dari localStorage yang bisa diedit pengguna
export async function getCurrentUser() {
  if (!getToken()) return null;

  try {
    const { data } = await api('/me');
    return data;
  } catch (error) {
    if (error.status === 401) {
      clearToken(); // token kedaluwarsa / sudah di-blacklist
      return null;
    }
    throw error;
  }
}

// [2.3] Panggil endpoint logout dulu, baru hapus token di browser
export async function logout(button) {
  setLoading(button, true, 'Keluar...');
  try {
    await api('/logout', { method: 'POST' });
  } catch (error) {
    // 401 artinya token memang sudah tidak berlaku, aman dihapus.
    // Error lain: token belum dimatikan di server, jadi jangan pura-pura berhasil.
    if (error.status !== 401) {
      alert(`Logout gagal: ${error.message}`);
      setLoading(button, false);
      return;
    }
  }
  clearToken();
  location.href = '/login.html?logout=1';
}

export function renderNav(user) {
  const nav = document.querySelector('#nav');
  nav.replaceChildren();

  const link = (text, href) => {
    const a = el('a', text);
    a.href = href;
    a.className = 'nav-link';
    if (location.pathname === href || (href === '/' && location.pathname === '/index.html')) {
      a.classList.add('active');
    }
    nav.append(a);
  };

  link('Katalog', '/');

  if (!user) {
    link('Login', '/login.html');
    link('Register', '/register.html');
    return;
  }

  // Role-based UI: menu Creator Studio hanya dibuat untuk role creator
  if (user.role === 'creator') link('Creator Studio', '/studio.html');

  const button = el('button', 'Logout');
  button.addEventListener('click', () => logout(button));
  nav.append(el('span', `${user.name} (${user.role})`, 'muted'), button);
}