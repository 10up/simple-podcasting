<?php
/**
 * Tests the Latest Podcast Episode query variation.
 *
 * @package tenup_podcasting
 */

namespace tenup_podcasting\Tests\Integration;

use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Covers latest_episode_check(), latest_episode_query_loop() and latest_episode_query_api().
 */
class LatestEpisodeQueryTest extends WP_UnitTestCase {

	/**
	 * Older post that is an episode in a show.
	 *
	 * @var int
	 */
	private $episode_id;

	/**
	 * Creates an episode and a newer post that is in no show.
	 */
	public function set_up(): void {
		parent::set_up();

		$GLOBALS['wp_rest_server'] = null;

		$show_id          = self::factory()->term->create( array( 'taxonomy' => 'podcasting_podcasts' ) );
		$this->episode_id = self::factory()->post->create(
			array(
				'post_title' => 'The Episode',
				'post_date'  => '2026-01-01 00:00:00',
			)
		);
		wp_set_object_terms( $this->episode_id, $show_id, 'podcasting_podcasts' );
		self::factory()->post->create(
			array(
				'post_title' => 'Newer Article',
				'post_date'  => '2026-02-01 00:00:00',
			)
		);
	}

	/**
	 * Resets the REST server after each test.
	 */
	public function tear_down(): void {
		$GLOBALS['wp_rest_server'] = null;

		parent::tear_down();
	}

	/**
	 * On the front end the variation lists only the newest post that is in a show.
	 */
	public function test_front_end_lists_newest_episode_only(): void {
		$output = do_blocks(
			'<!-- wp:query {"queryId":1,"query":{"perPage":10,"postType":"post","inherit":false},"namespace":"podcasting/latest-episode"} -->' .
			'<div class="wp-block-query"><!-- wp:post-template --><!-- wp:post-title /--><!-- /wp:post-template --></div>' .
			'<!-- /wp:query -->'
		);

		$this->assertStringContainsString( 'The Episode', $output );
		$this->assertStringNotContainsString( 'Newer Article', $output );
	}

	/**
	 * In the editor, the REST posts query with podcastingQuery=not_empty returns only the newest episode.
	 */
	public function test_editor_query_returns_newest_episode_only(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$request = new WP_REST_Request( 'GET', '/wp/v2/posts' );
		$request->set_query_params( array( 'podcastingQuery' => 'not_empty' ) );
		$response = rest_do_request( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( array( $this->episode_id ), wp_list_pluck( $response->get_data(), 'id' ) );
	}
}
