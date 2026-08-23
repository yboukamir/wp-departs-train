<?php

use PHPUnit\Framework\TestCase;

/**
 * @covers Departs_Train_Irail_Client
 *
 * Chaque scénario d'échec réel (gare inconnue, API en panne, réponse
 * malformée) est testé explicitement plutôt que supposé géré — c'est
 * la même logique que pour la version JavaScript de cet outil : un
 * cas d'erreur non testé est un cas d'erreur non garanti.
 */
final class IrailClientTest extends TestCase {

	public function test_empty_station_name_returns_error_without_http_call() {
		$fetcher_was_called = false;
		$fetcher             = function () use ( &$fetcher_was_called ) {
			$fetcher_was_called = true;
			return null;
		};

		$client = new Departs_Train_Irail_Client( new Departs_Train_Cache(), $fetcher );
		$result = $client->get_departures( '   ' );

		$this->assertFalse( $result['success'] );
		$this->assertSame( 'empty_station', $result['error_code'] );
		$this->assertFalse( $fetcher_was_called, 'Une gare vide ne doit déclencher aucun appel réseau.' );
	}

	public function test_network_failure_returns_network_error() {
		$fetcher = function () {
			return null; // Simule un timeout, une panne DNS, un réseau coupé.
		};

		$client = new Departs_Train_Irail_Client( new Departs_Train_Cache(), $fetcher );
		$result = $client->get_departures( 'Charleroi-Sud' );

		$this->assertFalse( $result['success'] );
		$this->assertSame( 'network_error', $result['error_code'] );
	}

	public function test_unknown_station_returns_station_not_found() {
		$fetcher = function () {
			return array( 'code' => 404, 'body' => '' );
		};

		$client = new Departs_Train_Irail_Client( new Departs_Train_Cache(), $fetcher );
		$result = $client->get_departures( 'Gare-Qui-Nexiste-Pas' );

		$this->assertFalse( $result['success'] );
		$this->assertSame( 'station_not_found', $result['error_code'] );
	}

	public function test_server_error_returns_api_error() {
		$fetcher = function () {
			return array( 'code' => 500, 'body' => '' );
		};

		$client = new Departs_Train_Irail_Client( new Departs_Train_Cache(), $fetcher );
		$result = $client->get_departures( 'Charleroi-Sud' );

		$this->assertFalse( $result['success'] );
		$this->assertSame( 'api_error', $result['error_code'] );
	}

	public function test_malformed_json_returns_invalid_response() {
		$fetcher = function () {
			return array( 'code' => 200, 'body' => 'ceci n\'est pas du json' );
		};

		$client = new Departs_Train_Irail_Client( new Departs_Train_Cache(), $fetcher );
		$result = $client->get_departures( 'Charleroi-Sud' );

		$this->assertFalse( $result['success'] );
		$this->assertSame( 'invalid_response', $result['error_code'] );
	}

	public function test_response_missing_expected_fields_returns_invalid_response() {
		$fetcher = function () {
			return array( 'code' => 200, 'body' => json_encode( array( 'foo' => 'bar' ) ) );
		};

		$client = new Departs_Train_Irail_Client( new Departs_Train_Cache(), $fetcher );
		$result = $client->get_departures( 'Charleroi-Sud' );

		$this->assertFalse( $result['success'] );
		$this->assertSame( 'invalid_response', $result['error_code'] );
	}

	public function test_successful_response_with_multiple_departures_is_parsed() {
		$body = json_encode(
			array(
				'stationinfo' => array( 'name' => 'Charleroi-Sud' ),
				'departures'  => array(
					'departure' => array(
						array(
							'station'  => 'Bruxelles-Central',
							'time'     => 1735000000,
							'platform' => '4',
							'delay'    => 0,
							'canceled' => '0',
						),
						array(
							'station'  => 'Namur',
							'time'     => 1735000600,
							'platform' => '2',
							'delay'    => 300, // 5 minutes, en secondes.
							'canceled' => '0',
						),
						array(
							'station'  => 'Mons',
							'time'     => 1735001200,
							'platform' => '1',
							'delay'    => 0,
							'canceled' => '1',
						),
					),
				),
			)
		);

		$fetcher = function () use ( $body ) {
			return array( 'code' => 200, 'body' => $body );
		};

		$client = new Departs_Train_Irail_Client( new Departs_Train_Cache(), $fetcher );
		$result = $client->get_departures( 'Charleroi-Sud' );

		$this->assertTrue( $result['success'] );
		$this->assertSame( 'Charleroi-Sud', $result['station'] );
		$this->assertCount( 3, $result['departures'] );

		$this->assertSame( 'Bruxelles-Central', $result['departures'][0]['destination'] );
		$this->assertSame( 0, $result['departures'][0]['delay_minutes'] );
		$this->assertFalse( $result['departures'][0]['canceled'] );

		$this->assertSame( 5, $result['departures'][1]['delay_minutes'] );

		$this->assertTrue( $result['departures'][2]['canceled'] );
	}

	public function test_single_departure_object_is_normalized_to_array() {
		// L'API iRail retourne un objet (pas un tableau) quand il n'y a qu'un seul départ.
		$body = json_encode(
			array(
				'stationinfo' => array( 'name' => 'Erquelinnes' ),
				'departures'  => array(
					'departure' => array(
						'station'  => 'Charleroi-Sud',
						'time'     => 1735000000,
						'platform' => '1',
						'delay'    => 0,
						'canceled' => '0',
					),
				),
			)
		);

		$fetcher = function () use ( $body ) {
			return array( 'code' => 200, 'body' => $body );
		};

		$client = new Departs_Train_Irail_Client( new Departs_Train_Cache(), $fetcher );
		$result = $client->get_departures( 'Erquelinnes' );

		$this->assertTrue( $result['success'] );
		$this->assertCount( 1, $result['departures'] );
		$this->assertSame( 'Charleroi-Sud', $result['departures'][0]['destination'] );
	}

	public function test_limit_is_respected() {
		$departures = array();
		for ( $i = 0; $i < 10; $i++ ) {
			$departures[] = array(
				'station'  => 'Destination ' . $i,
				'time'     => 1735000000 + $i,
				'platform' => (string) $i,
				'delay'    => 0,
				'canceled' => '0',
			);
		}

		$body = json_encode(
			array(
				'stationinfo' => array( 'name' => 'Charleroi-Sud' ),
				'departures'  => array( 'departure' => $departures ),
			)
		);

		$fetcher = function () use ( $body ) {
			return array( 'code' => 200, 'body' => $body );
		};

		$client = new Departs_Train_Irail_Client( new Departs_Train_Cache(), $fetcher );
		$result = $client->get_departures( 'Charleroi-Sud', 3 );

		$this->assertCount( 3, $result['departures'] );
	}

	public function test_successful_result_is_cached_and_http_is_called_only_once() {
		$call_count = 0;
		$body        = json_encode(
			array(
				'stationinfo' => array( 'name' => 'Charleroi-Sud' ),
				'departures'  => array(
					'departure' => array(
						array(
							'station'  => 'Namur',
							'time'     => 1735000000,
							'platform' => '2',
							'delay'    => 0,
							'canceled' => '0',
						),
					),
				),
			)
		);

		$fetcher = function () use ( $body, &$call_count ) {
			$call_count++;
			return array( 'code' => 200, 'body' => $body );
		};

		$client = new Departs_Train_Irail_Client( new Departs_Train_Cache(), $fetcher );

		$first  = $client->get_departures( 'Charleroi-Sud' );
		$second = $client->get_departures( 'Charleroi-Sud' );

		$this->assertSame( $first, $second );
		$this->assertSame( 1, $call_count, "Le second appel doit être servi depuis le cache, pas relancer l'API." );
	}
}
