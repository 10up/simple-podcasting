<?php
/**
 * Tests which episodes the transcript page serves.
 *
 * @package tenup_podcasting
 */

namespace tenup_podcasting\Tests\Integration;

use WP_UnitTestCase;

use function tenup_podcasting\transcripts\template;

/**
 * Covers the /podcasts/<show>/<episode>/transcript/ page.
 */
class TranscriptPageTest extends WP_UnitTestCase {

	/**
	 * Show the episodes belong to.
	 *
	 * @var int
	 */
	private $show_id;

	/**
	 * Switches to pretty permalinks so the transcript rewrite rule exists, and creates a show.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->set_permalink_structure( '/%postname%/' );
		\tenup_podcasting\create_podcasts_taxonomy();
		flush_rewrite_rules();

		$this->show_id = self::factory()->term->create(
			array(
				'taxonomy' => 'podcasting_podcasts',
				'slug'     => 'the-show',
			)
		);
	}

	/**
	 * Creates an episode in the show.
	 *
	 * @param array $args Post arguments.
	 * @return int Post ID.
	 */
	private function create_episode( array $args = array() ): int {
		$post_id = self::factory()->post->create(
			array_merge(
				array(
					'post_name'   => 'the-episode',
					'post_status' => 'publish',
				),
				$args
			)
		);
		wp_set_object_terms( $post_id, $this->show_id, 'podcasting_podcasts' );

		return $post_id;
	}

	/**
	 * Requests a transcript URL and returns the template the plugin chooses.
	 *
	 * @param string $show    Show slug in the URL.
	 * @param string $episode Episode slug in the URL.
	 * @return string Template path.
	 */
	private function request_transcript( string $show = 'the-show', string $episode = 'the-episode' ): string {
		$this->go_to( home_url( "/podcasts/{$show}/{$episode}/transcript/" ) );

		return template( 'taxonomy.php' );
	}

	/**
	 * A published episode's transcript is served under its own show.
	 */
	public function test_published_episode_transcript_is_served(): void {
		$this->create_episode();

		$this->assertSame( PODCASTING_PATH . 'templates/transcript.php', $this->request_transcript() );
		$this->assertFalse( is_404() );
	}

	/**
	 * An episode is not served under a show it doesn't belong to.
	 */
	public function test_episode_is_not_served_under_another_show(): void {
		$this->create_episode();
		self::factory()->term->create(
			array(
				'taxonomy' => 'podcasting_podcasts',
				'slug'     => 'other-show',
			)
		);

		$this->assertNotSame( PODCASTING_PATH . 'templates/transcript.php', $this->request_transcript( 'other-show' ) );
		$this->assertTrue( is_404() );
	}

	/**
	 * Data provider: episodes a logged-out visitor may not read.
	 *
	 * @return array[]
	 */
	public function data_unreadable_episodes(): array {
		return array(
			'Draft'              => array( array( 'post_status' => 'draft' ) ),
			'Private'            => array( array( 'post_status' => 'private' ) ),
			'Password-protected' => array( array( 'post_password' => 'secret' ) ),
		);
	}

	/**
	 * Logged-out visitors get a 404 for episodes they may not read.
	 *
	 * @dataProvider data_unreadable_episodes
	 *
	 * @param array $args Post arguments for the episode.
	 */
	public function test_logged_out_visitor_gets_404_for_unreadable_episode( array $args ): void {
		$this->create_episode( $args );
		wp_set_current_user( 0 );

		$this->assertNotSame( PODCASTING_PATH . 'templates/transcript.php', $this->request_transcript() );
		$this->assertTrue( is_404() );
	}

	/**
	 * The author of a private episode can read its transcript.
	 */
	public function test_author_can_read_private_episode_transcript(): void {
		$author_id = self::factory()->user->create( array( 'role' => 'author' ) );
		$this->create_episode(
			array(
				'post_status' => 'private',
				'post_author' => $author_id,
			)
		);
		wp_set_current_user( $author_id );

		$this->assertSame( PODCASTING_PATH . 'templates/transcript.php', $this->request_transcript() );
	}
}
