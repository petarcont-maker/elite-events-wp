<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ee_theme_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
}
add_action( 'after_setup_theme', 'ee_theme_setup' );

function ee_theme_assets() {
	wp_enqueue_style(
		'ee-google-fonts',
		'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400&family=Manrope:wght@400;500;600&display=swap',
		array(),
		null
	);
	wp_enqueue_style(
		'ee-theme-style',
		get_stylesheet_uri(),
		array( 'ee-google-fonts' ),
		'1.0.0'
	);
}
add_action( 'wp_enqueue_scripts', 'ee_theme_assets' );

/**
 * Route /nastani/{slug} to template-nastan.php
 */
function ee_theme_template_include( $template ) {
	$nastan = get_query_var( 'ee_nastan' );
	if ( ! empty( $nastan ) ) {
		$t = get_template_directory() . '/template-nastan.php';
		if ( file_exists( $t ) ) {
			return $t;
		}
	}
	return $template;
}
add_filter( 'template_include', 'ee_theme_template_include' );

/**
 * Hide WP Admin Bar on standalone /kokpit page for clean full-screen cockpit.
 */
function ee_theme_hide_admin_bar_on_kokpit( $show ) {
	if ( is_page( 'kokpit' ) ) {
		return false;
	}
	return $show;
}
add_filter( 'show_admin_bar', 'ee_theme_hide_admin_bar_on_kokpit' );

/**
 * Helper to resolve local theme images.
 */
function ee_theme_img( $name ) {
	return esc_url( trailingslashit( get_template_directory_uri() ) . 'assets/img/' . ltrim( $name, '/' ) );
}
