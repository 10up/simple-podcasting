<?php
/**
 * Tests saving episode details from the classic editor meta box.
 *
 * @package tenup_podcasting
 */

namespace tenup_podcasting\Tests\Integration;

use WP_UnitTestCase;

use function tenup_podcasting\save_meta_box;

/**
 * Covers save_meta_box().
 */
class EpisodeMetaBoxSaveTest extends WP_UnitTestCase {

	/**
	 * Episode being saved.
	 *
	 * @var int
	 */
	private $post_id;

	/**
	 * Loads the meta box the way wp-admin does once a show exists, and creates an episode.
	 */
	public function set_up(): void {
		parent::set_up();

		\tenup_podcasting\register_meta();
		self::factory()->term->create( array( 'taxonomy' => 'podcasting_podcasts' ) );
		\tenup_podcasting\setup_edit_screen();

		$this->post_id = self::factory()->post->create();
	}

	/**
	 * Clears the submitted form.
	 */
	public function tear_down(): void {
		$_POST = array();

		parent::tear_down();
	}

	/**
	 * Submits the meta box as the given user.
	 *
	 * @param int   $user_id User ID.
	 * @param array $fields  Submitted meta box fields.
	 * @param bool  $token   Whether to include a valid form token.
	 */
	private function save_as( int $user_id, array $fields, bool $token = true ): void {
		wp_set_current_user( $user_id );

		$_POST = $fields;
		if ( $token ) {
			$_POST['simple-podcasting'] = wp_create_nonce( plugin_basename( PODCASTING_PATH . 'includes/post-meta-box.php' ) );
		}

		save_meta_box( $this->post_id );
	}

	/**
	 * Returns an editor's user ID.
	 *
	 * @return int User ID.
	 */
	private function editor(): int {
		return self::factory()->user->create( array( 'role' => 'editor' ) );
	}

	/**
	 * Data provider: submitted explicit value and what is saved.
	 *
	 * @return array[]
	 */
	public function data_explicit_values(): array {
		return array(
			'yes'          => array( 'yes', 'yes' ),
			'clean'        => array( 'clean', 'clean' ),
			'Unknown'      => array( 'maybe', 'no' ),
			'Not provided' => array( null, 'no' ),
		);
	}

	/**
	 * Only yes, no and clean are saved as the explicit rating; anything else saves "no".
	 *
	 * @dataProvider data_explicit_values
	 *
	 * @param string|null $submitted Submitted value, or null to leave the field out.
	 * @param string      $expected  Saved value.
	 */
	public function test_explicit_rating_is_limited_to_known_values( $submitted, string $expected ): void {
		$this->save_as( $this->editor(), null === $submitted ? array() : array( 'podcast_explicit_content' => $submitted ) );

		$this->assertSame( $expected, get_post_meta( $this->post_id, 'podcast_explicit', true ) );
	}

	/**
	 * Data provider: submitted episode type and what is saved.
	 *
	 * @return array[]
	 */
	public function data_episode_types(): array {
		return array(
			'trailer' => array( 'trailer', 'trailer' ),
			'bonus'   => array( 'bonus', 'bonus' ),
			'Unknown' => array( 'teaser', '' ),
		);
	}

	/**
	 * Only the four episode types are saved; anything else saves an empty type.
	 *
	 * @dataProvider data_episode_types
	 *
	 * @param string $submitted Submitted value.
	 * @param string $expected  Saved value.
	 */
	public function test_episode_type_is_limited_to_known_values( string $submitted, string $expected ): void {
		$this->save_as( $this->editor(), array( 'podcast_episode_type' => $submitted ) );

		$this->assertSame( $expected, get_post_meta( $this->post_id, 'podcast_episode_type', true ) );
	}

	/**
	 * A checked closed-captioned box saves 1, an unchecked one saves 0.
	 */
	public function test_closed_captioned_checkbox_saves_one_or_zero(): void {
		$this->save_as( $this->editor(), array( 'podcast_closed_captioned' => 'on' ) );
		$this->assertSame( '1', get_post_meta( $this->post_id, 'podcast_captioned', true ) );

		$this->save_as( $this->editor(), array() );
		$this->assertSame( '0', get_post_meta( $this->post_id, 'podcast_captioned', true ) );
	}

	/**
	 * An enclosure URL stores the file details and the core enclosure.
	 */
	public function test_enclosure_url_stores_file_details(): void {
		$url = 'https://simple-podcasting.test/episode.mp3';
		add_filter(
			'pre_http_request',
			function ( $preempt, $args, $request_url ) use ( $url ) {
				$this->assertSame( $url, $request_url, 'Only the enclosure URL may be requested.' );
				if ( ! empty( $args['stream'] ) ) {
					copy( dirname( __DIR__ ) . '/e2e/fixtures/example.mp3', $args['filename'] );
				}

				return array(
					'headers'  => array(
						'content-length' => '42000',
						'content-type'   => 'audio/mpeg',
					),
					'body'     => '',
					'response' => array(
						'code'    => 200,
						'message' => 'OK',
					),
					'cookies'  => array(),
					'filename' => $args['filename'] ?? null,
				);
			},
			10,
			3
		);

		$this->save_as( $this->editor(), array( 'podcast_enclosure_url' => $url ) );

		$this->assertSame( $url, get_post_meta( $this->post_id, 'podcast_url', true ) );
		$this->assertSame( '42000', get_post_meta( $this->post_id, 'podcast_filesize', true ) );
		$this->assertSame( 'audio/mpeg', get_post_meta( $this->post_id, 'podcast_mime', true ) );
		$this->assertSame( "{$url}\n42000\naudio/mpeg", get_post_meta( $this->post_id, 'enclosure', true ) );
	}

	/**
	 * Data provider: submissions that must not change the episode.
	 *
	 * @return array[]
	 */
	public function data_refused_submissions(): array {
		return array(
			'Contributor editing another user\'s post' => array( 'contributor', true ),
			'Editor without a token'                   => array( 'editor', false ),
		);
	}

	/**
	 * Episode details are saved only by users who can edit the post, with the form's token.
	 *
	 * @dataProvider data_refused_submissions
	 *
	 * @param string $role  User role.
	 * @param bool   $token Whether to include a valid form token.
	 */
	public function test_refused_submission_saves_nothing( string $role, bool $token ): void {
		$this->save_as(
			self::factory()->user->create( array( 'role' => $role ) ),
			array(
				'podcast_explicit_content' => 'yes',
				'podcast_season_number'    => '2',
			),
			$token
		);

		$this->assertFalse( metadata_exists( 'post', $this->post_id, 'podcast_explicit' ) );
		$this->assertFalse( metadata_exists( 'post', $this->post_id, 'podcast_season_number' ) );
	}
}
