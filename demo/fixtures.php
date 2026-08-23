<?php
/**
 * Données d'exemple utilisées uniquement par demo/preview.php.
 *
 * Ce fichier ne fait pas partie du plugin : il sert à prévisualiser le
 * rendu du shortcode sans installation WordPress complète, en particulier
 * pour produire une capture d'écran de référence. Les horaires et retards
 * sont fictifs.
 */

return array(
	'success'    => true,
	'station'    => 'Charleroi-Sud',
	'departures' => array(
		array(
			'destination'   => 'Bruxelles-Central',
			'time'          => time() + 6 * 60,
			'platform'      => '4',
			'delay_minutes' => 0,
			'canceled'      => false,
		),
		array(
			'destination'   => 'Namur',
			'time'          => time() + 14 * 60,
			'platform'      => '2',
			'delay_minutes' => 5,
			'canceled'      => false,
		),
		array(
			'destination'   => 'Mons',
			'time'          => time() + 22 * 60,
			'platform'      => '1',
			'delay_minutes' => 0,
			'canceled'      => true,
		),
		array(
			'destination'   => 'Erquelinnes',
			'time'          => time() + 31 * 60,
			'platform'      => '3',
			'delay_minutes' => 2,
			'canceled'      => false,
		),
	),
);
