<?php
/**
 * Tests reading episode details from an external audio URL.
 *
 * @package tenup_podcasting
 */

namespace tenup_podcasting\Tests\Integration;

use WP_REST_Request;
use WP_UnitTestCase;

use function tenup_podcasting\helpers\get_podcast_meta_from_url;

/**
 * Covers get_podcast_meta_from_url() and the simple-podcasting/v1/external-url route.
 *
 * Outbound HTTP is answered by a pre_http_request stub; any request it does not
 * expect fails the test.
 */
class ExternalUrlMetaTest extends WP_UnitTestCase {

	/**
	 * Canned HEAD responses keyed by URL.
	 *
	 * @var array<string,array>
	 */
	private $head_responses = array();

	/**
	 * Every URL the code requested, in order, as "METHOD URL".
	 *
	 * @var string[]
	 */
	private $requests = array();

	/**
	 * Temp files the stub wrote downloads to.
	 *
	 * @var string[]
	 */
	private $downloads = array();

	/**
	 * Installs the HTTP stub and resets the REST server.
	 */
	public function set_up(): void {
		parent::set_up();

		$GLOBALS['wp_rest_server'] = null;
		$this->head_responses      = array();
		$this->requests            = array();
		$this->downloads           = array();

		add_filter( 'pre_http_request', array( $this, 'stub_http' ), 10, 3 );
	}

	/**
	 * Resets the REST server after each test.
	 */
	public function tear_down(): void {
		$GLOBALS['wp_rest_server'] = null;

		parent::tear_down();
	}

	/**
	 * Answers HEAD requests from $head_responses and GET downloads with the MP3 fixture.
	 *
	 * @param false|array $preempt Whether to preempt the request.
	 * @param array       $args    Request arguments.
	 * @param string      $url     Request URL.
	 * @return array Response.
	 */
	public function stub_http( $preempt, $args, $url ) {
		$this->requests[] = $args['method'] . ' ' . $url;

		if ( 'HEAD' === $args['method'] && isset( $this->head_responses[ $url ] ) ) {
			return array(
				'headers'  => $this->head_responses[ $url ],
				'body'     => '',
				'response' => array(
					'code'    => isset( $this->head_responses[ $url ]['location'] ) ? 302 : 200,
					'message' => 'OK',
				),
				'cookies'  => array(),
				'filename' => null,
			);
		}

		if ( 'GET' === $args['method'] && ! empty( $args['stream'] ) && isset( $this->head_responses[ $url ] ) ) {
			// download_url() streams to a temp file; write the fixture there as a real download would.
			copy( dirname( __DIR__ ) . '/e2e/fixtures/example.mp3', $args['filename'] );
			$this->downloads[] = $args['filename'];

			return array(
				'headers'  => array( 'content-type' => 'audio/mpeg' ),
				'body'     => '',
				'response' => array(
					'code'    => 200,
					'message' => 'OK',
				),
				'cookies'  => array(),
				'filename' => $args['filename'],
			);
		}

		$this->fail( 'Unexpected outbound request: ' . $args['method'] . ' ' . $url );
	}

	/**
	 * Data provider: requested URL, HEAD responses.
	 *
	 * @return array[]
	 */
	public function data_audio_urls(): array {
		$url = 'https://simple-podcasting.test/correct.mp3';

		return array(
			'Direct file'     => array(
				$url,
				array(
					$url => array(
						'content-length' => '42000',
						'content-type'   => 'audio/mpeg',
					),
				),
			),
			'Redirected file' => array(
				$url,
				array(
					$url                                           => array( 'location' => 'https://cdn.simple-podcasting.test/redirected.mp3' ),
					'https://cdn.simple-podcasting.test/redirected.mp3' => array(
						'content-length' => '42000',
						'content-type'   => 'audio/mpeg',
					),
				),
			),
		);
	}

	/**
	 * Reads size and type from the (redirected) headers and duration from the downloaded file.
	 *
	 * @dataProvider data_audio_urls
	 *
	 * @param string $url            Requested URL.
	 * @param array  $head_responses HEAD responses keyed by URL.
	 */
	public function test_reads_episode_details_from_url( string $url, array $head_responses ): void {
		$this->head_responses = $head_responses;

		$this->assertSame(
			array(
				'url'      => $url,
				'mime'     => 'audio/mpeg',
				'duration' => '0:27',
				'filesize' => 42000,
			),
			get_podcast_meta_from_url( $url )
		);
	}

	/**
	 * A cached result is returned without requesting the URL again.
	 */
	public function test_route_returns_cached_details_without_fetching(): void {
		$url = 'https://example.com';
		set_transient( 'spc_external_url_' . md5( $url ), 'Podcast Meta' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$request = new WP_REST_Request( 'GET', '/simple-podcasting/v1/external-url' );
		$request->set_query_params( array( 'url' => $url ) );
		$response = rest_do_request( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame(
			array(
				'success' => true,
				'data'    => 'Podcast Meta',
			),
			$response->get_data()
		);
		$this->assertSame( array(), $this->requests );
	}

	/**
	 * Sends a GET request to the external-url route as the given role.
	 *
	 * @param string $role User role.
	 * @param string $url  URL parameter.
	 * @return \WP_REST_Response Response.
	 */
	private function request_route( string $role, string $url ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );

		$request = new WP_REST_Request( 'GET', '/simple-podcasting/v1/external-url' );
		$request->set_query_params( array( 'url' => $url ) );

		return rest_do_request( $request );
	}

	/**
	 * The downloaded copy of the file is deleted once its details are read.
	 */
	public function test_downloaded_copy_is_deleted_after_reading(): void {
		$url                  = 'https://simple-podcasting.test/correct.mp3';
		$this->head_responses = array(
			$url => array(
				'content-length' => '42000',
				'content-type'   => 'audio/mpeg',
			),
		);

		get_podcast_meta_from_url( $url );

		// download_url() renames the .tmp file after the content type (here .mp3), so check every extension.
		$this->assertCount( 1, $this->downloads );
		$this->assertSame( array(), glob( preg_replace( '/\.tmp$/', '', $this->downloads[0] ) . '.*' ) );
	}

	/**
	 * Users who can't edit posts are refused, and no URL is fetched or cached.
	 */
	public function test_subscriber_is_refused_and_nothing_is_fetched(): void {
		$url                  = 'https://simple-podcasting.test/correct.mp3';
		$this->head_responses = array( $url => array( 'content-type' => 'audio/mpeg' ) );

		$response = $this->request_route( 'subscriber', $url );

		$this->assertSame( 403, $response->get_status() );
		$this->assertSame( array(), $this->requests );
		$this->assertFalse( get_transient( 'spc_external_url_' . md5( $url ) ) );
	}

	/**
	 * Users who can edit posts get the file details, which are then cached.
	 */
	public function test_contributor_gets_details_and_they_are_cached(): void {
		$url                  = 'https://simple-podcasting.test/correct.mp3';
		$this->head_responses = array(
			$url => array(
				'content-length' => '42000',
				'content-type'   => 'audio/mpeg',
			),
		);

		$response = $this->request_route( 'contributor', $url );

		$this->assertSame( 200, $response->get_status() );
		$this->assertTrue( $response->get_data()['success'] );
		$this->assertSame( 42000, $response->get_data()['data']['filesize'] );
		$this->assertSame( $response->get_data()['data'], get_transient( 'spc_external_url_' . md5( $url ) ) );
	}

	/**
	 * A value that isn't a URL is rejected without any request.
	 */
	public function test_value_that_is_not_a_url_is_rejected_without_fetching(): void {
		$response = $this->request_route( 'contributor', 'not a url' );

		$this->assertSame( 200, $response->get_status() );
		$this->assertFalse( $response->get_data()['success'] );
		$this->assertSame( array(), $this->requests );
	}
}
