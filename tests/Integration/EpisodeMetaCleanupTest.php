<?php
/**
 * Tests that episode meta is removed when the podcast block is removed.
 *
 * @package tenup_podcasting
 */

namespace tenup_podcasting\Tests\Integration;

use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Covers delete_all_podcast_meta() and the REST save cleanup that calls it.
 */
class EpisodeMetaCleanupTest extends WP_UnitTestCase {

	/**
	 * Every meta key the plugin stores for an episode.
	 *
	 * @var string[]
	 */
	const EPISODE_META_KEYS = array(
		'podcast_url',
		'podcast_filesize',
		'podcast_duration',
		'podcast_mime',
		'podcast_captioned',
		'podcast_explicit',
		'enclosure',
		'podcast_season_number',
		'podcast_episode_number',
		'podcast_episode_type',
	);

	/**
	 * Re-registers the episode meta and resets the REST server.
	 *
	 * WP_UnitTestCase unregisters every meta key after each test, so the meta
	 * the plugin registers on init has to be registered again.
	 */
	public function set_up(): void {
		parent::set_up();

		\tenup_podcasting\register_meta();
		$GLOBALS['wp_rest_server'] = null;
	}

	/**
	 * Resets the REST server after each test.
	 */
	public function tear_down(): void {
		$GLOBALS['wp_rest_server'] = null;

		parent::tear_down();
	}

	/**
	 * Creates a post that stores a value for every episode meta key.
	 *
	 * @param string $content Post content.
	 * @return int Post ID.
	 */
	private function create_episode( string $content = '' ): int {
		$post_id = self::factory()->post->create( array( 'post_content' => $content ) );

		foreach ( self::EPISODE_META_KEYS as $meta_key ) {
			update_post_meta( $post_id, $meta_key, 'value-' . $meta_key );
		}

		return $post_id;
	}

	/**
	 * Updates a post through the REST API as an editor.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $content New post content.
	 * @return int Response status.
	 */
	private function update_via_rest( int $post_id, string $content ): int {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$request = new WP_REST_Request( 'POST', '/wp/v2/posts/' . $post_id );
		$request->set_body_params( array( 'content' => $content ) );

		return rest_do_request( $request )->get_status();
	}

	/**
	 * All episode meta is removed when the post has an episode URL.
	 */
	public function test_deletes_every_episode_meta_key_when_episode_url_exists(): void {
		$post_id = $this->create_episode();

		\tenup_podcasting\helpers\delete_all_podcast_meta( $post_id );

		foreach ( self::EPISODE_META_KEYS as $meta_key ) {
			$this->assertFalse( metadata_exists( 'post', $post_id, $meta_key ), "{$meta_key} should be deleted." );
		}
	}

	/**
	 * A post without an episode URL keeps its other meta, such as a core enclosure.
	 */
	public function test_keeps_meta_when_post_has_no_episode_url(): void {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'enclosure', "https://example.org/a.mp3\n123\naudio/mpeg" );

		\tenup_podcasting\helpers\delete_all_podcast_meta( $post_id );

		$this->assertTrue( metadata_exists( 'post', $post_id, 'enclosure' ) );
	}

	/**
	 * Saving a post without the podcast block through REST removes its episode meta.
	 */
	public function test_rest_update_without_podcast_block_deletes_episode_meta(): void {
		$post_id = $this->create_episode( '<!-- wp:podcasting/podcast {"id":1} /-->' );

		$this->assertSame( 200, $this->update_via_rest( $post_id, '<!-- wp:paragraph --><p>No episode</p><!-- /wp:paragraph -->' ) );

		foreach ( self::EPISODE_META_KEYS as $meta_key ) {
			$this->assertFalse( metadata_exists( 'post', $post_id, $meta_key ), "{$meta_key} should be deleted." );
		}
	}

	/**
	 * Saving a post that still has the podcast block keeps its episode meta.
	 */
	public function test_rest_update_with_podcast_block_keeps_episode_meta(): void {
		$post_id = $this->create_episode( '<!-- wp:podcasting/podcast {"id":1} /-->' );

		$this->assertSame( 200, $this->update_via_rest( $post_id, '<!-- wp:podcasting/podcast {"id":2} /-->' ) );

		foreach ( self::EPISODE_META_KEYS as $meta_key ) {
			$this->assertSame( 'value-' . $meta_key, get_post_meta( $post_id, $meta_key, true ) );
		}
	}

	/**
	 * Creating a post through REST never deletes meta, even without the block.
	 */
	public function test_rest_create_keeps_episode_meta_sent_with_the_post(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$request = new WP_REST_Request( 'POST', '/wp/v2/posts' );
		$request->set_body_params(
			array(
				'title'   => 'New episode',
				'content' => '<!-- wp:paragraph --><p>Draft</p><!-- /wp:paragraph -->',
				'meta'    => array( 'podcast_url' => 'https://example.org/episode.mp3' ),
			)
		);
		$response = rest_do_request( $request );

		$this->assertSame( 201, $response->get_status() );
		$this->assertSame( 'https://example.org/episode.mp3', get_post_meta( $response->get_data()['id'], 'podcast_url', true ) );
	}
}
