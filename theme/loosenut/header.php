<?php defined('ABSPATH') || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="ln-skip" href="#content">Skip to content</a>
<header class="ln-top">
    <a class="ln-top__mark" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Loosenut Bike Clinic, home">Loosenut</a>
    <button class="ln-top__menu" type="button" aria-expanded="false" aria-controls="ln-nav">Menu</button>
    <nav id="ln-nav" class="ln-top__nav" aria-label="Main">
        <?php
        wp_nav_menu([
            'theme_location' => 'primary',
            'container'      => false,
            'menu_class'     => 'ln-top__links',
            'depth'          => 1,
            'fallback_cb'    => false,
        ]);
        ?>
        <a class="ln-top__book" href="<?php echo esc_url(home_url('/book/')); ?>">Book a drop-off</a>
    </nav>
</header>
<script>document.documentElement.style.setProperty('--ln-top-h',document.querySelector('.ln-top').offsetHeight+'px')</script>
<main id="content" class="ln-main">
