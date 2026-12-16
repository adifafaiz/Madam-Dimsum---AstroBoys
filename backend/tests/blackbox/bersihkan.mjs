// Setelah uji: hapus HANYA file cadangan yang muncul selama uji (TC-13/TC-14).
// File cadangan yang sudah ada sebelum uji (milik database UAT) tidak disentuh.
import { readFileSync, readdirSync, rmSync, existsSync } from 'node:fs';
import { join } from 'node:path';
import { BACKEND, CADANGAN_AWAL } from './lingkungan.mjs';

export default function bersihkan() {
    const folder = join(BACKEND, 'storage/app/private/backups');
    if (!existsSync(CADANGAN_AWAL) || !existsSync(folder)) return;
    const awal = new Set(JSON.parse(readFileSync(CADANGAN_AWAL, 'utf8')));
    for (const f of readdirSync(folder)) {
        if (!awal.has(f)) {
            rmSync(join(folder, f));
            console.log(`hapus file cadangan uji: ${f}`);
        }
    }
}
