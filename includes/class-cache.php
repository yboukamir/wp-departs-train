<?php
/**
 * Fine couche de cache au-dessus des transients WordPress.
 *
 * Isolée dans sa propre classe pour rester testable sans dépendre
 * de WordPress dans les tests unitaires (voir tests/CacheTest.php,
 * qui utilise un tableau PHP en mémoire à la place des transients).
 *
 * @package DepartsTrain
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Departs_Train_Cache {

	/**
	 * Stockage de repli utilisé quand WordPress n'est pas chargé
	 * (tests unitaires) : simple tableau en mémoire.
	 *
	 * @var array<string, array{value: mixed, expires: int}>
	 */
	private $memory_store = array();

	/**
	 * Indique si les fonctions de transient WordPress sont disponibles.
	 *
	 * @return bool
	 */
	private function has_wordpress() {
		return function_exists( 'get_transient' ) && function_exists( 'set_transient' );
	}

	/**
	 * Récupère une valeur en cache, ou false si absente/expirée.
	 *
	 * @param string $key Clé de cache.
	 * @return mixed|false
	 */
	public function get( $key ) {
		if ( $this->has_wordpress() ) {
			return get_transient( $key );
		}

		if ( ! isset( $this->memory_store[ $key ] ) ) {
			return false;
		}

		$entry = $this->memory_store[ $key ];
		if ( $entry['expires'] < time() ) {
			unset( $this->memory_store[ $key ] );
			return false;
		}

		return $entry['value'];
	}

	/**
	 * Enregistre une valeur en cache pour une durée donnée.
	 *
	 * @param string $key        Clé de cache.
	 * @param mixed  $value      Valeur à stocker.
	 * @param int    $ttl_seconds Durée de vie en secondes.
	 * @return bool
	 */
	public function set( $key, $value, $ttl_seconds ) {
		if ( $this->has_wordpress() ) {
			return set_transient( $key, $value, $ttl_seconds );
		}

		$this->memory_store[ $key ] = array(
			'value'   => $value,
			'expires' => time() + $ttl_seconds,
		);

		return true;
	}
}
