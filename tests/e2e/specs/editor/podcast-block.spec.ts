/**
 * Publishing an episode with the Podcast block.
 */

/**
 * Internal dependencies
 */
import {
	test,
	expect,
	createNewPost,
	deleteAllShows,
	getEditorCanvas,
	openPodcastsPanel,
	uniqueName,
	AUDIO_FIXTURE,
	type Show,
} from '../../utils/helpers';

test.describe( 'Podcast block', () => {
	test.beforeAll( async ( { requestUtils } ) => {
		await deleteAllShows( requestUtils );
		await requestUtils.deleteAllMedia();
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deleteAllPosts();
		await deleteAllShows( requestUtils );
		await requestUtils.deleteAllMedia();
	} );

	test( 'publishes an episode with an uploaded file in a show', async ( {
		admin,
		editor,
		page,
		requestUtils,
	} ) => {
		const show = await requestUtils.rest< Show >( {
			method: 'POST',
			path: '/wp/v2/podcasting_podcasts',
			data: { name: uniqueName( 'Remote work' ) },
		} );

		await createNewPost( admin, editor, page, 'Test episode' );
		await editor.insertBlock( { name: 'podcasting/podcast' } );

		// WordPress 7.0 drops the editor-canvas iframe once the post holds a
		// block below API version 3, so find the canvas after inserting it.
		const canvas = await getEditorCanvas( page );
		const block = canvas.locator( '.wp-block-podcasting-podcast' );
		await block
			.locator( 'input[type="file"]' )
			.setInputFiles( AUDIO_FIXTURE );
		await expect( block.locator( 'audio' ) ).toHaveAttribute(
			'src',
			/example/
		);

		const panel = await openPodcastsPanel( page, editor );
		await panel.getByRole( 'checkbox', { name: show.name } ).check();

		const postId = await editor.publishPost();

		await page.goto( `/?p=${ postId }` );
		await expect(
			page.locator( '.wp-block-podcasting-podcast audio' )
		).toHaveAttribute( 'src', /example/ );

		await admin.visitAdminPage( 'edit.php' );
		await expect(
			page.locator(
				`#post-${ postId } .column-taxonomy-podcasting_podcasts`
			)
		).toContainText( show.name );
	} );
} );
