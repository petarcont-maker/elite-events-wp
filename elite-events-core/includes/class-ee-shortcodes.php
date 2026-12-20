<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EE_Shortcodes {

	public static function init() {
		add_shortcode( 'ee_prostor', array( __CLASS__, 'render_prostor' ) );
		add_shortcode( 'ee_kalendar', array( __CLASS__, 'render_kalendar' ) );
		add_shortcode( 'ee_galerija', array( __CLASS__, 'render_galerija' ) );
		add_shortcode( 'ee_najava', array( __CLASS__, 'render_najava' ) );
		add_shortcode( 'ee_planer', array( __CLASS__, 'render_planer' ) );
		add_shortcode( 'ee_kontakt', array( __CLASS__, 'render_kontakt' ) );
		add_shortcode( 'ee_kokpit', array( __CLASS__, 'render_kokpit' ) );
	}

	public static function render_prostor() {
		return '<div id="ee-prostor-root" class="ee-mount"></div>';
	}

	public static function render_kalendar() {
		return '<div id="ee-kalendar-root" class="ee-mount"></div>';
	}

	public static function render_galerija() {
		return '<div id="ee-galerija-root" class="ee-mount"></div>';
	}

	public static function render_najava() {
		return '<div id="ee-najava-root" class="ee-mount"></div>';
	}

	public static function render_planer() {
		return '<div id="ee-planer-root" class="ee-mount"></div>';
	}

	public static function render_kontakt() {
		return '<div id="ee-kontakt-root" class="ee-mount"></div>';
	}

	public static function render_kokpit() {
		return '<div id="ee-kokpit-root" class="ee-mount"></div>';
	}
}
