<?php
/**
 * Tests which admin menu is highlighted on the podcast screens.
 *
 * @package tenup_podcasting
 */

namespace tenup_podcasting\Tests\Integration;

use WP_UnitTestCase;

/**
 * Covers filter_parent_file().
 */
class AdminMenuParentTest extends WP_UnitTestCase {

	/**
	 * Restores the front-end screen after each test.
	 */
	public function tear_down(): void {
		unset( $_REQUEST['taxonomy'], $GLOBALS['hook_suffix'] );
		set_current_screen( 'front' );

		parent::tear_down();
	}

	/**
	 * Data provider: screen base, taxonomy and the expected parent file.
	 *
	 * @return array[]
	 */
	public function data_screens(): array {
		$podcasts_menu = 'edit-tags.php?taxonomy=podcasting_podcasts&amp;podcasts=true';

		return array(
			'Podcast list screen'           => array( 'edit-tags', 'podcasting_podcasts', $podcasts_menu ),
			'Podcast edit screen'           => array( 'term', 'podcasting_podcasts', $podcasts_menu ),
			'Posts screen filtered by show' => array( 'edit', 'podcasting_podcasts', 'original.php' ),
			'Category list screen'          => array( 'edit-tags', 'category', 'original.php' ),
			'Posts screen'                  => array( 'edit', '', 'original.php' ),
		);
	}

	/**
	 * The Podcasts top-level menu is the parent only on the podcast taxonomy screens.
	 *
	 * @dataProvider data_screens
	 *
	 * @param string $base     Screen base (edit-tags, term, edit).
	 * @param string $taxonomy Taxonomy shown on the screen.
	 * @param string $expected Expected parent file.
	 */
	public function test_parent_file_for_screen( string $base, string $taxonomy, string $expected ): void {
		// Same globals wp-admin sets when loading edit-tags.php or term.php.
		$GLOBALS['hook_suffix'] = $base . '.php';
		if ( $taxonomy ) {
			$_REQUEST['taxonomy'] = $taxonomy;
		}
		set_current_screen();

		$this->assertSame( $taxonomy, get_current_screen()->taxonomy );
		$this->assertSame( $expected, apply_filters( 'parent_file', 'original.php' ) );
	}
}
