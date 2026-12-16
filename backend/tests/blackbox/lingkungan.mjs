import { fileURLToPath } from 'node:url';

export const PORT = Number(process.env.BLACKBOX_PORT || 8130);
export const BASE_URL = `http://127.0.0.1:${PORT}`;
export const BACKEND = fileURLToPath(new URL('../../', import.meta.url));
export const DB_UJI = fileURLToPath(new URL('./hasil/db-uji.sqlite', import.meta.url));
export const CADANGAN_AWAL = fileURLToPath(new URL('./hasil/cadangan-awal.json', import.meta.url));
