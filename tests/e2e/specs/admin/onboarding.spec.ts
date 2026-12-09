/**
 * The onboarding wizard shown when the plugin is activated with no shows.
 */

/**
 * WordPress dependencies
 */
import type { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import {
	test,
	expect,
	deleteAllShows,
	findShow,
	selectFirstLibraryImage,
	setOnboardingStatus,
	uniqueName,
	IMAGE_FIXTURE,
} from '../../utils/helpers';

/**
 * Restarts onboarding: no shows, status "no", plugin reactivated.
 *
 * @param requestUtils Request utilities.
 */
async function restartOnboarding( requestUtils: RequestUtils ) {
	await deleteAllShows( requestUtils );
	await requestUtils.deactivatePlugin( 'simple-podcasting' );
	await setOnboardingStatus( requestUtils, 'no' );
	await requestUtils.activatePlugin( 'simple-podcasting' );
}

test.describe( 'Onboarding', () => {
	test.beforeAll( async ( { requestUtils } ) => {
		await requestUtils.deleteAllMedia();
		await requestUtils.uploadMedia( IMAGE_FIXTURE );
	} );

	test.beforeEach( async ( { requestUtils } ) => {
		await restartOnboarding( requestUtils );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await setOnboardingStatus( requestUtils, 'completed' );
		await deleteAllShows( requestUtils );
		await requestUtils.deleteAllMedia();
	} );

	test( 'shows an error when the show name is missing', async ( {
		admin,
		page,
	} ) => {
		await admin.visitAdminPage( 'index.php' );
		await expect( page ).toHaveURL( /page=simple-podcasting-onboarding/ );
		await expect( page ).toHaveURL( /step=1/ );

		// Submit without the browser's required-field checks, as a direct POST would.
		await page
			.locator( '#simple-podcasting__create-podcast-button' )
			.evaluate( ( button ) => button.closest( 'form' )?.submit() );

		await expect( page.locator( '.notice-error' ) ).toContainText(
			'A podcast name is required.'
		);
	} );

	test( 'creates the first show and completes onboarding', async ( {
		admin,
		page,
		requestUtils,
	} ) => {
		await admin.visitAdminPage( 'index.php' );
		await expect( page ).toHaveURL( /page=simple-podcasting-onboarding/ );
		await expect( page ).toHaveURL( /step=1/ );

		const name = uniqueName( 'Onboarding' );
		await page.locator( 'input[name="podcast-name"]' ).fill( name );
		await page
			.locator( 'input[name="podcast-artist"]' )
			.fill( 'Person Doe' );
		await page
			.locator( 'textarea[name="podcast-description"]' )
			.fill( 'Lorem ipsum dolor' );
		await page
			.locator( 'select[name="podcast-category"]' )
			.selectOption( { label: 'Arts' } );
		await page.locator( '#simple-podcasting__upload-cover-image' ).click();
		await selectFirstLibraryImage( page );

		await page
			.locator( '#simple-podcasting__create-podcast-button' )
			.evaluate( ( button ) => button.closest( 'form' )?.submit() );

		await expect( page ).toHaveURL( /step=2/ );
		expect( await findShow( requestUtils, name ) ).toBeDefined();

		await admin.visitAdminPage( 'options.php' );
		await expect(
			page.locator( '#simple_podcasting_onboarding' )
		).toHaveValue( 'completed' );
	} );
} );
