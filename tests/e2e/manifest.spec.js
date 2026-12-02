/**
 * E2E: Browser JS loads and inlines the manifest correctly.
 *
 * Requirements R2, R3: register tools when navigator.modelContext exists;
 * no errors when it doesn't.
 */

const { test, expect } = require( '@playwright/test' );
const { loginAndGo } = require( './helpers/wp-admin' );

test.describe( 'Abilities Relay browser manifest', () => {
	test( 'abilitiesRelayData is on window in wp-admin', async ( { page } ) => {
		await loginAndGo( page, '' );

		const data = await page.evaluate( () => window.abilitiesRelayData );

		expect( data ).toBeTruthy();
		expect( Array.isArray( data.manifest.tools ) ).toBe( true );
		expect( data.manifest.tools.length ).toBeGreaterThan( 0 );
		expect( data.nonce ).toBeTruthy();
	} );

	test( 'manifest tools have required WebMCP fields', async ( { page } ) => {
		await loginAndGo( page, '' );

		const tools = await page.evaluate( () => window.abilitiesRelayData.manifest.tools );

		for ( const tool of tools ) {
			expect( typeof tool.name ).toBe( 'string' );
			expect( tool.name ).toMatch( /^[a-zA-Z0-9_-]+$/ );
			expect( typeof tool.description ).toBe( 'string' );
			expect( tool.description.length ).toBeGreaterThan( 0 );
			expect( typeof tool.inputSchema ).toBe( 'object' );
			expect( tool._meta ).toMatchObject( {
				abilityName: expect.any( String ),
				readonly: expect.any( Boolean ),
				destructive: expect.any( Boolean ),
			} );
		}
	} );

	test( 'no JS errors when navigator.modelContext is absent', async ( { page } ) => {
		const errors = [];
		page.on( 'pageerror', ( err ) => errors.push( err.message ) );

		await loginAndGo( page, '' );

		// Filter to only our script's errors.
		const ours = errors.filter( ( e ) => e.includes( 'abilitiesRelay' ) || e.includes( 'modelContext' ) );
		expect( ours ).toHaveLength( 0 );
	} );

	test( 'tools are not registered when plugin is disabled', async ( { page } ) => {
		// Disable via settings, then check the manifest is empty.
		await loginAndGo( page, 'options-general.php?page=abilities-relay-settings' );
		await page.locator( 'input[name="abilities_relay_enabled"]' ).uncheck();
		await page.click( 'input[type="submit"]' );
		await page.waitForLoadState( 'networkidle' );

		await loginAndGo( page, '' );

		const data = await page.evaluate( () => window.abilitiesRelayData );
		// When disabled, the script isn't enqueued — data will be undefined.
		expect( data ).toBeFalsy();

		// Re-enable for other tests.
		await loginAndGo( page, 'options-general.php?page=abilities-relay-settings' );
		await page.locator( 'input[name="abilities_relay_enabled"]' ).check();
		await page.click( 'input[type="submit"]' );
	} );
} );
