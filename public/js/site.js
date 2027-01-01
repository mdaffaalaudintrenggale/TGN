(() => {
    'use strict';

    const $ = (selector, scope = document) => scope.querySelector(selector);
    const $$ = (selector, scope = document) => Array.from(scope.querySelectorAll(selector));
    const root = document.documentElement;
    const motionQuery = typeof window.matchMedia === 'function'
        ? window.matchMedia('(prefers-reduced-motion: reduce)')
        : null;
    const prefersReducedMotion = () => Boolean(motionQuery && motionQuery.matches);

    /* Page loading skeleton and navigation transition. */
    const pageSkeleton = $('[data-page-skeleton]');

    const clearSkeletonTimers = () => {
        if (window.__skeletonTimer) {
            window.clearTimeout(window.__skeletonTimer);
            window.__skeletonTimer = null;
        }

        if (window.__skeletonFallback) {
            window.clearTimeout(window.__skeletonFallback);
            window.__skeletonFallback = null;
        }
    };

    const finishPageLoading = () => {
        clearSkeletonTimers();
        root.classList.remove('is-page-loading', 'is-page-leaving');
    };

    document.addEventListener('click', (event) => {
        if (!pageSkeleton || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;

        if (!link || link.hasAttribute('download') || link.dataset.noSkeleton !== undefined) {
            return;
        }

        const target = link.getAttribute('target');

        if (target && target !== '_self') {
            return;
        }

        const rawHref = link.getAttribute('href') || '';

        if (rawHref === '' || rawHref.startsWith('#') || /^(mailto|tel|javascript|blob):/i.test(rawHref)) {
            return;
        }

        let url;

        try {
            url = new URL(link.href, window.location.href);
        } catch (error) {
            return;
        }

        if (url.origin !== window.location.origin || /\.gpx$/i.test(url.pathname) || /\/gpx$/i.test(url.pathname)) {
            return;
        }

        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash !== '') {
            return;
        }

        if (prefersReducedMotion()) {
            return;
        }

        root.classList.add('is-page-loading', 'is-page-leaving');
        window.clearTimeout(window.__skeletonFallback);
        window.__skeletonFallback = window.setTimeout(finishPageLoading, 4500);
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            finishPageLoading();
        }
    });

    /* Fade-up and push reveal animations for public content. */
    const revealFadeUpSelectors = [
        '.rv-hero__copy',
        '.rv-heading',
        '.rv-page-head__copy',
        '.page-head__copy',
        '.rv-about__copy',
        '.rv-route__copy',
        '.rv-faq__intro',
        '.rv-about-title',
        '.rv-about-lead__body',
        '.rv-contact__copy',
        '.rv-contact__list',
        '.rv-stats',
        '.event-hero__copy',
        '.event-detail__main',
        '.other-card',
        '.filter-bar',
        '.result-line',
        '.error-page__copy',
        '.member-head',
        '.member-list-head',
        '.section-head',
        '.auth-brand',
        '.auth-back',
    ];

    const revealPushSelectors = [
        '.rv-hero__visual',
        '.rv-step',
        '.rv-about__media',
        '.rv-route__card',
        '.rv-bento__item',
        '.rv-faq__item',
        '.rv-closing__panel',
        '.rv-page-head__stat',
        '.page-head__art',
        '.rv-week-card',
        '.event-card',
        '.event-hero__poster',
        '.event-detail__aside > *',
        '.gallery-item',
        '.rv-about-wide',
        '.rv-value',
        '.rv-account',
        '.error-page__code',
        '.member-aside',
        '.member-card',
        '.member-ticket',
        '.member-empty',
        '.reg-aside',
        '.form-card',
        '.ticket',
        '.auth-card',
    ];

    const setupReveal = () => {
        if (!document.body || document.body.classList.contains('admin-body') || prefersReducedMotion()) {
            return;
        }

        const targets = new Map();

        $$('[data-reveal]').forEach((element) => {
            targets.set(element, element.dataset.reveal === 'push' ? 'push' : 'fade-up');
        });

        revealFadeUpSelectors.forEach((selector) => {
            $$(selector).forEach((element) => {
                if (!targets.has(element)) {
                    targets.set(element, 'fade-up');
                }
            });
        });

        revealPushSelectors.forEach((selector) => {
            $$(selector).forEach((element) => {
                if (!targets.has(element)) {
                    targets.set(element, 'push');
                }
            });
        });

        if (targets.size === 0) {
            return;
        }

        const nodes = Array.from(targets.keys());

        nodes.forEach((element) => {
            const variant = targets.get(element);

            if (!element.hasAttribute('data-reveal')) {
                element.setAttribute('data-reveal', variant);
            }

            const parent = element.parentElement;

            if (!parent) {
                return;
            }

            const siblings = Array.from(parent.children).filter((child) => targets.has(child));
            const index = siblings.indexOf(element);

            if (index > 0) {
                element.style.setProperty('--reveal-delay', Math.min(index, 6) * 70 + 'ms');
            }
        });

        root.classList.add('reveal-ready');

        if (typeof IntersectionObserver !== 'function') {
            nodes.forEach((element) => element.classList.add('is-revealed'));

            return;
        }

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            });
        }, {
            rootMargin: '0px 0px -6% 0px',
            threshold: 0.06,
        });

        nodes.forEach((element) => observer.observe(element));
    };

    const bootPage = () => {
        window.requestAnimationFrame(() => {
            window.requestAnimationFrame(() => {
                finishPageLoading();
                setupReveal();
            });
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootPage, { once: true });
    } else {
        bootPage();
    }

    /* Shimmer placeholder while public images are still loading. */
    $$('img').forEach((image) => {
        if (image.closest('[data-page-skeleton]') || image.hasAttribute('data-lightbox-image') || image.complete) {
            return;
        }

        image.classList.add('is-loading');

        const clearLoadingState = () => {
            image.classList.remove('is-loading');
        };

        image.addEventListener('load', clearLoadingState, { once: true });
        image.addEventListener('error', clearLoadingState, { once: true });
    });

    /* Dismissible page notifications with a soft auto-hide timer. */
    $$('[data-flash]').forEach((flash) => {
        let timer = null;
        let startedAt = 0;
        let paused = false;
        let remaining = Number.parseInt(flash.dataset.flashAutohide || '6000', 10);

        if (!Number.isFinite(remaining) || remaining <= 0) {
            remaining = 6000;
        }

        const remove = () => {
            if (flash.classList.contains('is-leaving')) {
                return;
            }

            flash.classList.add('is-leaving');
            const done = () => {
                if (!flash.isConnected) {
                    return;
                }

                const wrapper = flash.closest('.flash-wrap');
                flash.remove();

                if (wrapper && !wrapper.querySelector('[data-flash]')) {
                    wrapper.remove();
                }
            };

            flash.addEventListener('transitionend', (event) => {
                if (event.target === flash) {
                    done();
                }
            });
            window.setTimeout(done, 320);
        };

        const start = () => {
            if (paused || remaining <= 0 || flash.classList.contains('is-leaving')) {
                return;
            }

            startedAt = Date.now();
            timer = window.setTimeout(remove, remaining);
        };

        const pause = () => {
            if (paused) {
                return;
            }

            paused = true;
            window.clearTimeout(timer);
            remaining = Math.max(0, remaining - (Date.now() - startedAt));
        };

        const resume = () => {
            if (!paused) {
                return;
            }

            paused = false;
            start();
        };

        $('[data-flash-dismiss]', flash)?.addEventListener('click', remove);
        flash.addEventListener('pointerenter', pause);
        flash.addEventListener('pointerleave', resume);
        flash.addEventListener('focusin', pause);
        flash.addEventListener('focusout', resume);
        flash.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                remove();
            }
        });
        start();
    });

    /* Dark/light mode toggle, remembered per browser (separate key for admin). */
    const themeMeta = $('meta[name="theme-color"]');
    const adminBody = Boolean(document.body && document.body.classList.contains('admin-body'));
    const themeStorageKey = adminBody ? 'gelombang-admin-theme' : 'gelombang-theme';
    const currentTheme = () => (root.dataset.theme === 'light' ? 'light' : 'dark');
    const themeCopy = {
        toLight: root.dataset.themeToLight || 'Ganti ke mode cerah',
        toDark: root.dataset.themeToDark || 'Ganti ke mode gelap',
        modeLight: root.dataset.themeModeLight || 'Mode cerah',
        modeDark: root.dataset.themeModeDark || 'Mode gelap'
    };

    const applyTheme = (mode, persist = true) => {
        const next = mode === 'light' ? 'light' : 'dark';

        root.dataset.theme = next;

        if (persist) {
            try {
                window.localStorage.setItem(themeStorageKey, next);
            } catch (error) {}
        }

        if (themeMeta) {
            const paper = window.getComputedStyle(root).getPropertyValue('--color-paper').trim();

            if (paper) {
                themeMeta.setAttribute('content', paper);
            }
        }

        $$('[data-theme-toggle]').forEach((button) => {
            button.setAttribute('aria-pressed', next === 'light' ? 'true' : 'false');
            button.setAttribute('aria-label', next === 'light' ? themeCopy.toDark : themeCopy.toLight);

            const label = $('[data-theme-label]', button);

            if (label) {
                label.textContent = next === 'light' ? themeCopy.modeDark : themeCopy.modeLight;
            }
        });
    };

    let savedTheme = null;

    try {
        savedTheme = window.localStorage.getItem(themeStorageKey);
    } catch (error) {
        savedTheme = null;
    }

    if (savedTheme === 'light' || savedTheme === 'dark') {
        applyTheme(savedTheme, false);
    } else {
        applyTheme(root.dataset.theme || root.dataset.defaultTheme || 'dark', false);
    }

    $$('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            applyTheme(currentTheme() === 'light' ? 'dark' : 'light');
        });
    });

    /* Full-screen mobile navigation dialog. */
    const mobileMenu = $('#site-menu');
    const mobileMenuOpen = $('[data-mobile-nav-open]');

    if (mobileMenu && mobileMenuOpen && typeof mobileMenu.showModal === 'function') {
        mobileMenuOpen.addEventListener('click', () => {
            if (!mobileMenu.open) {
                mobileMenu.showModal();
                $('[data-mobile-nav-close]', mobileMenu)?.focus();
            }
        });

        $$('[data-mobile-nav-close], .rv-menu__link, .rv-menu__foot .btn', mobileMenu).forEach((link) => {
            link.addEventListener('click', () => {
                mobileMenu.close();
            });
        });

        mobileMenu.addEventListener('click', (event) => {
            if (event.target === mobileMenu) {
                mobileMenu.close();
            }
        });
    }

    /* Admin sidebar: hover-collapsed rail, pin toggle, and mobile drawer. */
    const sidebar = $('#admin-sidebar');
    const navToggle = $('[data-admin-nav-toggle]');
    const navBackdrop = $('[data-admin-nav-close]');
    const sidebarPin = $('[data-admin-sidebar-pin]');
    const sidebarPinStorageKey = 'gelombang-admin-sidebar-pinned';

    if (sidebarPin) {
        const applySidebarPin = (pinned, persist = true) => {
            root.dataset.adminSidebarPinned = pinned ? 'true' : 'false';
            sidebarPin.setAttribute('aria-pressed', pinned ? 'true' : 'false');
            sidebarPin.setAttribute('aria-label', pinned ? 'Lepas sematan sidebar' : 'Sematkan sidebar');
            sidebarPin.setAttribute('title', pinned ? 'Lepas sematan sidebar' : 'Sematkan sidebar agar selalu terbuka');

            if (persist) {
                try {
                    window.localStorage.setItem(sidebarPinStorageKey, pinned ? 'true' : 'false');
                } catch (error) {}
            }
        };

        applySidebarPin(root.dataset.adminSidebarPinned === 'true', false);

        sidebarPin.addEventListener('click', () => {
            applySidebarPin(root.dataset.adminSidebarPinned !== 'true');
        });
    }

    if (sidebar && navToggle) {
        const setNavOpen = (open) => {
            sidebar.classList.toggle('is-open', open);
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');

            if (navBackdrop) {
                navBackdrop.hidden = !open;
            }
        };

        navToggle.addEventListener('click', () => {
            setNavOpen(!sidebar.classList.contains('is-open'));
        });

        navBackdrop?.addEventListener('click', () => {
            setNavOpen(false);
            navToggle.focus();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
                setNavOpen(false);
                navToggle.focus();
            }
        });

        $$('.admin-nav__link, .admin-sidebar__site-link', sidebar).forEach((link) => {
            link.addEventListener('click', () => {
                if (window.matchMedia('(max-width: 1024px)').matches) {
                    setNavOpen(false);
                }
            });
        });

        window.addEventListener('resize', () => {
            if (window.matchMedia('(min-width: 1025px)').matches) {
                setNavOpen(false);
            }
        });
    }

    /* Confirmation before destructive submits. */
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const message = form.dataset.confirm;

        if (message && !window.confirm(message)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    /* Copy ticket code. */
    $$('[data-copy-code]').forEach((button) => {
        button.addEventListener('click', async () => {
            const code = button.dataset.copyCode || '';
            const label = $('span', button);
            const original = label ? label.textContent : '';
            let copied = false;

            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(code);
                    copied = true;
                }
            } catch (error) {
                copied = false;
            }

            if (!copied) {
                const helper = document.createElement('textarea');
                helper.value = code;
                helper.setAttribute('readonly', '');
                helper.style.position = 'fixed';
                helper.style.opacity = '0';
                document.body.appendChild(helper);
                helper.select();

                try {
                    copied = document.execCommand('copy');
                } catch (error) {
                    copied = false;
                }

                helper.remove();
            }

            if (label) {
                const doneLabel = button.dataset.copyDone || 'Kode tersalin';
                const manualPrefix = button.dataset.copyManual || 'Salin manual: ';

                label.textContent = copied ? doneLabel : manualPrefix + code;

                window.setTimeout(() => {
                    label.textContent = original;
                }, 2200);
            }
        });
    });

    /* Print ticket. */
    $$('[data-print]').forEach((button) => {
        button.addEventListener('click', () => {
            window.print();
        });
    });

    /* Gallery lightbox. */
    const lightbox = $('#lightbox');
    const galleryItems = $$('[data-gallery-item]');

    if (lightbox && galleryItems.length > 0 && typeof lightbox.showModal === 'function') {
        const lightboxImage = $('[data-lightbox-image]', lightbox);
        const lightboxTitle = $('[data-lightbox-title]', lightbox);
        const lightboxCaption = $('[data-lightbox-caption]', lightbox);
        const lightboxAlbum = $('[data-lightbox-album]', lightbox);
        const lightboxCredit = $('[data-lightbox-credit]', lightbox);
        const lightboxCreditPrefix = (lightbox.dataset.photoPrefix || 'Foto:').trim();
        let currentIndex = 0;

        const renderPhoto = (index) => {
            currentIndex = (index + galleryItems.length) % galleryItems.length;
            const item = galleryItems[currentIndex];
            const title = item.dataset.title || '';
            const caption = item.dataset.caption || '';
            const credit = item.dataset.credit || '';
            const creditUrl = item.dataset.creditUrl || '';

            if (lightboxImage) {
                lightboxImage.src = item.dataset.src || item.getAttribute('href') || '';
                lightboxImage.alt = title;
            }

            if (lightboxTitle) {
                lightboxTitle.textContent = title;
            }

            if (lightboxCaption) {
                lightboxCaption.textContent = caption;
                lightboxCaption.hidden = caption === '';
            }

            if (lightboxAlbum) {
                lightboxAlbum.textContent = item.dataset.album ? 'Album ' + item.dataset.album : '';
            }

            if (lightboxCredit) {
                if (credit !== '') {
                    lightboxCredit.textContent = (lightboxCreditPrefix !== '' ? lightboxCreditPrefix + ' ' : '') + credit;
                    lightboxCredit.hidden = false;

                    if (creditUrl !== '') {
                        lightboxCredit.href = creditUrl;
                        lightboxCredit.setAttribute('target', '_blank');
                        lightboxCredit.setAttribute('rel', 'noopener noreferrer');
                    } else {
                        lightboxCredit.removeAttribute('href');
                        lightboxCredit.removeAttribute('target');
                        lightboxCredit.removeAttribute('rel');
                    }
                } else {
                    lightboxCredit.textContent = '';
                    lightboxCredit.hidden = true;
                }
            }
        };

        galleryItems.forEach((item, index) => {
            item.addEventListener('click', (event) => {
                event.preventDefault();
                renderPhoto(index);

                if (!lightbox.open) {
                    lightbox.showModal();
                }
            });
        });

        $('[data-lightbox-close]', lightbox)?.addEventListener('click', () => {
            lightbox.close();
        });

        $('[data-lightbox-prev]', lightbox)?.addEventListener('click', () => {
            renderPhoto(currentIndex - 1);
        });

        $('[data-lightbox-next]', lightbox)?.addEventListener('click', () => {
            renderPhoto(currentIndex + 1);
        });

        lightbox.addEventListener('click', (event) => {
            if (event.target === lightbox) {
                lightbox.close();
            }
        });

        lightbox.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                renderPhoto(currentIndex - 1);
            }

            if (event.key === 'ArrowRight') {
                event.preventDefault();
                renderPhoto(currentIndex + 1);
            }
        });

        lightbox.addEventListener('close', () => {
            if (lightboxImage) {
                lightboxImage.removeAttribute('src');
            }
        });
    }

    /* Admin image crop dialog before upload. */
    const cropInputs = $$('input[type="file"][data-crop]');

    if (cropInputs.length > 0 && typeof DataTransfer === 'function' && typeof HTMLDialogElement === 'function') {
        let cropDialog = null;
        let cropElements = null;
        let cropState = null;
        let cropDrag = null;

        const cropClamp = (value, min, max) => Math.min(max, Math.max(min, value));

        const parseCropAspect = (value) => {
            if (!value || value === 'free') {
                return null;
            }

            const parts = value.split('/').map((part) => Number.parseFloat(part));

            if (parts.length !== 2 || !Number.isFinite(parts[0]) || !Number.isFinite(parts[1]) || parts[0] <= 0 || parts[1] <= 0) {
                return null;
            }

            return parts[0] / parts[1];
        };

        const BACKGROUND_LOW_DISTANCE = 30;
        const BACKGROUND_HIGH_DISTANCE = 78;

        const detectBackgroundColor = (data, width, height) => {
            const buckets = new Map();
            const step = Math.max(1, Math.round(Math.max(width, height) / 80));
            const addSample = (x, y) => {
                const index = (y * width + x) * 4;
                const alpha = data[index + 3];

                if (alpha < 16) {
                    return;
                }

                const red = data[index];
                const green = data[index + 1];
                const blue = data[index + 2];
                const key = ((red >> 4) << 8) | ((green >> 4) << 4) | (blue >> 4);
                const bucket = buckets.get(key) || { count: 0, red: 0, green: 0, blue: 0 };

                bucket.count += 1;
                bucket.red += red;
                bucket.green += green;
                bucket.blue += blue;
                buckets.set(key, bucket);
            };

            for (let x = 0; x < width; x += step) {
                addSample(x, 0);
                addSample(x, height - 1);
            }

            for (let y = 0; y < height; y += step) {
                addSample(0, y);
                addSample(width - 1, y);
            }

            let best = null;

            buckets.forEach((bucket) => {
                if (!best || bucket.count > best.count) {
                    best = bucket;
                }
            });

            if (!best) {
                return null;
            }

            return {
                red: best.red / best.count,
                green: best.green / best.count,
                blue: best.blue / best.count
            };
        };

        const removeCanvasBackground = (canvas, context) => {
            const width = canvas.width;
            const height = canvas.height;

            if (width < 1 || height < 1) {
                return false;
            }

            const imageData = context.getImageData(0, 0, width, height);
            const data = imageData.data;
            const background = detectBackgroundColor(data, width, height);

            if (!background) {
                return true;
            }

            for (let index = 0; index < data.length; index += 4) {
                if (data[index + 3] === 0) {
                    continue;
                }

                const red = data[index] - background.red;
                const green = data[index + 1] - background.green;
                const blue = data[index + 2] - background.blue;
                const distance = Math.sqrt(red * red + green * green + blue * blue);

                if (distance <= BACKGROUND_LOW_DISTANCE) {
                    data[index + 3] = 0;
                } else if (distance < BACKGROUND_HIGH_DISTANCE) {
                    const ratio = (distance - BACKGROUND_LOW_DISTANCE) / (BACKGROUND_HIGH_DISTANCE - BACKGROUND_LOW_DISTANCE);
                    data[index + 3] = Math.round(data[index + 3] * ratio);

                    if (data[index + 3] <= 4) {
                        data[index + 3] = 0;
                    }
                }
            }

            context.putImageData(imageData, 0, 0);

            return true;
        };

        const createTransparentFile = async (file) => {
            const objectUrl = URL.createObjectURL(file);

            try {
                const image = await new Promise((resolve, reject) => {
                    const element = new Image();

                    element.onload = () => resolve(element);
                    element.onerror = () => reject(new Error('Gambar tidak bisa dimuat.'));
                    element.src = objectUrl;
                });
                const naturalWidth = image.naturalWidth || image.width;
                const naturalHeight = image.naturalHeight || image.height;

                if (naturalWidth < 1 || naturalHeight < 1) {
                    throw new Error('Ukuran gambar tidak valid.');
                }

                const maxDimension = 1600;
                const scale = Math.min(1, maxDimension / Math.max(naturalWidth, naturalHeight));
                const width = Math.max(1, Math.round(naturalWidth * scale));
                const height = Math.max(1, Math.round(naturalHeight * scale));
                const canvas = document.createElement('canvas');

                canvas.width = width;
                canvas.height = height;

                const context = canvas.getContext('2d');

                if (!context) {
                    throw new Error('Kanvas tidak tersedia.');
                }

                context.imageSmoothingEnabled = true;
                context.imageSmoothingQuality = 'high';
                context.drawImage(image, 0, 0, width, height);

                if (!removeCanvasBackground(canvas, context)) {
                    throw new Error('Latar belakang tidak terdeteksi.');
                }

                const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));

                if (!blob) {
                    throw new Error('Gambar transparan gagal dibuat.');
                }

                const baseName = (file.name || 'logo').replace(/\.[^.]+$/, '') || 'logo';

                return new File([blob], baseName + '-transparan.png', {
                    type: 'image/png',
                    lastModified: Date.now()
                });
            } finally {
                URL.revokeObjectURL(objectUrl);
            }
        };

        const buildCropDialog = () => {
            if (cropDialog) {
                return cropDialog;
            }

            cropDialog = document.createElement('dialog');
            cropDialog.className = 'crop-dialog';
            cropDialog.setAttribute('aria-labelledby', 'crop-dialog-title');
            cropDialog.innerHTML = `
                <div class="crop-dialog__head">
                    <div>
                        <h2 id="crop-dialog-title">Potong gambar</h2>
                        <p>Geser kotak untuk mengatur bagian yang dipakai. Seret sudut kotak untuk mengubah ukuran, atau pilih rasio tetap.</p>
                    </div>
                    <button type="button" class="crop-dialog__close" data-crop-cancel aria-label="Tutup jendela potong">&times;</button>
                </div>
                <div class="crop-dialog__body">
                    <div class="crop-stage" data-crop-stage>
                        <img data-crop-image alt="Pratinjau gambar yang akan dipotong" draggable="false">
                        <div class="crop-box" data-crop-box tabindex="0" role="group" aria-label="Area potongan gambar">
                            <span class="crop-handle crop-handle--nw" data-crop-handle="nw"></span>
                            <span class="crop-handle crop-handle--ne" data-crop-handle="ne"></span>
                            <span class="crop-handle crop-handle--se" data-crop-handle="se"></span>
                            <span class="crop-handle crop-handle--sw" data-crop-handle="sw"></span>
                        </div>
                    </div>
                    <div class="crop-dialog__tools">
                        <div class="crop-aspects" role="group" aria-label="Rasio potongan">
                            <button type="button" class="crop-aspect is-active" data-crop-aspect="free">Bebas</button>
                            <button type="button" class="crop-aspect" data-crop-aspect="1/1">1:1</button>
                            <button type="button" class="crop-aspect" data-crop-aspect="4/3">4:3</button>
                            <button type="button" class="crop-aspect" data-crop-aspect="16/9">16:9</button>
                            <button type="button" class="crop-aspect" data-crop-aspect="3/4">3:4</button>
                        </div>
                        <p class="crop-dialog__meta" data-crop-meta></p>
                    </div>
                    <label class="crop-option" data-crop-bg-option hidden>
                        <input type="checkbox" data-crop-bg>
                        <span>Hapus latar belakang logo (transparan)</span>
                    </label>
                </div>
                <div class="crop-dialog__foot">
                    <button type="button" class="btn btn--ghost" data-crop-cancel>Batal</button>
                    <button type="button" class="btn btn--outline" data-crop-original>Pakai gambar asli</button>
                    <button type="button" class="btn btn--primary" data-crop-apply>Terapkan potongan</button>
                </div>
            `;
            document.body.appendChild(cropDialog);

            cropElements = {
                stage: $('[data-crop-stage]', cropDialog),
                image: $('[data-crop-image]', cropDialog),
                box: $('[data-crop-box]', cropDialog),
                meta: $('[data-crop-meta]', cropDialog),
                apply: $('[data-crop-apply]', cropDialog),
                bgOption: $('[data-crop-bg-option]', cropDialog),
                bgCheckbox: $('[data-crop-bg]', cropDialog),
                aspectButtons: $$('[data-crop-aspect]', cropDialog)
            };

            $$('[data-crop-cancel]', cropDialog).forEach((button) => {
                button.addEventListener('click', () => cancelCrop());
            });

            $('[data-crop-original]', cropDialog)?.addEventListener('click', () => keepOriginalCrop());
            cropElements.apply.addEventListener('click', () => applyCrop());

            cropElements.aspectButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    if (!cropState) {
                        return;
                    }

                    setCropAspect(parseCropAspect(button.dataset.cropAspect));
                });
            });

            cropDialog.addEventListener('cancel', (event) => {
                event.preventDefault();
                cancelCrop();
            });

            cropDialog.addEventListener('click', (event) => {
                if (event.target === cropDialog) {
                    cancelCrop();
                }
            });

            cropElements.stage.addEventListener('pointerdown', startCropPointer);
            cropElements.stage.addEventListener('pointermove', moveCropPointer);
            cropElements.stage.addEventListener('pointerup', endCropPointer);
            cropElements.stage.addEventListener('pointercancel', endCropPointer);

            return cropDialog;
        };

        const syncCropBox = () => {
            if (!cropState || !cropElements) {
                return;
            }

            const rect = cropState.rect;

            cropElements.box.style.left = (rect.x * 100).toFixed(3) + '%';
            cropElements.box.style.top = (rect.y * 100).toFixed(3) + '%';
            cropElements.box.style.width = (rect.w * 100).toFixed(3) + '%';
            cropElements.box.style.height = (rect.h * 100).toFixed(3) + '%';

            const width = Math.max(1, Math.round(rect.w * cropState.naturalWidth));
            const height = Math.max(1, Math.round(rect.h * cropState.naturalHeight));

            cropElements.meta.textContent = width + ' × ' + height + ' piksel';
        };

        const layoutCropStage = () => {
            if (!cropState || !cropElements) {
                return;
            }

            const maxWidth = Math.max(220, Math.min(720, window.innerWidth - 96));
            const maxHeight = Math.max(180, Math.min(520, window.innerHeight - 340));
            const scale = Math.min(maxWidth / cropState.naturalWidth, maxHeight / cropState.naturalHeight);
            const width = Math.max(1, Math.round(cropState.naturalWidth * scale));
            const height = Math.max(1, Math.round(cropState.naturalHeight * scale));

            cropElements.stage.style.width = width + 'px';
            cropElements.stage.style.height = height + 'px';
            cropElements.image.style.width = width + 'px';
            cropElements.image.style.height = height + 'px';
        };

        const setCropAspect = (ratio) => {
            if (!cropState || !cropElements) {
                return;
            }

            cropState.aspect = ratio;

            cropElements.aspectButtons.forEach((button) => {
                const buttonRatio = parseCropAspect(button.dataset.cropAspect);
                const active = ratio === null
                    ? buttonRatio === null
                    : (buttonRatio !== null && Math.abs(buttonRatio - ratio) < 0.0001);

                button.classList.toggle('is-active', active);
            });

            if (ratio !== null) {
                const ratioFactor = ratio * cropState.naturalHeight / cropState.naturalWidth;
                const max = 0.92;
                let width;
                let height;

                if (ratioFactor <= 1) {
                    height = max;
                    width = height * ratioFactor;
                } else {
                    width = max;
                    height = width / ratioFactor;
                }

                cropState.rect = {
                    x: (1 - width) / 2,
                    y: (1 - height) / 2,
                    w: width,
                    h: height
                };
            }

            syncCropBox();
        };

        const startCropPointer = (event) => {
            if (!cropState || !cropElements) {
                return;
            }

            const target = event.target instanceof Element ? event.target : null;
            const handle = target?.closest('[data-crop-handle]');
            const insideBox = target?.closest('[data-crop-box]');

            if (!handle && !insideBox) {
                return;
            }

            event.preventDefault();

            cropDrag = {
                mode: handle ? 'resize' : 'move',
                handle: handle ? handle.dataset.cropHandle || '' : '',
                startX: event.clientX,
                startY: event.clientY,
                startRect: { ...cropState.rect },
                stageRect: cropElements.stage.getBoundingClientRect()
            };

            if (typeof cropElements.stage.setPointerCapture === 'function') {
                try {
                    cropElements.stage.setPointerCapture(event.pointerId);
                } catch (error) {}
            }
        };

        const moveCropPointer = (event) => {
            if (!cropDrag || !cropState || !cropElements) {
                return;
            }

            event.preventDefault();

            const stageRect = cropDrag.stageRect;
            const dx = (event.clientX - cropDrag.startX) / stageRect.width;
            const dy = (event.clientY - cropDrag.startY) / stageRect.height;
            const minW = Math.min(0.25, 24 / stageRect.width);
            const minH = Math.min(0.25, 24 / stageRect.height);
            const start = cropDrag.startRect;

            if (cropDrag.mode === 'move') {
                cropState.rect = {
                    x: cropClamp(start.x + dx, 0, 1 - start.w),
                    y: cropClamp(start.y + dy, 0, 1 - start.h),
                    w: start.w,
                    h: start.h
                };
                syncCropBox();

                return;
            }

            const isWest = cropDrag.handle.includes('w');
            const isNorth = cropDrag.handle.includes('n');
            const anchorX = isWest ? start.x + start.w : start.x;
            const anchorY = isNorth ? start.y + start.h : start.y;
            const pointerX = cropClamp((event.clientX - stageRect.left) / stageRect.width, 0, 1);
            const pointerY = cropClamp((event.clientY - stageRect.top) / stageRect.height, 0, 1);
            const rawW = Math.abs(pointerX - anchorX);
            const rawH = Math.abs(pointerY - anchorY);

            if (cropState.aspect !== null) {
                const ratioFactor = cropState.aspect * cropState.naturalHeight / cropState.naturalWidth;
                let width = Math.max(rawW, minW);
                let height = width / ratioFactor;

                if (height < Math.max(rawH, minH)) {
                    height = Math.max(rawH, minH);
                    width = height * ratioFactor;
                }

                const availableX = isWest ? anchorX : 1 - anchorX;
                const availableY = isNorth ? anchorY : 1 - anchorY;
                const fit = Math.min(1, availableX / width, availableY / height);

                width *= fit;
                height *= fit;

                if (width <= 0 || height <= 0) {
                    return;
                }

                cropState.rect = {
                    x: isWest ? anchorX - width : anchorX,
                    y: isNorth ? anchorY - height : anchorY,
                    w: width,
                    h: height
                };
            } else {
                const left = isWest ? cropClamp(anchorX - rawW, 0, Math.max(0, anchorX - minW)) : anchorX;
                const right = isWest ? anchorX : cropClamp(anchorX + rawW, Math.min(1, anchorX + minW), 1);
                const top = isNorth ? cropClamp(anchorY - rawH, 0, Math.max(0, anchorY - minH)) : anchorY;
                const bottom = isNorth ? anchorY : cropClamp(anchorY + rawH, Math.min(1, anchorY + minH), 1);

                cropState.rect = {
                    x: left,
                    y: top,
                    w: Math.max(0.001, right - left),
                    h: Math.max(0.001, bottom - top)
                };
            }

            syncCropBox();
        };

        const endCropPointer = (event) => {
            if (!cropDrag) {
                return;
            }

            cropDrag = null;

            if (cropElements && typeof cropElements.stage.releasePointerCapture === 'function') {
                try {
                    cropElements.stage.releasePointerCapture(event.pointerId);
                } catch (error) {}
            }
        };

        const finishCropSession = (restoreInput) => {
            if (!cropState) {
                if (cropDialog?.open) {
                    cropDialog.close();
                }

                return;
            }

            const state = cropState;

            cropState = null;
            cropDrag = null;

            if (cropDialog?.open) {
                cropDialog.close();
            }

            if (state.objectUrl) {
                URL.revokeObjectURL(state.objectUrl);
            }

            if (!restoreInput) {
                return;
            }

            state.input.value = '';

            if (state.snapshot) {
                const target = state.snapshot.target;

                if (target.src && target.src.startsWith('blob:')) {
                    try {
                        URL.revokeObjectURL(target.src);
                    } catch (error) {}
                }

                if (state.snapshot.src) {
                    target.src = state.snapshot.src;
                } else {
                    target.removeAttribute('src');
                }

                target.hidden = state.snapshot.hidden;
            }

            state.input.dataset.cropSkip = 'true';
            state.input.dispatchEvent(new Event('change', { bubbles: true }));
            delete state.input.dataset.cropSkip;
        };

        const cancelCrop = () => finishCropSession(true);
        const keepOriginalCrop = () => finishCropSession(false);

        const applyCrop = () => {
            if (!cropState || !cropElements || cropState.busy) {
                return;
            }

            const state = cropState;
            const sourceWidth = state.naturalWidth;
            const sourceHeight = state.naturalHeight;
            const sourceX = Math.round(state.rect.x * sourceWidth);
            const sourceY = Math.round(state.rect.y * sourceHeight);
            const cropWidth = Math.max(1, Math.min(sourceWidth - sourceX, Math.round(state.rect.w * sourceWidth)));
            const cropHeight = Math.max(1, Math.min(sourceHeight - sourceY, Math.round(state.rect.h * sourceHeight)));

            if (cropWidth < 1 || cropHeight < 1) {
                return;
            }

            const maxDimension = 2400;
            const scale = Math.min(1, maxDimension / Math.max(cropWidth, cropHeight));
            const outputWidth = Math.max(1, Math.round(cropWidth * scale));
            const outputHeight = Math.max(1, Math.round(cropHeight * scale));
            const shouldRemoveBackground = Boolean(
                state.input.hasAttribute('data-crop-remove-bg')
                && cropElements.bgCheckbox
                && cropElements.bgCheckbox.checked
            );
            const outputType = shouldRemoveBackground || state.file.type === 'image/png' ? 'image/png' : 'image/jpeg';
            const canvas = document.createElement('canvas');

            canvas.width = outputWidth;
            canvas.height = outputHeight;

            const context = canvas.getContext('2d');

            if (!context) {
                keepOriginalCrop();

                return;
            }

            if (outputType === 'image/jpeg') {
                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, outputWidth, outputHeight);
            }

            context.imageSmoothingEnabled = true;
            context.imageSmoothingQuality = 'high';
            context.drawImage(cropElements.image, sourceX, sourceY, cropWidth, cropHeight, 0, 0, outputWidth, outputHeight);

            if (shouldRemoveBackground) {
                removeCanvasBackground(canvas, context);
            }

            state.busy = true;
            cropElements.apply.disabled = true;

            canvas.toBlob((blob) => {
                if (!cropState || cropState !== state) {
                    return;
                }

                if (!blob) {
                    state.busy = false;
                    cropElements.apply.disabled = false;

                    return;
                }

                const extension = outputType === 'image/png' ? 'png' : 'jpg';
                const baseName = (state.file.name || 'gambar').replace(/\.[^.]+$/, '') || 'gambar';
                const suffix = shouldRemoveBackground ? '-transparan' : '-potong';
                const croppedFile = new File([blob], baseName + suffix + '.' + extension, {
                    type: outputType,
                    lastModified: Date.now()
                });
                let assigned = false;

                try {
                    const transfer = new DataTransfer();

                    transfer.items.add(croppedFile);
                    state.input.files = transfer.files;
                    assigned = Boolean(state.input.files && state.input.files.length === 1);
                } catch (error) {
                    assigned = false;
                }

                finishCropSession(false);

                if (!assigned) {
                    return;
                }

                state.input.dataset.cropSkip = 'true';
                state.input.dispatchEvent(new Event('change', { bubbles: true }));
                delete state.input.dataset.cropSkip;
            }, outputType, 0.92);
        };

        const openCropDialog = (input, file, snapshot) => {
            const dialog = buildCropDialog();
            const objectUrl = URL.createObjectURL(file);

            cropState = {
                input,
                file,
                snapshot,
                objectUrl,
                rect: { x: 0, y: 0, w: 1, h: 1 },
                aspect: null,
                naturalWidth: 0,
                naturalHeight: 0,
                busy: false
            };
            cropDrag = null;

            cropElements.apply.disabled = false;

            if (cropElements.bgOption && cropElements.bgCheckbox) {
                const supportsBackgroundRemoval = input.hasAttribute('data-crop-remove-bg');

                cropElements.bgOption.hidden = !supportsBackgroundRemoval;
                cropElements.bgCheckbox.checked = false;
            }

            cropElements.aspectButtons.forEach((button) => {
                button.classList.toggle('is-active', button.dataset.cropAspect === 'free');
            });
            cropElements.image.onload = () => {
                if (!cropState || cropState.objectUrl !== objectUrl) {
                    return;
                }

                cropState.naturalWidth = cropElements.image.naturalWidth || cropElements.image.width;
                cropState.naturalHeight = cropElements.image.naturalHeight || cropElements.image.height;

                if (cropState.naturalWidth < 1 || cropState.naturalHeight < 1) {
                    finishCropSession(false);

                    return;
                }

                layoutCropStage();
                syncCropBox();

                if (!dialog.open) {
                    dialog.showModal();
                }
            };
            cropElements.image.onerror = () => {
                if (cropState && cropState.objectUrl === objectUrl) {
                    finishCropSession(false);
                } else {
                    URL.revokeObjectURL(objectUrl);
                }
            };
            cropElements.image.src = objectUrl;
        };

        cropInputs.forEach((input) => {
            input.addEventListener('change', () => {
                if (input.dataset.cropSkip === 'true') {
                    return;
                }

                const file = input.files && input.files[0];

                if (!file || !file.type.startsWith('image/')) {
                    return;
                }

                const selector = input.dataset.previewSelector;
                const target = selector
                    ? $(selector)
                    : (input.closest('[data-image-scope]')?.querySelector('[data-image-preview]')
                        ?? input.closest('form')?.querySelector('[data-image-preview]'));
                const snapshot = target
                    ? { target, src: target.getAttribute('src') || '', hidden: target.hidden }
                    : null;

                openCropDialog(input, file, snapshot);
            });
        });

        /* Remove the solid background of a logo (existing or newly selected). */
        $$('[data-logo-remove-bg]').forEach((button) => {
            const scope = button.closest('[data-image-scope]') ?? button.closest('form');
            const input = scope ? $('input[type="file"][data-image-input]', scope) : null;
            const preview = scope ? $('[data-image-preview]', scope) : null;
            const status = scope ? $('[data-logo-remove-bg-status]', scope) : null;

            if (!input) {
                button.hidden = true;

                return;
            }

            const setStatus = (message, isError) => {
                if (!status) {
                    return;
                }

                status.textContent = message;
                status.hidden = message === '';
                status.classList.toggle('logo-bg-actions__status--error', Boolean(isError));
                status.classList.toggle('logo-bg-actions__status--success', Boolean(message) && ! isError);
            };

            const syncButtonVisibility = () => {
                const hasFile = Boolean(input.files && input.files[0]);
                const hasSavedLogo = Boolean(preview && ! preview.hidden && preview.getAttribute('src'));

                button.hidden = !hasFile && !hasSavedLogo;
            };

            const fetchAsFile = async (sourceUrl) => {
                const response = await fetch(sourceUrl, { mode: 'cors', credentials: 'omit' });

                if (! response.ok) {
                    throw new Error('Logo saat ini tidak bisa diunduh.');
                }

                const blob = await response.blob();
                const type = blob.type.startsWith('image/') ? blob.type : 'image/jpeg';
                const extension = type === 'image/png' ? 'png' : (type === 'image/webp' ? 'webp' : 'jpg');

                return new File([blob], 'logo.' + extension, { type, lastModified: Date.now() });
            };

            button.addEventListener('click', async () => {
                if (button.dataset.busy === 'true') {
                    return;
                }

                button.dataset.busy = 'true';
                button.disabled = true;
                setStatus('Menghapus latar belakang logo...', false);

                try {
                    let sourceFile = input.files && input.files[0];

                    if (!sourceFile) {
                        const sourceUrl = preview ? (preview.getAttribute('src') || '') : '';

                        if (!sourceUrl) {
                            throw new Error('Pilih logo terlebih dahulu.');
                        }

                        sourceFile = await fetchAsFile(sourceUrl);
                    }

                    const transparentFile = await createTransparentFile(sourceFile);
                    const transfer = new DataTransfer();

                    transfer.items.add(transparentFile);
                    input.files = transfer.files;

                    input.dataset.cropSkip = 'true';
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                    delete input.dataset.cropSkip;

                    syncButtonVisibility();
                    setStatus('Latar belakang dihapus. Klik Simpan konten untuk menerapkan logo transparan.', false);
                } catch (error) {
                    setStatus('Gagal menghapus latar belakang: ' + (error instanceof Error ? error.message : 'coba lagi.'), true);
                } finally {
                    button.dataset.busy = 'false';
                    button.disabled = false;
                }
            });

            input.addEventListener('change', () => {
                if (input.dataset.cropSkip !== 'true') {
                    setStatus('', false);
                }

                syncButtonVisibility();
            });

            syncButtonVisibility();
        });

        window.addEventListener('resize', () => {
            if (cropState && cropDialog?.open && cropState.naturalWidth > 0) {
                layoutCropStage();
                syncCropBox();
            }
        });
    }

    /* Local image previews before upload. */
    const previewUrls = new WeakMap();

    $$('[data-image-input]').forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files && input.files[0];

            if (!file || !file.type.startsWith('image/')) {
                return;
            }

            const selector = input.dataset.previewSelector;
            const target = selector
                ? $(selector)
                : (input.closest('[data-image-scope]')?.querySelector('[data-image-preview]')
                    ?? input.closest('form')?.querySelector('[data-image-preview]'));

            if (!target) {
                return;
            }

            const previous = previewUrls.get(target);

            if (previous) {
                URL.revokeObjectURL(previous);
            }

            const objectUrl = URL.createObjectURL(file);
            previewUrls.set(target, objectUrl);
            target.src = objectUrl;
            target.hidden = false;
        });
    });

    /* Logo size control and live preview before the content form is saved. */
    const logoPreview = $('[data-logo-preview]');

    if (logoPreview) {
        const logoFileInput = $('#brand_logo');
        const removeLogoInput = $('input[name="brand[remove_logo]"]');
        const logoSizeInput = $('[data-logo-size-input]');
        const siteNameInput = $('#brand_site_name');
        const taglineInput = $('#brand_tagline');
        const savedLogoSrc = logoPreview.dataset.logoSavedSrc || '';
        const previewImages = $$('[data-logo-preview-img]', logoPreview);
        const previewMarks = $$('[data-logo-preview-mark]', logoPreview);
        const previewNames = $$('[data-logo-preview-name]', logoPreview);
        const previewTaglines = $$('[data-logo-preview-tagline]', logoPreview);
        const sizeOutputs = $$('[data-logo-size-output], [data-logo-size-badge]');
        let selectedLogoObjectUrl = '';
        let selectedLogoUrl = '';

        const renderLogoPreview = () => {
            const removeChecked = Boolean(removeLogoInput && removeLogoInput.checked);
            const src = selectedLogoUrl || (removeChecked ? '' : savedLogoSrc);

            previewImages.forEach((image) => {
                if (src) {
                    image.src = src;
                    image.hidden = false;
                } else {
                    image.removeAttribute('src');
                    image.hidden = true;
                }
            });

            previewMarks.forEach((mark) => {
                mark.hidden = Boolean(src);
            });
        };

        const renderLogoSize = () => {
            if (!logoSizeInput) {
                return;
            }

            const min = Number.parseInt(logoSizeInput.min, 10) || 50;
            const max = Number.parseInt(logoSizeInput.max, 10) || 160;
            const size = Math.min(max, Math.max(min, Number.parseInt(logoSizeInput.value, 10) || 100));
            const scale = (size / 100).toFixed(2);

            logoPreview.style.setProperty('--brand-logo-scale', scale);
            sizeOutputs.forEach((output) => {
                output.textContent = size + '%';
            });
        };

        const renderLogoName = () => {
            const value = siteNameInput && siteNameInput.value.trim() !== ''
                ? siteNameInput.value.trim()
                : 'Nama situs';

            previewNames.forEach((name) => {
                name.textContent = value;
            });
        };

        const renderLogoTagline = () => {
            const value = taglineInput && taglineInput.value.trim() !== ''
                ? taglineInput.value.trim()
                : 'Tagline situs';

            previewTaglines.forEach((tagline) => {
                tagline.textContent = value;
            });
        };

        logoFileInput?.addEventListener('change', () => {
            if (selectedLogoObjectUrl) {
                URL.revokeObjectURL(selectedLogoObjectUrl);
                selectedLogoObjectUrl = '';
            }

            const file = logoFileInput.files && logoFileInput.files[0];

            if (file && file.type.startsWith('image/')) {
                selectedLogoObjectUrl = URL.createObjectURL(file);
                selectedLogoUrl = selectedLogoObjectUrl;
            } else {
                selectedLogoUrl = '';
            }

            renderLogoPreview();
        });

        removeLogoInput?.addEventListener('change', renderLogoPreview);
        logoSizeInput?.addEventListener('input', renderLogoSize);
        siteNameInput?.addEventListener('input', renderLogoName);
        taglineInput?.addEventListener('input', renderLogoTagline);

        renderLogoPreview();
        renderLogoSize();
        renderLogoName();
        renderLogoTagline();
    }

    /* Admin theme colour picker and hex input stay in sync. */
    document.addEventListener('input', (event) => {
        const input = event.target;

        if (!(input instanceof HTMLInputElement)) {
            return;
        }

        const key = input.dataset.themePicker || input.dataset.themeHex;
        const field = input.closest('[data-theme-field]');

        if (!key || !field) {
            return;
        }

        const picker = $('[data-theme-picker="' + key + '"]', field);
        const hex = $('[data-theme-hex="' + key + '"]', field);

        if (input === picker && hex && picker) {
            hex.value = picker.value;
        }

        if (input === hex && picker && hex && /^#[0-9a-fA-F]{6}$/.test(hex.value.trim())) {
            picker.value = hex.value.trim().toLowerCase();
        }
    });

    /* Show or hide password inputs. */
    $$('[data-password-toggle]').forEach((toggle) => {
        const wrapper = toggle.closest('.password-field');
        const targetId = toggle.getAttribute('aria-controls');
        const input = (targetId ? document.getElementById(targetId) : null)
            ?? (wrapper ? $('input', wrapper) : null);

        if (!(input instanceof HTMLInputElement)) {
            return;
        }

        toggle.addEventListener('click', () => {
            const reveal = input.type === 'password';

            input.type = reveal ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', reveal ? 'true' : 'false');
            toggle.setAttribute('aria-label', reveal ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });

    /* Admin content repeaters. */
    document.addEventListener('click', (event) => {
        const addButton = event.target instanceof Element ? event.target.closest('[data-add-row]') : null;

        if (addButton) {
            const name = addButton.dataset.addRow;
            const repeater = addButton.closest('[data-repeater]');
            const rows = repeater ? $('[data-repeater-rows]', repeater) : null;
            const template = name ? document.getElementById(name + '-row-template') : null;

            if (rows && template) {
                const fragment = template.content.cloneNode(true);
                rows.appendChild(fragment);
                const lastRow = rows.lastElementChild;
                $('input, textarea, select', lastRow)?.focus();
            }

            return;
        }

        const removeButton = event.target instanceof Element ? event.target.closest('[data-remove-row]') : null;

        if (removeButton) {
            const row = removeButton.closest('[data-repeater-row]');
            const repeater = removeButton.closest('[data-repeater]');

            if (row) {
                row.remove();

                if (repeater) {
                    const addTrigger = $('[data-add-row]', repeater);
                    addTrigger?.focus();
                }
            }
        }
    });
})();
