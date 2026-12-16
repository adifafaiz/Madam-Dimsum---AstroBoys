// Membuat database UJI baru (hasil/db-uji.sqlite) dari migrasi + seeder.
// Database UAT (database/database.sqlite) TIDAK disentuh sama sekali.
import { execFileSync } from 'node:child_process';
import { mkdirSync, rmSync, writeFileSync } from 'node:fs';
import { DB_UJI, BACKEND } from './lingkungan.mjs';

if (!DB_UJI.replace(/\\/g, '/').includes('/tests/blackbox/hasil/')) {
    throw new Error(`Menolak menyiapkan database di luar folder hasil uji: ${DB_UJI}`);
}

mkdirSync(new URL('./hasil/', import.meta.url), { recursive: true });
rmSync(DB_UJI, { force: true });
writeFileSync(DB_UJI, '');
execFileSync('php', ['artisan', 'migrate', '--seed', '--force', '--no-interaction'], {
    cwd: BACKEND,
    env: { ...process.env, DB_CONNECTION: 'sqlite', DB_DATABASE: DB_UJI },
    stdio: 'inherit',
});
console.log(`Database uji siap: ${DB_UJI}`);
