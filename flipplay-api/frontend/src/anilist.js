// Cover cadangan dari AniList, HANYA untuk konten yang belum punya upload sendiri.
// Semua judul dikirim dalam satu request supaya tidak kena rate limit.
const ANILIST_URL = 'https://graphql.anilist.co';
const cache = new Map(); // disimpan di memori saja, hilang saat halaman di-refresh

const keyOf = (media) => `${media.type}:${media.title}`;

async function fetchCovers(list) {
  const params = list.map((_, i) => `$t${i}: String`).join(', ');
  const fields = list
    .map((m, i) => `m${i}: Page(perPage: 1) { media(search: $t${i}, type: ${m.type === 'Manga' ? 'MANGA' : 'ANIME'}) { coverImage { large } } }`)
    .join('\n');
  const variables = Object.fromEntries(list.map((m, i) => [`t${i}`, m.title]));

  const response = await fetch(ANILIST_URL, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify({ query: `query (${params}) {\n${fields}\n}`, variables }),
  });
  if (!response.ok) throw new Error(`AniList ${response.status}`);

  const { data } = await response.json();
  list.forEach((m, i) => cache.set(keyOf(m), data[`m${i}`]?.media[0]?.coverImage.large ?? null));
}

export async function fillCovers(mediaList, cards) {
  const pairs = mediaList
    .map((media, i) => ({ media, card: cards[i] }))
    .filter(({ media }) => !media.thumbnail_url);

  const unknown = pairs.map((p) => p.media).filter((m) => !cache.has(keyOf(m)));

  try {
    if (unknown.length) await fetchCovers(unknown.slice(0, 25));
  } catch {
    return; // AniList bermasalah: kartu tetap memakai placeholder
  }

  for (const { media, card } of pairs) {
    const url = cache.get(keyOf(media));
    if (!url) continue;
    const img = document.createElement('img');
    img.src = url;
    img.alt = `Cover ${media.title} (AniList)`;
    card.querySelector('.no-cover')?.replaceWith(img);
  }
}