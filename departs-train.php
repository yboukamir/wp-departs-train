<?php
/**
 * Plugin Name:       Départs de Train (iRail)
 * Plugin URI:        https://github.com/yboukamir/wp-departs-train
 * Description:       Affiche les prochains départs de train en temps réel pour une gare belge, via l'API publique iRail (SNCB). Shortcode simple, cache intégré, gestion fine des erreurs.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Yassine Boukamir
 * Author URI:        https://boukamir.be
 * License:            MIT
 * License URI:        https://opensource.org/licenses/MIT
 * Text Domain:        departs-train
 *
 * @package DepartsTrain
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Accès direct interdit.
}

define( 'DEPARTS_TRAIN_VERSION', '1.0.0' );
define( 'DEPARTS_TRAIN_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DEPARTS_TRAIN_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once DEPARTS_TRAIN_PLUGIN_DIR . 'includes/class-irail-client.php';
require_once DEPARTS_TRAIN_PLUGIN_DIR . 'includes/class-cache.php';
require_once DEPARTS_TRAIN_PLUGIN_DIR . 'includes/class-shortcode.php';

/**
 * Initialise le plugin : enregistre le shortcode et les assets.
 */
function departs_train_init() {
	$cache    = new Departs_Train_Cache();
	$client   = new Departs_Train_Irail_Client( $cache );
	$shortcode = new Departs_Train_Shortcode( $client );
	$shortcode->register();
}
add_action( 'plugins_loaded', 'departs_train_init' );

/**
 * Charge la feuille de style du plugin uniquement quand le shortcode est utilisé.
 */
function departs_train_enqueue_assets() {
	wp_register_style(
		'departs-train',
		DEPARTS_TRAIN_PLUGIN_URL . 'assets/css/style.css',
		array(),
		DEPARTS_TRAIN_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'departs_train_enqueue_assets' );
