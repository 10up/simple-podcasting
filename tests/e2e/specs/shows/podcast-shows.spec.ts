/**
 * Managing podcast shows on the Podcasts screens.
 */

/**
 * Internal dependencies
 */
import {
	test,
	expect,
	addShowThroughForm,
	deleteAllShows,
	uniqueName,
	IMAGE_FIXTURE,
	SHOWS_SCREEN,
	type Show,
} from '../../utils/helpers';

const SHOW_FIELDS = {
	author: 'Person Doe',
	summary: 'Lorem ipsum dolor',
	category: 'arts:food',
};

test.describe( 'Podcast shows', () => {
	test.beforeAll( async ( { requestUtils } ) => {
		await deleteAllShows( requestUtils );
		await requestUtils.deleteAllMedia();
		await requestUtils.uploadMedia( IMAGE_FIXTURE );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await deleteAllShows( requestUtils );
		await requestUtils.deleteAllMedia();
	} );

	test( 'has a top-level Podcasts menu item', async ( { admin, page } ) => {
		await admin.visitAdminPage( 'index.php' );

		await expect(
			page.locator(
				'#toplevel_page_edit-tags-taxonomy-podcasting_podcasts-amp-podcasts-true .wp-menu-name'
			)
		).toHaveText( 'Podcasts' );
	} );

	test( 'shows the Podcasts screen with the add form and help notice', async ( {
		admin,
		page,
	} ) => {
		await admin.visitAdminPage( SHOWS_SCREEN );

		await expect(
			page.getByRole( 'heading', { level: 1, name: 'Podcasts' } )
		).toBeVisible();
		await expect(
			page.getByRole( 'heading', { level: 2, name: 'Add New Podcast' } )
		).toBeVisible();
		await expect(
			page.locator( '.notice-info', {
				hasText: 'Once at least one podcast exists',
			} )
		).toBeVisible();
	} );

	test( 'adds a show', async ( { admin, page, requestUtils } ) => {
		const name = uniqueName( 'Remote work' );

		await addShowThroughForm(
			admin,
			page,
			requestUtils,
			name,
			SHOW_FIELDS
		);

		await admin.visitAdminPage( SHOWS_SCREEN );
		await expect(
			page.locator( '#the-list .row-title', { hasText: name } )
		).toBeVisible();
	} );

	test( 'renames a show', async ( { admin, page, requestUtils } ) => {
		const show = await requestUtils.rest< Show >( {
			method: 'POST',
			path: '/wp/v2/podcasting_podcasts',
			data: { name: uniqueName( 'Remote work' ) },
		} );
		const newName = uniqueName( 'Distributed' );

		await admin.visitAdminPage(
			`term.php?taxonomy=podcasting_podcasts&tag_ID=${ show.id }`
		);
		await page.locator( '#name' ).fill( newName );
		await page.locator( '#slug' ).fill( '' );
		await page.getByRole( 'button', { name: 'Update' } ).click();
		await expect( page.locator( '#message' ) ).toBeVisible();

		await admin.visitAdminPage( SHOWS_SCREEN );
		await expect(
			page.locator( '#the-list .row-title', { hasText: newName } )
		).toBeVisible();
		await expect(
			page.locator( '#the-list .row-title', { hasText: show.name } )
		).toHaveCount( 0 );
	} );

	test( 'deletes a show', async ( { admin, page, requestUtils } ) => {
		const show = await requestUtils.rest< Show >( {
			method: 'POST',
			path: '/wp/v2/podcasting_podcasts',
			data: { name: uniqueName( 'Distributed' ) },
		} );

		await admin.visitAdminPage(
			`term.php?taxonomy=podcasting_podcasts&tag_ID=${ show.id }`
		);
		page.once( 'dialog', ( dialog ) => dialog.accept() );
		await page.getByRole( 'link', { name: 'Delete' } ).click();
		await page.waitForURL( /edit-tags\.php/ );

		await admin.visitAdminPage( SHOWS_SCREEN );
		await expect(
			page.locator( '#the-list .row-title', { hasText: show.name } )
		).toHaveCount( 0 );
	} );

	for ( const [ value, label ] of [
		[ '0', 'n/a' ],
		[ 'serial', 'Serial' ],
		[ 'episodic', 'Episodic' ],
	] ) {
		test( `saves the ${ label } type of show`, async ( {
			admin,
			page,
			requestUtils,
		} ) => {
			const show = await addShowThroughForm(
				admin,
				page,
				requestUtils,
				uniqueName( 'Podcast' ),
				{ ...SHOW_FIELDS, typeOfShow: label }
			);

			await admin.visitAdminPage(
				`term.php?taxonomy=podcasting_podcasts&tag_ID=${ show.id }`
			);
			await expect(
				page.locator( '#podcasting_type_of_show' )
			).toHaveValue( value );
		} );
	}
} );
