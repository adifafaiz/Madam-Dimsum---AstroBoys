import { defineConfig } from '@playwright/test';
import { BASE_URL, PORT, BACKEND, DB_UJI } from './lingkungan.mjs';

export default defineConfig({
    testDir: '.',
    testMatch: /.*\.spec\.mjs/,
    outputDir: 'hasil/artefak',
    fullyParallel: false,
    workers: 1,               // TC saling bergantung (TC-06 -> TC-07 -> ...), jalankan berurutan
    retries: 0,
    timeout: 60_000,
    reporter: [['list'], ['html', { outputFolder: 'hasil/laporan', open: 'never' }], ['json', { outputFile: 'hasil/hasil.json' }]],
    globalTeardown: './bersihkan.mjs',
    use: {
        baseURL: BASE_URL,
        channel: 'chrome',    // pakai Google Chrome yang sudah terpasang
        viewport: { width: 1366, height: 768 },
        locale: 'id-ID',
        timezoneId: 'Asia/Jakarta',
        screenshot: 'only-on-failure',
        trace: 'retain-on-failure',
    },
    webServer: {
        // Database uji dibuat ulang dulu, lalu server Laravel memakai database itu (bukan database UAT).
        command: `node tests/blackbox/siapkan-db.mjs && php artisan serve --host=127.0.0.1 --port=${PORT}`,
        cwd: BACKEND,
        url: `${BASE_URL}/login`,
        reuseExistingServer: false,
        timeout: 180_000,
        env: {
            DB_CONNECTION: 'sqlite',
            DB_DATABASE: DB_UJI,
            APP_URL: BASE_URL,
            PHP_CLI_SERVER_WORKERS: '4',
        },
    },
});
