<?php
/**
 * Shortcode [departs_train] : affiche un tableau des prochains départs.
 *
 * Usage : [departs_train station="Charleroi-Sud" limit="6"]
 *
 * @package DepartsTrain
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Departs_Train_Shortcode {

	/**
	 * @var Departs_Train_Irail_Client
	 */
	private $client;

	/**
	 * @param Departs_Train_Irail_Client $client
	 */
	public function __construct( Departs_Train_Irail_Client $client ) {
		$this->client = $client;
	}

	/**
	 * Enregistre le shortcode auprès de WordPress.
	 */
	public function register() {
		add_shortcode( 'departs_train', array( $this, 'render' ) );
	}

	/**
	 * Callback du shortcode.
	 *
	 * @param array $atts Attributs du shortcode.
	 * @return string HTML.
	 */
	public function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'station' => '',
				'limit'   => 8,
			),
			$atts,
			'departs_train'
		);

		wp_enqueue_style( 'departs-train' );

		$result = $this->client->get_departures( $atts['station'], (int) $atts['limit'] );

		return $this->render_result( $result, $atts['station'] );
	}

	/**
	 * Transforme le résultat du client en HTML, y compris les cas d'erreur.
	 *
	 * @param array  $result  Résultat de Departs_Train_Irail_Client::get_departures().
	 * @param string $station Nom de gare demandé (pour les messages d'erreur).
	 * @return string
	 */
	public function render_result( $result, $station ) {
		if ( empty( $result['success'] ) ) {
			$message = isset( $result['error_message'] ) ? $result['error_message'] : 'Une erreur inconnue est survenue.';

			return sprintf(
				'<div class="departs-train departs-train--error"><p>%s</p></div>',
				esc_html( $message )
			);
		}

		if ( empty( $result['departures'] ) ) {
			return sprintf(
				'<div class="departs-train departs-train--empty"><p>%s</p></div>',
				esc_html( sprintf( 'Aucun départ prévu pour le moment en gare de %s.', $result['station'] ) )
			);
		}

		$rows = '';
		foreach ( $result['departures'] as $departure ) {
			$row_class = $departure['canceled'] ? ' departs-train__row--canceled' : '';
			$time      = wp_date( 'H:i', $departure['time'] );

			$delay = '';
			if ( $departure['canceled'] ) {
				$delay = '<span class="departs-train__badge departs-train__badge--canceled">Supprimé</span>';
			} elseif ( $departure['delay_minutes'] > 0 ) {
				$delay = sprintf(
					'<span class="departs-train__badge departs-train__badge--delay">+%d min</span>',
					$departure['delay_minutes']
				);
			} else {
				$delay = '<span class="departs-train__badge departs-train__badge--ontime">À l\'heure</span>';
			}

			$rows .= sprintf(
				'<tr class="departs-train__row%s"><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
				esc_attr( $row_class ),
				esc_html( $time ),
				esc_html( $departure['destination'] ),
				esc_html( $departure['platform'] ),
				$delay // Déjà échappé ci-dessus.
			);
		}

		return sprintf(
			'<div class="departs-train"><h3 class="departs-train__title">%s</h3>' .
			'<table class="departs-train__table"><thead><tr><th>Heure</th><th>Destination</th><th>Voie</th><th>Statut</th></tr></thead>' .
			'<tbody>%s</tbody></table></div>',
			esc_html( sprintf( 'Départs — %s', $result['station'] ) ),
			$rows
		);
	}
}
