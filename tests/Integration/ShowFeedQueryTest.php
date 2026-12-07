<?php
/**
 * Tests which episodes a show's feed lists.
 *
 * @package tenup_podcasting
 */

namespace tenup_podcasting\Tests\Integration;

use WP_Query;
use WP_UnitTestCase;

/**
 * Covers the feed query changes in includes/customize-feed.php.
 *
 * That file is loaded once per PHP process, on the first podcast feed
 * request, and adds its hooks when it loads. WP_UnitTestCase removes hooks
 * added during a test, so each test here runs in its own process to request
 * the feed with the plugin's hooks in place.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ShowFeedQueryTest extends WP_UnitTestCase {

	/**
	 * Creates a show with three episodes, plus a post in no show.
	 *
	 * @return int Show term ID.
	 */
	private function create_show_with_episodes(): int {
		$show_id = self::factory()->term->create(
			array(
				'taxonomy' => 'podcasting_podcasts',
				'slug'     => 'the-show',
			)
		);
		foreach ( self::factory()->post->create_many( 3 ) as $post_id ) {
			wp_set_object_terms( $post_id, $show_id, 'podcasting_podcasts' );
		}
		self::factory()->post->create();

		return $show_id;
	}

	/**
	 * Requests the show's RSS2 feed.
	 */
	private function request_feed(): void {
		$this->go_to(
			add_query_arg(
				array(
					'feed'                => 'rss2',
					'podcasting_podcasts' => 'the-show',
				),
				home_url( '/' )
			)
		);
	}

	/**
	 * The feed lists every episode in the show, up to 250, not the site's feed item limit.
	 *
	 * Proving the 250 cap itself would need 251 posts, so the query's limit is checked.
	 */
	public function test_feed_lists_show_episodes_beyond_site_limit(): void {
		$show_id = $this->create_show_with_episodes();
		update_option( 'posts_per_rss', 1 );

		$this->request_feed();

		global $wp_query;
		$this->assertSame( 250, $wp_query->get( 'posts_per_rss' ) );
		$this->assertCount( 3, $wp_query->posts );
		foreach ( $wp_query->posts as $post ) {
			$this->assertTrue( has_term( $show_id, 'podcasting_podcasts', $post ) );
		}
	}

	/**
	 * The simple_podcasting_episodes_per_page filter sets how many episodes the feed lists.
	 */
	public function test_episodes_per_page_filter_limits_feed(): void {
		$this->create_show_with_episodes();
		update_option( 'posts_per_rss', 1 );
		add_filter(
			'simple_podcasting_episodes_per_page',
			static function () {
				return 2;
			}
		);

		$this->request_feed();

		global $wp_query;
		$this->assertCount( 2, $wp_query->posts );
	}

	/**
	 * A query that isn't a feed keeps the site's own setting.
	 *
	 * The hooks in includes/customize-feed.php stay in place for the rest of
	 * the request once a podcast feed has loaded the file, so the queries that
	 * run after it pass through pre_get_posts() as well.
	 */
	public function test_query_that_is_not_a_feed_is_left_alone(): void {
		$this->create_show_with_episodes();
		update_option( 'posts_per_rss', 1 );

		// Loads includes/customize-feed.php and adds its hooks.
		$this->request_feed();
		$this->assertSame( 250, $GLOBALS['wp_query']->get( 'posts_per_rss' ) );

		$query = new WP_Query( array( 'post_type' => 'post' ) );

		$this->assertFalse( $query->is_feed() );
		$this->assertSame( '', $query->get( 'posts_per_rss' ) );
	}
}
