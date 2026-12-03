/**
 * Abilities Relay — browser side.
 *
 * Reads the manifest inlined by PHP, feature-detects WebMCP, and registers one
 * tool per Ability.
 *
 * Zero cost on browsers without WebMCP: the feature-detect is the only
 * synchronous work at load time.
 */

import './confirm.css';

( function () {
	// navigator.modelContext is the older entry point.
	const modelContext = document.modelContext || navigator.modelContext;

	if ( ! modelContext || typeof modelContext.registerTool !== 'function' ) {
		return;
	}

	const { manifest, nonce, restUrl } = abilitiesRelayData;

	if ( ! manifest || ! Array.isArray( manifest.tools ) || manifest.tools.length === 0 ) {
		return;
	}

	let cardCount = 0;

	registerTools();

	async function registerTools() {
		for ( const tool of manifest.tools ) {
			if ( tool._meta?.webmcpEnabled === false ) {
				continue;
			}

			// Private copy: event listeners must not be able to change how a call behaves.
			const own = copy( tool );
			const isReadOnly = own._meta.readonly === true && own._meta.destructive !== true;

			try {
				await modelContext.registerTool( {
					name: own.name,
					description: own.description,
					inputSchema: own.inputSchema,
					annotations: {
						readOnlyHint: isReadOnly,
						consequentialHint: ! isReadOnly,
					},
					execute: ( params ) => executeTool( own, isReadOnly, params ),
				} );
				emit( 'registered', { tool: copy( own ) } );
			} catch ( err ) {
				// One rejected tool must not stop the rest.
				window.console.warn( `Abilities Relay: could not register ${ own.name }`, err );
			}
		}
	}

	/**
	 * Execute a tool call. Read-only tools run immediately; everything else
	 * always waits for the confirm card.
	 *
	 * @param {Object}  tool       The tool descriptor from the manifest.
	 * @param {boolean} isReadOnly Whether the call may skip confirmation.
	 * @param {Object}  params     The agent-supplied input.
	 * @return {Promise<string>} JSON string result, or error.
	 */
	async function executeTool( tool, isReadOnly, params ) {
		// What the user approves is exactly what gets sent.
		const input = copy( params || {} );

		emit( 'called', { tool: copy( tool ), params: copy( input ) } );

		if ( ! isReadOnly ) {
			const approved = await showConfirmCard( tool, input );
			if ( ! approved ) {
				emit( 'cancelled', { tool: copy( tool ) } );
				return JSON.stringify( { error: 'User cancelled.' } );
			}
		}

		try {
			const result = await callAbilityRest( tool, input );
			emit( 'result', { tool: copy( tool ), result, ok: true } );
			return trimOutput( JSON.stringify( result ) );
		} catch ( err ) {
			emit( 'result', { tool: copy( tool ), error: err.message, ok: false } );
			return JSON.stringify( { error: err.message } );
		}
	}

	/**
	 * Show a modal confirm card and wait for the user's choice.
	 * Escape and Cancel both resolve false.
	 *
	 * @param {Object} tool  The tool descriptor.
	 * @param {Object} input The input that will be sent.
	 * @return {Promise<boolean>} Whether the user approved.
	 */
	function showConfirmCard( tool, input ) {
		return new Promise( ( resolve ) => {
			const isDestructive = tool._meta.destructive === true;
			const id = `ar-card-${ ++cardCount }`;
			const dialog = document.createElement( 'dialog' );

			dialog.className = 'abilities-relay-card' + ( isDestructive ? ' is-destructive' : '' );
			dialog.setAttribute( 'aria-labelledby', `${ id }-title` );
			dialog.setAttribute( 'aria-describedby', `${ id }-desc` );
			dialog.innerHTML = `
				<h2 id="${ id }-title">${ isDestructive ? '⚠️ ' : '' }Allow agent action?</h2>
				<p id="${ id }-desc">
					The browser agent wants to call <strong>${ escHtml( tool._meta.abilityName ) }</strong>.
				</p>
				<pre class="abilities-relay-params">${ escHtml( JSON.stringify( input, null, 2 ) ) }</pre>
				<form method="dialog" class="abilities-relay-actions">
					<button class="button button-primary ar-approve" value="approve">Approve</button>
					<button class="button ar-cancel" value="cancel" autofocus>Cancel</button>
				</form>
			`;

			dialog.addEventListener( 'close', () => {
				dialog.remove();
				resolve( dialog.returnValue === 'approve' );
			} );

			document.body.appendChild( dialog );
			dialog.showModal();
		} );
	}

	/**
	 * Call the core Abilities REST run endpoint.
	 *
	 * GET and DELETE take `input` in the query string; POST takes it in the JSON body.
	 *
	 * @param {Object} tool  The tool descriptor.
	 * @param {Object} input Input from the agent.
	 * @return {Promise<*>} Decoded response.
	 */
	async function callAbilityRest( tool, input ) {
		const { abilityName, method, sendEmptyObject } = tool._meta;
		const route = `wp-abilities/v1/abilities/${ abilityName.split( '/' ).map( encodeURIComponent ).join( '/' ) }/run`;
		const url = new URL( restUrl );

		// Plain permalinks carry the route in ?rest_route= instead of the path.
		if ( url.searchParams.has( 'rest_route' ) ) {
			url.searchParams.set( 'rest_route', `/${ route }` );
		} else {
			url.pathname = url.pathname.replace( /\/?$/, '/' ) + route;
		}

		const hasInput = Object.keys( input ).length > 0 || sendEmptyObject;
		const init = {
			method,
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': nonce, 'X-Abilities-Relay': tool.name },
		};

		if ( method === 'POST' ) {
			init.headers[ 'Content-Type' ] = 'application/json';
			init.body = JSON.stringify( hasInput ? { input } : {} );
		} else if ( hasInput ) {
			appendQuery( url.searchParams, 'input', input );
		}

		const response = await fetch( url, init );

		if ( ! response.ok ) {
			const body = await response.text();
			throw new Error( `REST ${ response.status }: ${ body.slice( 0, 200 ) }` );
		}

		return response.json();
	}

	/**
	 * Add a value to a query string in PHP's bracket notation.
	 *
	 * Booleans become 1/0 because PHP treats the string "false" as true.
	 * Null and empty containers become an empty string.
	 *
	 * @param {URLSearchParams} query Target.
	 * @param {string}          key   Parameter name.
	 * @param {*}               value Value to encode.
	 */
	function appendQuery( query, key, value ) {
		if ( value !== null && typeof value === 'object' && Object.keys( value ).length ) {
			Object.entries( value ).forEach( ( [ k, v ] ) => appendQuery( query, `${ key }[${ k }]`, v ) );
		} else if ( typeof value === 'boolean' ) {
			query.append( key, value ? '1' : '0' );
		} else if ( value === null || typeof value === 'object' ) {
			query.append( key, '' );
		} else {
			query.append( key, String( value ) );
		}
	}

	/**
	 * Trim output to 1 500 characters. Appends a note when truncated.
	 *
	 * @param {string} text Serialized result.
	 * @return {string} Possibly shortened text.
	 */
	function trimOutput( text ) {
		const LIMIT = 1500;
		if ( text.length <= LIMIT ) {
			return text;
		}
		return text.slice( 0, LIMIT - 50 ) + '… [truncated — full result available via REST]';
	}

	function emit( name, detail ) {
		window.dispatchEvent( new CustomEvent( `webmcp-adapter:${ name }`, { detail } ) );
	}

	function copy( value ) {
		return JSON.parse( JSON.stringify( value ) );
	}

	function escHtml( str ) {
		return String( str )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' );
	}
} )();
