<?php get_header(); ?>

<main class="container py-4">
    <?php
    if (have_posts()) :
        while (have_posts()) :
            the_post();
            the_title('<h1>', '</h1>');
            the_content();
        endwhile;
    else :
        echo '<p>Записів поки немає.</p>';
    endif;
    ?>
</main>

<?php get_footer(); ?>