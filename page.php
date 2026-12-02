<?php get_header(); ?>

<main class="container py-4">
    <?php
    while (have_posts()) :
        the_post();
        ?>
        <h1 class="mb-4"><?php the_title(); ?></h1>
        <div class="page-content">
            <?php the_content(); ?>
        </div>
    <?php endwhile; ?>
</main>

<?php get_footer(); ?>