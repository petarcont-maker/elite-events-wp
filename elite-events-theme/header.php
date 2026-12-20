<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$is_kokpit = is_page( 'kokpit' );
?><!DOCTYPE html>
<html lang="mk">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>"/>
	<meta name="viewport" content="width=device-width, initial-scale=1"/>
	<link rel="icon" href="<?php echo esc_url( get_template_directory_uri() . '/assets/icon.svg' ); ?>" type="image/svg+xml"/>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<?php if ( ! $is_kokpit ) : ?>
<header class="nav">
	<div class="wrap nav-in">
		<button type="button" id="ee-menu-open" class="nav-menu" aria-label="Мени">
			<span class="burger"><i></i><i></i><i></i></span>
			<span>Мени</span>
		</button>
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">Elite Events</a>
		<div class="nav-right">
			<a id="ee-nav-login" class="login" href="<?php echo esc_url( home_url( '/najava' ) ); ?>">Најава</a>
			<a class="btn small" href="<?php echo esc_url( home_url( '/kalendar' ) ); ?>">Резервирај</a>
		</div>
	</div>
</header>

<div id="ee-nav-overlay" class="overlay" hidden>
	<button type="button" id="ee-menu-close" class="nav-menu overlay-close">✕ <span>Затвори</span></button>
	<nav class="overlay-links">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Почетна</a>
		<a href="<?php echo esc_url( home_url( '/#nastani' ) ); ?>">Настани</a>
		<a href="<?php echo esc_url( home_url( '/prostor' ) ); ?>">Простор</a>
		<a href="<?php echo esc_url( home_url( '/kalendar' ) ); ?>">Слободни датуми</a>
		<a href="<?php echo esc_url( home_url( '/galerija' ) ); ?>">Галерија</a>
		<a href="<?php echo esc_url( home_url( '/planer' ) ); ?>">Мој планер</a>
		<a href="<?php echo esc_url( home_url( '/kontakt' ) ); ?>">Контакт</a>
		<p class="muted" style="margin-top:30px;font-size:14px">ул. Македонија бр. 1, Скопје · +389 70 123 456</p>
	</nav>
	<div class="overlay-img" style="background-image:url(<?php echo ee_theme_img( 'nadvor.jpg' ); ?>)"></div>
</div>
<?php endif; ?>
<main>
