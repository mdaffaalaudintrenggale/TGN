import { spawn, spawnSync } from 'node:child_process';
import { existsSync, rmSync, writeFileSync } from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

export const projectRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', '..');

export function findPhpBinary() {
    const candidates = [
        process.env.PHP_BINARY,
        'php',
        'C:/temp/tools/php/php.exe',
        'C:/xampp/php/php.exe',
        'C:/laragon/bin/php/php.exe',
        '/usr/bin/php',
        '/usr/local/bin/php',
    ].filter(Boolean);

    for (const candidate of candidates) {
        if (candidate.includes('/') && !existsSync(candidate)) {
            continue;
        }

        const result = spawnSync(candidate, ['-v'], { encoding: 'utf8' });

        if (result.status === 0) {
            return candidate;
        }
    }

    throw new Error('PHP binary tidak ditemukan. Set environment variable PHP_BINARY.');
}

function runOrFail(php, args, env) {
    const result = spawnSync(php, args, {
        cwd: projectRoot,
        env,
        encoding: 'utf8',
        timeout: 120000,
    });

    if (result.status !== 0) {
        throw new Error(
            `Perintah gagal: ${php} ${args.join(' ')}\n${result.stdout ?? ''}\n${result.stderr ?? ''}`,
        );
    }

    return result;
}

async function waitForServer(baseUrl, timeoutMs = 30000) {
    const startedAt = Date.now();

    while (Date.now() - startedAt < timeoutMs) {
        try {
            const response = await fetch(`${baseUrl}/up`, { redirect: 'manual' });

            if (response.ok) {
                return;
            }
        } catch {
            // Server belum siap.
        }

        await new Promise((resolve) => setTimeout(resolve, 200));
    }

    throw new Error(`Server uji tidak siap dalam ${timeoutMs} ms di ${baseUrl}.`);
}

/**
 * Start an isolated Laravel server backed by a temporary SQLite database.
 */
export async function startTestServer({ port = 8011 } = {}) {
    const php = findPhpBinary();
    const baseUrl = `http://127.0.0.1:${port}`;
    const dbPath = path.join(os.tmpdir(), `tng-e2e-${process.pid}-${Date.now()}.sqlite`);
    writeFileSync(dbPath, '');

    const env = {
        ...process.env,
        APP_ENV: 'local',
        APP_DEBUG: 'false',
        APP_URL: baseUrl,
        DB_CONNECTION: 'sqlite',
        DB_DATABASE: dbPath,
        DB_URL: '',
        CACHE_STORE: 'file',
        CACHE_PREFIX: `tng-e2e-${process.pid}-${Date.now()}`,
        SESSION_DRIVER: 'file',
        QUEUE_CONNECTION: 'sync',
        UPLOAD_DRIVER: 'local',
        LOG_CHANNEL: 'stderr',
        LOG_LEVEL: 'warning',
    };

    runOrFail(php, ['artisan', 'migrate:fresh', '--force', '--no-interaction'], env);
    runOrFail(php, ['tests/Browser/prepare-fixtures.php'], env);

    const router = path.join(
        projectRoot,
        'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php',
    );

    const server = spawn(php, ['-S', `127.0.0.1:${port}`, router], {
        cwd: path.join(projectRoot, 'public'),
        env,
        stdio: ['ignore', 'pipe', 'pipe'],
    });

    let logs = '';
    const appendLog = (chunk) => {
        logs = (logs + chunk.toString()).slice(-20000);
    };

    server.stdout.on('data', appendLog);
    server.stderr.on('data', appendLog);

    const exited = new Promise((resolve) => {
        server.once('exit', (code, signal) => resolve({ code, signal }));
    });

    try {
        await waitForServer(baseUrl);
    } catch (error) {
        server.kill();
        rmSync(dbPath, { force: true });
        throw new Error(`${error.message}\n${logs}`);
    }

    return {
        baseUrl,
        php,
        env,
        dbPath,
        getLogs: () => logs,
        stop: async () => {
            if (server.exitCode === null) {
                server.kill();
                await Promise.race([
                    exited,
                    new Promise((resolve) => setTimeout(resolve, 3000)),
                ]);
            }

            rmSync(dbPath, { force: true });
        },
    };
}
