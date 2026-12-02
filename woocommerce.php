<?php get_header(); ?>

<main class="container py-4">
    <?php if (is_product()) : ?>
        <div class="single-product-wrapper bg-white border rounded-4 p-4 shadow-sm">
            <?php woocommerce_content(); ?>
        </div>
    <?php else : ?>
        <div class="p-4 mb-4 rounded-4 border d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3" style="background: linear-gradient(135deg, #fff7ed 0%, #ffffff 70%);">
            <div>
                <span class="badge badge-brand-soft mb-2">Асортимент магазину</span>
                <h1 class="h2 fw-bold mb-1"><?php woocommerce_page_title(); ?></h1>
                <p class="text-muted small mb-0">Обирайте плитку та сантехніку за параметрами, додавайте у вподобання або кошик і телефонуйте для уточнення наявності.</p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if (is_active_sidebar('shop-sidebar')) : ?>
                    <button type="button" id="toggle-filters-btn" class="btn btn-outline-brand px-3 py-2 rounded-3 d-inline-flex align-items-center gap-2" aria-expanded="false" aria-controls="collapsible-filters-panel">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                        </svg>
                        <span>Фільтри</span>
                    </button>
                <?php endif; ?>

                <button type="button" id="toggle-fav-filter-btn" class="btn btn-outline-brand px-3 py-2 rounded-3 d-inline-flex align-items-center gap-2" aria-pressed="false">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                    </svg>
                    <span>Обрані</span>
                </button>

                <a href="tel:+380000000000" class="btn btn-brand px-3 py-2 rounded-3">
                    Зв'язатись з нами
                </a>
            </div>
        </div>

        <?php if (is_active_sidebar('shop-sidebar')) : ?>
            <div id="collapsible-filters-panel" class="filters-drawer mb-4" hidden>
                <div class="p-4 bg-white border rounded-4 shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <h2 class="h6 fw-bold mb-0">Фільтрація товарів</h2>
                        <button type="button" id="close-filters-btn" class="btn btn-sm btn-light border rounded-3">Згорнути</button>
                    </div>
                    <div class="shop-sidebar row g-4">
                        <?php dynamic_sidebar('shop-sidebar'); ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="shop-main-content">
            <?php woocommerce_content(); ?>
        </div>

        <div class="mt-5 p-4 rounded-4 border d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3" style="background-color: var(--brand-orange-light); border-color: #fdba74 !important;">
            <div>
                <div class="fw-bold mb-1">Не впевнені в кількості або розмірі?</div>
                <div class="small text-muted">Допоможемо розрахувати площу, підібрати супутні матеріали та оформити замовлення по телефону.</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="tel:+380000000000" class="btn btn-brand rounded-3">Зателефонувати</a>
                <a href="<?php echo esc_url(home_url('/kontakty/')); ?>" class="btn btn-outline-brand rounded-3">Контакти</a>
            </div>
        </div>
    <?php endif; ?>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('toggle-filters-btn');
    const closeBtn  = document.getElementById('close-filters-btn');
    const panel     = document.getElementById('collapsible-filters-panel');

    if (!toggleBtn || !panel) return;

    function openFilters() {
        panel.hidden = false;
        requestAnimationFrame(function () {
            panel.classList.add('is-open');
        });
        toggleBtn.setAttribute('aria-expanded', 'true');
        toggleBtn.classList.add('is-active');
    }

    function closeFilters() {
        panel.classList.remove('is-open');
        toggleBtn.setAttribute('aria-expanded', 'false');
        toggleBtn.classList.remove('is-active');
        setTimeout(function () {
            if (!panel.classList.contains('is-open')) {
                panel.hidden = true;
            }
        }, 220);
    }

    toggleBtn.addEventListener('click', function () {
        if (panel.hidden || !panel.classList.contains('is-open')) {
            openFilters();
        } else {
            closeFilters();
        }
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', closeFilters);
    }
});
</script>

<?php get_footer(); ?>