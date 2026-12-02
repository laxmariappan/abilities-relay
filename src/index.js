/**
 * Abilities Relay — browser side.
 *
 * Reads the manifest inlined by PHP, feature-detects navigator.modelContext,
 * and registers one WebMCP tool per Ability.
 *
 * Zero cost on browsers without WebMCP: the feature-detect is the only
 * synchronous work at load time.
 */

/* global abilitiesRelayData */

( function () {
	// Feature detect. If WebMCP isn't present, do nothing.
	if ( ! navigator.modelContext || typeof navigator.modelContext.registerTool !== 'function' ) {
		return;
	}

	const { manifest, nonce, restUrl } = abilitiesRelayData;

	if ( ! manifest || ! Array.isArray( manifest.tools ) || manifest.tools.length === 0 ) {
		return;
	}

	manifest.tools.forEach( ( tool ) => {
		// Skip if the per-Ability webmcp flag is off.
		if ( tool._meta && tool._meta.webmcpEnabled === false ) {
			return;
		}

		navigator.modelContext.registerTool( {
			name: tool.name,
			description: tool.description,
			inputSchema: tool.inputSchema || {},
			execute: ( params ) => executeTool( tool, params ),
		} );

		window.dispatchEvent( new CustomEvent( 'webmcp-adapter:registered', { detail: { tool } } ) );
	} );

	/**
	 * Execute a tool call:
	 *  - read-only: runs immediately
	 *  - everything else: shows a confirm card first
	 *
	 * @param {Object} tool   The tool descriptor from the manifest.
	 * @param {Object} params The agent-supplied input.
	 * @returns {Promise<string>} JSON string result, or error.
	 */
	async function executeTool( tool, params ) {
		window.dispatchEvent( new CustomEvent( 'webmcp-adapter:called', { detail: { tool, params } } ) );

		const isReadOnly   = tool._meta?.readonly   === true;
		const isDestructive = tool._meta?.destructive === true;

		/**
		 * Filter: force or skip the confirm card for a specific tool.
		 *
		 * Third-party JS can listen for 'webmcp-adapter:called' and cancel
		 * the confirm by setting event.detail.skipConfirm = true before
		 * this point. For now we provide a simple global hook.
		 */
		const skipConfirmEvent = new CustomEvent( 'webmcp-adapter:check-confirm', {
			detail: { tool, params, skipConfirm: isReadOnly },
			bubbles: true,
			cancelable: true,
		} );
		window.dispatchEvent( skipConfirmEvent );
		const needsConfirm = ! skipConfirmEvent.detail.skipConfirm;

		if ( needsConfirm ) {
			const approved = await showConfirmCard( tool, params, isDestructive );
			if ( ! approved ) {
				window.dispatchEvent( new CustomEvent( 'webmcp-adapter:cancelled', { detail: { tool } } ) );
				return JSON.stringify( { error: 'User cancelled.' } );
			}
		}

		try {
			const result = await callAbilityRest( tool._meta.abilityName, params, nonce, restUrl, tool._meta.readonly );
			window.dispatchEvent( new CustomEvent( 'webmcp-adapter:result', { detail: { tool, result, ok: true } } ) );
			return trimOutput( JSON.stringify( result ) );
		} catch ( err ) {
			window.dispatchEvent( new CustomEvent( 'webmcp-adapter:result', { detail: { tool, error: err.message, ok: false } } ) );
			return JSON.stringify( { error: err.message } );
		}
	}

	/**
	 * Show a modal confirm card and wait for the user's click.
	 *
	 * Returns a Promise<boolean>.
	 */
	function showConfirmCard( tool, params, isDestructive ) {
		return new Promise( ( resolve ) => {
			const overlay = document.createElement( 'div' );
			overlay.className = 'abilities-relay-overlay' + ( isDestructive ? ' is-destructive' : '' );
			overlay.innerHTML = `
				<div class="abilities-relay-card" role="dialog" aria-modal="true"
					 aria-labelledby="ar-card-title" aria-describedby="ar-card-desc">
					<h2 id="ar-card-title">
						${ isDestructive ? '⚠️ ' : '' }Allow agent action?
					</h2>
					<p id="ar-card-desc">
						The browser agent wants to call <strong>${ escHtml( tool.name ) }</strong>.
					</p>
					<pre class="abilities-relay-params">${ escHtml( JSON.stringify( params, null, 2 ) ) }</pre>
					<div class="abilities-relay-actions">
						<button class="button button-primary ar-approve">Approve</button>
						<button class="button ar-cancel">Cancel</button>
					</div>
				</div>
			`;

			document.body.appendChild( overlay );

			overlay.querySelector( '.ar-approve' ).addEventListener( 'click', () => {
				document.body.removeChild( overlay );
				resolve( true );
			} );
			overlay.querySelector( '.ar-cancel' ).addEventListener( 'click', () => {
				document.body.removeChild( overlay );
				resolve( false );
			} );
		} );
	}

	/**
	 * POST to the Abilities REST run endpoint.
	 *
	 * @param {string} abilityName  Original Ability name (e.g. "core/get-site-info").
	 * @param {Object} params       Input from the agent.
	 * @param {string} nonce        wp_rest nonce.
	 * @param {string} restUrl      WordPress REST root URL.
	 */
	async function callAbilityRest( abilityName, params, nonce, restUrl, isReadOnly ) {
		const base = restUrl.replace( /\/$/, '' ) + '/wp-abilities/v1/abilities/' + encodeURIComponent( abilityName ) + '/run';

		// Read-only abilities use GET (params as query string); writes use POST.
		let url, fetchInit;
		if ( isReadOnly ) {
			const qs = Object.keys( params ).length ? '?' + new URLSearchParams( params ).toString() : '';
			url       = base + qs;
			fetchInit = {
				method: 'GET',
				credentials: 'same-origin',
				headers: { 'X-WP-Nonce': nonce },
			};
		} else {
			url       = base;
			fetchInit = {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': nonce,
				},
				body: JSON.stringify( params ),
			};
		}

		const response = await fetch( url, fetchInit );

		if ( ! response.ok ) {
			const body = await response.text();
			throw new Error( `REST ${ response.status }: ${ body.slice( 0, 200 ) }` );
		}

		return response.json();
	}

	/**
	 * Trim output to fit WebMCP's per-tool character limit (1 500 chars per
	 * the Chrome origin trial). Appends a note when truncated.
	 *
	 * @param {string} text
	 * @returns {string}
	 */
	function trimOutput( text ) {
		const LIMIT = 1500;
		if ( text.length <= LIMIT ) {
			return text;
		}
		return text.slice( 0, LIMIT - 50 ) + '… [truncated — full result available via REST]';
	}

	function escHtml( str ) {
		return String( str )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' );
	}
} )();
