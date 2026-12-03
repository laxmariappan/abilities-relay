<?php
/**
 * Test-only Abilities covering each REST method and a denied permission.
 * Mapped into wp-env by .wp-env.json; never shipped with the plugin.
 */

add_action(
	'wp_abilities_api_categories_init',
	function () {
		wp_register_ability_category(
			'relay-test',
			array(
				'label'       => 'Relay test',
				'description' => 'Fixtures for Abilities Relay e2e tests.',
			)
		);
	}
);

add_action(
	'wp_abilities_api_init',
	function () {
		$fixtures = array(
			'update-note' => array( 'readonly' => false, 'destructive' => false, 'idempotent' => false ),
			'delete-note' => array( 'readonly' => false, 'destructive' => true, 'idempotent' => true ),
			'read-note'   => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
			'denied'      => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
		);

		foreach ( $fixtures as $slug => $annotations ) {
			wp_register_ability(
				'relay-test/' . $slug,
				array(
					'label'               => $slug,
					'description'         => 'Echoes its input.',
					'category'            => 'relay-test',
					'input_schema'        => array(
						'type'       => 'object',
						'properties' => array(
							'text' => array( 'type' => 'string' ),
							'flag' => array( 'type' => 'boolean' ),
							'list' => array( 'type' => 'array' ),
							'deep' => array( 'type' => 'object' ),
						),
					),
					'execute_callback'    => function ( $input ) {
						if ( isset( $input['flag'] ) ) {
							return array(
								'flag' => (bool) $input['flag'],
								'list' => $input['list'],
								'deep' => $input['deep'],
							);
						}

						return array(
							'method' => $_SERVER['REQUEST_METHOD'],
							'text'   => $input['text'] ?? null,
						);
					},
					'permission_callback' => function () use ( $slug ) {
						return 'denied' === $slug
							? new WP_Error( 'nope', 'Denied.' )
							: current_user_can( 'manage_options' );
					},
					'meta'                => array(
						'show_in_rest' => true,
						'annotations'  => $annotations,
					),
				)
			);
		}
	}
);
