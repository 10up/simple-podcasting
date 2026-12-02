/**
 * Deactivating and reactivating the plugin from the Plugins screen.
 */

/**
 * Internal dependencies
 */
import { test, expect } from '../../utils/helpers';

test.describe( 'Plugin activation', () => {
	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.activatePlugin( 'simple-podcasting' );
	} );

	test( 'can be deactivated and activated again', async ( {
		admin,
		page,
	} ) => {
		await admin.visitAdminPage( 'plugins.php' );
		const row = page.locator( 'tr[data-slug="simple-podcasting"]' );

		await row
			.getByRole( 'link', { name: 'Deactivate Simple Podcasting' } )
			.click();
		await expect( row ).toHaveClass( /\binactive\b/ );

		await row
			.getByRole( 'link', { name: 'Activate Simple Podcasting' } )
			.click();
		await expect( row ).toHaveClass( /\bactive\b/ );
		await expect(
			row.getByRole( 'link', { name: 'Deactivate Simple Podcasting' } )
		).toBeVisible();
	} );
} );
