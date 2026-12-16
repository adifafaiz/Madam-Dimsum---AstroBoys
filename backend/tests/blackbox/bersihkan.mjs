// Setelah uji: hapus file cadangan yang dibuat TC-13/TC-14 dari storage/app/private,
// karena file itu milik database uji, bukan database UAT.
import { execFileSync } from 'node:child_process';
import { DB_UJI, BACKEND } from './lingkungan.mjs';

export default function bersihkan() {
    const kode = `
        $db = new PDO('sqlite:' . $argv[1]);
        foreach ($db->query('SELECT file_path FROM backups') as $b) {
            $f = $argv[2] . '/storage/app/private/' . $b['file_path'];
            if (is_file($f)) { unlink($f); echo "hapus $f\\n"; }
        }`;
    try {
        process.stdout.write(execFileSync('php', ['-r', kode, DB_UJI, BACKEND], { encoding: 'utf8' }));
    } catch (e) {
        console.warn('Gagal membersihkan file cadangan uji:', e.message);
    }
}
