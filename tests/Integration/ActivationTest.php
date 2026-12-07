<?php
/**
 * Tests the onboarding status set when the plugin is activated.
 *
 * @package tenup_podcasting
 */

namespace tenup_podcasting\Tests\Integration;

use WP_UnitTestCase;

use function tenup_podcasting\activate_plugin;

/**
 * Covers activate_plugin().
 */
class ActivationTest extends WP_UnitTestCase {

	/**
	 * Data provider: existing status, whether a show exists, and the status after activation.
	 *
	 * @return array[]
	 */
	public function data_activation(): array {
		return array(
			'First activation, no shows'        => array( null, false, 'no' ),
			'First activation, shows exist'     => array( null, true, 'completed' ),
			'Onboarding started, no shows'      => array( 'in-progress', false, 'in-progress' ),
			'Onboarding started, a show exists' => array( 'in-progress', true, 'completed' ),
			'Onboarding finished, no shows'     => array( 'completed', false, 'completed' ),
		);
	}

	/**
	 * Activation starts onboarding only on a site with no shows and no earlier status.
	 *
	 * @dataProvider data_activation
	 *
	 * @param string|null $status    Status before activation, or null for none.
	 * @param bool        $has_shows Whether a show exists.
	 * @param string      $expected  Status after activation.
	 */
	public function test_activation_sets_onboarding_status( $status, bool $has_shows, string $expected ): void {
		delete_option( 'simple_podcasting_onboarding' );
		if ( null !== $status ) {
			update_option( 'simple_podcasting_onboarding', $status );
		}
		if ( $has_shows ) {
			self::factory()->term->create( array( 'taxonomy' => 'podcasting_podcasts' ) );
		}

		activate_plugin();

		$this->assertSame( $expected, get_option( 'simple_podcasting_onboarding' ) );
	}
}
