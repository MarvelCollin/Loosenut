<?php
defined('ABSPATH') || exit;
get_header();
?>
<section class="ln-archive">
    <h1>From the bench</h1>
    <?php echo do_shortcode('[ln_recent_posts count="12"]'); ?>
</section>
<?php
get_footer();
