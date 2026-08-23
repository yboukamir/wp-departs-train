<?php
/**
 * Bootstrap des tests unitaires.
 *
 * Ces tests n'ont volontairement PAS besoin d'une installation WordPress
 * complète : les classes du plugin isolent leur logique métier (parsing,
 * cache, gestion d'erreurs) derrière des points d'injection (fetcher HTTP,
 * fallback mémoire du cache), ce qui permet de les tester en PHP pur.
 *
 * On définit ici uniquement les quelques fonctions WordPress utilisées
 * par le rendu HTML (échappement, dates), avec un comportement fidèle
 * à l'original.
 */

define( 'ABSPATH', __DIR__ . '/' );

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'wp_date' ) ) {
	function wp_date( $format, $timestamp ) {
		return gmdate( $format, $timestamp );
	}
}

if ( ! function_exists( 'shortcode_atts' ) ) {
	function shortcode_atts( $defaults, $atts, $shortcode = '' ) {
		$atts = (array) $atts;
		$out  = array();
		foreach ( $defaults as $key => $default ) {
			$out[ $key ] = array_key_exists( $key, $atts ) ? $atts[ $key ] : $default;
		}
		return $out;
	}
}

if ( ! function_exists( 'add_shortcode' ) ) {
	function add_shortcode( $tag, $callback ) {
		// No-op dans les tests : on appelle render()/render_result() directement.
		return true;
	}
}

if ( ! function_exists( 'wp_enqueue_style' ) ) {
	function wp_enqueue_style( ...$args ) {
		// No-op dans les tests.
		return true;
	}
}

require_once __DIR__ . '/../includes/class-cache.php';
require_once __DIR__ . '/../includes/class-irail-client.php';
require_once __DIR__ . '/../includes/class-shortcode.php';
