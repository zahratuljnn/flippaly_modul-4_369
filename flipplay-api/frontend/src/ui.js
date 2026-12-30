// [MODUL 6] Helper tampilan: loading, pesan, error per field, kartu media.
// Data dari API selalu dimasukkan lewat textContent (bukan innerHTML) untuk mencegah XSS.

export function el(tag, text, className) {
  const node = document.createElement(tag);
  if (text !== undefined) node.textContent = text;
  if (className) node.className = className;
  return node;
}

export function showMessage(target, text, type = 'info') {
  target.textContent = text;
  target.className = `message ${type}`;
  target.hidden = !text;
}

// Loading state untuk tombol: dinonaktifkan supaya tidak terkirim dua kali
export function setLoading(button, isLoading, loadingText = 'Memproses...') {
  if (isLoading) {
    button.dataset.label = button.textContent;
    button.textContent = loadingText;
  } else {
    button.textContent = button.dataset.label || button.textContent;
  }
  button.disabled = isLoading;
}

export function clearFieldErrors(form) {
  form.querySelectorAll('[data-error]').forEach((node) => (node.textContent = ''));
}

// [1.3] Error validasi 422 ditampilkan di bawah field masing-masing
export function showFieldErrors(form, errors = {}) {
  for (const [key, messages] of Object.entries(errors)) {
    const field = key.split('.')[0]; // "genres.0" -> "genres"
    const target = form.querySelector(`[data-error="${field}"]`);
    if (target) target.textContent = messages[0];
  }
}

// [3.3] Kartu media, gambar memakai thumbnail_url dari MediaResource
export function mediaCard(media) {
  const card = el('article', undefined, 'card');

  if (media.thumbnail_url) {
    const img = el('img');
    img.src = media.thumbnail_url;
    img.alt = `Cover ${media.title}`;
    card.append(img);
  } else {
    const placeholder = el('div', undefined, 'no-cover');
    placeholder.append(el('span', media.title.charAt(0).toUpperCase(), 'initial'), el('small', 'Belum ada cover'));
    card.append(placeholder);
  }

  card.append(
    el('h3', media.title),
    el('p', `${media.type} • ${media.length_label} • ★ ${media.score ?? '-'}`, 'meta'),
    el('p', (media.genres || []).join(', '), 'genres'),
  );

  if (media.thumbnail_url) {
    const link = el('a', 'Buka file', 'file-link');
    link.href = media.thumbnail_url;
    link.target = '_blank';
    link.rel = 'noopener';
    card.append(link);
  }

  return card;
}