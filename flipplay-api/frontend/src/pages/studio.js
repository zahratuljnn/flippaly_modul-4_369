// [MODUL 6] Creator Studio: hanya role creator. Upload pakai FormData.
import { api } from '../api.js';
import { getCurrentUser, renderNav } from '../auth.js';
import { el, mediaCard, showMessage, setLoading, clearFieldErrors, showFieldErrors } from '../ui.js';
import { fillCovers } from '../anilist.js';

const content = document.querySelector('#studio-content');
const guard = document.querySelector('#guard');
const form = document.querySelector('#media-form');
const formTitle = document.querySelector('#form-title');
const submitButton = form.querySelector('[type="submit"]');
const cancelButton = document.querySelector('#cancel-edit');
const status = document.querySelector('#status');
const listStatus = document.querySelector('#list-status');
const list = document.querySelector('#media-list');

let editingId = null; // null = mode tambah, angka = mode edit

// [ROLE] Penjaga halaman. Konten studio tetap "hidden" sampai role terbukti creator.
// Keamanan sebenarnya ada di backend (auth:api + RoleMiddleware); ini hanya lapisan UI.
async function init() {
  showMessage(guard, 'Memeriksa hak akses...');
  try {
    const user = await getCurrentUser();
    if (!user) {
      location.href = '/login.html?required=1';
      return;
    }
    renderNav(user);
    if (user.role !== 'creator') {
      showMessage(guard, '403 - Creator Studio hanya untuk role creator.', 'error');
      return;
    }
    showMessage(guard, '');
    content.hidden = false;
    loadList();
  } catch (error) {
    showMessage(guard, error.message, 'error');
  }
}

async function loadList() {
  showMessage(listStatus, 'Memuat daftar konten...');
  try {
    const { data } = await api('/creator/media?per_page=100');
    list.replaceChildren(...data.reverse().map(studioCard));
    fillCovers(data, [...list.children]);
    showMessage(listStatus, data.length ? '' : 'Belum ada konten.');
  } catch (error) {
    showMessage(listStatus, error.message, 'error');
  }
}

function studioCard(media) {
  const card = mediaCard(media);
  const edit = el('button', 'Edit');
  const remove = el('button', 'Hapus', 'danger');
  edit.addEventListener('click', () => startEdit(media));
  remove.addEventListener('click', () => removeMedia(media, remove));
  card.append(edit, remove);
  return card;
}

// [3.1] Susun FormData dari isi form
function buildFormData() {
  const data = new FormData();
  data.append('title', form.elements.title.value.trim());
  data.append('type', form.type.value);
  data.append('score', form.score.value);
  data.append('length', form.elements.namedItem('length').value); // form.length = jumlah elemen, bukan field kita

  // Backend meminta genres berupa array, di FormData ditulis "genres[]"
  form.genres.value
    .split(',')
    .map((genre) => genre.trim())
    .filter(Boolean)
    .forEach((genre) => data.append('genres[]', genre));

  // File opsional: kalau tidak dipilih saat edit, cover lama tetap dipakai
  const file = form.thumbnail.files[0];
  if (file) data.append('thumbnail', file);

  return data;
}

function resetForm() {
  editingId = null;
  form.reset();
  clearFieldErrors(form);
  formTitle.textContent = 'Tambah Konten';
  submitButton.textContent = 'Simpan';
  cancelButton.hidden = true;
}

function startEdit(media) {
  resetForm();
  showMessage(status, '');
  editingId = media.id;
  form.elements.title.value = media.title;
  form.type.value = media.type;
  form.score.value = media.score ?? '';
  form.elements.namedItem('length').value = media.length;
  form.genres.value = media.genres.join(', ');
  formTitle.textContent = `Edit: ${media.title}`;
  submitButton.textContent = 'Perbarui';
  cancelButton.hidden = false;
  form.scrollIntoView({ behavior: 'smooth' });
}

form.addEventListener('submit', async (event) => {
  event.preventDefault();
  clearFieldErrors(form);
  showMessage(status, '');

  const data = buildFormData();
  let path = '/creator/media';
  if (editingId) {
    // [3.2] Method spoofing: PHP tidak membaca multipart pada PATCH
    data.append('_method', 'PATCH');
    path += `/${editingId}`;
  }

  setLoading(submitButton, true, 'Mengunggah...');
  try {
    const result = await api(path, { method: 'POST', body: data });
    setLoading(submitButton, false);
    resetForm();
    showMessage(status, result.message, 'success');
    loadList();
  } catch (error) {
    setLoading(submitButton, false);
    showFieldErrors(form, error.errors);
    showMessage(status, error.message, 'error');
  }
});

async function removeMedia(media, button) {
  if (!confirm(`Hapus "${media.title}"?`)) return;
  setLoading(button, true, 'Menghapus...');
  try {
    const result = await api(`/creator/media/${media.id}`, { method: 'DELETE' });
    if (editingId === media.id) resetForm();
    showMessage(status, result.message, 'success');
    loadList();
  } catch (error) {
    setLoading(button, false);
    showMessage(status, error.message, 'error');
  }
}

cancelButton.addEventListener('click', resetForm);
init();
