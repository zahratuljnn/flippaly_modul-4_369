// [MODUL 6 - 1.1] SATU-SATUNYA tempat alamat API didefinisikan.
// Nilainya diambil dari frontend/.env (VITE_API_BASE_URL).
export const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api';
