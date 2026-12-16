// Menyiapkan database UJI di hasil/db-uji.sqlite. Database UAT (database/database.sqlite) tidak pernah ditulis.
// - default: database baru dari migrasi + seeder
// - BLACKBOX_DB_SUMBER=<path>: SALINAN database itu (dibaca dengan VACUUM INTO, sumber tidak diubah)
// Daftar file cadangan yang sudah ada dicatat, supaya pembersihan hanya menghapus file buatan uji.
import { execFileSync } from 'node:child_process';
import { mkdirSync, rmSync, writeFileSync, readdirSync, existsSync } from 'node:fs';
import { join } from 'node:path';
import { DB_UJI, BACKEND, CADANGAN_AWAL } from './lingkungan.mjs';

if (!DB_UJI.replace(/\\/g, '/').includes('/tests/blackbox/hasil/')) {
    throw new Error(`Menolak menyiapkan database di luar folder hasil uji: ${DB_UJI}`);
}
mkdirSync(new URL('./hasil/', import.meta.url), { recursive: true });
rmSync(DB_UJI, { force: true });

const folderCadangan = join(BACKEND, 'storage/app/private/backups');
const adaSebelumnya = existsSync(folderCadangan) ? readdirSync(folderCadangan) : [];
writeFileSync(CADANGAN_AWAL, JSON.stringify(adaSebelumnya, null, 2));

const sumber = process.env.BLACKBOX_DB_SUMBER;
if (sumber) {
    // Buka sumber READ-ONLY, salin konsisten dengan VACUUM INTO
    execFileSync('php', ['-r', `
        $src = new PDO('sqlite:' . $argv[1], null, null, [PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY]);
        $src->exec('VACUUM INTO ' . $src->quote($argv[2]));`, sumber, DB_UJI], { stdio: 'inherit' });
    execFileSync('php', ['artisan', 'migrate', '--force', '--no-interaction'], {
        cwd: BACKEND, env: { ...process.env, DB_CONNECTION: 'sqlite', DB_DATABASE: DB_UJI }, stdio: 'inherit',
    });
    console.log(`Database uji = salinan ${sumber} -> ${DB_UJI}`);
} else {
    writeFileSync(DB_UJI, '');
    execFileSync('php', ['artisan', 'migrate', '--seed', '--force', '--no-interaction'], {
        cwd: BACKEND, env: { ...process.env, DB_CONNECTION: 'sqlite', DB_DATABASE: DB_UJI }, stdio: 'inherit',
    });
    console.log(`Database uji (seeder) siap: ${DB_UJI}`);
}
