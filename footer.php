<footer class="site-footer text-white mt-5 pt-5 pb-4" style="background-color: var(--brand-dark);">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-secondary">
            <div class="col-lg-4">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="text-white text-decoration-none fw-bold fs-4 d-inline-block mb-2">
                    <?php bloginfo('name'); ?>
                </a>
                <p class="small text-white-50 mb-3">
                    Магазин керамічної плитки, керамограніту та сантехніки. Допомога з підбором, розрахунок кількості та консультація по телефону.
                </p>
                <div class="small">
                    <span class="badge badge-brand-soft">Один магазин • Актуальний підбір</span>
                </div>
            </div>

            <div class="col-sm-6 col-lg-2">
                <h3 class="h6 fw-bold text-uppercase mb-3" style="color: var(--brand-orange);">Каталог</h3>
                <ul class="list-unstyled small vstack gap-2 mb-0">
                    <li>
                        <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" class="text-white-50 text-decoration-none">
                            Усі товари
                        </a>
                    </li>
                    <?php
                    $footer_cats = get_terms([
                        'taxonomy'   => 'product_cat',
                        'hide_empty' => false,
                        'parent'     => 0,
                        'number'     => 5,
                    ]);
                    if (!empty($footer_cats) && !is_wp_error($footer_cats)) :
                        foreach ($footer_cats as $fcat) :
                            if ($fcat->slug === 'uncategorized' || $fcat->slug === 'bez-kategoriyi') {
                                continue;
                            }
                            ?>
                            <li>
                                <a href="<?php echo esc_url(get_term_link($fcat)); ?>" class="text-white-50 text-decoration-none">
                                    <?php echo esc_html($fcat->name); ?>
                                </a>
                            </li>
                            <?php
                        endforeach;
                    endif;
                    ?>
                </ul>
            </div>

            <div class="col-sm-6 col-lg-3">
                <h3 class="h6 fw-bold text-uppercase mb-3" style="color: var(--brand-orange);">Клієнтам</h3>
                <?php
                if (has_nav_menu('footer_menu')) {
                    wp_nav_menu([
                        'theme_location' => 'footer_menu',
                        'container'      => false,
                        'menu_class'     => 'list-unstyled small vstack gap-2 mb-0',
                        'fallback_cb'    => false,
                    ]);
                } else {
                    ?>
                    <ul class="list-unstyled small vstack gap-2 mb-0">
                        <li><a href="<?php echo esc_url(home_url('/dostavka-ta-oplata/')); ?>" class="text-white-50 text-decoration-none">Доставка та оплата</a></li>
                        <li><a href="<?php echo esc_url(home_url('/kontakty/')); ?>" class="text-white-50 text-decoration-none">Контакти</a></li>
                        <li><a href="<?php echo esc_url(wc_get_cart_url()); ?>" class="text-white-50 text-decoration-none">Кошик</a></li>
                    </ul>
                    <?php
                }
                ?>
            </div>

            <div class="col-lg-3">
                <h3 class="h6 fw-bold text-uppercase mb-3" style="color: var(--brand-orange);">Контакти магазину</h3>
                <ul class="list-unstyled small text-white-50 vstack gap-2 mb-0">
                    <li>Адреса: вул. Прикладна, 10 (уточнити у замовниці)</li>
                    <li>Телефон: <a href="tel:+380000000000" class="text-white text-decoration-none">+38 (0XX) XXX-XX-XX</a></li>
                    <li>Графік: Пн–Сб 09:00–18:00, Нд — вихідний</li>
                </ul>
            </div>
        </div>

        <div class="pt-3 d-flex flex-column flex-sm-row justify-content-between align-items-center small text-white-50 gap-2">
            <div>&copy; <?php echo date('Y'); ?> <?php bloginfo('name'); ?>. Всі права захищено.</div>
            <div>Працює на WordPress та WooCommerce</div>
        </div>
    </div>
</footer>

<?php
$side_cats = get_terms([
    'taxonomy'   => 'product_cat',
    'hide_empty' => false,
    'parent'     => 0,
]);
$clean_side_cats = [];
if (!empty($side_cats) && !is_wp_error($side_cats)) {
    foreach ($side_cats as $scat) {
        if ($scat->slug === 'uncategorized' || $scat->slug === 'bez-kategoriyi') {
            continue;
        }
        $clean_side_cats[] = $scat;
    }
}
?>

<div id="left-edge-catalog" class="left-edge-catalog d-none d-md-flex">
    <div class="left-catalog-stack">
        <button type="button"
                id="left-catalog-trigger"
                class="left-catalog-tab"
                aria-expanded="false"
                aria-controls="left-catalog-cats-list">
            <span class="left-catalog-tab-text">КАТАЛОГ</span>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                <polyline points="6 9 12 15 18 9"></polyline>
            </svg>
        </button>

        <div id="left-catalog-cats-list" class="left-catalog-cats-dropdown shadow-lg" hidden>
            <?php if (!empty($clean_side_cats)) : ?>
                <ul class="list-unstyled mb-0 vstack gap-1">
                    <?php foreach ($clean_side_cats as $cat) : ?>
                        <li>
                            <a href="<?php echo esc_url(get_term_link($cat)); ?>"
                               class="catalog-leo-parent-item d-flex align-items-center justify-content-between px-3 py-2 rounded-3 text-decoration-none"
                               data-side-target="side-pane-<?php echo (int) $cat->term_id; ?>">
                                <span class="fw-semibold"><?php echo esc_html($cat->name); ?></span>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <polyline points="9 18 15 12 9 6"></polyline>
                                </svg>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else : ?>
                <div class="p-3 small text-muted text-center">Категорії ще не додані</div>
            <?php endif; ?>
        </div>
    </div>

    <div id="left-catalog-flyout" class="left-catalog-flyout shadow-lg rounded-4 border bg-white overflow-hidden" hidden>
        <?php if (!empty($clean_side_cats)) : ?>
            <div class="catalog-leo-layout">
                <div class="catalog-leo-content p-3 p-md-4">
                    <?php foreach ($clean_side_cats as $idx => $cat) :
                        $children = get_terms([
                            'taxonomy'   => 'product_cat',
                            'hide_empty' => false,
                            'parent'     => $cat->term_id,
                        ]);
                        ?>
                        <div id="side-pane-<?php echo (int) $cat->term_id; ?>"
                             class="side-catalog-pane <?php echo $idx === 0 ? 'is-active' : ''; ?>"
                             <?php echo $idx === 0 ? '' : 'hidden'; ?>>
                            <div class="d-flex flex-wrap justify-content-between align-items-center pb-3 mb-3 border-bottom gap-2">
                                <div>
                                    <h2 class="h5 fw-bold mb-0"><?php echo esc_html($cat->name); ?></h2>
                                    <span class="small text-muted">Оберіть підкатегорію або перейдіть до всіх товарів розділу</span>
                                </div>
                                <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="btn btn-outline-brand btn-sm rounded-3 px-3">
                                    Усі товари →
                                </a>
                            </div>

                            <?php if (!empty($children) && !is_wp_error($children)) : ?>
                                <div class="catalog-leo-subgrid">
                                    <?php foreach ($children as $sub) :
                                        $thumb_id  = get_term_meta($sub->term_id, 'thumbnail_id', true);
                                        $thumb_url = $thumb_id ? wp_get_attachment_image_url($thumb_id, 'medium') : '';
                                        ?>
                                        <a href="<?php echo esc_url(get_term_link($sub)); ?>" class="catalog-leo-subcard rounded-3 border p-3 text-decoration-none d-flex flex-column justify-content-between">
                                            <?php if ($thumb_url) : ?>
                                                <img src="<?php echo esc_url($thumb_url); ?>" alt="<?php echo esc_attr($sub->name); ?>" class="catalog-leo-subimg mb-2 rounded-3">
                                            <?php endif; ?>
                                            <div class="fw-semibold catalog-leo-subtitle"><?php echo esc_html($sub->name); ?></div>
                                            <div class="small text-muted mt-1">Товарів: <?php echo (int) $sub->count; ?></div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php else : ?>
                                <div class="p-4 rounded-4 border bg-light text-center">
                                    <p class="text-muted small mb-3">Підкатегорій поки немає — перейдіть одразу до товарів розділу.</p>
                                    <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="btn btn-brand btn-sm rounded-3 px-4">
                                        Відкрити «<?php echo esc_html($cat->name); ?>»
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php
$order_phone_display = '+38 (0XX) XXX-XX-XX';
$order_phone_href    = 'tel:+380000000000';
?>

<div class="modal fade" id="orderCallModal" tabindex="-1" aria-labelledby="orderCallModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <span class="badge badge-brand-soft">Оформлення по телефону</span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрити"></button>
            </div>
            <div class="modal-body pt-2 pb-4 px-4 text-center">
                <h2 class="h4 fw-bold mb-2" id="orderCallModalLabel">Замовлення через менеджера</h2>
                <p class="text-muted small mb-4">
                    Наразі оформлення та доставка узгоджуються напряму з магазином. Натисніть кнопку нижче, щоб зателефонувати та підтвердити товари з кошика.
                </p>

                <div class="p-3 rounded-3 border mb-4" style="background-color: var(--brand-orange-light); border-color: #fdba74 !important;">
                    <div class="small text-muted">Телефон магазину</div>
                    <div class="fw-bold fs-5 text-dark"><?php echo esc_html($order_phone_display); ?></div>
                    <div class="small text-muted mt-1">Пн–Сб 09:00–18:00</div>
                </div>

                <div class="d-grid gap-2">
                    <a href="<?php echo esc_attr($order_phone_href); ?>" class="btn btn-brand py-3 fw-bold rounded-3">
                        Зв'язатись з магазином для оформлення замовлення
                    </a>
                    <button type="button" id="close-order-call-modal-btn" class="btn btn-light border rounded-3 py-2 small" data-bs-dismiss="modal">
                        Повернутись до кошика
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const triggerBtn = document.getElementById('open-order-call-modal-btn');
    const modalEl    = document.getElementById('orderCallModal');

    if (!triggerBtn || !modalEl) return;

    function openOrderModal() {
        if (window.bootstrap && window.bootstrap.Modal) {
            const modalInstance = window.bootstrap.Modal.getOrCreateInstance(modalEl);
            modalInstance.show();
            return;
        }

        modalEl.classList.add('show');
        modalEl.style.display = 'block';
        modalEl.removeAttribute('aria-hidden');
        document.body.classList.add('modal-open');

        if (!document.getElementById('orderCallBackdropFallback')) {
            const backdrop = document.createElement('div');
            backdrop.id = 'orderCallBackdropFallback';
            backdrop.className = 'modal-backdrop fade show';
            backdrop.addEventListener('click', closeOrderModal);
            document.body.appendChild(backdrop);
        }
    }

    function closeOrderModal() {
        if (window.bootstrap && window.bootstrap.Modal) {
            const modalInstance = window.bootstrap.Modal.getInstance(modalEl);
            if (modalInstance) {
                modalInstance.hide();
                return;
            }
        }

        modalEl.classList.remove('show');
        modalEl.style.display = 'none';
        modalEl.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
        const backdrop = document.getElementById('orderCallBackdropFallback');
        if (backdrop) backdrop.remove();
    }

    triggerBtn.addEventListener('click', function (e) {
        e.preventDefault();
        openOrderModal();
    });

    modalEl.querySelectorAll('[data-bs-dismiss="modal"]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            if (!(window.bootstrap && window.bootstrap.Modal)) {
                e.preventDefault();
                closeOrderModal();
            }
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modalEl.classList.contains('show') && !(window.bootstrap && window.bootstrap.Modal)) {
            closeOrderModal();
        }
    });
});
</script>
<?php wp_footer(); ?>
</body>
</html>