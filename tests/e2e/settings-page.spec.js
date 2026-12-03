/**
 * E2E: Settings page shows public Abilities and global on/off toggle.
 *
 * Requirement R7: "Settings screen: on/off, per-Ability toggle"
 */

const { test, expect } = require( '@playwright/test' );
const { loginAndGo } = require( './helpers/wp-admin' );

test.describe( 'Abilities Relay settings page', () => {
	test.beforeEach( async ( { page } ) => {
		await loginAndGo( page, 'options-general.php?page=abilities-relay-settings' );
	} );

	test( 'page loads with correct heading', async ( { page } ) => {
		await expect( page.getByRole( 'heading', { name: 'Abilities Relay', level: 1 } ) ).toBeVisible();
	} );

	test( 'global enable checkbox is present and checked by default', async ( { page } ) => {
		const toggle = page.locator( 'input[name="abilities_relay_enabled"]' );
		await expect( toggle ).toBeVisible();
		await expect( toggle ).toBeChecked();
	} );

	test( 'public Abilities are listed', async ( { page } ) => {
		// WP 6.9 ships core/get-site-info and core/get-environment-info as show_in_rest.
		await expect( page.getByText( 'core/get-site-info' ) ).toBeVisible();
		await expect( page.getByText( 'core/get-environment-info' ) ).toBeVisible();
	} );

	test( 'read-only badge is shown for readonly abilities', async ( { page } ) => {
		const badges = page.locator( '.abilities-relay-badge' );
		await expect( badges.first() ).toBeVisible();
		await expect( badges.first() ).toHaveText( 'read-only' );
	} );

	test( 'per-Ability checkbox is checked by default', async ( { page } ) => {
		const checkboxes = page.locator( 'input[name="abilities_relay_enabled_abilities[]"]' );
		for ( const cb of await checkboxes.all() ) {
			await expect( cb ).toBeChecked();
		}
	} );

	test( 'unchecking an ability and saving persists the change', async ( { page } ) => {
		const first = page.locator( 'input[name="abilities_relay_enabled_abilities[]"]' ).first();
		await first.uncheck();
		await page.click( 'input[type="submit"]' );
		await page.waitForLoadState( 'networkidle' );

		// After save, that checkbox should remain unchecked.
		await expect(
			page.locator( 'input[name="abilities_relay_enabled_abilities[]"]' ).first()
		).not.toBeChecked();

		await first.check();
		await page.click( 'input[type="submit"]' );
		await page.waitForLoadState( 'networkidle' );
	} );
} );
