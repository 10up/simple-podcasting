<?php
/**
 * Plugin Name: Simple Podcasting E2E Helpers
 * Description: Test-only support plugin for the E2E suite. Loaded only by .wp-env.test.json.
 * Version: 0.1.0
 *
 * Lives at tests/e2e-plugins/simple-podcasting-e2e-helpers/simple-podcasting-e2e-helpers.php.
 * Kept out of the release zip by the /tests entry in .distignore.
 *
 * @package tenup_podcasting
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Fixture endpoint for the onboarding status, which isn't exposed in
 * /wp/v2/settings. Specs call it with
 * requestUtils.rest( { method: 'POST', path: '/simple-podcasting-e2e/v1/onboarding', data: { status } } ).
 */
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'simple-podcasting-e2e/v1',
			'/onboarding',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
				'args'                => array(
					'status' => array(
						'type'     => 'string',
						'enum'     => array( 'no', 'in-progress', 'completed' ),
						'required' => true,
					),
				),
				'callback'            => static function ( WP_REST_Request $request ) {
					update_option( 'simple_podcasting_onboarding', $request->get_param( 'status' ) );

					return rest_ensure_response( array( 'status' => get_option( 'simple_podcasting_onboarding' ) ) );
				},
			)
		);
	}
);
