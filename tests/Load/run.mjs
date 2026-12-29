import { performance } from 'node:perf_hooks';
import { startTestServer } from '../Support/test-server.mjs';

const EVENT_SLUG = 'e2e-gelombang-run';
const DEFAULT_ENDPOINTS = [
    '/',
    '/event',
    `/event/${EVENT_SLUG}`,
    `/event/${EVENT_SLUG}/daftar`,
    '/galeri',
    '/tentang',
    '/panel/masuk',
    '/up',
];

const failures = [];
let checkCount = 0;

function check(name, condition, detail) {
    checkCount++;

    if (condition) {
        console.log(`  PASS  ${name}`);
        return;
    }

    const message = detail ? `${name}: ${detail}` : name;
    failures.push(message);
    console.log(`  FAIL  ${message}`);
}

function percentile(sorted, ratio) {
    if (sorted.length === 0) {
        return 0;
    }

    const index = Math.min(sorted.length - 1, Math.max(0, Math.ceil(sorted.length * ratio) - 1));

    return sorted[index];
}

function round(value) {
    return Math.round(value * 100) / 100;
}

function cookieHeader(jar) {
    return Array.from(jar.entries()).map(([name, value]) => `${name}=${value}`).join('; ');
}

function storeCookies(response, jar) {
    for (const rawCookie of response.headers.getSetCookie()) {
        const [pair] = rawCookie.split(';');
        const separator = pair.indexOf('=');

        if (separator > 0) {
            jar.set(pair.slice(0, separator), pair.slice(separator + 1));
        }
    }
}

async function loadPage(baseUrl, pathname, timeoutMs) {
    const startedAt = performance.now();

    try {
        const response = await fetch(`${baseUrl}${pathname}`, {
            redirect: 'manual',
            signal: AbortSignal.timeout(timeoutMs),
            headers: { 'User-Agent': 'TGN-LoadTest/1.0' },
        });
        const body = await response.text();
        const duration = performance.now() - startedAt;

        return {
            pathname,
            status: response.status,
            ok: response.status === 200,
            duration,
            bytes: body.length,
            error: response.status === 200 ? null : `HTTP ${response.status}`,
        };
    } catch (error) {
        return {
            pathname,
            status: 0,
            ok: false,
            duration: performance.now() - startedAt,
            bytes: 0,
            error: error.message,
        };
    }
}

async function runThroughputPhase(baseUrl, totalRequests, concurrency, timeoutMs) {
    for (const pathname of DEFAULT_ENDPOINTS.slice(0, 4)) {
        await loadPage(baseUrl, pathname, timeoutMs);
    }

    const results = new Array(totalRequests);
    let nextIndex = 0;
    const startedAt = performance.now();

    async function worker() {
        while (true) {
            const index = nextIndex;
            nextIndex++;

            if (index >= totalRequests) {
                return;
            }

            const pathname = DEFAULT_ENDPOINTS[index % DEFAULT_ENDPOINTS.length];
            results[index] = await loadPage(baseUrl, pathname, timeoutMs);
        }
    }

    await Promise.all(Array.from({ length: concurrency }, () => worker()));

    const elapsedMs = performance.now() - startedAt;
    const durations = results.map((result) => result.duration).sort((a, b) => a - b);
    const failed = results.filter((result) => !result.ok);
    const totalBytes = results.reduce((total, result) => total + result.bytes, 0);
    const summary = {
        totalRequests,
        concurrency,
        elapsedMs: round(elapsedMs),
        requestsPerSecond: round((totalRequests / elapsedMs) * 1000),
        meanMs: round(durations.reduce((total, value) => total + value, 0) / durations.length),
        p50Ms: round(percentile(durations, 0.5)),
        p95Ms: round(percentile(durations, 0.95)),
        p99Ms: round(percentile(durations, 0.99)),
        maxMs: round(durations[durations.length - 1]),
        totalBytes,
        failed: failed.length,
    };

    if (failed.length > 0) {
        console.log('  Contoh request gagal:');
        for (const result of failed.slice(0, 5)) {
            console.log(`    - ${result.pathname}: ${result.error} (${round(result.duration)} ms)`);
        }
    }

    return summary;
}

async function runRegistrationRateLimitPhase(baseUrl, timeoutMs) {
    const jar = new Map();
    const formPath = `/event/${EVENT_SLUG}/daftar`;
    const formResponse = await fetch(`${baseUrl}${formPath}`, {
        redirect: 'manual',
        signal: AbortSignal.timeout(timeoutMs),
    });
    storeCookies(formResponse, jar);
    const formHtml = await formResponse.text();
    const tokenMatch = formHtml.match(/name="_token"[^>]*value="([^"]+)"/)
        ?? formHtml.match(/value="([^"]+)"[^>]*name="_token"/);
    const token = tokenMatch?.[1] ?? '';
    check('Formulir pendaftaran dapat diambil untuk uji rate limit', formResponse.status === 200 && token !== '', `status=${formResponse.status}, token=${token ? 'ada' : 'tidak ada'}`);

    const statuses = [];
    const failedDetails = [];
    const fingerprint = `${Date.now()}-${Math.floor(Math.random() * 100000)}`;
    let accepted = 0;
    let throttled = 0;

    for (let attempt = 1; attempt <= 12; attempt++) {
        const payload = new URLSearchParams({
            _token: token,
            full_name: `Peserta Load ${attempt}`,
            email: `load.${fingerprint}.${attempt}@example.com`,
            phone: '081298765432',
            gender: 'Laki-laki',
            birth_date: '1995-05-12',
            emergency_name: 'Kontak Darurat Load',
            emergency_phone: '081311112222',
            jersey_size: 'L',
            category: '5K',
            notes: 'Uji beban',
            terms: '1',
        });

        let response;

        try {
            response = await fetch(`${baseUrl}${formPath}`, {
                method: 'POST',
                redirect: 'manual',
                signal: AbortSignal.timeout(timeoutMs),
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    Accept: 'text/html',
                    Cookie: cookieHeader(jar),
                },
                body: payload.toString(),
            });
        } catch (error) {
            failedDetails.push(`percobaan ${attempt}: ${error.message}`);
            statuses.push({ attempt, status: 0 });
            continue;
        }

        storeCookies(response, jar);
        const body = await response.text();
        statuses.push({
            attempt,
            status: response.status,
            retryAfter: response.headers.get('retry-after'),
            location: response.headers.get('location'),
            body,
        });

        if (response.status === 302 && (response.headers.get('location') ?? '').includes('/tiket/GR-')) {
            accepted++;
        } else if (response.status === 429 && body.includes('Terlalu banyak percobaan') && response.headers.get('retry-after')) {
            throttled++;
        } else {
            failedDetails.push(`percobaan ${attempt}: status=${response.status}, location=${response.headers.get('location')}`);
        }
    }

    return {
        accepted,
        throttled,
        totalAttempts: statuses.length,
        failedDetails,
    };
}

async function main() {
    const externalBaseUrl = process.env.LOAD_BASE_URL;
    const port = Number(process.env.LOAD_PORT || 8012);
    const totalRequests = Number(process.env.LOAD_TOTAL || 80);
    const concurrency = Number(process.env.LOAD_CONCURRENCY || 5);
    const timeoutMs = Number(process.env.LOAD_TIMEOUT_MS || 15000);
    const maxP95Ms = Number(process.env.LOAD_MAX_P95_MS || 2500);
    const maxP99Ms = Number(process.env.LOAD_MAX_P99_MS || 3500);
    const minRequestsPerSecond = Number(process.env.LOAD_MIN_RPS || 2);

    let server;

    if (!externalBaseUrl) {
        server = await startTestServer({ port });
    }

    const baseUrl = externalBaseUrl || server.baseUrl;
    console.log(`Load test target: ${baseUrl}`);
    console.log(`Throughput phase: ${totalRequests} request, concurrency ${concurrency}`);

    try {
        const throughput = await runThroughputPhase(baseUrl, totalRequests, concurrency, timeoutMs);
        console.log(
            `  Hasil: ${throughput.totalRequests} request dalam ${throughput.elapsedMs} ms `
            + `(${throughput.requestsPerSecond} req/s), p50=${throughput.p50Ms} ms, p95=${throughput.p95Ms} ms, `
            + `p99=${throughput.p99Ms} ms, max=${throughput.maxMs} ms, gagal=${throughput.failed}`,
        );

        check('Tidak ada request gagal saat beban campuran', throughput.failed === 0, `${throughput.failed} request gagal`);
        check(
            `p95 di bawah ${maxP95Ms} ms`,
            throughput.p95Ms <= maxP95Ms,
            `p95=${throughput.p95Ms} ms`,
        );
        check(
            `p99 di bawah ${maxP99Ms} ms`,
            throughput.p99Ms <= maxP99Ms,
            `p99=${throughput.p99Ms} ms`,
        );
        check(
            `throughput minimal ${minRequestsPerSecond} req/s`,
            throughput.requestsPerSecond >= minRequestsPerSecond,
            `${throughput.requestsPerSecond} req/s`,
        );

        console.log('Rate limit phase: 12 POST pendaftaran berurutan dari IP yang sama');
        const rateLimit = await runRegistrationRateLimitPhase(baseUrl, timeoutMs);
        console.log(
            `  Hasil: diterima=${rateLimit.accepted}, dibatasi=${rateLimit.throttled}, total=${rateLimit.totalAttempts}`,
        );

        if (rateLimit.failedDetails.length > 0) {
            console.log(`  Detail tidak terduga: ${rateLimit.failedDetails.join('; ')}`);
        }

        check('10 pendaftaran pertama diterima', rateLimit.accepted === 10, `diterima=${rateLimit.accepted}`);
        check('2 percobaan berikutnya dikenai 429', rateLimit.throttled === 2, `dibatasi=${rateLimit.throttled}`);
        check(
            'Tidak ada respons tak terduga pada uji rate limit',
            rateLimit.failedDetails.length === 0,
            rateLimit.failedDetails.join('; '),
        );
    } finally {
        if (server) {
            await server.stop();
        }
    }

    const passed = checkCount - failures.length;
    console.log(`\nLoad test selesai: ${passed} lulus, ${failures.length} gagal, ${checkCount} total.`);

    if (failures.length > 0) {
        process.exitCode = 1;
    }
}

main().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
