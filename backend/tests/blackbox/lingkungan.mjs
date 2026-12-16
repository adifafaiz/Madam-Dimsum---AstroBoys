import { fileURLToPath } from 'node:url';
import { existsSync, readFileSync } from 'node:fs';

// Kredensial akun uji TIDAK disimpan di repo (repo publik). Isi lewat environment variable,
// atau file .env.blackbox di folder ini (di-.gitignore). Environment variable menang atas file.
const berkasEnv = fileURLToPath(new URL('./.env.blackbox', import.meta.url));
if (existsSync(berkasEnv)) {
    for (const baris of readFileSync(berkasEnv, 'utf8').split(/\r?\n/)) {
        const m = baris.match(/^\s*([A-Z0-9_]+)\s*=\s*(.*?)\s*$/);
        if (!m || baris.trim().startsWith('#')) continue;
        const nilai = m[2].replace(/^(['"])(.*)\1$/, '$2');
        if (process.env[m[1]] === undefined) process.env[m[1]] = nilai;
    }
}

/** Akun uji per peran. Password bisa satu untuk semua (BB_PASS) atau per peran (BB_PASS_OWNER, ...). */
export function akunUji() {
    const akun = {};
    const kurang = [];
    for (const peran of ['owner', 'kasir', 'dapur']) {
        const P = peran.toUpperCase();
        const username = process.env[`BB_USER_${P}`];
        const password = process.env[`BB_PASS_${P}`] || process.env.BB_PASS;
        if (!username) kurang.push(`BB_USER_${P}`);
        if (!password) kurang.push('BB_PASS (atau BB_PASS_<PERAN>)');
        akun[peran] = { username, password };
    }
    if (kurang.length) {
        throw new Error(`Kredensial uji belum diisi: ${[...new Set(kurang)].join(', ')}. ` +
            'Salin .env.blackbox.example menjadi .env.blackbox lalu isi, atau set environment variable-nya.');
    }
    return akun;
}

export const PORT = Number(process.env.BLACKBOX_PORT || 8130);
export const BASE_URL = `http://127.0.0.1:${PORT}`;
export const BACKEND = fileURLToPath(new URL('../../', import.meta.url));
export const DB_UJI = fileURLToPath(new URL('./hasil/db-uji.sqlite', import.meta.url));
export const CADANGAN_AWAL = fileURLToPath(new URL('./hasil/cadangan-awal.json', import.meta.url));
