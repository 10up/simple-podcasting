<?php
/**
 * Tests the front-end output of the Podcast block.
 *
 * @package tenup_podcasting
 */

namespace tenup_podcasting\Tests\Integration;

use WP_UnitTestCase;

/**
 * Covers the podcasting/podcast render callback (includes/blocks/podcast/markup.php).
 */
class PodcastBlockRenderTest extends WP_UnitTestCase {

	/**
	 * Episode post.
	 *
	 * @var int
	 */
	private $post_id;

	/**
	 * Creates an episode in a show with every detail set, and views it.
	 */
	public function set_up(): void {
		parent::set_up();

		\tenup_podcasting\register_meta();
		$show_id       = self::factory()->term->create(
			array(
				'taxonomy' => 'podcasting_podcasts',
				'name'     => 'Show Name',
			)
		);
		$this->post_id = self::factory()->post->create();
		wp_set_object_terms( $this->post_id, $show_id, 'podcasting_podcasts' );
		$meta = array(
			'podcast_season_number'  => '7',
			'podcast_episode_number' => '42',
			'podcast_duration'       => '12:34',
			'podcast_episode_type'   => 'trailer',
			'podcast_explicit'       => 'clean',
		);
		foreach ( $meta as $key => $value ) {
			update_post_meta( $this->post_id, $key, $value );
		}

		$this->go_to( get_permalink( $this->post_id ) );
		setup_postdata( get_post( $this->post_id ) );
	}

	/**
	 * Renders the block with the given attributes.
	 *
	 * @param array $attributes Block attributes.
	 * @return string Block output.
	 */
	private function render( array $attributes ): string {
		return render_block(
			array(
				'blockName'    => 'podcasting/podcast',
				'attrs'        => $attributes,
				'innerBlocks'  => array(),
				'innerHTML'    => '<figure class="wp-block-podcasting-podcast"><audio controls src="https://example.org/a.mp3"></audio></figure>',
				'innerContent' => array( '<figure class="wp-block-podcasting-podcast"><audio controls src="https://example.org/a.mp3"></audio></figure>' ),
			)
		);
	}

	/**
	 * Data provider: display toggle and the detail it shows.
	 *
	 * @return array[]
	 */
	public function data_detail_toggles(): array {
		return array(
			'Show title'     => array( 'displayShowTitle', 'wp-block-podcasting-podcast__title', 'Show Name' ),
			'Season'         => array( 'displaySeasonNumber', 'wp-block-podcasting-podcast__season', '7' ),
			'Episode number' => array( 'displayEpisodeNumber', 'wp-block-podcasting-podcast__episode"', '42' ),
			'Duration'       => array( 'displayDuration', 'wp-block-podcasting-podcast__duration', '12:34' ),
			'Episode type'   => array( 'displayEpisodeType', 'wp-block-podcasting-podcast__episode-type', 'trailer' ),
			'Explicit'       => array( 'displayExplicitBadge', 'wp-block-podcasting-podcast__explicit-badge', 'clean' ),
		);
	}

	/**
	 * Each episode detail is shown only when its display toggle is on.
	 *
	 * @dataProvider data_detail_toggles
	 *
	 * @param string $toggle    Block attribute that shows the detail.
	 * @param string $css_class Class of the detail's element.
	 * @param string $value     Detail value.
	 */
	public function test_detail_shows_only_when_toggled_on( string $toggle, string $css_class, string $value ): void {
		$this->assertStringNotContainsString( $css_class, $this->render( array( 'id' => 1 ) ) );

		$output = $this->render(
			array(
				'id'    => 1,
				$toggle => true,
			)
		);

		$this->assertMatchesRegularExpression( '#' . preg_quote( $css_class, '#' ) . '[^>]*>[^<]*' . preg_quote( $value, '#' ) . '#', $output );
	}

	/**
	 * An episode type of "none" is not shown even when the toggle is on.
	 */
	public function test_episode_type_none_is_not_shown(): void {
		update_post_meta( $this->post_id, 'podcast_episode_type', 'none' );

		$output = $this->render(
			array(
				'id'                 => 1,
				'displayEpisodeType' => true,
			)
		);

		$this->assertStringNotContainsString( 'wp-block-podcasting-podcast__episode-type', $output );
	}

	/**
	 * A block with no media selected renders nothing.
	 */
	public function test_block_without_media_renders_nothing(): void {
		$this->assertSame( '', trim( $this->render( array( 'displayShowTitle' => true ) ) ) );
	}

	/**
	 * The docked player is used on a single episode, but not on archive views.
	 */
	public function test_player_docks_only_on_single_episode(): void {
		$attributes = array(
			'id'       => 1,
			'isDocked' => 'bottom',
		);
		$this->assertStringContainsString( 'docked-bottom', $this->render( $attributes ) );

		$this->go_to( home_url( '/' ) );
		setup_postdata( get_post( $this->post_id ) );

		$this->assertStringContainsString( 'docked-none', $this->render( $attributes ) );
	}
}
