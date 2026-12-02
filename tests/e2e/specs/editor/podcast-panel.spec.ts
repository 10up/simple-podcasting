/**
 * The Podcasts panel and Add New Podcast modal in the block editor.
 */

/**
 * External dependencies
 */
import type { Locator, Page } from '@playwright/test';

/**
 * WordPress dependencies
 */
import type { Editor } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import {
	test,
	expect,
	createNewPost,
	deleteAllShows,
	openPodcastsPanel,
	selectFirstLibraryImage,
	uniqueName,
	IMAGE_FIXTURE,
} from '../../utils/helpers';

const ARTIST = 'Alex Neason';
const CATEGORY = 'society-culture:documentary';
const SUMMARY =
	'At the 1998 Olympics in Nagano, Japan, one athlete pulled a move that, as far as we know, no one else had ever attempted.';

/**
 * Opens the Add New Podcast modal from the Podcasts panel.
 *
 * @param page   Page holding the editor.
 * @param editor Editor utilities.
 * @return The modal.
 */
async function openAddPodcastModal(
	page: Page,
	editor: Editor
): Promise< Locator > {
	const panel = await openPodcastsPanel( page, editor );
	await panel.getByRole( 'button', { name: 'Add New Podcast' } ).click();

	const modal = page.getByRole( 'dialog', { name: 'Add New Podcast' } );
	await expect( modal ).toBeVisible();

	return modal;
}

/**
 * Fills every required field of the Add New Podcast modal except the image.
 *
 * @param modal The modal.
 * @param name  Show name.
 */
async function fillShowDetails( modal: Locator, name: string ) {
	await modal.locator( '.podcasting__modal-name-field input' ).fill( name );
	await modal
		.locator( '.podcasting__modal-artist-field input' )
		.fill( ARTIST );
	await modal
		.locator( '.podcasting__modal-category-field select' )
		.selectOption( CATEGORY );
	await modal
		.locator( '.podcasting__modal-summary-field textarea' )
		.fill( SUMMARY );
}

test.describe( 'Podcasts panel', () => {
	test.beforeAll( async ( { requestUtils } ) => {
		await deleteAllShows( requestUtils );
		await requestUtils.deleteAllMedia();
		await requestUtils.uploadMedia( IMAGE_FIXTURE );
	} );

	test.beforeEach( async ( { admin, editor, page } ) => {
		await createNewPost( admin, editor, page );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deleteAllPosts();
		await deleteAllShows( requestUtils );
		await requestUtils.deleteAllMedia();
	} );

	test( 'is shown in the document settings', async ( { page, editor } ) => {
		const panel = await openPodcastsPanel( page, editor );

		await expect( panel ).toBeVisible();
	} );

	test( 'opens the Add New Podcast modal', async ( { page, editor } ) => {
		const modal = await openAddPodcastModal( page, editor );

		await expect(
			modal.locator( '.components-modal__content' )
		).toBeVisible();
	} );

	test( 'marks every modal field as required', async ( { page, editor } ) => {
		const modal = await openAddPodcastModal( page, editor );

		await expect(
			modal.locator( '.podcasting__modal-name-field input' )
		).toHaveAttribute( 'required', '' );
		await expect(
			modal.locator( '.podcasting__modal-artist-field input' )
		).toHaveAttribute( 'required', '' );
		await expect(
			modal.locator( '.podcasting__modal-category-field select' )
		).toHaveAttribute( 'required', '' );
		await expect(
			modal.locator( '.podcasting__modal-summary-field textarea' )
		).toHaveAttribute( 'required', '' );
	} );

	test( 'creates a show from the modal', async ( { page, editor } ) => {
		const name = uniqueName( 'Family People' );
		const modal = await openAddPodcastModal( page, editor );
		await fillShowDetails( modal, name );

		const selectImage = modal.locator( '.podcasting__select-image-btn' );
		const createButton = modal.locator( '.podcasting__create-podcast-btn' );

		await selectImage.click();
		await selectFirstLibraryImage( page );
		await expect( selectImage ).toHaveText( 'Replace Image' );
		await expect(
			modal.locator( '.podcasting__remove-image-btn' )
		).toBeVisible();
		await expect(
			modal.locator( '.podcasting-cover-preview' )
		).toBeVisible();
		await expect( createButton ).toBeEnabled();

		// Without a cover image the show can't be created.
		await modal.locator( '.podcasting__remove-image-btn' ).click();
		await expect( selectImage ).toHaveText( 'Select Image' );
		await expect( createButton ).toBeDisabled();

		await selectImage.click();
		await selectFirstLibraryImage( page );
		await createButton.click();

		const created = page.getByRole( 'dialog', {
			name: 'Podcast created!',
		} );
		await expect( created ).toBeVisible();

		await created
			.getByRole( 'button', { name: 'Add another Podcast' } )
			.click();
		await expect(
			page.getByRole( 'dialog', { name: 'Add New Podcast' } )
		).toBeVisible();
		await expect(
			page.locator( '.podcasting__podcast-list-item label', {
				hasText: name,
			} )
		).toBeVisible();
	} );

	test( 'saves the modal fields as the show settings', async ( {
		admin,
		page,
		editor,
	} ) => {
		const name = uniqueName( 'Family People' );
		const modal = await openAddPodcastModal( page, editor );
		await fillShowDetails( modal, name );
		await modal.locator( '.podcasting__select-image-btn' ).click();
		await selectFirstLibraryImage( page );
		await modal.locator( '.podcasting__create-podcast-btn' ).click();
		await expect(
			page.getByRole( 'dialog', { name: 'Podcast created!' } )
		).toBeVisible();

		await admin.visitAdminPage(
			'edit-tags.php?taxonomy=podcasting_podcasts&podcasts=true'
		);
		await page.locator( '#the-list .row-title', { hasText: name } ).click();

		await expect( page.locator( '#name' ) ).toHaveValue( name );
		await expect( page.locator( '#podcasting_talent_name' ) ).toHaveValue(
			ARTIST
		);
		await expect( page.locator( '#podcasting_summary' ) ).toHaveValue(
			SUMMARY
		);
		await expect(
			page.locator( '.podasting-existing-image img' )
		).toHaveAttribute( 'src', /example/ );
		await expect( page.locator( '#podcasting_category_1' ) ).toHaveValue(
			CATEGORY
		);
	} );
} );
