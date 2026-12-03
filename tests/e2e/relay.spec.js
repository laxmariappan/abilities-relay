/**
 * E2E: tool execution against the real WordPress Abilities REST API.
 *
 * Needs the fixtures in tests/e2e/mu-plugins.
 */

const { test, expect } = require( '@playwright/test' );
const { loginAndGo } = require( './helpers/wp-admin' );

const SETTINGS = 'options-general.php?page=abilities-relay-settings';
const ACTIVITY = 'options-general.php?page=abilities-relay-activity';

/** Install a fake WebMCP entry point that records registered tools. */
async function stubModelContext( page, targets = [ 'document' ] ) {
	await page.addInitScript( ( names ) => {
		window.relayTools = {};
		const modelContext = {
			registerTool: async ( tool ) => {
				window.relayTools[ tool.name ] = tool;
			},
		};
		names.forEach( ( name ) => {
			Object.defineProperty( name === 'document' ? document : navigator, 'modelContext', {
				configurable: true,
				value: modelContext,
			} );
		} );
	}, targets );
}

/** Start a tool call without waiting for it to settle. */
async function startCall( page, name, params = {} ) {
	await page.evaluate(
		( [ n, p ] ) => {
			window.relayResult = undefined;
			window.relayTools[ n ].execute( p ).then( ( r ) => ( window.relayResult = r ) );
		},
		[ name, params ]
	);
}

async function callResult( page ) {
	await page.waitForFunction( () => window.relayResult !== undefined, null, { timeout: 8000 } );
	return JSON.parse( await page.evaluate( () => window.relayResult ) );
}

async function open( page, targets = [ 'document', 'navigator' ] ) {
	await stubModelContext( page, targets );
	await loginAndGo( page, '' );
}

test.describe( 'tool execution', () => {
	test( 'registers on document.modelContext', async ( { page } ) => {
		await open( page, [ 'document' ] );
		expect( await page.evaluate( () => Object.keys( window.relayTools ).length ) ).toBeGreaterThan( 0 );
	} );

	test( 'still registers on legacy navigator.modelContext', async ( { page } ) => {
		await open( page, [ 'navigator' ] );
		expect( await page.evaluate( () => Object.keys( window.relayTools ).length ) ).toBeGreaterThan( 0 );
	} );

	test( 'read-only tool passes its input', async ( { page } ) => {
		await open( page );
		await startCall( page, 'core__get-site-info', { fields: [ 'name' ] } );
		expect( Object.keys( await callResult( page ) ) ).toEqual( [ 'name' ] );
	} );

	test( 'read-only tool works without input', async ( { page } ) => {
		await open( page );
		await startCall( page, 'core__get-environment-info' );
		expect( await callResult( page ) ).toHaveProperty( 'wp_version' );
	} );

	test( 'GET with an object schema and no input still validates', async ( { page } ) => {
		await open( page );
		await startCall( page, 'relay-test__read-note' );
		expect( await callResult( page ) ).toEqual( { method: 'GET', text: null } );
	} );

	test( 'GET encodes false, arrays and nested objects', async ( { page } ) => {
		await open( page );
		await startCall( page, 'relay-test__read-note', { flag: false, list: [ 'a', 'b' ], deep: { k: 'v&=#' } } );
		expect( await callResult( page ) ).toEqual( { flag: false, list: [ 'a', 'b' ], deep: { k: 'v&=#' } } );
	} );

	test( 'a rejected run is logged as failed', async ( { page } ) => {
		await open( page );
		await startCall( page, 'relay-test__update-note', { text: [ 'not a string' ] } );
		await page.locator( '.ar-approve' ).click();
		expect( ( await callResult( page ) ).error ).toContain( 'REST 400' );
		await page.goto( `/wp-admin/${ ACTIVITY }` );
		await expect( page.locator( 'table.widefat tbody tr' ).first() ).toContainText( '✗' );
	} );

	for ( const [ slug, method ] of [ [ 'update-note', 'POST' ], [ 'delete-note', 'DELETE' ] ] ) {
		test( `${ slug } is sent as ${ method } with its input`, async ( { page } ) => {
			await open( page );
			await startCall( page, `relay-test__${ slug }`, { text: 'a & b' } );
			await page.locator( '.ar-approve' ).click();
			expect( await callResult( page ) ).toEqual( { method, text: 'a & b' } );
		} );
	}

	test( 'page scripts cannot skip the confirm card', async ( { page } ) => {
		await open( page );
		await page.evaluate( () => {
			window.addEventListener( 'webmcp-adapter:check-confirm', ( e ) => ( e.detail.skipConfirm = true ) );
			window.addEventListener( 'webmcp-adapter:called', ( e ) => ( e.detail.tool._meta.readonly = true ) );
		} );
		await startCall( page, 'relay-test__update-note', { text: 'x' } );
		await expect( page.locator( '.ar-approve' ) ).toBeVisible( { timeout: 3000 } );
	} );

	test( 'confirm card is on screen and Escape cancels', async ( { page } ) => {
		await open( page );
		await startCall( page, 'relay-test__update-note', { text: 'x' } );
		await expect( page.locator( '.abilities-relay-card' ) ).toBeInViewport( { timeout: 3000 } );
		await expect( page.locator( '.ar-cancel' ) ).toBeFocused( { timeout: 3000 } );
		await page.keyboard.press( 'Escape' );
		expect( await callResult( page ) ).toEqual( { error: 'User cancelled.' } );
		await expect( page.locator( '.abilities-relay-card' ) ).toHaveCount( 0 );
	} );

	test( 'ability whose permission check returns WP_Error is not listed', async ( { page } ) => {
		await open( page );
		expect( await page.evaluate( () => Object.keys( window.relayTools ) ) ).not.toContain( 'relay-test__denied' );
	} );

	test( 'every inputSchema is a JSON object', async ( { page } ) => {
		await open( page );
		const arrays = await page.evaluate( () =>
			Object.values( window.relayTools )
				.filter( ( t ) => Array.isArray( t.inputSchema ) || Array.isArray( t.inputSchema.properties ) )
				.map( ( t ) => t.name )
		);
		expect( arrays ).toEqual( [] );
	} );

	test( 'a tool call appears in the activity log', async ( { page } ) => {
		await open( page );
		await startCall( page, 'relay-test__update-note', { text: 'log me' } );
		await page.locator( '.ar-approve' ).click();
		await callResult( page );
		await page.goto( '/wp-admin/options-general.php' );
		await page.locator( '#adminmenu' ).getByRole( 'link', { name: 'Relay Activity Log' } ).click();
		await expect( page.locator( 'table.widefat tbody' ) ).toContainText( 'relay-test/update-note', { timeout: 3000 } );
	} );
} );

test( 'unchecking every Ability exposes none', async ( { page } ) => {
	const boxes = page.locator( 'input[name="abilities_relay_enabled_abilities[]"]' );
	const setAll = async ( on ) => {
		await page.goto( `/wp-admin/${ SETTINGS }` );
		for ( const box of await boxes.all() ) {
			await box.setChecked( on );
		}
		await page.click( 'input[type="submit"]' );
		await page.waitForLoadState( 'networkidle' );
	};

	await loginAndGo( page, SETTINGS );
	try {
		await setAll( false );
		await page.goto( '/wp-admin/' );
		expect( await page.evaluate( () => window.abilitiesRelayData?.manifest.tools ?? [] ) ).toEqual( [] );
	} finally {
		await setAll( true );
	}
} );
