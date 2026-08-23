<?php
/**
 * Prévisualisation locale du rendu du shortcode, sans installation WordPress.
 *
 * Usage :
 *   php -S localhost:8080 -t demo demo/preview.php
 *   (ou simplement ouvrir ce script via le serveur PHP intégré)
 *
 * Utilise des données d'exemple (voir fixtures.php) : ce script ne fait
 * aucun appel réseau. Il réutilise le vrai code de rendu du plugin
 * (Departs_Train_Shortcode::render_result), donc l'aperçu est fidèle
 * à ce qui s'affiche réellement dans WordPress.
 */

// Stubs minimaux des fonctions WordPress utilisées par le rendu — voir
// tests/bootstrap.php pour la version utilisée par les tests unitaires.
define( 'ABSPATH', __DIR__ . '/' );

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function wp_date( $format, $timestamp ) {
	return date( $format, $timestamp );
}

require_once __DIR__ . '/../includes/class-cache.php';
require_once __DIR__ . '/../includes/class-irail-client.php';
require_once __DIR__ . '/../includes/class-shortcode.php';

$fixture = require __DIR__ . '/fixtures.php';

$fetcher = function () {
	return null; // Non utilisé : on court-circuite directement via render_result().
};

$client    = new Departs_Train_Irail_Client( new Departs_Train_Cache(), $fetcher );
$shortcode = new Departs_Train_Shortcode( $client );

$widget_html = $shortcode->render_result( $fixture, $fixture['station'] );
$css         = file_get_contents( __DIR__ . '/../assets/css/style.css' );

?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Aperçu — Départs de Train (iRail)</title>
<style>
	body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #F7F8F7; padding: 2.5rem; }
	<?php echo $css; ?>
</style>
</head>
<body>
<?php echo $widget_html; ?>
</body>
</html>
