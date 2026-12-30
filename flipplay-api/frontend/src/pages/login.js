// [MODUL 6 - 2.1] Login lalu simpan token JWT
import { api, setToken } from '../api.js';
import { renderNav } from '../auth.js';
import { showMessage, setLoading, clearFieldErrors, showFieldErrors } from '../ui.js';

const form = document.querySelector('#login-form');
const status = document.querySelector('#status');
const button = form.querySelector('button');
const query = new URLSearchParams(location.search);

renderNav(null);
if (query.has('logout')) showMessage(status, 'Logout berhasil.', 'success');
if (query.has('registered')) showMessage(status, 'Registrasi berhasil, silakan login.', 'success');
if (query.has('required')) showMessage(status, 'Silakan login terlebih dahulu.', 'error');

form.addEventListener('submit', async (event) => {
  event.preventDefault();
  clearFieldErrors(form);
  showMessage(status, '');
  setLoading(button, true);

  try {
    const result = await api('/login', {
      method: 'POST',
      body: { email: form.email.value, password: form.password.value },
    });
    setToken(result.access_token);
    location.href = '/';
  } catch (error) {
    showFieldErrors(form, error.errors);
    showMessage(status, error.message, 'error');
    setLoading(button, false);
  }
});
