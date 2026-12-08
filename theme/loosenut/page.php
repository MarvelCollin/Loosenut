<?php
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
    the_post();
    ?>
    <section class="ln-page">
        <h1 class="ln-page__title"><?php the_title(); ?></h1>
        <?php the_content(); ?>
    </section>
<?php
endwhile;
get_footer();
