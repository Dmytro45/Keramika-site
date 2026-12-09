<?php

function keramika_theme_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', [
        'height'      => 60,
        'width'       => 200,
        'flex-height' => true,
        'flex-width'  => true,
    ]);

    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');

    register_nav_menus([
        'header_top_menu' => 'Верхнє меню в шапці',
        'catalog_menu'    => 'Меню каталогу категорій',
        'footer_menu'     => 'Меню в підвалі',
    ]);
}
add_action('after_setup_theme', 'keramika_theme_setup');

add_filter('woocommerce_enqueue_styles', '__return_empty_array');
add_filter('woocommerce_show_page_title', '__return_false');

function keramika_enqueue_assets() {
    wp_enqueue_style('bootstrap-css', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css', [], '5.3.3');
    wp_enqueue_style('keramika-style', get_stylesheet_uri(), ['bootstrap-css'], '1.0');
    wp_enqueue_style('keramika-main', get_template_directory_uri() . '/assets/css/main.css', ['keramika-style'], '1.0');

    wp_enqueue_script('bootstrap-js', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js', [], '5.3.3', true);
    wp_enqueue_script('keramika-js', get_template_directory_uri() . '/assets/js/main.js', [], '1.0', true);
}
add_action('wp_enqueue_scripts', 'keramika_enqueue_assets');

function keramika_widgets_init() {
    register_sidebar([
        'name'          => 'Сайдбар каталогу (фільтри)',
        'id'            => 'shop-sidebar',
        'description'   => 'Віджети фільтрів для сторінки каталогу та категорій товарів',
        'before_widget' => '<div id="%1$s" class="widget %2$s p-3 mb-4 bg-white border rounded-3">',
        'after_widget'  => '</div>',
        'before_title'  => '<h3 class="h6 fw-bold mb-3">',
        'after_title'   => '</h3>',
    ]);
}
add_action('widgets_init', 'keramika_widgets_init');

require_once get_template_directory() . '/inc/catalog-importer.php';

add_action('woocommerce_after_shop_loop_item_title', 'keramika_show_sku_in_loop', 5);
function keramika_show_sku_in_loop() {
    global $product;
    if (!$product) {
        return;
    }
    $sku = $product->get_sku() ? $product->get_sku() : '—';
    echo '<div class="small text-muted mb-2">Артикул: <span class="fw-semibold text-dark">' . esc_html($sku) . '</span></div>';
}

add_action('woocommerce_before_shop_loop_item_title', 'keramika_wishlist_heart_button', 15);
function keramika_wishlist_heart_button() {
    global $product;
    if (!$product) {
        return;
    }
    $pid = $product->get_id();
    ?>
    <button type="button"
            class="product-fav-btn"
            data-product-id="<?php echo esc_attr($pid); ?>"
            aria-label="Додати у вподобання"
            title="Вподобання">
        <svg class="heart-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
        </svg>
    </button>
    <?php
}

add_filter('woocommerce_loop_add_to_cart_link', 'keramika_action_buttons_in_loop', 10, 2);
function keramika_action_buttons_in_loop($html, $product) {
    if (!$product) {
        return $html;
    }

    $pid         = $product->get_id();
    $product_url = esc_url($product->get_permalink());
    $title_attr  = esc_attr($product->get_name());
    $sku_attr    = esc_attr($product->get_sku());
    $add_url     = esc_url($product->add_to_cart_url());

    $in_cart = false;
    if (WC()->cart) {
        $cart_id = WC()->cart->generate_cart_id($pid);
        $in_cart = (bool) WC()->cart->find_product_in_cart($cart_id);
    }

    $cart_classes = 'product-cart-btn add_to_cart_button ajax_add_to_cart';
    $cart_label   = 'В кошик';
    if ($in_cart) {
        $cart_classes .= ' is-in-cart';
        $cart_label    = 'У кошику';
    }

    ob_start();
    ?>
    <div class="product-card-actions d-flex align-items-center gap-2 mt-3 pt-2 border-top">
        <a href="<?php echo $product_url; ?>" class="btn btn-outline-secondary btn-sm flex-grow-1 product-details-btn">
            Детальніше
        </a>

        <?php
        $has_valid_price = $product->get_price() !== '' && (float) $product->get_price() > 0;
        if ($product->is_purchasable() && $product->is_in_stock() && $has_valid_price) :
        ?>
            <a href="<?php echo $add_url; ?>"
               data-quantity="1"
               data-product_id="<?php echo esc_attr($pid); ?>"
               data-product_sku="<?php echo $sku_attr; ?>"
               aria-label="<?php echo esc_attr($cart_label . ': ' . $title_attr); ?>"
               class="<?php echo esc_attr($cart_classes); ?>"
               rel="nofollow">
                <svg class="cart-svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
                <span class="cart-btn-label"><?php echo esc_html($cart_label); ?></span>
            </a>
        <?php else : ?>
            <a href="<?php echo esc_url(home_url('/kontakty/')); ?>" class="btn btn-outline-brand btn-sm">
                Уточнити ціну
            </a>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

add_action('woocommerce_after_add_to_cart_button', 'keramika_single_product_fav_button');
function keramika_single_product_fav_button() {
    global $product;
    if (!$product) {
        return;
    }
    $pid = $product->get_id();
    ?>
    <button type="button"
            class="product-fav-btn single-fav-btn ms-2"
            data-product-id="<?php echo esc_attr($pid); ?>"
            aria-label="Додати у вподобання"
            title="Вподобання">
        <svg class="heart-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
        </svg>
        <span class="single-fav-label small fw-semibold ms-1">В обране</span>
    </button>
    <?php
}

add_action('woocommerce_product_meta_start', 'keramika_single_stock_badge');
function keramika_single_stock_badge() {
    global $product;
    if (!$product) {
        return;
    }
    if ($product->is_in_stock()) {
        echo '<div class="mb-2"><span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">В наявності</span></div>';
    } else {
        echo '<div class="mb-2"><span class="badge bg-secondary-subtle text-secondary border px-3 py-2">Під замовлення / уточнюйте</span></div>';
    }
}

add_action('woocommerce_single_product_summary', 'keramika_render_contact_cta_box', 35);
function keramika_render_contact_cta_box() {
    ?>
    <div class="p-3 my-3 rounded-3 border" style="background-color: var(--brand-orange-light); border-color: #fdba74 !important;">
        <div class="fw-bold small mb-1">Потрібна консультація або розрахунок кількості?</div>
        <div class="small text-muted mb-2">Підкажемо по наявності, упаковках та деталях замовлення.</div>
        <div class="d-flex flex-wrap gap-2">
            <a href="tel:+380000000000" class="btn btn-brand btn-sm">Зателефонувати</a>
            <a href="<?php echo esc_url(home_url('/kontakty/')); ?>" class="btn btn-outline-brand btn-sm">Контакти</a>
        </div>
    </div>
    <?php
}

remove_action('woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20);
remove_action('woocommerce_proceed_to_checkout', 'keramika_cart_phone_order_cta', 15);
remove_action('woocommerce_proceed_to_checkout', 'keramika_render_contact_cta_box', 25);

add_action('wp_footer', 'keramika_inject_cart_order_button_script');
function keramika_inject_cart_order_button_script() {
    if (!function_exists('is_cart') || !is_cart()) {
        return;
    }
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        function mountOrderButton() {
            if (document.getElementById('open-order-call-modal-btn')) return;

            const cartRoot =
                document.querySelector('.wp-block-woocommerce-cart') ||
                document.querySelector('.wc-block-cart') ||
                document.querySelector('.woocommerce');

            if (!cartRoot) return;

            const wrap = document.createElement('div');
            wrap.className = 'keramika-cart-order-bar mt-4 p-4 bg-white border rounded-4 shadow-sm d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 w-100';
            wrap.innerHTML =
                '<div>' +
                    '<div class="fw-bold">Готові уточнити наявність та ціни?</div>' +
                    '<div class="small text-muted">Натисніть кнопку праворуч, щоб відкрити вікно та зателефонувати в магазин.</div>' +
                '</div>' +
                '<button type="button" id="open-order-call-modal-btn" class="btn btn-brand px-4 py-3 fw-bold rounded-3 flex-shrink-0">' +
                    'Оформити замовлення' +
                '</button>';

            cartRoot.insertAdjacentElement('afterend', wrap);

            const triggerBtn = document.getElementById('open-order-call-modal-btn');
            const modalEl = document.getElementById('orderCallModal');

            if (triggerBtn && modalEl) {
                triggerBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (window.bootstrap && window.bootstrap.Modal) {
                        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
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
                        backdrop.addEventListener('click', function () {
                            modalEl.classList.remove('show');
                            modalEl.style.display = 'none';
                            modalEl.setAttribute('aria-hidden', 'true');
                            document.body.classList.remove('modal-open');
                            backdrop.remove();
                        });
                        document.body.appendChild(backdrop);
                    }
                });
            }
        }

        mountOrderButton();

        const observer = new MutationObserver(function () {
            mountOrderButton();
        });
        observer.observe(document.body, { childList: true, subtree: true });
    });
    </script>
    <?php
}

add_filter('woocommerce_widget_cart_is_hidden', '__return_false');
add_action('woocommerce_widget_shopping_cart_buttons', function () {
    remove_action('woocommerce_widget_shopping_cart_buttons', 'woocommerce_widget_shopping_cart_proceed_to_checkout', 20);
}, 5);

add_action('template_redirect', function () {
    if (function_exists('is_checkout') && is_checkout() && !is_wc_endpoint_url('order-received')) {
        wp_safe_redirect(wc_get_cart_url());
        exit;
    }
});

add_filter('woocommerce_add_to_cart_fragments', 'keramika_cart_count_fragment');
function keramika_cart_count_fragment($fragments) {
    ob_start();
    ?>
    <span class="badge bg-dark text-white rounded-pill header-cart-count">
        <?php echo WC()->cart ? WC()->cart->get_cart_contents_count() : 0; ?>
    </span>
    <?php
    $fragments['span.header-cart-count'] = ob_get_clean();
    return $fragments;
}

add_action('wp_ajax_keramika_load_favorites', 'keramika_load_favorites_handler');
add_action('wp_ajax_nopriv_keramika_load_favorites', 'keramika_load_favorites_handler');
function keramika_load_favorites_handler() {
    $raw_ids = isset($_POST['ids']) ? (array) wp_unslash($_POST['ids']) : [];
    $ids     = array_values(array_unique(array_filter(array_map('absint', $raw_ids))));

    if (empty($ids)) {
        wp_send_json_success(['html' => '']);
    }

    $query = new WP_Query([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'post__in'       => $ids,
        'orderby'        => 'post__in',
        'posts_per_page' => count($ids),
    ]);

    ob_start();

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $product = wc_get_product(get_the_ID());
            if (!$product) {
                continue;
            }

            $pid       = $product->get_id();
            $img_url   = wp_get_attachment_image_url($product->get_image_id(), 'woocommerce_thumbnail');
            if (!$img_url) {
                $img_url = wc_placeholder_img_src('woocommerce_thumbnail');
            }
            $sku       = $product->get_sku() ? $product->get_sku() : '—';
            $price_ht  = $product->get_price_html();
            $permalink = get_permalink($pid);
            $add_url   = esc_url($product->add_to_cart_url());
            ?>
            <div class="fav-item-card bg-white border rounded-4 p-3 d-flex flex-column justify-content-between shadow-sm">
                <div>
                    <div class="position-relative mb-3">
                        <a href="<?php echo esc_url($permalink); ?>" class="d-block">
                            <img src="<?php echo esc_url($img_url); ?>"
                                 alt="<?php echo esc_attr($product->get_name()); ?>"
                                 class="w-100 rounded-3"
                                 style="height: 190px; object-fit: cover;">
                        </a>
                        <button type="button"
                                class="product-fav-btn is-fav"
                                data-product-id="<?php echo esc_attr($pid); ?>"
                                aria-label="Прибрати з вподобань"
                                title="Прибрати з вподобань">
                            <svg class="heart-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                            </svg>
                        </button>
                    </div>

                    <div class="small text-muted mb-1">Артикул: <span class="fw-semibold text-dark"><?php echo esc_html($sku); ?></span></div>
                    <h3 class="h6 fw-bold mb-2">
                        <a href="<?php echo esc_url($permalink); ?>" class="text-dark text-decoration-none">
                            <?php echo esc_html($product->get_name()); ?>
                        </a>
                    </h3>
                </div>

                <div>
                    <div class="fw-bold fs-5 mb-3"><?php echo wp_kses_post($price_ht); ?></div>
                    <div class="d-flex align-items-center gap-2 pt-2 border-top">
                        <a href="<?php echo esc_url($permalink); ?>" class="btn btn-outline-secondary btn-sm flex-grow-1 rounded-3">
                            Детальніше
                        </a>
                        <?php if ($product->is_purchasable() && $product->is_in_stock()) : ?>
                            <a href="<?php echo $add_url; ?>"
                               data-quantity="1"
                               data-product_id="<?php echo esc_attr($pid); ?>"
                               data-product_sku="<?php echo esc_attr($product->get_sku()); ?>"
                               class="product-cart-btn add_to_cart_button ajax_add_to_cart rounded-3"
                               rel="nofollow">
                                <span class="cart-btn-label">В кошик</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php
        }
    }

    wp_reset_postdata();

    wp_send_json_success(['html' => ob_get_clean()]);
}

add_action('wp_footer', 'keramika_card_interactions_script');
function keramika_card_interactions_script() {
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const STORAGE_KEY = 'keramika_fav_products_v1';
        let onlyFavoritesActive = false;

        function getFavorites() {
            try {
                const parsed = JSON.parse(localStorage.getItem(STORAGE_KEY));
                return Array.isArray(parsed) ? parsed.map(String) : [];
            } catch (e) {
                return [];
            }
        }

        function updateHeaderFavCount() {
            const count = getFavorites().length;
            document.querySelectorAll('.header-fav-count').forEach(function (badge) {
                badge.textContent = count;
            });
        }

        function saveFavorites(list) {
            const uniqueList = Array.from(new Set(list.map(String)));
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(uniqueList));
            } catch (e) {}
            updateHeaderFavCount();
        }

        updateHeaderFavCount();

        const drawerOpenBtn  = document.getElementById('mobile-drawer-open');
        const drawerCloseBtn = document.getElementById('mobile-drawer-close');
        const drawerEl       = document.getElementById('mobile-nav-drawer');
        const drawerBackdrop = document.getElementById('mobile-drawer-backdrop');

        if (drawerOpenBtn && drawerEl && drawerBackdrop) {
            function openMobileDrawer() {
                drawerBackdrop.hidden = false;
                requestAnimationFrame(function () {
                    drawerBackdrop.classList.add('is-open');
                    drawerEl.classList.add('is-open');
                });
                drawerEl.setAttribute('aria-hidden', 'false');
                drawerOpenBtn.setAttribute('aria-expanded', 'true');
                document.body.classList.add('drawer-open');
            }

            function closeMobileDrawer() {
                drawerBackdrop.classList.remove('is-open');
                drawerEl.classList.remove('is-open');
                drawerEl.setAttribute('aria-hidden', 'true');
                drawerOpenBtn.setAttribute('aria-expanded', 'false');
                document.body.classList.remove('drawer-open');
                setTimeout(function () {
                    if (!drawerEl.classList.contains('is-open')) {
                        drawerBackdrop.hidden = true;
                    }
                }, 260);
            }

            drawerOpenBtn.addEventListener('click', function (e) {
                e.preventDefault();
                openMobileDrawer();
            });

            if (drawerCloseBtn) {
                drawerCloseBtn.addEventListener('click', closeMobileDrawer);
            }

            drawerBackdrop.addEventListener('click', closeMobileDrawer);

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && drawerEl.classList.contains('is-open')) {
                    closeMobileDrawer();
                }
            });
        }

        const sideCatalogWrap    = document.getElementById('left-edge-catalog');
        const sideCatalogTrigger = document.getElementById('left-catalog-trigger');
        const sideCatsDropdown = document.getElementById('left-catalog-cats-list');
        const sideCatalogFlyout  = document.getElementById('left-catalog-flyout');

        if (sideCatalogWrap && sideCatalogTrigger && sideCatsDropdown && sideCatalogFlyout) {
            let hoverCloseTimer = null;
            const sideParents = sideCatsDropdown.querySelectorAll('[data-side-target]');
            const sidePanes   = sideCatalogFlyout.querySelectorAll('.side-catalog-pane');

            function openCatsDropdown() {
                clearTimeout(hoverCloseTimer);
                sideCatsDropdown.hidden = false;
                requestAnimationFrame(function () {
                    sideCatsDropdown.classList.add('is-open');
                });
                sideCatalogTrigger.setAttribute('aria-expanded', 'true');
                sideCatalogTrigger.classList.add('is-open');
            }

            function openSubcatsFlyout(targetId) {
                closeAllLvl3();
                clearTimeout(hoverCloseTimer);
                if (targetId) {
                    sidePanes.forEach(function (pane) {
                        if (pane.id === targetId) {
                            pane.hidden = false;
                            pane.classList.add('is-active');
                        } else {
                            pane.hidden = true;
                            pane.classList.remove('is-active');
                        }
                    });
                }
                sideCatalogFlyout.hidden = false;
                requestAnimationFrame(function () {
                    sideCatalogFlyout.classList.add('is-open');
                });
            }

            function closeSubcatsFlyout() {
                sideCatalogFlyout.classList.remove('is-open');
                setTimeout(function () {
                    if (!sideCatalogFlyout.classList.contains('is-open')) {
                        sideCatalogFlyout.hidden = true;
                    }
                }, 180);
            }

            function scheduleCloseSideCatalog() {
                closeAllLvl3();
                clearTimeout(hoverCloseTimer);
                hoverCloseTimer = setTimeout(function () {
                    sideCatsDropdown.classList.remove('is-open');
                    sideCatalogFlyout.classList.remove('is-open');
                    sideCatalogTrigger.setAttribute('aria-expanded', 'false');
                    sideCatalogTrigger.classList.remove('is-open');
                    sideParents.forEach(function (el) { el.classList.remove('is-active'); });

                    setTimeout(function () {
                        if (!sideCatsDropdown.classList.contains('is-open')) {
                            sideCatsDropdown.hidden = true;
                        }
                        if (!sideCatalogFlyout.classList.contains('is-open')) {
                            sideCatalogFlyout.hidden = true;
                        }
                    }, 190);
                }, 170);
            }

            sideCatalogWrap.addEventListener('mouseenter', function () {
                openCatsDropdown();
            });

            sideCatalogWrap.addEventListener('mouseleave', function () {
                scheduleCloseSideCatalog();
            });

            sideCatalogTrigger.addEventListener('click', function (e) {
                e.preventDefault();
                if (sideCatsDropdown.hidden || !sideCatsDropdown.classList.contains('is-open')) {
                    openCatsDropdown();
                } else {
                    scheduleCloseSideCatalog();
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    scheduleCloseSideCatalog();
                }
            });

            sideParents.forEach(function (item) {
                item.addEventListener('mouseenter', function () {
                    const targetId = item.getAttribute('data-side-target');
                    if (!targetId) return;

                    sideParents.forEach(function (el) { el.classList.remove('is-active'); });
                    item.classList.add('is-active');
                    openSubcatsFlyout(targetId);
                });
            });

            sideCatsDropdown.addEventListener('mouseleave', function () {
                hoverCloseTimer = setTimeout(function () {
                    if (!sideCatalogFlyout.matches(':hover') && !sideCatalogWrap.matches(':hover')) {
                        closeSubcatsFlyout();
                    }
                }, 140);
            });
            // ... тут твій існуючий код для sideCatalogWrap, sideCatalogTrigger, sideParents ...

            let lvl3CloseTimer = null;
            const lvl3Wraps  = sideCatalogFlyout.querySelectorAll('.catalog-leo-subcard-wrap.has-children');
            const lvl3Panes  = sideCatalogFlyout.querySelectorAll('.catalog-lvl3-popover');

            function closeAllLvl3() {
                clearTimeout(lvl3CloseTimer);
                lvl3Wraps.forEach(function (wrap) {
                    wrap.classList.remove('is-lvl3-open');
                });
                lvl3Panes.forEach(function (pane) {
                    pane.classList.remove('is-open');
                    pane.hidden = true;
                });
            }

            function openLvl3ForWrap(wrap) {
                if (!wrap) return;
                const targetId = wrap.getAttribute('data-lvl3-target');
                if (!targetId) return;

                const popover = document.getElementById(targetId);
                if (!popover) return;

                clearTimeout(lvl3CloseTimer);

                lvl3Wraps.forEach(function (otherWrap) {
                    if (otherWrap !== wrap) {
                        otherWrap.classList.remove('is-lvl3-open');
                    }
                });

                lvl3Panes.forEach(function (otherPane) {
                    if (otherPane.id !== targetId) {
                        otherPane.classList.remove('is-open');
                        otherPane.hidden = true;
                    }
                });

                wrap.classList.add('is-lvl3-open');
                popover.hidden = false;
                requestAnimationFrame(function () {
                    popover.classList.add('is-open');
                });
            }

            let lvl2SwitchTimer = null;
            const lvl2Items = sideCatalogFlyout.querySelectorAll('.catalog-lvl2-item[data-lvl3-pane]');

            lvl2Items.forEach(function (lvl2Btn) {
                lvl2Btn.addEventListener('mouseenter', function () {
                    const targetPaneId = lvl2Btn.getAttribute('data-lvl3-pane');
                    if (!targetPaneId) return;

                    clearTimeout(lvl2SwitchTimer);
                    lvl2SwitchTimer = setTimeout(function () {
                        const parentPane = lvl2Btn.closest('.side-catalog-pane');
                        if (!parentPane) return;

                        parentPane.querySelectorAll('.catalog-lvl2-item').forEach(function (el) {
                            el.classList.remove('is-active');
                        });
                        lvl2Btn.classList.add('is-active');

                        parentPane.querySelectorAll('.catalog-lvl3-pane').forEach(function (pane) {
                            if (pane.id === targetPaneId) {
                                pane.hidden = false;
                                pane.classList.add('is-active');
                            } else {
                                pane.hidden = true;
                                pane.classList.remove('is-active');
                            }
                        });
                    }, 60);
                });
            });
        }

        function applyFavoriteFilter() {
            const favs = getFavorites();
            document.querySelectorAll('.woocommerce ul.products li.product').forEach(function (card) {
                const favBtn = card.querySelector('.product-fav-btn');
                const pid = favBtn ? String(favBtn.dataset.productId) : '';
                if (!onlyFavoritesActive) {
                    card.style.display = '';
                } else {
                    card.style.display = favs.includes(pid) ? '' : 'none';
                }
            });
        }

        const initialFavs = getFavorites();
        document.querySelectorAll('.product-fav-btn').forEach(function (btn) {
            const id = String(btn.dataset.productId || '');
            if (!id) return;

            const isInitiallyFav = initialFavs.includes(id);
            btn.classList.toggle('is-fav', isInitiallyFav);
            btn.setAttribute('aria-pressed', isInitiallyFav ? 'true' : 'false');

            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();

                const current = getFavorites();
                const idx = current.indexOf(id);
                const nowFav = idx === -1;

                if (nowFav) {
                    current.push(id);
                } else {
                    current.splice(idx, 1);
                }

                saveFavorites(current);

                document.querySelectorAll('.product-fav-btn[data-product-id="' + id + '"]').forEach(function (sameBtn) {
                    sameBtn.classList.toggle('is-fav', nowFav);
                    sameBtn.setAttribute('aria-pressed', nowFav ? 'true' : 'false');
                    const singleLabel = sameBtn.querySelector('.single-fav-label');
                    if (singleLabel) {
                        singleLabel.textContent = nowFav ? 'В обраному' : 'В обране';
                    }
                });

                btn.classList.remove('pop-anim');
                void btn.offsetWidth;
                btn.classList.add('pop-anim');

                if (onlyFavoritesActive) {
                    applyFavoriteFilter();
                }
            });
        });

        const favFilterBtn = document.getElementById('toggle-fav-filter-btn');
        if (favFilterBtn) {
            favFilterBtn.addEventListener('click', function () {
                onlyFavoritesActive = !onlyFavoritesActive;
                favFilterBtn.classList.toggle('is-active', onlyFavoritesActive);
                favFilterBtn.setAttribute('aria-pressed', onlyFavoritesActive ? 'true' : 'false');
                applyFavoriteFilter();
            });
        }

        function markButtonInCart(btn) {
            if (!btn) return;
            btn.classList.remove('loading', 'added');
            btn.classList.add('is-in-cart');

            const labelEl = btn.querySelector('.cart-btn-label');
            if (labelEl) {
                labelEl.textContent = 'У кошику';
            }

            btn.classList.remove('cart-anim');
            void btn.offsetWidth;
            btn.classList.add('cart-anim');
        }

        document.querySelectorAll('.product-cart-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const labelEl = btn.querySelector('.cart-btn-label');
                if (labelEl && !btn.classList.contains('is-in-cart')) {
                    labelEl.textContent = 'Додаємо...';
                }
            });
        });

        if (window.jQuery) {
            jQuery(document.body).on('added_to_cart', function (event, fragments, cart_hash, $button) {
                document.querySelectorAll('a.added_to_cart').forEach(function (el) {
                    el.remove();
                });

                if ($button && $button.length) {
                    const pid = $button.attr('data-product_id');
                    if (pid) {
                        document.querySelectorAll('.product-cart-btn[data-product_id="' + pid + '"]').forEach(function (btn) {
                            markButtonInCart(btn);
                        });
                    } else {
                        markButtonInCart($button[0]);
                    }
                }
            });
        }

        document.querySelectorAll('form.cart .single_add_to_cart_button').forEach(function (singleBtn) {
            singleBtn.addEventListener('click', function () {
                singleBtn.classList.add('is-in-cart', 'cart-anim');
                setTimeout(function () {
                    singleBtn.classList.remove('cart-anim');
                }, 460);
            });
        });
    });
    </script>
    <?php
}

add_filter('woocommerce_get_price_html', 'keramika_custom_zero_price_html', 20, 2);
function keramika_custom_zero_price_html($price_html, $product) {
    if (!$product) {
        return $price_html;
    }

    $raw_price = $product->get_price();
    if ($raw_price === '' || (float) $raw_price <= 0) {
        return '<span class="fw-semibold text-muted" style="font-size: 0.95rem;">Ціну уточнюйте</span>';
    }

    return $price_html;
}

add_filter('woocommerce_is_purchasable', 'keramika_disable_purchase_on_zero_price', 20, 2);
function keramika_disable_purchase_on_zero_price($purchasable, $product) {
    if (!$product) {
        return $purchasable;
    }

    $raw_price = $product->get_price();
    if ($raw_price === '' || (float) $raw_price <= 0) {
        return false;
    }

    return $purchasable;
}

add_filter('woocommerce_placeholder_img', 'keramika_custom_placeholder_html', 20, 3);
function keramika_custom_placeholder_html($html, $size, $dimensions) {
    return '<div class="keramika-img-placeholder d-flex flex-column align-items-center justify-content-center text-center p-3 rounded-3" style="aspect-ratio: 4 / 3; width: 100%; background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%); border: 1px dashed #fdba74; color: #9a3412;">'
         . '<div style="width: 44px; height: 44px; border-radius: 12px; background: #ffffff; border: 1px solid #fdba74; display: grid; grid-template-columns: repeat(2, 1fr); gap: 3px; padding: 8px; margin-bottom: 10px;">'
         . '<span style="border-radius: 2px; background: #f97316;"></span>'
         . '<span style="border-radius: 2px; background: #fb923c; opacity: 0.55;"></span>'
         . '<span style="border-radius: 2px; background: #fb923c; opacity: 0.55;"></span>'
         . '<span style="border-radius: 2px; background: #f97316;"></span>'
         . '</div>'
         . '<div class="fw-semibold small" style="color: #9a3412;">Фото очікується</div>'
         . '<div style="font-size: 0.75rem; color: #c2410c;">Уточнюйте у менеджера</div>'
         . '</div>';
}

function keramika_single_gallery_placeholder_html() {
    return '<div class="keramika-single-placeholder d-flex flex-column align-items-center justify-content-center text-center p-4 rounded-4" style="min-height: 360px; width: 100%; background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%); border: 1px dashed #fdba74; color: #9a3412;">'
         . '<div style="width: 58px; height: 58px; border-radius: 16px; background: #ffffff; border: 1px solid #fdba74; display: grid; grid-template-columns: repeat(2, 1fr); gap: 4px; padding: 11px; margin-bottom: 14px;">'
         . '<span style="border-radius: 3px; background: #f97316;"></span>'
         . '<span style="border-radius: 3px; background: #fb923c; opacity: 0.55;"></span>'
         . '<span style="border-radius: 3px; background: #fb923c; opacity: 0.55;"></span>'
         . '<span style="border-radius: 3px; background: #f97316;"></span>'
         . '</div>'
         . '<div class="fw-bold mb-1" style="color: #9a3412; font-size: 1.05rem;">Фото товару очікується</div>'
         . '<div class="small" style="color: #c2410c;">Уточнюйте зовнішній вигляд та наявність у менеджера</div>'
         . '</div>';
}

add_filter('woocommerce_single_product_image_thumbnail_html', 'keramika_replace_single_product_placeholder', 20, 2);
function keramika_replace_single_product_placeholder($html, $post_thumbnail_id) {
    if (!$post_thumbnail_id) {
        return keramika_single_gallery_placeholder_html();
    }
    return $html;
}

add_filter('woocommerce_gallery_image_html', 'keramika_replace_gallery_image_placeholder', 20, 2);
function keramika_replace_gallery_image_placeholder($html, $attachment_id) {
    if (!$attachment_id) {
        return keramika_single_gallery_placeholder_html();
    }
    return $html;
}

add_filter('loop_shop_columns', 'keramika_loop_columns', 20);
function keramika_loop_columns() {
    return 4;
}

add_filter('loop_shop_per_page', 'keramika_products_per_page', 20);
function keramika_products_per_page($cols) {
    return 16;
}
add_filter('woocommerce_product_get_image_id', 'keramika_prefer_non_drawing_thumbnail', 20, 2);
function keramika_prefer_non_drawing_thumbnail($image_id, $product) {
    if (is_admin() || !$product || !$image_id) {
        return $image_id;
    }

    $gallery_ids = $product->get_gallery_image_ids();
    if (empty($gallery_ids)) {
        return $image_id;
    }

    $is_drawing = function ($att_id) {
        $file = strtolower((string) get_post_meta($att_id, '_wp_attached_file', true));
        return (bool) preg_match('/(?:scheme|shema|draw|drawing|tech|plan|size|dim|dimension|sketch|blueprint|cad|diagram|chertezh|_s\.|_d\.|_t\.)/i', $file);
    };

    if ($is_drawing($image_id)) {
        foreach ($gallery_ids as $gid) {
            if (!$is_drawing($gid)) {
                return $gid;
            }
        }
    }

    return $image_id;
}
add_action('wp_footer', 'keramika_single_product_gallery_arrows_swipe');
function keramika_single_product_gallery_arrows_swipe() {
    if (!function_exists('is_product') || !is_product()) {
        return;
    }
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const gallery = document.querySelector('.woocommerce div.product div.images');
        if (!gallery) return;

        function getFlexThumbs() {
            return Array.from(gallery.querySelectorAll('ol.flex-control-thumbs li img'));
        }

        function getSlides() {
            return Array.from(gallery.querySelectorAll('.woocommerce-product-gallery__image'));
        }

        function getTotalSlides() {
            const thumbs = getFlexThumbs();
            if (thumbs.length > 1) return thumbs.length;
            const slides = getSlides();
            return slides.length;
        }

        if (getTotalSlides() <= 1) return;

        if (getComputedStyle(gallery).position === 'static') {
            gallery.style.position = 'relative';
        }

        function getCurrentIndex() {
            const thumbs = getFlexThumbs();
            if (thumbs.length > 1) {
                const activeIdx = thumbs.findIndex(function (img) {
                    return img.classList.contains('flex-active');
                });
                if (activeIdx !== -1) return activeIdx;
            }

            if (window.jQuery && window.jQuery(gallery).data('flexslider')) {
                const fs = window.jQuery(gallery).data('flexslider');
                if (typeof fs.currentSlide === 'number') {
                    return fs.currentSlide;
                }
            }

            const slides = getSlides();
            const visibleIdx = slides.findIndex(function (slide) {
                return slide.style.display !== 'none' && getComputedStyle(slide).display !== 'none';
            });
            return visibleIdx !== -1 ? visibleIdx : 0;
        }

        function syncVisualState(index) {
            const thumbs = getFlexThumbs();
            if (thumbs.length > 1) {
                thumbs.forEach(function (img, idx) {
                    img.classList.toggle('flex-active', idx === index);
                });
            }
        }

        function goToSlide(targetIndex) {
            const total = getTotalSlides();
            if (total <= 1) return;

            const normalizedIndex = ((targetIndex % total) + total) % total;
            const thumbs = getFlexThumbs();

            if (thumbs.length === total && thumbs[normalizedIndex]) {
                thumbs[normalizedIndex].click();
                setTimeout(function () {
                    syncVisualState(normalizedIndex);
                }, 40);
                return;
            }

            if (window.jQuery && window.jQuery(gallery).data('flexslider')) {
                window.jQuery(gallery).data('flexslider').flexAnimate(normalizedIndex, true);
                setTimeout(function () {
                    syncVisualState(normalizedIndex);
                }, 40);
                return;
            }

            const slides = getSlides();
            slides.forEach(function (slide, idx) {
                slide.style.display = idx === normalizedIndex ? '' : 'none';
            });
            syncVisualState(normalizedIndex);
        }

        const prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = 'keramika-gallery-nav-btn keramika-gallery-prev';
        prevBtn.setAttribute('aria-label', 'Попереднє зображення');
        prevBtn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>';

        const nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = 'keramika-gallery-nav-btn keramika-gallery-next';
        nextBtn.setAttribute('aria-label', 'Наступне зображення');
        nextBtn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>';

        prevBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            goToSlide(getCurrentIndex() - 1);
        });

        nextBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            goToSlide(getCurrentIndex() + 1);
        });

        gallery.appendChild(prevBtn);
        gallery.appendChild(nextBtn);

        gallery.addEventListener('click', function (e) {
            const clickedThumb = e.target.closest('ol.flex-control-thumbs li img');
            if (!clickedThumb) return;
            const thumbs = getFlexThumbs();
            const idx = thumbs.indexOf(clickedThumb);
            if (idx !== -1) {
                setTimeout(function () {
                    syncVisualState(idx);
                }, 40);
            }
        });

        const swipeArea =
            gallery.querySelector('.flex-viewport') ||
            gallery.querySelector('.woocommerce-product-gallery__wrapper') ||
            gallery;

        let touchStartX = 0;
        let touchStartY = 0;

        swipeArea.addEventListener('touchstart', function (e) {
            if (!e.touches || !e.touches.length) return;
            touchStartX = e.touches[0].clientX;
            touchStartY = e.touches[0].clientY;
        }, { passive: true });

        swipeArea.addEventListener('touchend', function (e) {
            if (!e.changedTouches || !e.changedTouches.length) return;
            const dx = e.changedTouches[0].clientX - touchStartX;
            const dy = e.changedTouches[0].clientY - touchStartY;

            if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.2) {
                if (dx < 0) {
                    goToSlide(getCurrentIndex() + 1);
                } else {
                    goToSlide(getCurrentIndex() - 1);
                }
            }
        }, { passive: true });
    });
    </script>
    <?php
}
function keramika_is_likely_technical_drawing($attachment_id) {
    $attachment_id = (int) $attachment_id;
    if ($attachment_id <= 0) {
        return false;
    }

    $file = strtolower((string) get_post_meta($attachment_id, '_wp_attached_file', true));
    $alt  = strtolower((string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true));
    $post = get_post($attachment_id);
    $title = $post ? strtolower((string) $post->post_title) : '';

    $haystack = $file . ' ' . $alt . ' ' . $title;

    $drawing_patterns = [
        'scheme', 'shema', 'draw', 'drawing', 'tech', 'plan', 'size', 'dim',
        'dimension', 'sketch', 'blueprint', 'cad', 'diagram', 'chertezh',
        'instr', 'manual', 'montazh', 'схема', 'креслен', 'чертеж', 'размер',
        'розмір', 'габарит', 'монтаж', 'інструкц', 'инструкц', '_s.', '_d.', '_t.'
    ];

    foreach ($drawing_patterns as $pattern) {
        if (strpos($haystack, $pattern) !== false) {
            return true;
        }
    }

    // Часто креслення в XML мають суфікси на кшталт _02, _tech, _line або дуже витягнуті пропорції
    $meta = wp_get_attachment_metadata($attachment_id);
    if (is_array($meta) && !empty($meta['width']) && !empty($meta['height'])) {
        $w = (int) $meta['width'];
        $h = (int) $meta['height'];
        if ($w > 0 && $h > 0) {
            $ratio = max($w / $h, $h / $w);
            // Дуже витягнуті схеми/таблиці/смужки часто мають пропорцію > 2.2
            if ($ratio > 2.2) {
                return true;
            }
        }
    }

    return false;
}

add_action('init', 'keramika_remove_added_tile_subcategories_once', 35);
function keramika_remove_added_tile_subcategories_once() {
    if (is_admin() && wp_doing_ajax()) {
        return;
    }
    if (!taxonomy_exists('product_cat')) {
        return;
    }
    if (get_option('keramika_tile_subcats_removed_v1')) {
        return;
    }

    $added_names = [
        'Ванна кімната',
        'Кухня',
        'Коридор',
        'Тераса',
        'Клінкер',
        'Мозаїка',
        'Сходинки',
        'Універсальна декорація на стіну',
    ];

    $parent_term = get_term_by('name', 'Плитка', 'product_cat');
    $parent_id   = ($parent_term && !is_wp_error($parent_term)) ? (int) $parent_term->term_id : 0;

    foreach ($added_names as $name) {
        $term = $parent_id ? get_term_by('name', $name, 'product_cat') : null;
        if (!$term || is_wp_error($term)) {
            $term = get_term_by('name', $name, 'product_cat');
        }

        if ($term && !is_wp_error($term)) {
            // Видаляємо саме як дочірню підкатегорію плитки або з цим іменем, якщо вона створювалась нами
            if (!$parent_id || (int) $term->parent === $parent_id || (int) $term->parent === 0) {
                wp_delete_term((int) $term->term_id, 'product_cat');
            }
        }
    }

    if ($parent_id > 0) {
        wp_update_term_count_now([$parent_id], 'product_cat');
    }

    update_option('keramika_tile_subcats_removed_v1', 1);
}
add_action('init', 'keramika_force_remove_tile_subcategories_v2', 35);
function keramika_force_remove_tile_subcategories_v2() {
    if (is_admin() && wp_doing_ajax()) {
        return;
    }
    if (!taxonomy_exists('product_cat')) {
        return;
    }
    if (get_option('keramika_tile_subcats_removed_v2')) {
        return;
    }

    $added_names = [
        'Ванна кімната',
        'Кухня',
        'Коридор',
        'Тераса',
        'Клінкер',
        'Мозаїка',
        'Сходинки',
        'Універсальна декорація на стіну',
    ];

    $terms = get_terms([
        'taxonomy'   => 'product_cat',
        'hide_empty' => false,
        'name'       => $added_names,
    ]);

    if (!is_wp_error($terms) && !empty($terms)) {
        foreach ($terms as $term) {
            wp_delete_term((int) $term->term_id, 'product_cat');
        }
    }

    delete_option('product_cat_children');
    wp_cache_flush();

    update_option('keramika_tile_subcats_removed_v2', 1);
}
/**
 * Кастомізація сторінки одного товару:
 * - нежирний заголовок
 * - стилізована ціна
 * - видалення product_meta (Артикул / Категорії)
 * - перенесення опису в праву колонку замість нижніх табів
 */
add_action('wp', 'keramika_customize_single_product_layout');
function keramika_customize_single_product_layout() {
    if (!is_product()) {
        return;
    }

    // 1. Прибираємо рядок "Артикул: ... Категорії: ..."
    remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40);

    // 2. Прибираємо нижні таби ("Опис" / "Додаткова інформація") знизу під галереєю
    remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10);

    // 3. Виводимо опис у правій колонці під кнопками та наявністю
    add_action('woocommerce_single_product_summary', 'keramika_render_right_column_description', 45);
}

function keramika_render_right_column_description() {
    global $product;
    if (!$product) {
        return;
    }

    $description = trim((string) $product->get_description());
    if ($description === '') {
        $description = trim((string) $product->get_short_description());
    }

    if ($description === '') {
        return;
    }
    ?>
    <div class="keramika-product-right-desc">
        <div class="keramika-product-right-desc__title">Опис та характеристики</div>
        <div class="keramika-product-right-desc__content">
            <?php echo wpautop(wp_kses_post($description)); ?>
        </div>
    </div>
    <?php
}

add_action('wp_head', 'keramika_single_product_custom_styles', 99);
function keramika_single_product_custom_styles() {
    ?>
    <style>
        /* === 1. Сторінка одного товару (тут ціна — головний акцент) === */
        .single-product div.product .summary .product_title,
        .single-product .product_title.entry-title {
            font-weight: 500 !important;
            font-size: 26px !important;
            line-height: 1.32 !important;
            color: #1f242d !important;
            margin-bottom: 16px !important;
        }

        .single-product div.product .summary p.price,
        .single-product div.product .summary span.price {
            display: inline-flex !important;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 10px;
            background: #fff8f3;
            border: 1px solid #ffd8be;
            border-left: 4px solid #f26522;
            border-radius: 10px;
            padding: 10px 18px !important;
            margin: 0 0 18px 0 !important;
            font-size: 28px !important;
            font-weight: 600 !important;
            line-height: 1.2 !important;
            color: #1f242d !important;
        }

        .single-product div.product .summary p.price ins {
            text-decoration: none !important;
            background: transparent !important;
            color: #f26522 !important;
            font-weight: 600 !important;
        }

        .single-product div.product .summary p.price del {
            font-size: 18px !important;
            font-weight: 400 !important;
            color: #8c95a4 !important;
        }

        .single-product div.product .summary .product_meta {
            display: none !important;
        }

        .keramika-product-right-desc {
            margin-top: 20px;
            padding: 16px 18px;
            background: #f8fafc;
            border: 1px solid #e6ebf1;
            border-radius: 12px;
        }

        .keramika-product-right-desc__title {
            font-size: 16px;
            font-weight: 500;
            color: #1f242d;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e6ebf1;
        }

        .keramika-product-right-desc__content {
            font-size: 14px;
            line-height: 1.6;
            color: #4b5563;
        }

        .keramika-product-right-desc__content p {
            margin: 0 0 8px 0;
        }

        .keramika-product-right-desc__content p:last-child {
            margin-bottom: 0;
        }

        /* === 2. Картки товарів на головній, у каталозі та супутніх === */
        body:not(.single-product) ul.products li.product .price,
        body:not(.single-product) .products .product .price {
            display: flex !important;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 8px;
            background: transparent !important;
            border: none !important;
            border-radius: 0 !important;
            padding: 0 !important;
            margin: 8px 0 14px 0 !important;
            font-size: 18px !important;
            font-weight: 600 !important;
            line-height: 1.25 !important;
            color: #1f242d !important;
            letter-spacing: -0.01em;
        }

        body:not(.single-product) ul.products li.product .price ins,
        body:not(.single-product) .products .product .price ins {
            text-decoration: none !important;
            background: transparent !important;
            color: #f26522 !important;
            font-weight: 600 !important;
        }

        body:not(.single-product) ul.products li.product .price del,
        body:not(.single-product) .products .product .price del {
            font-size: 14px !important;
            font-weight: 400 !important;
            color: #9ca3af !important;
            opacity: 1 !important;
        }
    </style>
    <?php
    
}
