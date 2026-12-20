<?php
/**
 * Plugin Name: Elite Events Core
 * Plugin URI:  https://eliteevents.mk
 * Description: Целосен систем за Elite Events — база на податоци, REST API, календар на слободни датуми, клиентски онлајн планер со распоред на маси, и wp-admin Кокпит.
 * Version:     1.0.0
 * Author:      Elite Events
 * Text Domain: elite-events
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EE_CORE_VERSION', '1.0.0' );
define( 'EE_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'EE_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once EE_CORE_DIR . 'includes/class-ee-data.php';
require_once EE_CORE_DIR . 'includes/class-ee-db.php';
require_once EE_CORE_DIR . 'includes/class-ee-rest.php';
require_once EE_CORE_DIR . 'includes/class-ee-shortcodes.php';
require_once EE_CORE_DIR . 'includes/class-ee-admin.php';

/**
 * Activation: create DB tables, seed demo data, create pages, set static front page, flush rewrites.
 */
function ee_core_activate() {
	EE_DB::create_tables();
	EE_DB::seed_demo_data_if_empty();

	if ( false === get_option( 'ee_kokpit_password' ) ) {
		update_option( 'ee_kokpit_password', 'EliteEvents2026' );
	}

	ee_core_ensure_pages();
	ee_core_register_rewrites();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'ee_core_activate' );

function ee_core_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'ee_core_deactivate' );

/**
 * Register custom rewrite rules for /nastani/{slug} and /kokpit.
 */
function ee_core_register_rewrites() {
	add_rewrite_rule( '^nastani/([a-z0-9-]+)/?$', 'index.php?ee_nastan=$matches[1]', 'top' );
}
add_action( 'init', 'ee_core_register_rewrites' );

function ee_core_query_vars( $vars ) {
	$vars[] = 'ee_nastan';
	return $vars;
}
add_filter( 'query_vars', 'ee_core_query_vars' );

/**
 * Create required WordPress pages if they don't exist yet.
 */
function ee_core_ensure_pages() {
	$pages = array(
		'pocetna' => array(
			'title'   => 'Почетна',
			'content' => '',
		),
		'prostor' => array(
			'title'   => 'Простор',
			'content' => '[ee_prostor]',
		),
		'kalendar' => array(
			'title'   => 'Слободни датуми',
			'content' => '[ee_kalendar]',
		),
		'galerija' => array(
			'title'   => 'Галерија',
			'content' => '[ee_galerija]',
		),
		'najava' => array(
			'title'   => 'Најава',
			'content' => '[ee_najava]',
		),
		'planer' => array(
			'title'   => 'Мој планер',
			'content' => '[ee_planer]',
		),
		'kontakt' => array(
			'title'   => 'Контакт',
			'content' => '[ee_kontakt]',
		),
		'kokpit' => array(
			'title'   => 'Кокпит',
			'content' => '[ee_kokpit]',
		),
	);

	$home_id = 0;
	foreach ( $pages as $slug => $cfg ) {
		$existing = get_page_by_path( $slug );
		if ( ! $existing ) {
			$page_id = wp_insert_post(
				array(
					'post_title'   => $cfg['title'],
					'post_name'    => $slug,
					'post_content' => $cfg['content'],
					'post_status'  => 'publish',
					'post_type'    => 'page',
				)
			);
			if ( 'pocetna' === $slug && ! is_wp_error( $page_id ) ) {
				$home_id = (int) $page_id;
			}
		} elseif ( 'pocetna' === $slug ) {
			$home_id = (int) $existing->ID;
		}
	}

	if ( $home_id > 0 && 'page' !== get_option( 'show_on_front' ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home_id );
	}
}

/**
 * Resolve theme asset image URL (works whether theme is active or fallback).
 */
function ee_img_url( $filename ) {
	$theme_uri = get_stylesheet_directory_uri();
	return trailingslashit( $theme_uri ) . 'assets/img/' . ltrim( $filename, '/' );
}

/**
 * Enqueue frontend scripts & localized data.
 */
function ee_core_enqueue_frontend_assets() {
	$is_kokpit = is_page( 'kokpit' );

	wp_enqueue_script(
		'ee-app',
		EE_CORE_URL . 'assets/js/ee-app.js',
		array(),
		EE_CORE_VERSION,
		true
	);

	wp_localize_script(
		'ee-app',
		'EE_CONFIG',
		array(
			'restUrl'    => untrailingslashit( rest_url( 'elite-events/v1' ) ),
			'homeUrl'    => untrailingslashit( home_url( '/' ) ),
			'imgBase'    => trailingslashit( get_stylesheet_directory_uri() ) . 'assets/img/',
			'nonce'      => wp_create_nonce( 'wp_rest' ),
			'isAdmin'    => current_user_can( 'manage_options' ),
			'data'       => EE_Data::get_all_for_js(),
		)
	);

	if ( $is_kokpit ) {
		wp_enqueue_style(
			'ee-cockpit',
			EE_CORE_URL . 'assets/css/ee-cockpit.css',
			array(),
			EE_CORE_VERSION
		);
		wp_enqueue_script(
			'ee-cockpit',
			EE_CORE_URL . 'assets/js/ee-cockpit.js',
			array(),
			EE_CORE_VERSION,
			true
		);
		wp_localize_script(
			'ee-cockpit',
			'EE_COCKPIT',
			array(
				'restUrl'  => untrailingslashit( rest_url( 'elite-events/v1' ) ),
				'homeUrl'  => untrailingslashit( home_url( '/' ) ),
				'adminUrl' => admin_url( 'admin.php?page=elite-events' ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'mode'     => 'frontend',
				'data'     => EE_Data::get_all_for_js(),
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'ee_core_enqueue_frontend_assets' );

// Initialize modules
EE_REST::init();
EE_Shortcodes::init();
EE_Admin::init();
