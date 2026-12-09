/**
 * Shared E2E helpers.
 *
 * Every spec imports `test` and `expect` from here instead of from
 * `@wordpress/e2e-test-utils-playwright`. The extended `test` aborts every
 * browser request that leaves the test site, so no test reaches a real
 * off-site service.
 */

/**
 * External dependencies
 */
import { randomInt } from 'node:crypto';
import path from 'node:path';
import type { FrameLocator, Locator, Page } from '@playwright/test';

/**
 * WordPress dependencies
 */
import {
	test as base,
	expect,
	type Admin,
	type Editor,
	type RequestUtils,
} from '@wordpress/e2e-test-utils-playwright';

export const test = base.extend( {
	page: async ( { page, baseURL }, provide ) => {
		const siteOrigin = new URL( baseURL as string ).origin;

		await page.route(
			( url ) =>
				url.protocol.startsWith( 'http' ) && url.origin !== siteOrigin,
			( route ) => route.abort( 'blockedbyclient' )
		);

		await provide( page );
	},
} );

export { expect };

export const IMAGE_FIXTURE = path.join( __dirname, '../fixtures/example.jpg' );
export const AUDIO_FIXTURE = path.join( __dirname, '../fixtures/example.mp3' );

export const SHOWS_SCREEN =
	'edit-tags.php?taxonomy=podcasting_podcasts&podcasts=true';

/**
 * A podcast show as returned by the REST API.
 */
export type Show = {
	id: number;
	name: string;
};

/**
 * Returns a name that is unique within a test run.
 *
 * @param prefix Text to start the name with.
 */
export function uniqueName( prefix: string ): string {
	return `${ prefix } ${ randomInt( 1_000_000 ) }`;
}

/**
 * Deletes every podcast show.
 *
 * @param requestUtils Request utilities.
 */
export async function deleteAllShows( requestUtils: RequestUtils ) {
	const shows = await requestUtils.rest< Show[] >( {
		path: '/wp/v2/podcasting_podcasts',
		params: { per_page: 100, context: 'edit' },
	} );

	await Promise.all(
		shows.map( ( show ) =>
			requestUtils.rest( {
				method: 'DELETE',
				path: `/wp/v2/podcasting_podcasts/${ show.id }`,
				params: { force: true },
			} )
		)
	);
}

/**
 * Sets the onboarding status through the E2E helper plugin.
 *
 * @param requestUtils Request utilities.
 * @param status       New status: no, in-progress or completed.
 */
export async function setOnboardingStatus(
	requestUtils: RequestUtils,
	status: 'no' | 'in-progress' | 'completed'
) {
	await requestUtils.rest( {
		method: 'POST',
		path: '/simple-podcasting-e2e/v1/onboarding',
		data: { status },
	} );
}

/**
 * Finds a podcast show by its exact name.
 *
 * @param requestUtils Request utilities.
 * @param name         Show name.
 */
export async function findShow(
	requestUtils: RequestUtils,
	name: string
): Promise< Show | undefined > {
	const shows = await requestUtils.rest< Show[] >( {
		path: '/wp/v2/podcasting_podcasts',
		params: { search: name, context: 'edit' },
	} );

	return shows.find( ( show ) => show.name === name );
}

/**
 * Picks the first image in the Media Library modal that is open.
 *
 * @param page Page holding the modal.
 */
export async function selectFirstLibraryImage( page: Page ) {
	const modal = page.locator( '.media-modal' ).filter( { visible: true } );

	await modal.getByRole( 'tab', { name: 'Media Library' } ).click();
	await modal.locator( '.attachments .attachment' ).first().click();
	await modal.locator( '.media-button-select' ).click();
}

/**
 * Returns the document the block editor renders blocks into.
 *
 * With this plugin active, WordPress 6.9 renders the post editor's blocks
 * in the page, while 7.1 and trunk render them in the editor-canvas iframe.
 * 7.0 starts in the iframe but leaves it once the post holds a block below
 * API version 3, such as the Podcast block, so call this again after
 * inserting one.
 *
 * @param page Page holding the editor.
 */
export async function getEditorCanvas(
	page: Page
): Promise< FrameLocator | Page > {
	const iframe = page.locator( 'iframe[name="editor-canvas"]' );

	await page
		.locator( 'iframe[name="editor-canvas"], .editor-styles-wrapper' )
		.first()
		.waitFor();

	return ( await iframe.count() ) > 0
		? page.frameLocator( 'iframe[name="editor-canvas"]' )
		: page;
}

/**
 * Opens a new post in the block editor, with or without the canvas iframe.
 *
 * Admin.createNewPost() waits for the iframe, which isn't there on the 6.9
 * floor (see getEditorCanvas()).
 *
 * @param admin  Admin utilities.
 * @param editor Editor utilities.
 * @param page   Page to use.
 * @param title  Optional post title.
 * @return The editor canvas.
 */
export async function createNewPost(
	admin: Admin,
	editor: Editor,
	page: Page,
	title?: string
): Promise< FrameLocator | Page > {
	await admin.visitAdminPage(
		'post-new.php',
		title ? new URLSearchParams( { post_title: title } ).toString() : ''
	);
	await editor.setPreferences( 'core/edit-post', {
		welcomeGuide: false,
		fullscreenMode: false,
	} );

	const canvas = await getEditorCanvas( page );
	await canvas.locator( '.editor-styles-wrapper' ).first().waitFor();

	return canvas;
}

/**
 * Opens the Podcasts panel on the Post tab of the editor settings sidebar.
 *
 * @param page   Page holding the editor.
 * @param editor Editor utilities.
 * @return The panel.
 */
export async function openPodcastsPanel(
	page: Page,
	editor: Editor
): Promise< Locator > {
	await editor.openDocumentSettingsSidebar();

	const settings = page.getByRole( 'region', { name: 'Editor settings' } );
	await settings.getByRole( 'tab', { name: 'Post' } ).click();

	const toggle = settings.getByRole( 'button', { name: 'Podcasts' } );
	if ( ( await toggle.getAttribute( 'aria-expanded' ) ) === 'false' ) {
		await toggle.click();
	}

	return page.locator( '.podcasting__podcast-list' );
}

/**
 * Show settings filled in on the Add New Podcast form.
 */
type ShowFields = {
	typeOfShow?: string;
	author: string;
	summary: string;
	category: string;
};

/**
 * Fills the show settings on the Add New Podcast form, including the cover image.
 *
 * @param page   Page on the podcasts screen.
 * @param fields Settings to fill.
 */
export async function fillShowFields( page: Page, fields: ShowFields ) {
	if ( fields.typeOfShow ) {
		await page
			.locator( '#podcasting_type_of_show' )
			.selectOption( { label: fields.typeOfShow } );
	}
	await page.locator( '#podcasting_talent_name' ).fill( fields.author );
	await page.locator( '#podcasting_summary' ).fill( fields.summary );
	await page
		.locator( '#podcasting_category_1' )
		.selectOption( fields.category );

	await page.locator( '#image-podcasting_image' ).click();
	await selectFirstLibraryImage( page );
}

/**
 * Adds a show through the Add New Podcast form and returns it.
 *
 * @param admin        Admin utilities.
 * @param page         Page to use.
 * @param requestUtils Request utilities.
 * @param name         Show name.
 * @param fields       Settings to fill.
 */
export async function addShowThroughForm(
	admin: Admin,
	page: Page,
	requestUtils: RequestUtils,
	name: string,
	fields: ShowFields
): Promise< Show > {
	await admin.visitAdminPage( SHOWS_SCREEN );
	await page.locator( '#tag-name' ).fill( name );
	await fillShowFields( page, fields );

	const added = page.waitForResponse(
		( response ) =>
			response.url().includes( 'admin-ajax.php' ) &&
			response.request().postData()?.includes( 'action=add-tag' ) === true
	);
	await page.getByRole( 'button', { name: 'Add New Podcast' } ).click();
	await added;

	await expect(
		page.locator( '#the-list .row-title', { hasText: name } )
	).toBeVisible();

	const show = await findShow( requestUtils, name );
	expect( show ).toBeDefined();

	return show as Show;
}
