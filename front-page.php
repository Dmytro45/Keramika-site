<?php get_header(); ?>

<main class="front-page">
    <section class="pt-4 pb-5">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
                <div>
                    <span class="small text-uppercase fw-semibold" style="color: var(--brand-orange);">Асортимент магазину</span>
                    <h1 class="h2 fw-bold mb-0">Категорії товарів</h1>
                </div>
                <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" class="btn btn-outline-brand btn-sm rounded-3">
                    Усі товари каталогу →
                </a>
            </div>

            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-4">
                <?php
                $categories = get_terms([
                    'taxonomy'   => 'product_cat',
                    'hide_empty' => false,
                    'parent'     => 0,
                ]);

                if (!empty($categories) && !is_wp_error($categories)) :
                    foreach ($categories as $category) :
                        if ($category->slug === 'uncategorized') {
                            continue;
                        }
                        $thumbnail_id = get_term_meta($category->term_id, 'thumbnail_id', true);
                        $image_url    = $thumbnail_id ? wp_get_attachment_url($thumbnail_id) : wc_placeholder_img_src('medium');
                        ?>
                        <div class="col">
                            <a href="<?php echo esc_url(get_term_link($category)); ?>" class="card category-card h-100 text-decoration-none text-dark rounded-4 shadow-sm overflow-hidden">
                                <div class="overflow-hidden">
                                    <img src="<?php echo esc_url($image_url); ?>" class="card-img-top" alt="<?php echo esc_attr($category->name); ?>" style="height: 190px; object-fit: cover;">
                                </div>
                                <div class="card-body d-flex justify-content-between align-items-center">
                                    <div>
                                        <h2 class="h6 card-title fw-bold mb-1"><?php echo esc_html($category->name); ?></h2>
                                        <span class="small text-muted">Позицій: <?php echo (int) $category->count; ?></span>
                                    </div>
                                    <span class="btn btn-sm badge-brand-soft rounded-circle px-2 py-1">→</span>
                                </div>
                            </a>
                        </div>
                        <?php
                    endforeach;
                else :
                    echo '<div class="col-12"><p class="text-muted">Додайте категорії в розділі «Товари → Категорії».</p></div>';
                endif;
                ?>
            </div>
        </div>
    </section>

    <section class="py-5 bg-light border-top border-bottom">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
                <div>
                    <span class="small text-uppercase fw-semibold" style="color: var(--brand-orange);">Вітрина</span>
                    <h2 class="h3 fw-bold mb-0">Популярні товари</h2>
                </div>
                <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" class="btn btn-brand btn-sm rounded-3">
                    Дивитися всі товари
                </a>
            </div>

            <?php echo do_shortcode('[products limit="6" columns="3" orderby="date" order="DESC" visibility="visible"]'); ?>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="p-4 p-lg-5 rounded-4 text-white" style="background-color: var(--brand-dark);">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <h2 class="h3 fw-bold mb-2">Потрібна допомога з підбором плитки чи сантехніки?</h2>
                        <p class="text-white-50 mb-0">
                            Зателефонуйте або залиште заявку — підкажемо по наявності, упаковках та деталях замовлення.
                        </p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="<?php echo esc_url(home_url('/kontakty/')); ?>" class="btn btn-brand btn-lg rounded-3 px-4">
                            Зв'язатися з магазином
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php get_footer(); ?>
