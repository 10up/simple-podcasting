<?php
/**
 * Tests the onboarding wizard's create-show form handler.
 *
 * @package tenup_podcasting
 */

namespace tenup_podcasting\Tests\Integration;

use tenup_podcasting\admin\Onboarding;
use WP_UnitTestCase;

/**
 * Covers Onboarding::onboarding_action_handler() and the Create_Podcast form it drives.
 */
class OnboardingHandlerTest extends WP_UnitTestCase {

	/**
	 * Cover image attachment ID.
	 *
	 * @var int
	 */
	private $cover_id;

	/**
	 * Creates a cover image and keeps the handler from redirecting.
	 *
	 * The handler redirects and exits only while onboarding is in progress, so
	 * the status is set to completed for these tests.
	 */
	public function set_up(): void {
		parent::set_up();

		update_option( 'simple_podcasting_onboarding', 'completed' );
		$this->cover_id = self::factory()->attachment->create_upload_object( dirname( __DIR__ ) . '/e2e/fixtures/example.jpg' );
	}

	/**
	 * Clears the submitted form.
	 */
	public function tear_down(): void {
		$_POST = array();

		parent::tear_down();
	}

	/**
	 * Fills $_POST with a complete create-show submission.
	 *
	 * @param string|null|false $nonce     Form token; null for a valid one for the current user, false to leave it out.
	 * @param array             $overrides Field values to replace.
	 */
	private function submit_form( $nonce = null, array $overrides = array() ): void {
		$_POST = array_merge(
			array(
				'podcast-name'                              => 'Onboarding Show',
				'podcast-artist'                            => 'Person Doe',
				'podcast-description'                       => 'About the show',
				'podcast-category'                          => 'arts',
				'podcast-cover-image-id'                    => (string) $this->cover_id,
				'simple-podcasting-create-show-nonce-field' => null === $nonce ? wp_create_nonce( 'simple-podcasting-create-show-action' ) : $nonce,
			),
			$overrides
		);
		if ( false === $nonce ) {
			unset( $_POST['simple-podcasting-create-show-nonce-field'] );
		}

		( new Onboarding() )->onboarding_action_handler();
	}

	/**
	 * Returns every podcast show.
	 *
	 * @return \WP_Term[]
	 */
	private function get_shows(): array {
		return get_terms(
			array(
				'taxonomy'   => 'podcasting_podcasts',
				'hide_empty' => false,
			)
		);
	}

	/**
	 * A valid submission by an editor creates the show with its settings.
	 */
	public function test_editor_submission_creates_show_with_settings(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->submit_form();

		$shows = $this->get_shows();
		$this->assertCount( 1, $shows );
		$this->assertSame( 'Onboarding Show', $shows[0]->name );
		$term_id = $shows[0]->term_id;
		$this->assertSame( 'Person Doe', get_term_meta( $term_id, 'podcasting_talent_name', true ) );
		$this->assertSame( 'About the show', get_term_meta( $term_id, 'podcasting_summary', true ) );
		$this->assertSame( 'arts', get_term_meta( $term_id, 'podcasting_category_1', true ) );
		$this->assertSame( $this->cover_id, (int) get_term_meta( $term_id, 'podcasting_image', true ) );
		$this->assertSame( wp_get_attachment_url( $this->cover_id ), get_term_meta( $term_id, 'podcasting_image_url', true ) );
	}

	/**
	 * A user who can't edit podcasts creates nothing, even with a valid form token.
	 */
	public function test_contributor_submission_creates_nothing(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'contributor' ) ) );

		$this->submit_form();

		$this->assertSame( array(), $this->get_shows() );
	}

	/**
	 * Data provider: form tokens that are missing or don't match the form.
	 *
	 * @return array[]
	 */
	public function data_bad_tokens(): array {
		return array(
			'Missing'    => array( false ),
			'Empty'      => array( '' ),
			'Wrong form' => array( wp_create_nonce( 'wrong-action' ) ),
		);
	}

	/**
	 * An editor's submission without a valid form token creates nothing.
	 *
	 * @dataProvider data_bad_tokens
	 *
	 * @param string|false $token Form token, or false to leave it out.
	 */
	public function test_editor_submission_without_valid_token_creates_nothing( $token ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->submit_form( $token );

		$this->assertSame( array(), $this->get_shows() );
	}

	/**
	 * A submission without a show name creates nothing and shows the error.
	 */
	public function test_submission_without_name_creates_nothing_and_shows_error(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->submit_form( null, array( 'podcast-name' => '' ) );

		$this->assertSame( array(), $this->get_shows() );
		ob_start();
		do_action( 'admin_notices' );
		$this->assertStringContainsString( 'A podcast name is required.', ob_get_clean() );
	}
}
