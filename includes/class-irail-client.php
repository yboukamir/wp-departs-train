<?php
/**
 * Client pour l'API publique iRail (SNCB) — liveboard des départs par gare.
 *
 * La logique HTTP réelle est isolée derrière un "fetcher" injectable :
 * en production, il utilise wp_remote_get() ; dans les tests unitaires,
 * on injecte un faux fetcher qui simule les réponses de l'API, y compris
 * ses pannes, sans jamais toucher le réseau. C'est cette isolation qui
 * rend la gestion d'erreurs vérifiable automatiquement.
 *
 * @package DepartsTrain
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Departs_Train_Irail_Client {

	const API_BASE   = 'https://api.irail.be/v1/liveboard/';
	const CACHE_TTL  = 60; // secondes — les données live ne doivent pas être mises en cache trop longtemps.
	const HTTP_TIMEOUT = 8; // secondes.

	/**
	 * @var Departs_Train_Cache
	 */
	private $cache;

	/**
	 * Fonction de récupération HTTP : function(string $url, int $timeout): array|null
	 * Retourne ['code' => int, 'body' => string] ou null en cas d'échec réseau (timeout, DNS, etc.).
	 *
	 * @var callable
	 */
	private $fetcher;

	/**
	 * @param Departs_Train_Cache $cache   Couche de cache.
	 * @param callable|null       $fetcher Fetcher HTTP injectable (pour les tests). Par défaut : wp_remote_get.
	 */
	public function __construct( Departs_Train_Cache $cache, callable $fetcher = null ) {
		$this->cache   = $cache;
		$this->fetcher = $fetcher ?: array( $this, 'default_fetcher' );
	}

	/**
	 * Fetcher par défaut, basé sur wp_remote_get (utilisé hors tests).
	 *
	 * @param string $url URL à interroger.
	 * @param int    $timeout Timeout en secondes.
	 * @return array{code: int, body: string}|null
	 */
	private function default_fetcher( $url, $timeout ) {
		if ( ! function_exists( 'wp_remote_get' ) ) {
			return null;
		}

		$response = wp_remote_get( $url, array( 'timeout' => $timeout ) );

		if ( is_wp_error( $response ) ) {
			return null;
		}

		return array(
			'code' => (int) wp_remote_retrieve_response_code( $response ),
			'body' => (string) wp_remote_retrieve_body( $response ),
		);
	}

	/**
	 * Récupère les prochains départs pour une gare donnée.
	 *
	 * @param string $station Nom de la gare (ex: "Charleroi-Sud").
	 * @param int    $limit   Nombre maximum de départs à retourner.
	 * @return array{
	 *     success: bool,
	 *     station?: string,
	 *     departures?: array<int, array{destination: string, time: int, platform: string, delay_minutes: int, canceled: bool}>,
	 *     error_code?: string,
	 *     error_message?: string
	 * }
	 */
	public function get_departures( $station, $limit = 8 ) {
		$station = trim( (string) $station );

		if ( '' === $station ) {
			return $this->error( 'empty_station', "Aucun nom de gare n'a été fourni." );
		}

		$cache_key = 'departs_train_' . md5( strtolower( $station ) . '_' . $limit );
		$cached    = $this->cache->get( $cache_key );

		if ( false !== $cached ) {
			return $cached;
		}

		$url = self::API_BASE . '?station=' . rawurlencode( $station ) . '&format=json&lang=fr';

		$response = call_user_func( $this->fetcher, $url, self::HTTP_TIMEOUT );

		if ( null === $response ) {
			// Panne réseau : API injoignable, timeout, DNS, etc.
			return $this->error(
				'network_error',
				"Impossible de contacter l'API iRail pour le moment. Réessaie dans quelques instants."
			);
		}

		if ( 404 === $response['code'] ) {
			return $this->error(
				'station_not_found',
				sprintf( 'Gare "%s" introuvable. Vérifie l\'orthographe (ex : "Charleroi-Sud", "Bruxelles-Central").', $station )
			);
		}

		if ( $response['code'] < 200 || $response['code'] >= 300 ) {
			return $this->error(
				'api_error',
				sprintf( "L'API iRail a répondu avec une erreur (code %d).", $response['code'] )
			);
		}

		$data = json_decode( $response['body'], true );

		if ( ! is_array( $data ) || ! isset( $data['stationinfo']['name'], $data['departures']['departure'] ) ) {
			return $this->error(
				'invalid_response',
				"La réponse de l'API iRail est dans un format inattendu."
			);
		}

		$raw_departures = $data['departures']['departure'];
		// Quand il n'y a qu'un seul départ, iRail retourne un objet plutôt qu'un tableau.
		if ( isset( $raw_departures['station'] ) ) {
			$raw_departures = array( $raw_departures );
		}

		$departures = array();
		foreach ( array_slice( $raw_departures, 0, max( 1, (int) $limit ) ) as $item ) {
			$departures[] = array(
				'destination'   => isset( $item['station'] ) ? (string) $item['station'] : '?',
				'time'          => isset( $item['time'] ) ? (int) $item['time'] : 0,
				'platform'      => isset( $item['platform'] ) ? (string) $item['platform'] : '?',
				'delay_minutes' => isset( $item['delay'] ) ? (int) round( $item['delay'] / 60 ) : 0,
				'canceled'      => ! empty( $item['canceled'] ),
			);
		}

		$result = array(
			'success'    => true,
			'station'    => (string) $data['stationinfo']['name'],
			'departures' => $departures,
		);

		$this->cache->set( $cache_key, $result, self::CACHE_TTL );

		return $result;
	}

	/**
	 * Construit une réponse d'erreur standardisée.
	 *
	 * @param string $code    Code d'erreur machine-readable.
	 * @param string $message Message lisible en français.
	 * @return array{success: bool, error_code: string, error_message: string}
	 */
	private function error( $code, $message ) {
		return array(
			'success'       => false,
			'error_code'    => $code,
			'error_message' => $message,
		);
	}
}
