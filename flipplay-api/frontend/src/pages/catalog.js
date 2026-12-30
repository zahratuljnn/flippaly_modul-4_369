// [MODUL 6 - 1.2] Halaman utama: GET /media dengan loading & error state
import { api, getToken } from '../api.js';
import { getCurrentUser, renderNav } from '../auth.js';
import { mediaCard, showMessage, setLoading } from '../ui.js';
import { fillCovers } from '../anilist.js';

const list = document.querySelector('#media-list');
const status = document.querySelector('#status');
const form = document.querySelector('#search-form');
const protectedButton = document.querySelector('#test-protected');
const protectedResult = document.querySelector('#protected-result');

const chips = document.querySelectorAll('.chip');
let activeFilter = 'all';

// Chip filter: data dari API disaring / diurutkan di browser
const FILTERS = {
  all: (data) => data,
  anime: (data) => data.filter((m) => m.type === 'Anime'),
  manga: (data) => data.filter((m) => m.type === 'Manga'),
  movie: (data) => data.filter((m) => m.type === 'Anime' && m.length === 1),
  series: (data) => data.filter((m) => m.type === 'Anime' && m.length > 1),
  popular: (data) => [...data].sort((a, b) => (b.score ?? 0) - (a.score ?? 0)),
  latest: (data) => [...data].sort((a, b) => b.id - a.id),
};

function setFilter(name) {
  activeFilter = name;
  chips.forEach((chip) => chip.classList.toggle('active', chip.dataset.filter === name));
}

chips.forEach((chip) =>
  chip.addEventListener('click', () => {
    setFilter(chip.dataset.filter);
    form.type.value = ''; // supaya tidak bentrok dengan dropdown tipe
    loadMedia();
  }),
);

async function loadMedia() {
  const params = new URLSearchParams({ per_page: 100 });
  const search = form.search.value.trim();
  if (search) params.set('search', search);
  if (form.type.value) params.set('type', form.type.value);

  list.replaceChildren();
  showMessage(status, 'Memuat katalog...');
  try {
    const { data } = await api(`/media?${params}`);
    const shown = FILTERS[activeFilter](data);
    list.replaceChildren(...shown.map(mediaCard));
    fillCovers(shown, [...list.children]);
    showMessage(status, shown.length ? '' : 'Tidak ada media yang cocok.');
  } catch (error) {
    showMessage(status, error.message, 'error');
  }
}

form.addEventListener('submit', (event) => {
  event.preventDefault();
  setFilter('all');
  loadMedia();
});

// Untuk demo: coba akses protected route (setelah logout harus 401)
protectedButton.addEventListener('click', async () => {
  setLoading(protectedButton, true);
  const hadToken = Boolean(getToken());
  try {
    const { data } = await api('/me');
    showMessage(protectedResult, `200 OK - login sebagai ${data.email}`, 'success');
  } catch (error) {
    const note = hadToken ? '' : ' (tidak ada token)';
    showMessage(protectedResult, `${error.status} - ${error.message}${note}`, 'error');
  }
  setLoading(protectedButton, false);
});

async function initNav() {
  const nav = document.querySelector('#nav');
  nav.textContent = 'Memuat sesi...';
  try {
    renderNav(await getCurrentUser());
  } catch (error) {
    renderNav(null);
    showMessage(protectedResult, error.message, 'error');
  }
}

initNav();
loadMedia();