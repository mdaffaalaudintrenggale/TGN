<div class="page-skeleton" data-page-skeleton aria-hidden="true">
    <div class="page-skeleton__inner">
        <div class="page-skeleton__nav">
            <span class="skeleton page-skeleton__brand"></span>
            <span class="skeleton page-skeleton__link"></span>
            <span class="skeleton page-skeleton__link"></span>
            <span class="skeleton page-skeleton__link"></span>
            <span class="skeleton page-skeleton__cta"></span>
        </div>

        <div class="page-skeleton__hero">
            <div class="page-skeleton__copy">
                <span class="skeleton page-skeleton__eyebrow"></span>
                <span class="skeleton page-skeleton__title"></span>
                <span class="skeleton page-skeleton__title page-skeleton__title--short"></span>
                <span class="skeleton page-skeleton__text"></span>
                <span class="skeleton page-skeleton__text page-skeleton__text--short"></span>
                <div class="page-skeleton__actions">
                    <span class="skeleton page-skeleton__button"></span>
                    <span class="skeleton page-skeleton__button page-skeleton__button--ghost"></span>
                </div>
            </div>

            <div class="page-skeleton__visual">
                <span class="skeleton page-skeleton__media"></span>
                <span class="skeleton page-skeleton__ticket"></span>
            </div>
        </div>

        <div class="page-skeleton__grid">
            @for ($card = 1; $card <= 3; $card++)
                <div class="page-skeleton__card">
                    <span class="skeleton page-skeleton__card-media"></span>
                    <span class="skeleton page-skeleton__card-line"></span>
                    <span class="skeleton page-skeleton__card-line page-skeleton__card-line--short"></span>
                </div>
            @endfor
        </div>
    </div>
</div>

<script>
    (() => {
        const root = document.documentElement;

        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        window.clearTimeout(window.__skeletonTimer);
        window.clearTimeout(window.__skeletonFallback);

        window.__skeletonTimer = window.setTimeout(() => {
            root.classList.add('is-page-loading');

            window.__skeletonFallback = window.setTimeout(() => {
                root.classList.remove('is-page-loading', 'is-page-leaving');
            }, 4500);
        }, 160);
    })();
</script>
