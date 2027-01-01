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

    /* Public dark/light mode toggle, remembered per browser. */
    const themeMeta = $('meta[name="theme-color"]');
    const themeStorageKey = 'gelombang-theme';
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

    /* Admin sidebar drawer. */
    const sidebar = $('#admin-sidebar');
    const navToggle = $('[data-admin-nav-toggle]');
    const navBackdrop = $('[data-admin-nav-close]');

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
