<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<?php
$favorites_page = get_page_by_path('obrani');
$favorites_url  = $favorites_page ? get_permalink($favorites_page) : home_url('/obrani/');

$top_cats = get_terms([
    'taxonomy'   => 'product_cat',
    'hide_empty' => false,
    'parent'     => 0,
]);

$clean_top_cats = [];
if (!empty($top_cats) && !is_wp_error($top_cats)) {
    foreach ($top_cats as $cat) {
        if ($cat->slug === 'uncategorized' || $cat->slug === 'bez-kategoriyi') {
            continue;
        }
        $clean_top_cats[] = $cat;
    }
}
?>

<header class="site-header bg-white border-bottom sticky-top">
    <!-- Рядок 1: Логотип — Номер телефону — Пошук — Вподобання — Кошик -->
    <div class="top-nav-bar py-2 py-lg-3 border-bottom">
        <div class="container">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 gap-lg-3">
                <div class="d-flex align-items-center gap-2">
                    <button type="button"
                            id="mobile-drawer-open"
                            class="btn btn-outline-dark btn-sm d-inline-flex d-lg-none align-items-center justify-content-center p-2 rounded-3"
                            aria-expanded="false"
                            aria-controls="mobile-nav-drawer"
                            aria-label="Відкрити меню">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>

                    <a href="<?php echo esc_url(home_url('/')); ?>" class="site-logo text-decoration-none fw-bold fs-4 d-inline-flex align-items-center gap-2" style="color: var(--brand-dark);">
                        <?php
                        if (has_custom_logo()) {
                            the_custom_logo();
                        } else {
                            bloginfo('name');
                        }
                        ?>
                    </a>
                </div>

                <div class="header-phone d-none d-md-flex align-items-center gap-2 flex-shrink-0">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 34px; height: 34px; background-color: var(--brand-orange-light); color: var(--brand-orange);">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                        </svg>
                    </span>
                    <div class="lh-sm">
                        <a href="tel:+380000000000" class="fw-bold text-dark text-decoration-none d-block" style="font-size: 0.95rem;">
                            +38 (0XX) XXX-XX-XX
                        </a>
                        <span class="text-muted" style="font-size: 0.75rem;">Пн–Сб 09:00–18:00</span>
                    </div>
                </div>

                <div class="header-search order-3 order-lg-0 flex-grow-1" style="min-width: 240px;">
                    <?php
                    if (function_exists('get_product_search_form')) {
                        get_product_search_form();
                    } else {
                        get_search_form();
                    }
                    ?>
                </div>

                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <a href="<?php echo esc_url($favorites_url); ?>" class="btn btn-outline-secondary btn-sm px-3 py-2 rounded-3 d-inline-flex align-items-center gap-2" title="Вподобання">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                        </svg>
                        <span class="d-none d-sm-inline">Вподобання</span>
                        <span class="badge rounded-pill header-fav-count" style="background-color: var(--brand-orange-light); color: var(--brand-orange-hover);">0</span>
                    </a>

                    <a href="<?php echo esc_url(wc_get_cart_url()); ?>" class="btn btn-outline-brand btn-sm px-3 py-2 rounded-3 d-inline-flex align-items-center gap-2" title="Кошик">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="9" cy="21" r="1"></circle>
                            <circle cx="20" cy="21" r="1"></circle>
                            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                        </svg>
                        <span class="d-none d-sm-inline">Кошик</span>
                        <span class="badge bg-dark text-white rounded-pill header-cart-count">
                            <?php echo (function_exists('WC') && WC()->cart) ? WC()->cart->get_cart_contents_count() : 0; ?>
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Рядок 2: Навігація (каталог винесено в постійну ліву бічну панель) -->
    <div class="search-sub-bar py-2" style="background-color: #fafafa;">
        <div class="container">
            <nav class="header-main-nav d-none d-lg-flex align-items-center gap-4 small fw-semibold">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="text-decoration-none nav-quick-link">Головна</a>
                <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" class="text-decoration-none nav-quick-link">Усі товари</a>
                <a href="<?php echo esc_url(home_url('/dostavka-ta-oplata/')); ?>" class="text-decoration-none nav-quick-link">Доставка та оплата</a>
                <a href="<?php echo esc_url(home_url('/kontakty/')); ?>" class="text-decoration-none nav-quick-link">Контакти</a>
            </nav>
        </div>
    </div>
</header>

<div id="mobile-drawer-backdrop" class="mobile-drawer-backdrop" hidden></div>

<aside id="mobile-nav-drawer" class="mobile-nav-drawer" aria-hidden="true" aria-label="Мобільне меню">
    <div class="mobile-drawer-header d-flex align-items-center justify-content-between p-3 border-bottom">
        <span class="fw-bold fs-5" style="color: var(--brand-dark);"><?php bloginfo('name'); ?></span>
        <button type="button"
                id="mobile-drawer-close"
                class="btn btn-light btn-sm border rounded-3 px-2 py-1"
                aria-label="Закрити меню">
            ✕
        </button>
    </div>

    <div class="mobile-drawer-body p-3 vstack gap-4 overflow-y-auto">
        <div>
            <div class="small fw-bold text-uppercase text-muted mb-2">Навігація</div>
            <nav class="vstack gap-1">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="mobile-drawer-link px-3 py-2 rounded-3 text-decoration-none fw-semibold">Головна</a>
                <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" class="mobile-drawer-link px-3 py-2 rounded-3 text-decoration-none fw-semibold">Усі товари</a>
                <a href="<?php echo esc_url($favorites_url); ?>" class="mobile-drawer-link px-3 py-2 rounded-3 text-decoration-none fw-semibold">Вподобання</a>
                <a href="<?php echo esc_url(home_url('/dostavka-ta-oplata/')); ?>" class="mobile-drawer-link px-3 py-2 rounded-3 text-decoration-none fw-semibold">Доставка та оплата</a>
                <a href="<?php echo esc_url(home_url('/kontakty/')); ?>" class="mobile-drawer-link px-3 py-2 rounded-3 text-decoration-none fw-semibold">Контакти</a>
            </nav>
        </div>

        <div>
            <div class="small fw-bold text-uppercase text-muted mb-2">Категорії</div>
            <ul class="list-unstyled vstack gap-1 mb-0">
                <?php foreach ($clean_top_cats as $dcat) : ?>
                    <li>
                        <a href="<?php echo esc_url(get_term_link($dcat)); ?>" class="mobile-drawer-link d-flex justify-content-between align-items-center px-3 py-2 rounded-3 text-decoration-none">
                            <span class="fw-semibold"><?php echo esc_html($dcat->name); ?></span>
                            <span class="badge badge-brand-soft"><?php echo (int) $dcat->count; ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="p-3 rounded-3 border" style="background-color: var(--brand-orange-light); border-color: #fdba74 !important;">
            <div class="fw-bold small mb-1">Потрібна консультація?</div>
            <div class="small text-muted mb-2">Підкажемо по наявності та допоможемо з вибором.</div>
            <a href="tel:+380000000000" class="btn btn-brand btn-sm w-100 rounded-3">
                Зателефонувати
            </a>
        </div>
    </div>
</aside>