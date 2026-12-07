<?php
/**
 * Tests the transcript URL built for an episode.
 *
 * @package tenup_podcasting
 */

namespace tenup_podcasting\Tests\Integration;

use WP_UnitTestCase;

use function tenup_podcasting\transcripts\get_transcript_link_from_post;

/**
 * Covers get_transcript_link_from_post().
 */
class TranscriptLinkTest extends WP_UnitTestCase {

	/**
	 * Switches to pretty permalinks so podcast term links use the /podcasts/ base.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->set_permalink_structure( '/%postname%/' );
		\tenup_podcasting\create_podcasts_taxonomy();
		flush_rewrite_rules();
	}

	/**
	 * The link is the show URL followed by the episode slug and /transcript/.
	 */
	public function test_link_is_show_url_plus_episode_slug(): void {
		$show_id = self::factory()->term->create(
			array(
				'taxonomy' => 'podcasting_podcasts',
				'slug'     => 'test-podcast',
			)
		);
		$post_id = self::factory()->post->create( array( 'post_name' => 'latest-podcast' ) );
		wp_set_object_terms( $post_id, $show_id, 'podcasting_podcasts' );

		$this->assertSame(
			home_url( '/podcasts/test-podcast/latest-podcast/transcript/' ),
			get_transcript_link_from_post( $post_id )
		);
	}
}
