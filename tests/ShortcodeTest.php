<?php

use PHPUnit\Framework\TestCase;

/**
 * @covers Departs_Train_Shortcode
 */
final class ShortcodeTest extends TestCase {

	private function make_shortcode() {
		// Le client n'est jamais appelé dans ces tests : on teste render_result()
		// directement avec des résultats déjà construits, pour isoler le rendu
		// HTML de la logique réseau (déjà couverte par IrailClientTest).
		$fetcher = function () {
			return null;
		};
		$client = new Departs_Train_Irail_Client( new Departs_Train_Cache(), $fetcher );

		return new Departs_Train_Shortcode( $client );
	}

	public function test_error_result_renders_error_message() {
		$shortcode = $this->make_shortcode();

		$html = $shortcode->render_result(
			array(
				'success'       => false,
				'error_code'    => 'station_not_found',
				'error_message' => 'Gare "Nulle-Part" introuvable.',
			),
			'Nulle-Part'
		);

		$this->assertStringContainsString( 'departs-train--error', $html );
		$this->assertStringContainsString( 'Gare &quot;Nulle-Part&quot; introuvable.', $html );
	}

	public function test_empty_departures_renders_empty_message() {
		$shortcode = $this->make_shortcode();

		$html = $shortcode->render_result(
			array(
				'success'    => true,
				'station'    => 'Charleroi-Sud',
				'departures' => array(),
			),
			'Charleroi-Sud'
		);

		$this->assertStringContainsString( 'departs-train--empty', $html );
		$this->assertStringContainsString( 'Charleroi-Sud', $html );
	}

	public function test_departures_are_rendered_as_table_rows() {
		$shortcode = $this->make_shortcode();

		$html = $shortcode->render_result(
			array(
				'success'    => true,
				'station'    => 'Charleroi-Sud',
				'departures' => array(
					array(
						'destination'   => 'Bruxelles-Central',
						'time'          => 1735000000,
						'platform'      => '4',
						'delay_minutes' => 0,
						'canceled'      => false,
					),
					array(
						'destination'   => 'Namur',
						'time'          => 1735000600,
						'platform'      => '2',
						'delay_minutes' => 7,
						'canceled'      => false,
					),
					array(
						'destination'   => 'Mons',
						'time'          => 1735001200,
						'platform'      => '1',
						'delay_minutes' => 0,
						'canceled'      => true,
					),
				),
			),
			'Charleroi-Sud'
		);

		$this->assertStringContainsString( '<table class="departs-train__table">', $html );
		$this->assertStringContainsString( 'Bruxelles-Central', $html );
		$this->assertStringContainsString( '+7 min', $html );
		$this->assertStringContainsString( 'departs-train__row--canceled', $html );
		$this->assertStringContainsString( 'Supprimé', $html );
		$this->assertStringContainsString( "À l'heure", $html );
	}

	/**
	 * Un nom de gare ou de destination malveillant ne doit jamais se retrouver
	 * tel quel dans le HTML généré : c'est un test de non-régression XSS.
	 */
	public function test_destination_names_are_html_escaped() {
		$shortcode = $this->make_shortcode();

		$html = $shortcode->render_result(
			array(
				'success'    => true,
				'station'    => 'Charleroi-Sud',
				'departures' => array(
					array(
						'destination'   => '<script>alert(1)</script>',
						'time'          => 1735000000,
						'platform'      => '1',
						'delay_minutes' => 0,
						'canceled'      => false,
					),
				),
			),
			'Charleroi-Sud'
		);

		$this->assertStringNotContainsString( '<script>alert(1)</script>', $html );
		$this->assertStringContainsString( '&lt;script&gt;', $html );
	}
}
