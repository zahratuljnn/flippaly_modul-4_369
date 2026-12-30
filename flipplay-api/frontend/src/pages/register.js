// [MODUL 6] Registrasi. Field role sengaja tidak dikirim, jadi backend memberi role "user"
import { api } from '../api.js';
import { renderNav } from '../auth.js';
import { showMessage, setLoading, clearFieldErrors, showFieldErrors } from '../ui.js';

const form = document.querySelector('#register-form');
const status = document.querySelector('#status');
const button = form.querySelector('button');

renderNav(null);

form.addEventListener('submit', async (event) => {
  event.preventDefault();
  clearFieldErrors(form);
  showMessage(status, '');
  setLoading(button, true, 'Mendaftarkan...');

  try {
    await api('/register', {
      method: 'POST',
      body: {
        name: form.elements.name.value, // form.name = nama form, jadi pakai form.elements
        email: form.email.value,
        password: form.password.value,
      },
    });
    location.href = '/login.html?registered=1';
  } catch (error) {
    showFieldErrors(form, error.errors);
    showMessage(status, error.message, 'error');
    setLoading(button, false);
  }
});
