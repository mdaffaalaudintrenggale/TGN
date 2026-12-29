import { execSync } from 'node:child_process';
import { existsSync } from 'node:fs';
import path from 'node:path';
import { pathToFileURL } from 'node:url';
import { findPhpBinary, startTestServer } from '../Support/test-server.mjs';

const EVENT_SLUG = 'e2e-gelombang-run';
const EVENT_TITLE = 'E2E Gelombang Run 10K';
const ADMIN_EMAIL = 'admin@e2e.test';
const ADMIN_PASSWORD = 'rahasia-admin-123';

async function loadPuppeteer() {
    try {
        return (await import('puppeteer-core')).default;
    } catch {
        const globalRoot = process.env.NPM_GLOBAL_ROOT
            || execSync('npm root -g', { encoding: 'utf8' }).trim();
        const entry = path.join(globalRoot, 'puppeteer-core', 'lib', 'puppeteer', 'puppeteer-core.js');

        if (!existsSync(entry)) {
            throw new Error('puppeteer-core tidak ditemukan. Jalankan "npm install" atau set NPM_GLOBAL_ROOT.');
        }

        return (await import(pathToFileURL(entry).href)).default;
    }
}

function detectBrowsers() {
    const definitions = [
        {
            name: 'Chrome',
            paths: [
                process.env.CHROME_PATH,
                'C:/Program Files/Google/Chrome/Application/chrome.exe',
                'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
                '/usr/bin/google-chrome',
                '/usr/bin/chromium',
                '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
            ],
        },
        {
            name: 'Edge',
            paths: [
                process.env.EDGE_PATH,
                'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
                'C:/Program Files/Microsoft/Edge/Application/msedge.exe',
                '/usr/bin/microsoft-edge',
                '/usr/bin/microsoft-edge-stable',
                '/Applications/Microsoft Edge.app/Contents/MacOS/Microsoft Edge',
            ],
        },
    ];

    return definitions
        .map((browser) => ({
            name: browser.name,
            executablePath: browser.paths.filter(Boolean).find((candidate) => existsSync(candidate)),
        }))
        .filter((browser) => browser.executablePath);
}

const results = [];

async function check(suite, name, fn) {
    try {
        await fn();
        results.push({ suite, name, passed: true });
        console.log(`  PASS  ${name}`);
    } catch (error) {
        results.push({ suite, name, passed: false, error: error.message });
        console.log(`  FAIL  ${name}\n        ${String(error.message).split('\n').join('\n        ')}`);
    }
}

function assert(condition, message) {
    if (!condition) {
        throw new Error(message);
    }
}

function trackPageErrors(page, errors) {
    page.on('pageerror', (error) => {
        errors.push(`JavaScript error: ${error.message}`);
    });

    page.on('console', (message) => {
        if (message.type() === 'error' && !message.text().startsWith('Failed to load resource:')) {
            errors.push(`Console error: ${message.text()}`);
        }
    });

    page.on('response', (response) => {
        if (response.status() >= 400) {
            errors.push(`HTTP ${response.status()} untuk ${response.url()}`);
        }
    });
}

async function waitForFonts(page) {
    await page.evaluate(async () => {
        if (document.fonts && document.fonts.ready) {
            await document.fonts.ready;
        }
    });
}

async function goto(page, baseUrl, pathname) {
    const response = await page.goto(`${baseUrl}${pathname}`, {
        waitUntil: 'load',
        timeout: 30000,
    });

    await waitForFonts(page);

    return response;
}

async function submitAndWait(page, selector) {
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'load', timeout: 30000 }),
        page.click(selector),
    ]);

    await waitForFonts(page);
}

async function setValue(page, selector, value) {
    await page.$eval(selector, (element, nextValue) => {
        element.value = nextValue;
        element.dispatchEvent(new Event('input', { bubbles: true }));
        element.dispatchEvent(new Event('change', { bubbles: true }));
    }, value);
}

async function fillRegistrationForm(page, { email, fullName = 'Peserta E2E' }) {
    await page.type('#full_name', fullName);
    await page.type('#email', email);
    await page.type('#phone', '081298765432');
    await page.select('#gender', 'Perempuan');
    await setValue(page, '#birth_date', '1995-05-12');
    await page.select('#category', '5K');
    await page.select('#jersey_size', 'L');
    await page.type('#emergency_name', 'Kontak Darurat E2E');
    await page.type('#emergency_phone', '081311112222');
    await page.type('#notes', 'Tidak ada catatan kesehatan.');
    await page.$eval('input[name="terms"]', (element) => {
        element.checked = true;
        element.dispatchEvent(new Event('change', { bubbles: true }));
    });
}

async function fillMemberRegistrationForm(page, { email, name = 'Peserta E2E' }) {
    await page.type('#name', name);
    await page.type('#email', email);
    await page.type('#phone', '081234567890');
    await page.type('#city', 'Bandung');
    await page.type('#password', 'rahasia-panel-123');
    await page.type('#password_confirmation', 'rahasia-panel-123');
}

async function horizontalOverflow(page) {
    return page.evaluate(() => {
        const documentElement = document.documentElement;
        const overflowing = [];

        if (documentElement.scrollWidth > window.innerWidth + 1 || document.body.scrollWidth > window.innerWidth + 1) {
            for (const element of document.querySelectorAll('body *')) {
                const style = window.getComputedStyle(element);

                if (style.display === 'none' || style.visibility === 'hidden' || style.position === 'fixed') {
                    continue;
                }

                const rect = element.getBoundingClientRect();

                if (rect.width > 0 && rect.height > 0 && rect.right > window.innerWidth + 1) {
                    overflowing.push(`${element.tagName.toLowerCase()}.${String(element.className).split(' ').slice(0, 2).join('.')} (right=${Math.round(rect.right)})`);
                }

                if (overflowing.length >= 5) {
                    break;
                }
            }
        }

        return {
            scrollWidth: documentElement.scrollWidth,
            bodyScrollWidth: document.body.scrollWidth,
            innerWidth: window.innerWidth,
            overflowing,
        };
    });
}

async function runE2eSuite(browser, baseUrl) {
    const page = await browser.newPage();
    const errors = [];
    trackPageErrors(page, errors);
    await page.setViewport({ width: 1440, height: 900 });

    const timestamp = Date.now();
    const email = `e2e.${timestamp}@example.com`;
    const memberEmail = `member.${timestamp}@example.com`;

    await check('E2E', 'beranda memuat brand dan tautan navigasi utama', async () => {
        await goto(page, baseUrl, '/');
        const title = await page.title();
        const brand = await page.$eval('.rv-nav__name', (element) => element.textContent.trim());
        assert(title.includes('Gelombang Run'), `Title tidak memuat brand: ${title}`);
        assert(brand === 'Gelombang Run', `Brand navbar berbeda: ${brand}`);
    });

    await check('E2E', 'navigasi beranda -> event -> detail -> formulir pendaftaran', async () => {
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'load' }),
            page.click('.rv-nav__links a[href$="/event"]'),
        ]);
        await waitForFonts(page);
        assert(page.url().endsWith('/event'), `Tidak berada di halaman event: ${page.url()}`);
        assert((await page.content()).includes(EVENT_TITLE), 'Event fixture tidak tampil di daftar event');

        await Promise.all([
            page.waitForNavigation({ waitUntil: 'load' }),
            page.click(`.event-card h3 a[href$="/event/${EVENT_SLUG}"]`),
        ]);
        await waitForFonts(page);
        assert(page.url().endsWith(`/event/${EVENT_SLUG}`), `URL detail event salah: ${page.url()}`);
        assert((await page.content()).includes(EVENT_TITLE), 'Judul event tidak tampil di halaman detail');

        await Promise.all([
            page.waitForNavigation({ waitUntil: 'load' }),
            page.click(`.event-hero__actions a[href$="/event/${EVENT_SLUG}/daftar"]`),
        ]);
        await waitForFonts(page);
        assert(page.url().endsWith(`/event/${EVENT_SLUG}/daftar`), `URL formulir salah: ${page.url()}`);
        assert((await page.content()).includes('Formulir pendaftaran'), 'Formulir pendaftaran tidak dirender');
    });

    await check('E2E', 'formulir pendaftaran menolak submit kosong dan menampilkan error validasi', async () => {
        await submitAndWait(page, 'form.form button[type="submit"]');
        assert(page.url().endsWith(`/event/${EVENT_SLUG}/daftar`), 'Submit invalid berpindah halaman');
        const alertText = await page.$eval('.form-alert', (element) => element.textContent);
        const nameError = await page.$eval('#full_name_error', (element) => element.textContent);

        assert(alertText.includes('bagian yang perlu dicek'), `Alert validasi tidak tampil: ${alertText}`);
        assert(alertText.includes('Periksa pesan di bawah tiap isian'), `Petunjuk validasi tidak tampil: ${alertText}`);
        assert(nameError.includes('Nama lengkap wajib diisi.'), `Error nama tidak tepat: ${nameError}`);
    });

    let ticketCode = '';

    await check('E2E', 'pendaftaran valid membuat tiket GR- dan tidak membocorkan kontak', async () => {
        await fillRegistrationForm(page, { email });
        await submitAndWait(page, 'form.form button[type="submit"]');

        assert(/\/tiket\/GR-[A-Z0-9]{6}$/.test(page.url()), `URL tiket tidak sesuai: ${page.url()}`);

        ticketCode = await page.$eval('[data-ticket-code]', (element) => element.textContent.trim());
        assert(/^GR-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{6}$/.test(ticketCode), `Format kode salah: ${ticketCode}`);

        const body = await page.evaluate(() => document.body.innerText);
        assert(body.includes('Peserta E2E'), 'Nama peserta tidak tampil di tiket');
        assert(body.includes(EVENT_TITLE), 'Nama event tidak tampil di tiket');
        assert(!body.includes(email), 'Email peserta bocor di halaman tiket');
        assert(!body.includes('081298765432'), 'Nomor WhatsApp peserta bocor di halaman tiket');
    });

    await check('E2E', 'tombol salin kode tiket memberi umpan balik', async () => {
        const before = await page.$eval('[data-copy-code] span', (element) => element.textContent.trim());
        await page.click('[data-copy-code]');
        await page.waitForFunction(
            (previous) => document.querySelector('[data-copy-code] span').textContent.trim() !== previous,
            { timeout: 5000 },
            before,
        );
        const after = await page.$eval('[data-copy-code] span', (element) => element.textContent.trim());
        assert(after.includes('Kode tersalin') || after.includes('Salin manual'), `Label salin tidak berubah: ${after}`);
    });

    await check('E2E', 'pendaftaran anggota baru, tolak konfirmasi sandi salah, lalu masuk ulang', async () => {
        await goto(page, baseUrl, '/panel/daftar');
        await fillMemberRegistrationForm(page, { email: memberEmail });
        await setValue(page, '#password_confirmation', 'beda-panel-123');
        await submitAndWait(page, 'form.form button[type="submit"]');

        const errorText = await page.$eval('#password_error', (element) => element.textContent);
        assert(errorText.includes('Konfirmasi kata sandi belum sama.'), `Pesan konfirmasi salah: ${errorText}`);

        await setValue(page, '#password', 'rahasia-panel-123');
        await setValue(page, '#password_confirmation', 'rahasia-panel-123');
        await submitAndWait(page, 'form.form button[type="submit"]');
        assert(page.url().endsWith('/panel'), `Registrasi anggota gagal: ${page.url()}`);
        assert((await page.evaluate(() => document.body.innerText)).includes('Halo, Peserta E2E'), 'Salam dashboard anggota tidak tampil');

        await submitAndWait(page, 'form[action$="/panel/keluar"] button');
        assert(page.url() === `${baseUrl}/`, `Logout anggota tidak kembali ke beranda: ${page.url()}`);

        await goto(page, baseUrl, '/panel/masuk');
        await page.type('#email', memberEmail);
        await page.type('#password', 'rahasia-panel-123');
        await submitAndWait(page, 'form.form button[type="submit"]');
        assert(page.url().endsWith('/panel'), `Login anggota gagal: ${page.url()}`);
        assert((await page.evaluate(() => document.body.innerText)).includes('Halo, Peserta E2E'), 'Dashboard anggota tidak tampil setelah login');
    });

    await check('E2E', 'login admin menolak sandi salah lalu menampilkan pendaftar baru', async () => {
        await goto(page, baseUrl, '/masuk');
        await page.type('#email', ADMIN_EMAIL);
        await page.type('#password', 'sandi-salah');
        await submitAndWait(page, 'form.form button[type="submit"]');

        const errorText = await page.$eval('.form-alert', (element) => element.textContent);
        assert(errorText.includes('Email atau kata sandi salah'), `Pesan login salah: ${errorText}`);

        await setValue(page, '#password', ADMIN_PASSWORD);
        await submitAndWait(page, 'form.form button[type="submit"]');
        assert(page.url().endsWith('/admin'), `Login admin gagal: ${page.url()}`);
        assert((await page.evaluate(() => document.body.innerText)).includes('Ringkasan hari ini'), 'Dashboard admin tidak tampil');

        await goto(page, baseUrl, `/admin/pendaftar?q=${encodeURIComponent(email)}`);
        const adminBody = await page.evaluate(() => document.body.innerText);
        assert(adminBody.includes('Peserta E2E'), 'Pendaftar baru tidak tampil di admin');
        assert(adminBody.includes(ticketCode), `Kode tiket ${ticketCode} tidak tampil di admin`);
    });

    await check('E2E', 'halaman 404 kustom tampil untuk rute tidak dikenal', async () => {
        const notFoundPage = await browser.newPage();

        try {
            const response = await goto(notFoundPage, baseUrl, '/rute-e2e-tidak-ada');
            assert(response.status() === 404, `Status 404 diharapkan, didapat ${response.status()}`);
            const body = await notFoundPage.evaluate(() => document.body.innerText);
            assert(body.includes('Rute ini tidak ada di peta kami.'), 'Halaman 404 kustom tidak tampil');
        } finally {
            await notFoundPage.close();
        }
    });

    await check('E2E', 'tidak ada error JavaScript atau HTTP 5xx selama alur', async () => {
        assert(errors.length === 0, errors.join('\n'));
    });

    await page.close();
}

async function runResponsiveSuite(browser, baseUrl) {
    const page = await browser.newPage();
    const errors = [];
    trackPageErrors(page, errors);

    const viewports = [
        { name: 'mobile-360', width: 360, height: 800 },
        { name: 'tablet-768', width: 768, height: 1024 },
        { name: 'desktop-1440', width: 1440, height: 900 },
        { name: 'wide-1920', width: 1920, height: 1080 },
    ];

    const publicPages = [
        '/',
        '/event',
        `/event/${EVENT_SLUG}`,
        `/event/${EVENT_SLUG}/daftar`,
        '/galeri',
        '/tentang',
    ];

    const authPages = ['/masuk', '/panel/masuk', '/panel/daftar'];

    for (const viewport of viewports) {
        for (const pathname of [...publicPages, ...authPages]) {
            await check('Responsive', `${viewport.name} ${pathname} tanpa overflow horizontal`, async () => {
                await page.setViewport({
                    width: viewport.width,
                    height: viewport.height,
                    isMobile: viewport.width <= 600,
                    hasTouch: viewport.width <= 600,
                });
                await goto(page, baseUrl, pathname);

                const metrics = await horizontalOverflow(page);
                assert(
                    metrics.scrollWidth <= metrics.innerWidth + 1 && metrics.bodyScrollWidth <= metrics.innerWidth + 1,
                    `Overflow horizontal: scrollWidth=${metrics.scrollWidth}, body=${metrics.bodyScrollWidth}, viewport=${metrics.innerWidth}; elemen: ${metrics.overflowing.join(', ')}`,
                );
            });
        }
    }

    for (const viewport of viewports) {
        await check('Responsive', `${viewport.name} navigasi publik sesuai ukuran layar`, async () => {
            await page.setViewport({
                width: viewport.width,
                height: viewport.height,
                isMobile: viewport.width <= 600,
                hasTouch: viewport.width <= 600,
            });
            await goto(page, baseUrl, '/');

            const state = await page.evaluate(() => {
                const links = document.querySelector('.rv-nav__links');
                const button = document.querySelector('.rv-nav__menu-btn');

                return {
                    linksDisplay: links ? window.getComputedStyle(links).display : null,
                    buttonDisplay: button ? window.getComputedStyle(button).display : null,
                };
            });

            if (viewport.width <= 920) {
                assert(state.linksDisplay === 'none', `Menu desktop seharusnya tersembunyi: ${state.linksDisplay}`);
                assert(state.buttonDisplay && state.buttonDisplay !== 'none', 'Tombol menu seluler tidak tampil');

                await page.click('[data-mobile-nav-open]');
                await page.waitForFunction(() => document.querySelector('#site-menu')?.open === true);
                await page.click('[data-mobile-nav-close]');
                await page.waitForFunction(() => document.querySelector('#site-menu')?.open === false);
            } else {
                assert(state.linksDisplay && state.linksDisplay !== 'none', 'Menu desktop tidak tampil');
                assert(state.buttonDisplay === 'none', 'Tombol menu seluler seharusnya tersembunyi di desktop');
            }
        });
    }

    await check('Responsive', 'mobile-360 field formulir pendaftaran berada di dalam viewport', async () => {
        await page.setViewport({ width: 360, height: 800, isMobile: true, hasTouch: true });
        await goto(page, baseUrl, `/event/${EVENT_SLUG}/daftar`);

        const measurements = await page.evaluate(() => {
            const fields = Array.from(document.querySelectorAll('form.form input:not([type="hidden"]), form.form select, form.form textarea, form.form button[type="submit"]'));

            return fields.map((field) => {
                const rect = field.getBoundingClientRect();

                return {
                    id: field.id || field.name || field.type,
                    left: Math.round(rect.left),
                    right: Math.round(rect.right),
                    width: Math.round(rect.width),
                };
            });
        });

        for (const field of measurements) {
            assert(field.width > 0, `Field ${field.id} tidak terlihat`);
            assert(field.left >= -1 && field.right <= 361, `Field ${field.id} melewati viewport: left=${field.left}, right=${field.right}`);
        }
    });

    await check('Responsive', 'tidak ada error JavaScript selama pemeriksaan responsif', async () => {
        assert(errors.length === 0, errors.join('\n'));
    });

    await page.close();
}

async function runCrossBrowserSuite(browserInfo, browser, baseUrl, runRegistrationFlow) {
    const { name } = browserInfo;
    const page = await browser.newPage();
    const errors = [];
    trackPageErrors(page, errors);
    await page.setViewport({ width: 1366, height: 768 });

    await check('Cross-browser', `${name}: beranda, CSS, dan JavaScript tema berjalan`, async () => {
        await goto(page, baseUrl, '/');
        const state = await page.evaluate(() => {
            const root = document.documentElement;
            const toggle = Array.from(document.querySelectorAll('[data-theme-toggle]')).find((element) => element.offsetParent !== null);

            return {
                title: document.title,
                cssVariable: window.getComputedStyle(root).getPropertyValue('--color-paper').trim(),
                stylesheetCount: document.styleSheets.length,
                theme: root.dataset.theme,
                hasToggle: Boolean(toggle),
            };
        });

        assert(state.title.includes('Gelombang Run'), `Title salah: ${state.title}`);
        assert(state.cssVariable.length > 0, 'CSS variable --color-paper tidak dimuat');
        assert(state.stylesheetCount >= 2, `Stylesheet tidak termuat lengkap: ${state.stylesheetCount}`);
        assert(state.hasToggle, 'Tombol tema tidak ditemukan');

        const initialTheme = state.theme;
        await page.evaluate(() => {
            const toggle = Array.from(document.querySelectorAll('[data-theme-toggle]')).find((element) => element.offsetParent !== null);
            toggle?.click();
        });
        await page.waitForFunction((previous) => document.documentElement.dataset.theme !== previous, {}, initialTheme);
        const nextTheme = await page.$eval('html', (element) => element.dataset.theme);
        const stored = await page.evaluate(() => window.localStorage.getItem('gelombang-theme'));
        assert(nextTheme === stored, `Tema tidak tersimpan di localStorage: ${nextTheme} vs ${stored}`);

        await page.reload({ waitUntil: 'load' });
        await waitForFonts(page);
        const reloadedTheme = await page.$eval('html', (element) => element.dataset.theme);
        assert(reloadedTheme === nextTheme, `Tema tidak bertahan setelah reload: ${reloadedTheme}`);
    });

    await check('Cross-browser', `${name}: menu seluler dapat dibuka dan ditutup`, async () => {
        await page.setViewport({ width: 390, height: 844, isMobile: true, hasTouch: true });
        await goto(page, baseUrl, '/');
        await page.click('[data-mobile-nav-open]');
        await page.waitForFunction(() => document.querySelector('#site-menu')?.open === true);
        const linkCount = await page.$$eval('#site-menu .rv-menu__link', (elements) => elements.length);
        assert(linkCount >= 4, `Tautan menu seluler kurang: ${linkCount}`);
        await page.click('[data-mobile-nav-close]');
        await page.waitForFunction(() => document.querySelector('#site-menu')?.open === false);
    });

    for (const pathname of ['/', '/event', `/event/${EVENT_SLUG}/daftar`]) {
        for (const width of [360, 1440]) {
            await check('Cross-browser', `${name}: ${pathname} rapi pada lebar ${width}px`, async () => {
                await page.setViewport({ width, height: 900, isMobile: width < 600, hasTouch: width < 600 });
                await goto(page, baseUrl, pathname);
                const metrics = await horizontalOverflow(page);
                assert(
                    metrics.scrollWidth <= metrics.innerWidth + 1 && metrics.bodyScrollWidth <= metrics.innerWidth + 1,
                    `Overflow horizontal: scrollWidth=${metrics.scrollWidth}, viewport=${metrics.innerWidth}; elemen: ${metrics.overflowing.join(', ')}`,
                );
            });
        }
    }

    if (runRegistrationFlow) {
        await check('Cross-browser', `${name}: alur pendaftaran event berhasil sampai tiket`, async () => {
            const email = `crossbrowser.${name.toLowerCase()}.${Date.now()}@example.com`;
            await page.setViewport({ width: 1366, height: 768 });
            await goto(page, baseUrl, `/event/${EVENT_SLUG}/daftar`);
            await fillRegistrationForm(page, { email });
            await submitAndWait(page, 'form.form button[type="submit"]');
            assert(/\/tiket\/GR-[A-Z0-9]{6}$/.test(page.url()), `Tidak redirect ke tiket: ${page.url()}`);

            const code = await page.$eval('[data-ticket-code]', (element) => element.textContent.trim());
            assert(/^GR-[A-Z0-9]{6}$/.test(code), `Kode tiket tidak valid: ${code}`);

            const body = await page.evaluate(() => document.body.innerText);
            assert(body.includes(EVENT_TITLE) && !body.includes(email), 'Isi tiket tidak sesuai atau membocorkan email');
        });
    }

    await check('Cross-browser', `${name}: tidak ada error JavaScript atau HTTP 5xx`, async () => {
        assert(errors.length === 0, errors.join('\n'));
    });

    await page.close();
}

async function main() {
    const puppeteer = await loadPuppeteer();
    const browsers = detectBrowsers();

    if (browsers.length === 0) {
        throw new Error('Tidak ada browser Chrome/Edge yang ditemukan untuk pengujian browser.');
    }

    const server = await startTestServer({ port: Number(process.env.E2E_PORT || 8011) });
    console.log(`Browser test server: ${server.baseUrl} (PHP: ${findPhpBinary()})`);

    try {
        for (const browserInfo of browsers) {
            console.log(`\n== ${browserInfo.name} ==`);
            const browser = await puppeteer.launch({
                executablePath: browserInfo.executablePath,
                headless: true,
                args: ['--no-sandbox', '--disable-dev-shm-usage', '--disable-gpu'],
            });

            try {
                if (browserInfo.name === browsers[0].name) {
                    await runE2eSuite(browser, server.baseUrl);
                    console.log(`\n-- ${browserInfo.name}: Responsive --`);
                    await runResponsiveSuite(browser, server.baseUrl);
                }

                console.log(`\n-- ${browserInfo.name}: Cross-browser --`);
                await runCrossBrowserSuite(browserInfo, browser, server.baseUrl, true);
            } finally {
                await browser.close();
            }
        }
    } finally {
        if (results.some((result) => !result.passed)) {
            console.log('\nServer log terakhir:\n' + server.getLogs().split('\n').slice(-15).join('\n'));
        }
        await server.stop();
    }

    const passed = results.filter((result) => result.passed).length;
    const failed = results.length - passed;

    console.log(`\nBrowser test selesai: ${passed} lulus, ${failed} gagal, ${results.length} total.`);

    if (failed > 0) {
        process.exitCode = 1;
    }
}

main().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
