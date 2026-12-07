<?php
/**
 * Tests saving show settings from the podcast term screens.
 *
 * @package tenup_podcasting
 */

namespace tenup_podcasting\Tests\Integration;

use WP_UnitTestCase;

/**
 * Covers save_podcasting_term_meta(), which runs when a show is created or edited.
 */
class ShowSettingsSaveTest extends WP_UnitTestCase {

	/**
	 * Show being edited.
	 *
	 * @var int
	 */
	private $show_id;

	/**
	 * Creates the show to edit.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->show_id = self::factory()->term->create( array( 'taxonomy' => 'podcasting_podcasts' ) );
	}

	/**
	 * Clears the submitted form.
	 */
	public function tear_down(): void {
		$_POST = array();

		parent::tear_down();
	}

	/**
	 * Submits the term edit form as the given role.
	 *
	 * @param string       $role   User role.
	 * @param array        $fields Submitted show settings.
	 * @param string|false $nonce  Form token; omit for a valid one, false to leave it out.
	 */
	private function save_as( string $role, array $fields, $nonce = null ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );

		$_POST = $fields;
		if ( false !== $nonce ) {
			$_POST['podcasting_nonce'] = null === $nonce ? wp_create_nonce( 'podcasting_edit' ) : $nonce;
		}

		wp_update_term( $this->show_id, 'podcasting_podcasts' );
	}

	/**
	 * An editor's settings are saved as plain text.
	 */
	public function test_editor_saves_settings_as_plain_text(): void {
		$this->save_as(
			'editor',
			array(
				'podcasting_copyright' => "<b>2026</b> Example <script>x</script>Media\n",
				'podcasting_explicit'  => 'clean',
			)
		);

		$this->assertSame( '2026 Example Media', get_term_meta( $this->show_id, 'podcasting_copyright', true ) );
		$this->assertSame( 'clean', get_term_meta( $this->show_id, 'podcasting_explicit', true ) );
	}

	/**
	 * Saving the cover image also stores the image's URL.
	 */
	public function test_cover_image_also_stores_its_url(): void {
		$image_id = self::factory()->attachment->create_upload_object( dirname( __DIR__ ) . '/e2e/fixtures/example.jpg' );

		$this->save_as( 'editor', array( 'podcasting_image' => (string) $image_id ) );

		$this->assertSame( (string) $image_id, get_term_meta( $this->show_id, 'podcasting_image', true ) );
		$this->assertSame( wp_get_attachment_url( $image_id ), get_term_meta( $this->show_id, 'podcasting_image_url', true ) );
	}

	/**
	 * Data provider: submissions that must not change the show.
	 *
	 * @return array[]
	 */
	public function data_refused_submissions(): array {
		return array(
			'Contributor with a valid token' => array( 'contributor', null ),
			'Editor without a token'         => array( 'editor', false ),
			'Editor with a token for another form' => array( 'editor', 'wrong' ),
		);
	}

	/**
	 * Settings are saved only by users who can edit shows, with the form's token.
	 *
	 * @dataProvider data_refused_submissions
	 *
	 * @param string            $role  User role.
	 * @param string|null|false $token Null for a valid token, false for none, otherwise a token for another action.
	 */
	public function test_refused_submission_saves_nothing( string $role, $token ): void {
		$this->save_as(
			$role,
			array( 'podcasting_copyright' => '2026 Example Media' ),
			is_string( $token ) ? wp_create_nonce( $token ) : $token
		);

		$this->assertFalse( metadata_exists( 'term', $this->show_id, 'podcasting_copyright' ) );
	}
}
