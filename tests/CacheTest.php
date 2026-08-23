<?php

use PHPUnit\Framework\TestCase;

/**
 * @covers Departs_Train_Cache
 */
final class CacheTest extends TestCase {

	public function test_get_returns_false_when_key_absent() {
		$cache = new Departs_Train_Cache();

		$this->assertFalse( $cache->get( 'absent_key' ) );
	}

	public function test_set_then_get_returns_stored_value() {
		$cache = new Departs_Train_Cache();

		$cache->set( 'station_charleroi', array( 'foo' => 'bar' ), 60 );

		$this->assertSame( array( 'foo' => 'bar' ), $cache->get( 'station_charleroi' ) );
	}

	public function test_expired_entry_is_not_returned() {
		$cache = new Departs_Train_Cache();

		// TTL de 0 seconde : expiré dès l'écriture.
		$cache->set( 'expires_immediately', 'value', -1 );

		$this->assertFalse( $cache->get( 'expires_immediately' ) );
	}

	public function test_distinct_keys_do_not_collide() {
		$cache = new Departs_Train_Cache();

		$cache->set( 'gare_a', 'Bruxelles-Central', 60 );
		$cache->set( 'gare_b', 'Charleroi-Sud', 60 );

		$this->assertSame( 'Bruxelles-Central', $cache->get( 'gare_a' ) );
		$this->assertSame( 'Charleroi-Sud', $cache->get( 'gare_b' ) );
	}
}
