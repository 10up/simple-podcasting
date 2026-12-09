<?php
/**
 * Tests the iTunes tags and query changes on a podcast feed.
 *
 * @package tenup_podcasting
 */

namespace tenup_podcasting\Tests\Integration;

use WP_Post;
use WP_UnitTestCase;

/**
 * Covers includes/customize-feed.php.
 *
 * That file is loaded on parse_query for a podcast feed and adds its hooks at
 * file scope. WP_UnitTestCase removes those hooks after the first test that
 * loads it, so these tests call the functions directly on a real podcast feed
 * request rather than rendering the whole feed through the hooks.
 */
class PodcastFeedTest extends WP_UnitTestCase {

	/**
	 * Podcast show term ID.
	 *
	 * @var int
	 */
	private $show_id;

	/**
	 * Creates a show, loads the feed functions and visits the show's feed.
	 *
	 * WP_UnitTestCase unregisters every meta key after each test, so the
	 * episode meta (and its defaults) is registered again first.
	 */
	public function set_up(): void {
		parent::set_up();

		\tenup_podcasting\register_meta();

		$this->show_id = self::factory()->term->create(
			array(
				'taxonomy' => 'podcasting_podcasts',
				'name'     => 'Original Podcast Name',
			)
		);

		require_once PODCASTING_PATH . 'includes/customize-feed.php';

		$this->go_to(
			add_query_arg(
				array(
					'feed'                => 'rss2',
					'podcasting_podcasts' => get_term( $this->show_id )->slug,
				),
				home_url( '/' )
			)
		);
	}

	/**
	 * Creates an episode and makes it the current post in the feed loop.
	 *
	 * @param array $post_args Post arguments.
	 * @param array $meta      Post meta to store.
	 * @return int Post ID.
	 */
	private function set_up_episode( array $post_args = array(), array $meta = array() ): int {
		$post_id = self::factory()->post->create( $post_args );
		wp_set_object_terms( $post_id, $this->show_id, 'podcasting_podcasts' );

		foreach ( $meta as $key => $value ) {
			update_post_meta( $post_id, $key, $value );
		}

		$GLOBALS['post'] = get_post( $post_id );
		setup_postdata( $GLOBALS['post'] );

		return $post_id;
	}

	/**
	 * Renders the iTunes tags for the current episode.
	 *
	 * @return string Feed item output.
	 */
	private function render_feed_item(): string {
		ob_start();
		\tenup_podcasting\feed_item();
		return ob_get_clean();
	}

	/**
	 * The feed declares every namespace its elements use.
	 *
	 * Items print `<podcast:transcript>`, so the feed is not well-formed XML
	 * without the `podcast` namespace.
	 */
	public function test_xmlns_declares_itunes_and_podcast_namespaces(): void {
		ob_start();
		\tenup_podcasting\xmlns();
		$output = ob_get_clean();

		$this->assertStringContainsString( 'xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd"', $output );
		$this->assertStringContainsString( 'xmlns:podcast="https://podcastindex.org/namespace/1.0"', $output );
	}

	/**
	 * The current term is the queried show on its feed, and nothing elsewhere.
	 */
	public function test_get_the_term_is_the_show_only_on_its_feed(): void {
		$this->assertSame( $this->show_id, \tenup_podcasting\get_the_term()->term_id );

		// The home page has no queried object at all.
		$this->go_to( home_url( '/' ) );

		$this->assertNull( get_queried_object() );
		$this->assertFalse( \tenup_podcasting\get_the_term() );

		// An episode of the show is a queried object, but it isn't a term.
		$post_id = $this->set_up_episode();
		$this->go_to( get_permalink( $post_id ) );

		$this->assertInstanceOf( WP_Post::class, get_queried_object() );
		$this->assertFalse( \tenup_podcasting\get_the_term() );
	}

	/**
	 * The feed excerpt is emptied when the episode has no excerpt or content to build one from.
	 */
	public function test_feed_excerpt_is_empty_only_when_episode_has_no_excerpt(): void {
		$this->set_up_episode(
			array(
				'post_excerpt' => '',
				'post_content' => '',
			)
		);
		$this->assertSame( '', \tenup_podcasting\empty_rss_excerpt( 'Non-empty' ) );

		$this->set_up_episode( array( 'post_excerpt' => 'excerpt' ) );
		$this->assertSame( 'Non-empty', \tenup_podcasting\empty_rss_excerpt( 'Non-empty' ) );
	}

	/**
	 * The feed title can be filtered and the filter receives the show.
	 */
	public function test_feed_title_can_be_filtered(): void {
		add_filter(
			'simple_podcasting_feed_title',
			static function ( $title, $term ) {
				return 'Filtered ' . $title . ' for ' . $term->name;
			},
			10,
			2
		);

		$this->assertSame( 'Filtered Podcast Title for Original Podcast Name', \tenup_podcasting\bloginfo_rss_name( 'Podcast Title' ) );
	}

	/**
	 * No iTunes tags are printed outside a show feed.
	 */
	public function test_feed_item_prints_nothing_outside_a_show_feed(): void {
		$this->go_to( home_url( '/' ) );
		$this->set_up_episode();

		ob_start();
		$result = \tenup_podcasting\feed_item();
		$output = ob_get_clean();

		$this->assertFalse( $result );
		$this->assertSame( '', $output );
	}

	/**
	 * Site talent name, default explicit, episode image and excerpt subtitle.
	 */
	public function test_feed_item_with_site_talent_image_and_excerpt(): void {
		update_option( 'podcasting_talent_name', 'Talent from settings' );
		update_term_meta( $this->show_id, 'podcasting_explicit', '' );
		$post_id = $this->set_up_episode(
			array( 'post_excerpt' => 'Post Excerpt' ),
			array(
				'podcast_explicit'       => '',
				'podcast_captioned'      => '',
				'podcast_duration'       => '',
				'podcast_season_number'  => '',
				'podcast_episode_number' => '',
				'podcast_episode_type'   => '',
			)
		);
		$image_id = self::factory()->attachment->create_upload_object( dirname( __DIR__ ) . '/e2e/fixtures/example.jpg', $post_id );
		set_post_thumbnail( $post_id, $image_id );
		$image_url = wp_get_attachment_image_src( $image_id, 'post-thumbnail' )[0];

		$output = $this->render_feed_item();

		$this->assertStringContainsString( '<itunes:author>Talent from settings</itunes:author>', $output );
		$this->assertStringContainsString( '<itunes:explicit>no</itunes:explicit>', $output );
		$this->assertStringNotContainsString( 'isClosedCaptioned', $output );
		$this->assertStringContainsString( "<itunes:image href='" . esc_url( $image_url ) . "' />", $output );
		$this->assertStringContainsString( '<itunes:subtitle>Post Excerpt</itunes:subtitle>', $output );
		$this->assertStringNotContainsString( '<itunes:duration>', $output );
		$this->assertStringNotContainsString( 'season', $output );
		$this->assertStringNotContainsString( '<itunes:episode>', $output );
		$this->assertStringNotContainsString( 'episodeType', $output );
	}

	/**
	 * Post author fallback, episode-level settings and a subtitle trimmed to ten words.
	 */
	public function test_feed_item_with_episode_settings_and_long_excerpt(): void {
		$author_id = self::factory()->user->create( array( 'display_name' => 'Post Author' ) );
		$this->set_up_episode(
			array(
				'post_author'  => $author_id,
				'post_excerpt' => 'Very Long Post Excerpt Very Long Post Excerpt Very Long Post Excerpt Very Long Post Excerpt',
			),
			array(
				'podcast_explicit'       => 'yes',
				'podcast_captioned'      => '1',
				'podcast_duration'       => '1:23',
				'podcast_season_number'  => '2',
				'podcast_episode_number' => '4',
				'podcast_episode_type'   => 'full',
			)
		);

		$output = $this->render_feed_item();

		$this->assertStringContainsString( '<itunes:author>Post Author</itunes:author>', $output );
		$this->assertStringContainsString( '<itunes:explicit>yes</itunes:explicit>', $output );
		$this->assertStringContainsString( '<itunes:isClosedCaptioned>Yes</itunes:isClosedCaptioned>', $output );
		$this->assertStringNotContainsString( '<itunes:image', $output );
		$this->assertStringContainsString( '<itunes:subtitle>Very Long Post Excerpt Very Long Post Excerpt Very Long&#8230;</itunes:subtitle>', $output );
		$this->assertStringContainsString( '<itunes:duration>1:23</itunes:duration>', $output );
		$this->assertStringContainsString( '<itunes:season>2</itunes:season>', $output );
		$this->assertStringContainsString( '<itunes:episode>4</itunes:episode>', $output );
		$this->assertStringContainsString( '<itunes:episodeType>full</itunes:episodeType>', $output );
	}

	/**
	 * Explicit rating and subtitle fall back to the show settings.
	 */
	public function test_feed_item_falls_back_to_show_settings(): void {
		$author_id = self::factory()->user->create( array( 'display_name' => 'Post Author' ) );
		update_term_meta( $this->show_id, 'podcasting_explicit', 'clean' );
		update_term_meta( $this->show_id, 'podcasting_summary', 'Summary from plugin settings' );
		$this->set_up_episode(
			array(
				'post_author'  => $author_id,
				'post_excerpt' => '',
			),
			array(
				'podcast_explicit'  => '',
				'podcast_captioned' => '1',
				'podcast_duration'  => '1:23',
			)
		);

		$output = $this->render_feed_item();

		$this->assertStringContainsString( '<itunes:author>Post Author</itunes:author>', $output );
		$this->assertStringContainsString( '<itunes:explicit>clean</itunes:explicit>', $output );
		$this->assertStringContainsString( '<itunes:isClosedCaptioned>Yes</itunes:isClosedCaptioned>', $output );
		$this->assertStringNotContainsString( '<itunes:image', $output );
		$this->assertStringContainsString( '<itunes:subtitle>Summary from plugin settings</itunes:subtitle>', $output );
		$this->assertStringContainsString( '<itunes:duration>1:23</itunes:duration>', $output );
	}

	/**
	 * Without a core enclosure, the enclosure is built from the episode meta.
	 */
	public function test_feed_item_prints_enclosure_from_episode_meta(): void {
		$this->set_up_episode(
			array(),
			array(
				'podcast_url'      => 'http://example.com/media.mp3',
				'podcast_filesize' => '42000',
				'podcast_mime'     => 'audio/mpeg',
			)
		);

		$output = $this->render_feed_item();

		// The element must stay self-closed or the feed is not well-formed XML.
		$this->assertStringContainsString( '<enclosure url="http://example.com/media.mp3" length="42000" type="audio/mpeg" />', $output );
	}

	/**
	 * Every episode detail is printed for an episode without a password.
	 *
	 * The companion to test_feed_item_hides_password_protected_episode_details():
	 * it shows each sentinel reaches the output, so that test's absence checks
	 * can't pass by accident.
	 *
	 * @since 2.2.0
	 */
	public function test_feed_item_outputs_episode_details(): void {
		$this->set_up_episode_with_every_detail( '' );

		$output = $this->render_feed_item();

		foreach ( $this->get_episode_detail_sentinels() as $label => $needle ) {
			$this->assertStringContainsString( $needle, $output, "$label should be output for an episode without a password." );
		}
	}

	/**
	 * Nothing is printed for a password-protected episode.
	 *
	 * @since 2.2.0
	 */
	public function test_feed_item_hides_password_protected_episode_details(): void {
		$this->set_up_episode_with_every_detail( 'secret' );

		ob_start();
		$result = \tenup_podcasting\feed_item();
		$output = ob_get_clean();

		foreach ( $this->get_episode_detail_sentinels() as $label => $needle ) {
			$this->assertStringNotContainsString( $needle, $output, "$label should not be output for a password-protected episode." );
		}

		$this->assertSame( '', $output, 'Nothing should be output for a password-protected episode.' );
		$this->assertFalse( $result, 'feed_item() should bail on a password-protected episode.' );
	}

	/**
	 * The unique strings standing in for each episode detail the feed can expose.
	 *
	 * Used by:
	 * - test_feed_item_outputs_episode_details
	 * - test_feed_item_hides_password_protected_episode_details
	 *
	 * @since 2.2.0
	 *
	 * @return string[] Sentinel strings, keyed by a description of the detail.
	 */
	private function get_episode_detail_sentinels(): array {
		return array(
			'The author'              => 'sentinel-author',
			'The explicit rating'     => 'sentinel-explicit',
			'The closed caption flag' => 'isClosedCaptioned',
			'The episode image'       => '<itunes:image',
			'The subtitle'            => 'sentinel-summary',
			'The duration'            => 'sentinel-duration',
			'The season number'       => 'sentinel-season',
			'The episode number'      => 'sentinel-episode-number',
			'The episode type'        => 'sentinel-episode-type',
			'The transcript URL'      => '/sentinel-slug/transcript/',
			'The media URL'           => 'sentinel-media.mp3',
			'The media filesize'      => 'sentinel-filesize',
			'The media MIME type'     => 'sentinel-mime',
		);
	}

	/**
	 * Creates an episode with every detail the feed prints set to a sentinel.
	 *
	 * Used by:
	 * - test_feed_item_outputs_episode_details
	 * - test_feed_item_hides_password_protected_episode_details
	 *
	 * @since 2.2.0
	 *
	 * @param string $password The episode's password, or an empty string for none.
	 * @return void
	 */
	private function set_up_episode_with_every_detail( string $password ): void {
		update_option( 'podcasting_talent_name', 'sentinel-author' );
		update_term_meta( $this->show_id, 'podcasting_summary', 'sentinel-summary' );

		$post_id = $this->set_up_episode(
			array(
				'post_name'     => 'sentinel-slug',
				'post_excerpt'  => '',
				'post_password' => $password,
			),
			array(
				'podcast_explicit'       => 'sentinel-explicit',
				'podcast_captioned'      => '1',
				'podcast_duration'       => 'sentinel-duration',
				'podcast_season_number'  => 'sentinel-season',
				'podcast_episode_number' => 'sentinel-episode-number',
				'podcast_episode_type'   => 'sentinel-episode-type',
				'podcast_transcript'     => '<p>sentinel-transcript</p>',
				'podcast_url'            => 'http://example.com/sentinel-media.mp3',
				'podcast_filesize'       => 'sentinel-filesize',
				'podcast_mime'           => 'sentinel-mime',
			)
		);

		$image_id = self::factory()->attachment->create_upload_object( dirname( __DIR__ ) . '/e2e/fixtures/example.jpg', $post_id );
		set_post_thumbnail( $post_id, $image_id );
	}

	/**
	 * Renders the channel-level iTunes tags for the show.
	 *
	 * @return string Feed head output.
	 */
	private function render_feed_head(): string {
		ob_start();
		\tenup_podcasting\feed_head();
		return ob_get_clean();
	}

	/**
	 * The channel tags come from the show settings.
	 */
	public function test_channel_tags_come_from_show_settings(): void {
		$image_id = self::factory()->attachment->create_upload_object( dirname( __DIR__ ) . '/e2e/fixtures/example.jpg' );
		$settings = array(
			'podcasting_subtitle'     => 'Show subtitle',
			'podcasting_talent_name'  => 'Person Doe',
			'podcasting_email'        => 'show@example.org',
			'podcasting_copyright'    => '2026 Example Media',
			'podcasting_explicit'     => 'clean',
			'podcasting_image'        => $image_id,
			'podcasting_keywords'     => 'food, cooking',
			'podcasting_type_of_show' => 'serial',
			'podcasting_category_1'   => 'arts:food',
			'podcasting_category_2'   => 'business',
		);
		foreach ( $settings as $key => $value ) {
			update_term_meta( $this->show_id, $key, $value );
		}

		$output = $this->render_feed_head();

		$this->assertStringContainsString( '<itunes:subtitle>Show subtitle</itunes:subtitle>', $output );
		$this->assertStringContainsString( '<itunes:author>Person Doe</itunes:author>', $output );
		$this->assertStringContainsString( '<itunes:owner><itunes:name>Person Doe</itunes:name>', $output );
		$this->assertStringContainsString( '<itunes:email>show@example.org</itunes:email>', $output );
		$this->assertStringContainsString( '<copyright>2026 Example Media</copyright>', $output );
		$this->assertStringContainsString( '<itunes:explicit>clean</itunes:explicit>', $output );
		$this->assertStringContainsString( "<itunes:image href='" . esc_url( wp_get_attachment_url( $image_id ) ) . "' />", $output );
		$this->assertStringContainsString( '<itunes:keywords>food, cooking</itunes:keywords>', $output );
		$this->assertStringContainsString( '<itunes:type>serial</itunes:type>', $output );
		$this->assertStringContainsString( "<itunes:category text=\"Arts\">\n\t<itunes:category text=\"Food\" />\n</itunes:category>", $output );
		$this->assertStringContainsString( '<itunes:category text="Business" />', $output );
	}

	/**
	 * Without show settings, the channel falls back to the site details and safe defaults.
	 */
	public function test_channel_tags_fall_back_without_show_settings(): void {
		update_option( 'blogdescription', 'Site tagline' );
		update_option( 'admin_email', 'admin@example.org' );
		update_term_meta( $this->show_id, 'podcasting_type_of_show', '0' );

		$output = $this->render_feed_head();

		$this->assertStringContainsString( '<itunes:subtitle>Site tagline</itunes:subtitle>', $output );
		$this->assertStringContainsString( '<itunes:email>admin@example.org</itunes:email>', $output );
		$this->assertStringContainsString( '<itunes:explicit>no</itunes:explicit>', $output );
		$this->assertStringNotContainsString( '<itunes:type>', $output );
		$this->assertStringNotContainsString( '<itunes:author>', $output );
		$this->assertStringNotContainsString( '<itunes:category', $output );
	}
}
