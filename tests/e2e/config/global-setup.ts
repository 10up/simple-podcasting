/**
 * Runs once before the E2E suite.
 *
 * Logs in as admin and saves the storage state every spec reuses, then resets
 * the site to a known state.
 */

/**
 * External dependencies
 */
import { request } from '@playwright/test';
import type { FullConfig } from '@playwright/test';

/**
 * WordPress dependencies
 */
import { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import { deleteAllShows, setOnboardingStatus } from '../utils/helpers';

async function globalSetup( config: FullConfig ) {
	const { storageState, baseURL } = config.projects[ 0 ].use;
	const storageStatePath =
		typeof storageState === 'string' ? storageState : undefined;

	const requestContext = await request.newContext( { baseURL } );
	const requestUtils = new RequestUtils( requestContext, {
		storageStatePath,
	} );

	// Authenticate and save the storageState to disk.
	await requestUtils.setupRest();

	// Reset the test environment before running the tests.
	await Promise.all( [
		requestUtils.deleteAllPosts(),
		requestUtils.deleteAllBlocks(),
		requestUtils.deleteAllMedia(),
		requestUtils.resetPreferences(),
		deleteAllShows( requestUtils ),
	] );

	/*
	 * Activating the plugin with no shows starts onboarding, which redirects
	 * the next wp-admin page load to the wizard. Mark it completed so specs
	 * land on the screen they open; the onboarding spec restarts it itself.
	 */
	await setOnboardingStatus( requestUtils, 'completed' );

	await requestContext.dispose();
}

export default globalSetup;
