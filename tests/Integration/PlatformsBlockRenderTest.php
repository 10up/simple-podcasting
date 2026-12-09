<?php
/**
 * Tests the front-end output of the Podcast Platforms block.
 *
 * @package tenup_podcasting
 */

namespace tenup_podcasting\Tests\Integration;

use WP_UnitTestCase;

use function tenup_podcasting\block\render_podcasting_platforms;

/**
 * Covers render_podcasting_platforms().
 */
class PlatformsBlockRenderTest extends WP_UnitTestCase {

	/**
	 * A show with no platform links renders nothing.
	 */
	public function test_show_without_platforms_renders_nothing(): void {
		$show_id = self::factory()->term->create( array( 'taxonomy' => 'podcasting_podcasts' ) );

		$this->assertSame( '', render_podcasting_platforms( array( 'showId' => $show_id ) ) );
	}

	/**
	 * Data provider: saved icon theme and the icon file used.
	 *
	 * @return array[]
	 */
	public function data_icon_themes(): array {
		return array(
			'No theme saved' => array( null, 'color-100.png' ),
			'Theme saved'    => array( 'black', 'black-100.png' ),
		);
	}

	/**
	 * Only platforms with a link are shown, using the show's icon theme (color by default).
	 *
	 * @dataProvider data_icon_themes
	 *
	 * @param string|null $theme Saved icon theme, or null for none.
	 * @param string      $icon  Expected icon file name.
	 */
	public function test_lists_linked_platforms_with_icon_theme( $theme, string $icon ): void {
		$show_id = self::factory()->term->create( array( 'taxonomy' => 'podcasting_podcasts' ) );
		update_term_meta(
			$show_id,
			'podcasting_platforms',
			array(
				'apple-podcasts' => 'https://podcasts.example.org/show',
				'spotify'        => '',
			)
		);
		if ( null !== $theme ) {
			update_term_meta( $show_id, 'podcasting_icon_theme', $theme );
		}

		$output = render_podcasting_platforms( array( 'showId' => $show_id ) );

		$this->assertStringContainsString( 'href="https://podcasts.example.org/show"', $output );
		$this->assertStringContainsString( 'dist/images/icons/apple-podcasts/' . $icon, $output );
		$this->assertStringNotContainsString( 'icons/spotify/', $output );
	}
}
