/**
 * Podcast blocks saved by older plugin versions in the block editor.
 */

/**
 * Internal dependencies
 */
import { test, expect, getEditorCanvas } from '../../utils/helpers';

/**
 * Podcast block markup as saved by Simple Podcasting 1.8.0, the last release
 * whose `save` put the caption after the player (tag 1.8.0,
 * assets/js/blocks.js lines 97-104; kept as the deprecation in
 * assets/js/deprecated.js).
 */
const SAVED_BY_1_8_0 =
	'<!-- wp:podcasting/podcast {"id":5} -->\n' +
	'<figure class="wp-block-podcasting-podcast podcast-5"><audio controls="controls" src="https://example.org/episode.mp3"></audio><figcaption>Episode caption</figcaption></figure>\n' +
	'<!-- /wp:podcasting/podcast -->';

test.describe( 'Podcast block saved by older versions', () => {
	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deleteAllPosts();
	} );

	test( 'opens as a valid Podcast block with its caption and file', async ( {
		admin,
		page,
		requestUtils,
	} ) => {
		const post = await requestUtils.createPost( {
			title: 'Episode from 1.8.0',
			content: SAVED_BY_1_8_0,
			status: 'draft',
		} );

		await admin.visitAdminPage(
			'post.php',
			`post=${ post.id }&action=edit`
		);
		const canvas = await getEditorCanvas( page );
		await expect(
			canvas.locator( '.wp-block-podcasting-podcast audio' )
		).toHaveAttribute( 'src', 'https://example.org/episode.mp3' );
		await expect( canvas.getByText( 'Episode caption' ) ).toBeVisible();

		const blocks = await page.evaluate( () =>
			window.wp.data
				.select( 'core/block-editor' )
				.getBlocks()
				.map( ( block ) => ( {
					name: block.name,
					isValid: block.isValid,
					id: block.attributes.id,
				} ) )
		);
		expect( blocks ).toEqual( [
			{ name: 'podcasting/podcast', isValid: true, id: 5 },
		] );
		await expect(
			canvas.getByText(
				'This block contains unexpected or invalid content.'
			)
		).toHaveCount( 0 );
	} );
} );
