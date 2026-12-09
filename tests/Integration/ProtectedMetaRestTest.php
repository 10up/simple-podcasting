<?php
/**
 * Tests that episode meta of password-protected posts is hidden in the REST API.
 *
 * @package tenup_podcasting
 */

namespace tenup_podcasting\Tests\Integration;

use WP_REST_Request;
use WP_REST_Response;
use WP_UnitTestCase;

/**
 * Covers the REST meta redaction in includes/datatypes.php.
 *
 * Core redacts the content of a password-protected post but not its registered
 * meta, so hide_protected_meta_in_rest() redacts the episode meta itself.
 */
class ProtectedMetaRestTest extends WP_UnitTestCase {

	/**
	 * A meta key the plugin doesn't own, which must be left alone.
	 *
	 * @var string
	 */
	const UNRELATED_META_KEY = 'unrelated_meta';

	/**
	 * Registers the episode meta and resets the REST server.
	 *
	 * WP_UnitTestCase unregisters every meta key and restores the hooks after
	 * each test, so the meta is registered again and the server is rebuilt to
	 * fire rest_api_init, which adds the REST filters.
	 *
	 * @since x.x.x
	 */
	public function set_up(): void {
		parent::set_up();

		$GLOBALS['wp_rest_server'] = null;

		\tenup_podcasting\register_meta();
		register_meta(
			'post',
			self::UNRELATED_META_KEY,
			array(
				'show_in_rest' => true,
				'type'         => 'string',
				'single'       => true,
			)
		);
	}

	/**
	 * Resets the REST server after each test.
	 *
	 * @since x.x.x
	 */
	public function tear_down(): void {
		$GLOBALS['wp_rest_server'] = null;

		parent::tear_down();
	}

	/**
	 * Every registered episode meta key is redacted for a protected post.
	 *
	 * The stored meta is built from get_registered_post_meta(), so a newly
	 * registered key joins this test automatically, while the expected values
	 * are listed in full. Adding a key without deciding what it is redacted to
	 * fails this test rather than leaking.
	 *
	 * @since x.x.x
	 */
	public function test_rest_redacts_every_registered_key_of_a_protected_post(): void {
		$meta = array( self::UNRELATED_META_KEY => 'sentinel-unrelated' );

		foreach ( array_keys( \tenup_podcasting\get_registered_post_meta() ) as $meta_key ) {
			$meta[ $meta_key ] = 'sentinel-' . $meta_key;
		}

		// Values that pass each key's registered type, so none are dropped before redaction.
		$meta['podcast_captioned'] = '1';
		$meta['podcast_filesize']  = '42000';

		$expected = array(
			self::UNRELATED_META_KEY => 'sentinel-unrelated',
			'podcast_url'            => '',
			'podcast_explicit'       => 'no',
			'podcast_captioned'      => false,
			'podcast_duration'       => '',
			'podcast_filesize'       => 0,
			'podcast_mime'           => '',
			'enclosure'              => '',
			'podcast_season_number'  => '',
			'podcast_episode_number' => '',
			'podcast_episode_type'   => 'none',
			'podcast_transcript'     => '',
		);

		$post_id = $this->create_episode( 'secret', $meta );

		$response = $this->request_post( $post_id );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame(
			$expected,
			$this->get_meta_in_order( $response, $expected ),
			'Every registered episode meta key should be redacted for a password-protected post.'
		);
	}

	/**
	 * The meta of a post without a password is left alone.
	 *
	 * @since x.x.x
	 */
	public function test_rest_keeps_meta_of_an_unprotected_post(): void {
		$post_id = $this->create_episode( '', $this->get_episode_meta() );

		$this->assertEpisodeMetaShown( $this->request_post( $post_id ), 'The meta of a post without a password should not be changed.' );
	}

	/**
	 * The meta is shown to a request carrying the correct password.
	 *
	 * @since x.x.x
	 */
	public function test_rest_keeps_meta_when_the_password_is_given(): void {
		$post_id = $this->create_episode( 'secret', $this->get_episode_meta() );

		$this->assertEpisodeMetaShown(
			$this->request_post( $post_id, array( 'password' => 'secret' ) ),
			'The meta should be shown to a request with the correct password.'
		);
	}

	/**
	 * The meta is shown to an editor requesting the post in the edit context.
	 *
	 * @since x.x.x
	 */
	public function test_rest_keeps_meta_for_an_editor_in_the_edit_context(): void {
		$post_id = $this->create_episode( 'secret', $this->get_episode_meta() );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->assertEpisodeMetaShown(
			$this->request_post( $post_id, array( 'context' => 'edit' ) ),
			'The meta should be shown to an editor in the edit context.'
		);
	}

	/**
	 * The meta is redacted when the post type has been unregistered.
	 *
	 * get_post_type_object() returns null then, so there is no controller to ask
	 * about access and the filter should fail closed rather than error.
	 *
	 * @since x.x.x
	 */
	public function test_hide_protected_meta_in_rest_redacts_when_post_type_is_unregistered(): void {
		// A real post, so post_password_required() can load it, then given a type that isn't registered.
		$post            = get_post( $this->create_episode( 'secret', array() ) );
		$post->post_type = 'not_registered';

		$response = new WP_REST_Response( array( 'meta' => array( 'podcast_transcript' => '<p>Transcript</p>' ) ) );
		$result   = \tenup_podcasting\hide_protected_meta_in_rest( $response, $post, new WP_REST_Request( 'GET', '/wp/v2/posts/' . $post->ID ) );

		$this->assertSame( $response, $result, 'hide_protected_meta_in_rest() should return the response object.' );
		$this->assertSame(
			array( 'meta' => array( 'podcast_transcript' => '' ) ),
			$result->get_data(),
			'The meta should be redacted when the post type is not registered.'
		);
	}

	/**
	 * The empty value used to redact each type of registered meta.
	 *
	 * @since x.x.x
	 *
	 * @dataProvider data_get_empty_meta_value
	 *
	 * @param array $args     A meta key's registration arguments.
	 * @param mixed $expected The expected empty value.
	 */
	public function test_get_empty_meta_value( array $args, $expected ): void {
		$this->assertSame( $expected, \tenup_podcasting\get_empty_meta_value( $args ) );
	}

	/**
	 * Data provider for test_get_empty_meta_value.
	 *
	 * @since x.x.x
	 *
	 * @return array[] Test data.
	 */
	public function data_get_empty_meta_value(): array {
		return array(
			'A registered default wins' => array(
				array(
					'type'    => 'string',
					'default' => 'no',
				),
				'no',
			),
			'A falsey default is used'  => array(
				array(
					'type'    => 'boolean',
					'default' => false,
				),
				false,
			),
			'String'                    => array( array( 'type' => 'string' ), '' ),
			'Boolean'                   => array( array( 'type' => 'boolean' ), false ),
			'Number'                    => array( array( 'type' => 'number' ), 0 ),
			'Integer'                   => array( array( 'type' => 'integer' ), 0 ),
			'Array'                     => array( array( 'type' => 'array' ), array() ),
			'An unregistered type'      => array( array(), '' ),
		);
	}

	/**
	 * register_meta() registers every key get_registered_post_meta() lists.
	 *
	 * Ties the list the REST filter works from to the meta actually registered,
	 * so the two can't drift apart.
	 *
	 * @since x.x.x
	 */
	public function test_register_meta_registers_every_listed_key(): void {
		$registered = get_registered_meta_keys( 'post' );

		foreach ( array_keys( \tenup_podcasting\get_registered_post_meta() ) as $meta_key ) {
			$this->assertArrayHasKey( $meta_key, $registered, "$meta_key should be registered as post meta." );
		}
	}

	/**
	 * Episode meta with a non-default value for each key.
	 *
	 * Used by:
	 * - test_rest_keeps_meta_of_an_unprotected_post
	 * - test_rest_keeps_meta_when_the_password_is_given
	 * - test_rest_keeps_meta_for_an_editor_in_the_edit_context
	 *
	 * @since x.x.x
	 *
	 * @return array Meta values, keyed by meta key.
	 */
	private function get_episode_meta(): array {
		return array(
			'podcast_transcript' => '<p>Transcript</p>',
			'podcast_url'        => 'https://example.com/episode.mp3',
			'podcast_duration'   => '10:00',
		);
	}

	/**
	 * Asserts the response shows the meta from get_episode_meta() unchanged.
	 *
	 * @since x.x.x
	 *
	 * @param WP_REST_Response $response The REST response.
	 * @param string           $message  The failure message.
	 * @return void
	 */
	private function assertEpisodeMetaShown( WP_REST_Response $response, string $message ): void {
		$expected = $this->get_episode_meta();

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( $expected, $this->get_meta_in_order( $response, $expected ), $message );
	}

	/**
	 * Picks the expected keys from the response meta, in the expected order.
	 *
	 * The response lists meta in registration order, which the tests don't control.
	 *
	 * @since x.x.x
	 *
	 * @param WP_REST_Response $response The REST response.
	 * @param array            $expected The expected meta, keyed by meta key.
	 * @return array The response meta for the expected keys, missing keys omitted.
	 */
	private function get_meta_in_order( WP_REST_Response $response, array $expected ): array {
		$meta = $response->get_data()['meta'];

		return array_intersect_key( array_replace( $expected, $meta ), $meta, $expected );
	}

	/**
	 * Creates a published post with the given password and meta.
	 *
	 * @since x.x.x
	 *
	 * @param string $password The post password, or an empty string for none.
	 * @param array  $meta     Meta values, keyed by meta key.
	 * @return int Post ID.
	 */
	private function create_episode( string $password, array $meta ): int {
		$post_id = self::factory()->post->create( array( 'post_password' => $password ) );

		foreach ( $meta as $key => $value ) {
			update_post_meta( $post_id, $key, $value );
		}

		return $post_id;
	}

	/**
	 * Sends a GET request for a post to the core posts endpoint.
	 *
	 * @since x.x.x
	 *
	 * @param int   $post_id Post ID.
	 * @param array $params  Query parameters.
	 * @return WP_REST_Response Response.
	 */
	private function request_post( int $post_id, array $params = array() ): WP_REST_Response {
		$request = new WP_REST_Request( 'GET', '/wp/v2/posts/' . $post_id );
		$request->set_query_params( $params );

		return rest_do_request( $request );
	}
}
