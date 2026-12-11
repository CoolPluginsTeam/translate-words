/**
 * linguator plugin-owned MCP setup page.
 *
 * Plain ES5, no build step. Behaviours: copy buttons, config tabs, the tool
 * search box, and the prompt-based "connect an AI app" flow.
 */
( function () {
	'use strict';

	var root = document.querySelector( '.linguator-mcp' );

	if ( ! root ) {
		return;
	}

	var data = window.LMAT_MCPConnect || {};
	var i18n = data.i18n || {};

	/* ---------- Ability access: edit one role while keeping every role in the form ---------- */
	var access = root.querySelector( '[data-mcp-access]' );
	if ( access ) {
		var accessForm = access.querySelector( '[data-mcp-access-form]' );
		var accessRole = access.querySelector( '[data-mcp-access-role]' );
		if ( accessForm && accessRole ) {
			var accessRows = Array.prototype.slice.call( access.querySelectorAll( '[data-mcp-access-row]' ) );
			var accessInputs = Array.prototype.slice.call( accessForm.querySelectorAll( 'input[type="checkbox"]' ) );
			var accessSearch = access.querySelector( '[data-mcp-access-search]' );
			var accessKind = access.querySelector( '[data-mcp-access-kind]' );
			var accessSummary = access.querySelector( '[data-mcp-access-summary]' );
			var accessDirty = access.querySelector( '[data-mcp-access-dirty]' );
			var accessSave = access.querySelector( '[data-mcp-access-save]' );
			var accessDiscard = access.querySelector( '[data-mcp-access-discard]' );
			var accessSaved = access.querySelector( '[data-mcp-access-saved]' );
			if ( accessSaved ) {
				window.setTimeout( function () { accessSaved.remove(); accessSaved = null; }, 2000 );
			}
			var hasAccessChanges = false;
			var submittingAccess = false;
			function updateAccess() {
				var allowed = 0;
				var visible = 0;
				var query = accessSearch.value.trim().toLowerCase();
				Array.prototype.forEach.call( access.querySelectorAll( '[data-mcp-access-column]' ), function ( cell ) {
					cell.hidden = cell.getAttribute( 'data-mcp-access-column' ) !== accessRole.value;
				} );
				accessInputs.forEach( function ( input ) { if ( input.value === accessRole.value && input.checked ) { ++allowed; } } );
				accessRows.forEach( function ( row ) {
					row.hidden = ( accessKind.value !== 'all' && row.getAttribute( 'data-kind' ) !== accessKind.value ) || row.querySelector( 'th' ).textContent.toLowerCase().indexOf( query ) === -1;
					if ( ! row.hidden ) { ++visible; }
				} );
				access.querySelector( '[data-mcp-access-empty]' ).hidden = visible > 0;
				accessSummary.textContent = accessSummary.getAttribute( 'data-format' ).replace( '%1$s', allowed ).replace( '%2$s', accessRows.length );
				hasAccessChanges = accessInputs.some( function ( input ) { return input.checked !== input.defaultChecked; } );
				accessSave.disabled = ! hasAccessChanges;
				accessDiscard.disabled = ! hasAccessChanges;
				if ( accessSaved ) { accessSaved.hidden = hasAccessChanges; }
				accessDirty.textContent = accessDirty.getAttribute( hasAccessChanges ? 'data-dirty' : 'data-clean' );
				accessDirty.classList.toggle( 'is-dirty', hasAccessChanges );
			}
			access.classList.add( 'is-enhanced' );
			Array.prototype.forEach.call( access.querySelectorAll( '[data-mcp-access-toolbar]' ), function ( toolbar ) { toolbar.hidden = false; } );
			accessRole.addEventListener( 'change', updateAccess );
			accessSearch.addEventListener( 'input', updateAccess );
			accessSearch.addEventListener( 'keydown', function ( event ) { if ( event.key === 'Enter' ) { event.preventDefault(); } } );
			accessKind.addEventListener( 'change', updateAccess );
			accessForm.addEventListener( 'change', updateAccess );
			accessForm.addEventListener( 'click', function ( event ) {
				var preset = event.target.closest( '[data-mcp-access-preset]' );
				if ( ! preset ) { return; }
				accessRows.forEach( function ( row ) {
					Array.prototype.forEach.call( row.querySelectorAll( 'input[type="checkbox"]' ), function ( input ) {
						if ( input.value === accessRole.value ) { input.checked = preset.getAttribute( 'data-mcp-access-preset' ) === 'read' && row.getAttribute( 'data-kind' ) === 'read'; }
					} );
				} );
				updateAccess();
			} );
			accessForm.addEventListener( 'reset', function () { window.setTimeout( updateAccess, 0 ); } );
			accessForm.addEventListener( 'submit', function ( event ) {
				if ( ! hasAccessChanges ) { event.preventDefault(); return; }
				submittingAccess = true;
			} );
			window.addEventListener( 'beforeunload', function ( event ) {
				if ( hasAccessChanges && ! submittingAccess ) { event.preventDefault(); event.returnValue = ''; }
			} );
			updateAccess();
		}
	}

	/* ---------- MCP Adapter: install and activate ---------- */
	function adapterRequest( fields, tolerateHtml ) {
		var body = new FormData();

		Object.keys( fields ).forEach( function ( key ) {
			body.append( key, fields[ key ] );
		} );

		return fetch( data.adapter.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } ).then( function ( response ) {
			return response.text().then( function ( text ) {
				try {
					return JSON.parse( text );
				} catch ( error ) {
					// A plugin that redirects on activation can end the request without JSON.
					return tolerateHtml ? { success: true, data: {} } : { success: false, data: { message: i18n.requestFailed } };
				}
			} );
		} );
	}

	function adapterMessage( text ) {
		var box = root.querySelector( '[data-linguator-mcp-adapter-message]' );

		if ( box ) {
			box.textContent = text;
			box.hidden = ! text;
		}
	}

	function adapterActivate( init ) {
		return adapterRequest( {
			action: 'linguator_mcp_adapter_activate',
			security: data.adapter.nonce,
			init: init
		}, true ).then( function ( res ) {
			if ( ! res || ! res.success ) {
				throw new Error( ( res && res.data && res.data.message ) || i18n.requestFailed );
			}
		} );
	}

	function adapterInstall() {
		return adapterRequest( {
			action: 'linguator_mcp_adapter_install',
			_ajax_nonce: data.adapter.nonceInstall,
			slug: data.adapter.slug
		}, false ).then( function ( res ) {
			if ( ! res || ! res.success ) {
				var message = res && res.data && ( res.data.errorMessage || res.data.message );

				throw new Error( typeof message === 'string' && message ? message : i18n.requestFailed );
			}

			return ( res.data && res.data.plugin ) || data.adapter.init;
		} ).then( adapterActivate );
	}

	function adapterUpdate() {
		return adapterRequest( {
			action: 'linguator_mcp_adapter_update',
			_ajax_nonce: data.adapter.nonceInstall,
			plugin: data.adapter.init,
			slug: data.adapter.slug
		}, false ).then( function ( res ) {
			if ( ! res || ! res.success ) {
				var message = res && res.data && ( res.data.errorMessage || res.data.message );

				throw new Error( typeof message === 'string' && message ? message : i18n.requestFailed );
			}
		} );
	}

	root.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '[data-linguator-mcp-adapter]' ) : null;

		if ( ! button || ! data.adapter ) {
			return;
		}

		event.preventDefault();

		var mode = button.getAttribute( 'data-linguator-mcp-adapter' );
		var label = button.textContent;
		var task;

		adapterMessage( '' );
		button.disabled = true;

		if ( 'install' === mode ) {
			button.textContent = i18n.installing;
			task = adapterInstall();
		} else if ( 'update' === mode ) {
			button.textContent = i18n.updating;
			task = adapterUpdate();
		} else {
			button.textContent = i18n.activating;
			task = adapterActivate( data.adapter.init );
		}

		task.then( function () {
			// Reload so the page re-reads the adapter state and unlocks the connect step.
			window.location.reload();
		} ).catch( function ( error ) {
			button.disabled = false;
			button.textContent = label;
			adapterMessage( ( error && error.message ) || i18n.requestFailed );
		} );
	} );

	/* ---------- Copy ---------- */
	function copyText( text ) {
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			return navigator.clipboard.writeText( text );
		}

		return new Promise( function ( resolve, reject ) {
			var area = document.createElement( 'textarea' );

			area.value = text;
			area.setAttribute( 'readonly', '' );
			area.style.position = 'fixed';
			area.style.opacity = '0';
			document.body.appendChild( area );
			area.select();

			try {
				document.execCommand( 'copy' ) ? resolve() : reject();
			} catch ( e ) {
				reject( e );
			}

			document.body.removeChild( area );
		} );
	}

	function flash( button, text ) {
		// Icon-only buttons keep their icon and just show a highlight.
		if ( button.hasAttribute( 'data-linguator-mcp-icon' ) ) {
			if ( button.classList.contains( 'is-copied' ) ) {
				return;
			}

			var originalIcon = button.innerHTML;

			button.classList.add( 'is-copied' );
			button.innerHTML = '<svg class="linguator-mcp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 13l4 4L19 7"/></svg><span class="linguator-mcp-copied-tip" role="status">' + text + '</span>';

			window.setTimeout( function () {
				button.classList.remove( 'is-copied' );
				button.innerHTML = originalIcon;
			}, 1500 );

			return;
		}

		// Buttons with an icon and a label swap only the label.
		var label = button.querySelector( 'span' );

		if ( label ) {
			var originalLabel = label.textContent;

			label.textContent = text;
			window.setTimeout( function () {
				label.textContent = originalLabel;
			}, 1500 );

			return;
		}

		var original = button.textContent;

		button.textContent = text;
		window.setTimeout( function () {
			button.textContent = original;
		}, 1500 );
	}

	/* [data-linguator-mcp-copy] points at the element whose text is copied. */
	root.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-linguator-mcp-copy]' );

		if ( ! button ) {
			return;
		}

		var target = document.getElementById( button.getAttribute( 'data-linguator-mcp-copy' ) );

		if ( target ) {
			copyText( target.value || target.textContent ).then( function () {
				flash( button, button.getAttribute( 'data-linguator-mcp-done' ) || button.textContent );
			} );
		}
	} );

	/* [data-linguator-mcp-toggle] shows or hides the element with that id. */
	root.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-linguator-mcp-toggle]' );

		if ( ! button ) {
			return;
		}

		var target = document.getElementById( button.getAttribute( 'data-linguator-mcp-toggle' ) );

		if ( ! target ) {
			return;
		}

		target.hidden = ! target.hidden;
		button.setAttribute( 'aria-expanded', target.hidden ? 'false' : 'true' );
		button.querySelector( 'span' ).textContent = button.getAttribute( target.hidden ? 'data-linguator-mcp-show' : 'data-linguator-mcp-hide' );
	} );

	/* ---------- Page views: Connection & Tools / Ability Access, switched without a reload ---------- */
	root.addEventListener( 'click', function ( event ) {
		var link = event.target.closest( '[data-linguator-mcp-view]' );

		// Keep the browser behaviour for new-tab and modified clicks.
		if ( ! link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
			return;
		}

		var view = link.getAttribute( 'data-linguator-mcp-view' );
		var panels = root.querySelectorAll( '[data-linguator-mcp-view-panel]' );

		if ( ! root.querySelector( '[data-linguator-mcp-view-panel="' + view + '"]' ) ) {
			return;
		}

		event.preventDefault();

		Array.prototype.forEach.call( panels, function ( panel ) {
			panel.hidden = panel.getAttribute( 'data-linguator-mcp-view-panel' ) !== view;
		} );

		Array.prototype.forEach.call( root.querySelectorAll( '.linguator-mcp-page-tabs [data-linguator-mcp-view]' ), function ( tab ) {
			var active = tab.getAttribute( 'data-linguator-mcp-view' ) === view;

			tab.classList.toggle( 'nav-tab-active', active );

			if ( active ) {
				tab.setAttribute( 'aria-current', 'page' );
			} else {
				tab.removeAttribute( 'aria-current' );
			}
		} );

		// Keep the URL in step, so a reload or a shared link opens the same view.
		if ( window.history && window.history.replaceState ) {
			window.history.replaceState( null, '', link.href.split( '#' )[ 0 ] );
		}

		// Links outside the tab bar, such as "Browse tools", still jump to their target.
		if ( ! link.closest( '.linguator-mcp-page-tabs' ) && link.hash ) {
			var target = document.getElementById( link.hash.slice( 1 ) );

			if ( target ) {
				target.scrollIntoView();
			}
		}
	} );

	/* ---------- Tabs ---------- */
	root.addEventListener( 'click', function ( event ) {
		var tab = event.target.closest( '[role="tab"]' );

		if ( ! tab ) {
			return;
		}

		Array.prototype.forEach.call( tab.parentNode.querySelectorAll( '[role="tab"]' ), function ( other ) {
			var selected = other === tab;
			var panel = document.getElementById( other.getAttribute( 'aria-controls' ) );

			other.setAttribute( 'aria-selected', selected ? 'true' : 'false' );

			if ( panel ) {
				panel.hidden = ! selected;
			}
		} );
	} );

	/* ---------- Search ---------- */
	var search = root.querySelector( '.linguator-mcp-search' );

	if ( search ) {
		var tools = root.querySelectorAll( '.linguator-mcp-tool' );
		var packs = root.querySelectorAll( '.linguator-mcp-pack' );
		var none = root.querySelector( '.linguator-mcp-no-results' );

		var kindButtons = root.querySelectorAll( '[data-linguator-mcp-kind-filter]' );
		var banners = root.querySelectorAll( '[data-linguator-mcp-banner]' );
		var kind = '';
		var packTabs = root.querySelectorAll( '[data-linguator-mcp-pack-tab]' );
		var activePack = packTabs.length ? packTabs[ 0 ].getAttribute( 'data-linguator-mcp-pack-tab' ) : '';

		/* "change" covers every tool that is not read only. */
		function kindMatches( toolKind ) {
			if ( '' === kind ) {
				return true;
			}

			return 'change' === kind ? 'read' !== toolKind : toolKind === kind;
		}

		function filterTools() {
			var query = search.value.trim().toLowerCase();
			var shown = 0;

			Array.prototype.forEach.call( tools, function ( tool ) {
				var match = ( '' === query || tool.getAttribute( 'data-linguator-mcp-search' ).indexOf( query ) !== -1 ) &&
					kindMatches( tool.getAttribute( 'data-linguator-mcp-kind' ) );

				tool.hidden = ! match;
				shown += match ? 1 : 0;
			} );

			/* Hide a category whose tools are all filtered out, and recount the rest. */
			Array.prototype.forEach.call( root.querySelectorAll( '[data-linguator-mcp-group]' ), function ( group ) {
				var visible = group.querySelectorAll( '.linguator-mcp-tool:not([hidden])' ).length;
				var count = group.querySelector( '[data-linguator-mcp-group-count]' );

				group.hidden = 0 === visible;

				if ( count ) {
					count.textContent = count.getAttribute( 'data-linguator-mcp-count-label' ).replace( '%d', visible );
				}
			} );

			/* With tabs, move to a tool set that has matches when the current one has none. */
			var matches = {};

			Array.prototype.forEach.call( packs, function ( pack ) {
				matches[ pack.getAttribute( 'data-linguator-mcp-pack' ) ] = pack.querySelectorAll( '.linguator-mcp-tool:not([hidden])' ).length;
			} );

			if ( packTabs.length && ! matches[ activePack ] ) {
				Object.keys( matches ).some( function ( id ) {
					if ( matches[ id ] ) {
						activePack = id;
					}

					return matches[ id ];
				} );
			}

			Array.prototype.forEach.call( packTabs, function ( tab ) {
				var id = tab.getAttribute( 'data-linguator-mcp-pack-tab' );
				var badge = tab.querySelector( '.linguator-mcp-pack-tab-count' );

				tab.setAttribute( 'aria-selected', id === activePack ? 'true' : 'false' );

				if ( badge ) {
					badge.textContent = matches[ id ];
				}
			} );

			Array.prototype.forEach.call( packs, function ( pack ) {
				var visible = matches[ pack.getAttribute( 'data-linguator-mcp-pack' ) ];
				var count = pack.querySelector( '.linguator-mcp-pack-count' );

				pack.hidden = 0 === visible || ( packTabs.length > 0 && pack.getAttribute( 'data-linguator-mcp-pack' ) !== activePack );

				if ( count ) {
					count.textContent = count.getAttribute( 'data-linguator-mcp-showing' )
						.replace( '%1$s', visible )
						.replace( '%2$s', count.getAttribute( 'data-linguator-mcp-grand' ) );
				}
			} );

			Array.prototype.forEach.call( banners, function ( banner ) {
				banner.hidden = banner.getAttribute( 'data-linguator-mcp-banner' ) !== kind;
			} );

			if ( none ) {
				none.hidden = 0 !== shown;
			}
		}

		filterTools();

		search.addEventListener( 'input', filterTools );

	Array.prototype.forEach.call( packTabs, function ( tab ) {
		tab.addEventListener( 'click', function () {
			activePack = tab.getAttribute( 'data-linguator-mcp-pack-tab' );
			filterTools();
		} );
	} );

		Array.prototype.forEach.call( kindButtons, function ( button ) {
			button.addEventListener( 'click', function () {
				kind = button.getAttribute( 'data-linguator-mcp-kind-filter' );

				Array.prototype.forEach.call( kindButtons, function ( other ) {
					other.setAttribute( 'aria-pressed', other === button ? 'true' : 'false' );
				} );

				filterTools();
			} );
		} );
	}

	/* ---------- Connect an AI app ---------- */
	var generate = root.querySelector( '[data-linguator-mcp-generate]' );

	if ( ! generate || ! data.restUrl ) {
		return;
	}

	var promptBox = document.getElementById( 'linguator-mcp-prompt' );
	var promptWrap = document.getElementById( 'linguator-mcp-prompt-wrap' );
	var errorBox = document.getElementById( 'linguator-mcp-error' );
	var statusBox = document.getElementById( 'linguator-mcp-status' );
	var isWindows = /win/i.test( navigator.platform || '' );
	var pollTimer = null;
	var POLL_MS = 4000;
	var POLL_LIMIT_MS = 180000;

	/* JSON string escaping for TOML basic strings. */
	function tomlString( value ) {
		return value.replace( /\\/g, '\\\\' ).replace( /"/g, '\\"' );
	}

	function json( value ) {
		return JSON.stringify( value, null, 2 );
	}

	function httpJson( c ) {
		var servers = {};

		servers[ c.serverName ] = {
			type: 'http',
			url: c.serverUrl,
			headers: { Authorization: 'Basic ' + c.encodedCredentials },
		};

		return json( { mcpServers: servers } );
	}

	/*
	 * How each AI app stores its MCP servers. "block" names the section the AI
	 * must merge into, so an existing config is never overwritten.
	 */
	var clients = {
		'claude-code': {
			cli: function ( c ) {
				return 'claude mcp add --transport http ' + c.serverName + ' "' + c.serverUrl + '" --header "Authorization: Basic ' + c.encodedCredentials + '"';
			},
			path: '~/.claude.json',
			winPath: '%USERPROFILE%\\.claude.json',
			lang: 'json',
			block: '"mcpServers"',
			config: httpJson,
		},
		'claude-desktop': {
			path: '~/Library/Application Support/Claude/claude_desktop_config.json',
			winPath: '%APPDATA%\\Claude\\claude_desktop_config.json',
			lang: 'json',
			block: '"mcpServers"',
			config: function ( c ) {
				var servers = {};

				servers[ c.serverName ] = {
					command: 'npx',
					args: [ '-y', 'mcp-remote', c.serverUrl, '--header', 'Authorization: Basic ' + c.encodedCredentials ],
				};

				return json( { mcpServers: servers } );
			},
		},
		codex: {
			path: '~/.codex/config.toml',
			winPath: '%USERPROFILE%\\.codex\\config.toml',
			lang: 'toml',
			block: '"mcp_servers"',
			config: function ( c ) {
				return (
					'[mcp_servers.' + c.serverName + ']\n' +
					'url = "' + tomlString( c.serverUrl ) + '"\n\n' +
					'[mcp_servers.' + c.serverName + '.http_headers]\n' +
					'Authorization = "' + tomlString( 'Basic ' + c.encodedCredentials ) + '"\n'
				);
			},
		},
		cursor: {
			path: '~/.cursor/mcp.json',
			winPath: '%USERPROFILE%\\.cursor\\mcp.json',
			lang: 'json',
			block: '"mcpServers"',
			config: httpJson,
		},
		other: {
			path: '~/mcp-config.json',
			winPath: '%USERPROFILE%\\mcp-config.json',
			lang: 'json',
			block: '"mcpServers"',
			config: httpJson,
		},
	};

	function selectedClient() {
		var checked = root.querySelector( 'input[name="linguator-mcp-client"]:checked' );

		return checked ? checked.value : 'claude-code';
	}

	function clientLabel( id ) {
		return ( data.clients && data.clients[ id ] ) || id;
	}

	/* The prompt is for the AI app, so it stays in English. */
	function buildPrompt( id, c ) {
		var client = clients[ id ] || clients.other;
		var path = isWindows ? client.winPath : client.path;

		return [
			'I want to add this WordPress site as an MCP server to this AI client.',
			'',
			'Connection details:',
			'- Server URL: ' + c.serverUrl,
			'- Username: ' + c.username,
			'- Plugin-scoped token: ' + c.password,
			'- Server name to use in the config: ' + c.serverName,
			'',
			'Please:',
			'1. Open or create the config file at: ' + path,
			'2. If the file already exists, add this server to its ' + client.block + ' section and keep every other entry unchanged. If it does not exist, create it with:',
			'',
			'```' + client.lang,
			client.config( c ),
			'```',
			'',
			'3. Save the file',
			'4. Restart ' + clientLabel( id ) + ' if needed',
			'',
			'Do not change anything else.',
		].join( '\n' );
	}

	function setStatus( state, text ) {
		statusBox.hidden = false;
		statusBox.className = 'linguator-mcp-status is-' + state;
		statusBox.textContent = text;
	}

	var readyTitle = document.getElementById( 'linguator-mcp-ready-title' );
	var readyNote = document.getElementById( 'linguator-mcp-ready-note' );
	var termBox = document.getElementById( 'linguator-mcp-term' );
	var termToggle = root.querySelector( '[data-linguator-mcp-toggle="linguator-mcp-term"]' );
	var cliBox = document.getElementById( 'linguator-mcp-cli' );
	var cliCmd = document.getElementById( 'linguator-mcp-cli-cmd' );
	var tryBox = document.getElementById( 'linguator-mcp-try' );
	var tryClient = document.getElementById( 'linguator-mcp-try-client' );
	var stepPrompt = root.querySelector( '[data-linguator-mcp-step="prompt"]' );
	var stepConnect = root.querySelector( '[data-linguator-mcp-step="connect"]' );
	var generateIntro = root.querySelector( '[data-linguator-mcp-generate-intro]' );
	var pasteIntro = root.querySelector( '[data-linguator-mcp-paste-intro]' );

	function markStep( step, done ) {
		if ( step ) {
			step.classList.toggle( 'is-done', done );
		}
	}

	/* The "ready" box above the prompt; copied is false when the clipboard was not used. */
	function setReady( id, copied ) {
		readyTitle.textContent = copied ? i18n.readyTitle : i18n.readyTitleNoCopy;
		readyNote.textContent = ( copied ? i18n.readyNote : i18n.readyNoteNoCopy ).replace( '%s', clientLabel( id ) );
	}

	/* Collapses the prompt and the connected extras back to their starting state. */
	function resetSteps() {
		markStep( stepPrompt, false );
		markStep( stepConnect, false );

		if ( termBox ) {
			termBox.hidden = true;
		}

		if ( termToggle ) {
			termToggle.setAttribute( 'aria-expanded', 'false' );
			termToggle.querySelector( 'span' ).textContent = termToggle.getAttribute( 'data-linguator-mcp-show' );
		}

		if ( cliBox ) {
			cliBox.hidden = true;
		}

		if ( tryBox ) {
			tryBox.hidden = true;
		}

		if ( generateIntro ) {
			generateIntro.hidden = false;
		}

		if ( pasteIntro ) {
			pasteIntro.hidden = false;
		}
	}

	function setConnected( id ) {
		refreshConnections();
		var title = document.createElement( 'strong' );
		var count = parseInt( data.tools, 10 ) || 0;

		statusBox.hidden = false;
		statusBox.className = 'linguator-mcp-status is-ok';
		statusBox.textContent = '';
		title.textContent = i18n.connected.replace( '%s', clientLabel( id ) );
		statusBox.appendChild( title );

		if ( count > 0 ) {
			statusBox.appendChild( document.createTextNode( ' ' + i18n.connectedTools.replace( '%d', count ) ) );
		}

		markStep( stepConnect, true );

		if ( pasteIntro ) {
			pasteIntro.hidden = true;
		}

		if ( tryBox ) {
			tryClient.textContent = clientLabel( id );
			tryBox.hidden = false;
		}
	}

	function showError( text, profileUrl ) {
		errorBox.hidden = false;
		errorBox.textContent = text;

		if ( profileUrl ) {
			var link = document.createElement( 'a' );

			link.href = profileUrl;
			link.textContent = i18n.profileLink;
			errorBox.appendChild( document.createTextNode( ' ' ) );
			errorBox.appendChild( link );
		}
	}

	function stopPolling() {
		if ( pollTimer ) {
			window.clearTimeout( pollTimer );
			pollTimer = null;
		}
	}

	function api( path, options ) {
		options = options || {};
		options.credentials = 'same-origin';
		options.headers = Object.assign( { 'X-WP-Nonce': data.nonce }, options.headers || {} );

		return fetch( data.restUrl + path, options ).then( function ( response ) {
			return response.json().then( function ( body ) {
				if ( ! response.ok ) {
					var error = new Error( ( body && body.message ) || i18n.requestFailed );

					error.body = body;
					throw error;
				}

				return body;
			} );
		} );
	}

	/* Waits for the first request made with the new token. */
	function waitForConnection( id, uuid ) {
		var started = Date.now();

		setStatus( 'waiting', i18n.waiting );

		( function poll() {
			api( 'connection?uuid=' + encodeURIComponent( uuid ) ).then( function ( body ) {
				if ( body.connected ) {
					setConnected( id );
					return;
				}

				if ( Date.now() - started > POLL_LIMIT_MS ) {
					setStatus( 'warn', i18n.timeout );
					return;
				}

				pollTimer = window.setTimeout( poll, POLL_MS );
			} ).catch( function () {
				setStatus( 'warn', i18n.timeout );
			} );
		}() );
	}

	var regenerate = root.querySelector( '[data-linguator-mcp-regenerate]' );
	var savedNote = document.getElementById( 'linguator-mcp-saved-note' );

	/* Shows the prompt for the chosen app and waits for it to connect. */
	function show( id, credentials ) {
		promptBox.value = buildPrompt( id, credentials );
		promptWrap.hidden = false;
		generate.hidden = true;
		savedNote.hidden = ! credentials.reused;
		markStep( stepPrompt, true );
		markStep( stepConnect, false );
		setReady( id, false );

		if ( generateIntro ) {
			generateIntro.hidden = true;
		}

		/* The one-line terminal command exists only for apps with a CLI. */
		if ( cliBox && clients[ id ] && clients[ id ].cli ) {
			cliCmd.textContent = clients[ id ].cli( credentials );
			cliBox.hidden = false;
		} else if ( cliBox ) {
			cliBox.hidden = true;
		}

		waitForConnection( id, credentials.uuid );

		return promptBox.value;
	}

	/* Issuing a token replaces the previous connection for this app. */
	function issue( newPassword ) {
		var id = selectedClient();

		stopPolling();
		errorBox.hidden = true;
		generate.disabled = true;

		api( 'credentials', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify( { client: id, regenerate: newPassword } ),
		} ).then( function ( body ) {
			refreshConnections();
			return copyText( show( id, body.data ) ).then( function () {
				setReady( id, true );
			} ).catch( function () {} );
		} ).catch( function ( error ) {
			showError( error.message || i18n.requestFailed, error.body && error.body.data && error.body.data.profile_url );
		} ).then( function () {
			generate.disabled = false;
		} );
	}

	/* Chosen app changed (or page loaded): show its saved prompt, if there is one. */
	function load() {
		var id = selectedClient();

		stopPolling();
		promptWrap.hidden = true;
		promptBox.value = '';
		if ( cliCmd ) { cliCmd.textContent = ''; }
		generate.hidden = false;
		statusBox.hidden = true;
		errorBox.hidden = true;
		resetSteps();

		api( 'credentials?client=' + encodeURIComponent( id ) ).then( function ( body ) {
			if ( ! body.exists || id !== selectedClient() ) {
				return;
			}

			/* A token was already generated for this app: keep its steps done after reload. */
			markStep( stepPrompt, true );

			if ( body.connected ) {
				setConnected( id );
			} else if ( body.uuid ) {
				waitForConnection( id, body.uuid );
			}
		} ).catch( function () {} );
	}

	generate.addEventListener( 'click', function () {
		issue( false );
	} );

	regenerate.addEventListener( 'click', function () {
		if ( window.confirm( i18n.confirmNew ) ) {
			issue( true );
		}
	} );

	root.addEventListener( 'change', function ( event ) {
		if ( event.target.name === 'linguator-mcp-client' ) {
			load();
		}
	} );

	/* ---------- Saved app connections ---------- */
	var management = root.querySelector( '.linguator-mcp-management' );
	var connectionsBox = root.querySelector( '[data-linguator-mcp-connections]' );
	var connectionsMessage = root.querySelector( '[data-linguator-mcp-connections-message]' );
	var refreshButton = root.querySelector( '[data-linguator-mcp-refresh-connections]' );
	var connectionRequest = 0;

	function connectionMessage( text ) {
		connectionsMessage.textContent = text;
		connectionsMessage.hidden = ! text;
	}

	function appendConnectionDate( cell, timestamp ) {
		if ( ! timestamp ) { cell.textContent = i18n.never; return; }
		var date = new Date( timestamp * 1000 );
		var time = document.createElement( 'time' );
		time.dateTime = date.toISOString();
		time.title = date.toLocaleString();
		time.textContent = date.toLocaleDateString( undefined, { day: 'numeric', month: 'short', year: 'numeric' } );
		var clock = document.createElement( 'small' );
		clock.textContent = date.toLocaleTimeString( undefined, { hour: '2-digit', minute: '2-digit' } );
		time.appendChild( clock );
		cell.appendChild( time );
	}

	function renderConnections( items ) {
		connectionsBox.textContent = '';
		if ( ! items.length ) { connectionMessage( i18n.noApps ); return; }
		connectionMessage( '' );
		var table = document.createElement( 'table' );
		table.className = 'widefat linguator-mcp-connections-table';
		var heading = table.createTHead().insertRow();
		[ i18n.app, i18n.status, i18n.lastUsed, i18n.action ].forEach( function ( label ) {
			var cell = document.createElement( 'th' );
			cell.scope = 'col';
			cell.textContent = label;
			heading.appendChild( cell );
		} );
		var body = table.createTBody();
		items.forEach( function ( item ) {
			var row = body.insertRow();
			var app = document.createElement( 'span' );
			app.className = 'linguator-mcp-connection-app';
			var name = document.createElement( 'strong' );
			name.textContent = item.label;
			app.appendChild( name );
			row.insertCell().appendChild( app );
			var state = item.status === 'used' ? 'used' : 'pending';
			var badge = document.createElement( 'span' );
			badge.className = 'linguator-mcp-connection-badge is-' + state;
			badge.textContent = state === 'used' ? i18n.used : i18n.pending;
			row.insertCell().appendChild( badge );
			appendConnectionDate( row.insertCell(), item.last_used );
			var button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'button button-small linguator-mcp-connection-disconnect';
			button.textContent = i18n.disconnect;
			button.setAttribute( 'data-linguator-mcp-disconnect-client', item.client );
			button.setAttribute( 'aria-label', i18n.disconnect + ': ' + item.label );
			row.insertCell().appendChild( button );
		} );
		connectionsBox.appendChild( table );
	}

	function refreshConnections() {
		if ( ! management || ! management.open ) { return; }
		var request = ++connectionRequest;
		connectionsBox.setAttribute( 'aria-busy', 'true' );
		refreshButton.disabled = true;
		refreshButton.setAttribute( 'aria-busy', 'true' );
		connectionMessage( i18n.loadingApps );
		api( 'connections' ).then( function ( body ) {
			if ( request === connectionRequest ) { renderConnections( body.connections || [] ); }
		} ).catch( function ( error ) {
			if ( request === connectionRequest ) {
				connectionsBox.textContent = '';
				connectionMessage( error.message || i18n.requestFailed );
			}
		} ).then( function () {
			if ( request === connectionRequest ) {
				connectionsBox.setAttribute( 'aria-busy', 'false' );
				refreshButton.disabled = false;
				refreshButton.setAttribute( 'aria-busy', 'false' );
			}
		} );
	}

	if ( management && connectionsBox && connectionsMessage && refreshButton ) {
		management.addEventListener( 'toggle', function () { if ( management.open ) { refreshConnections(); } } );
		refreshButton.addEventListener( 'click', refreshConnections );
		connectionsBox.addEventListener( 'click', function ( event ) {
			var button = event.target.closest( '[data-linguator-mcp-disconnect-client]' );
			if ( ! button || button.disabled ) { return; }
			var client = button.getAttribute( 'data-linguator-mcp-disconnect-client' );
			button.disabled = true;
			api( 'credentials', { method: 'DELETE', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( { client: client } ) } ).then( function () {
				// Ignore an older list response even if management was closed mid-request.
				++connectionRequest;
				refreshButton.disabled = false;
				refreshButton.setAttribute( 'aria-busy', 'false' );
				connectionsBox.setAttribute( 'aria-busy', 'false' );
				if ( client === selectedClient() ) { load(); }
				refreshConnections();
			} ).catch( function ( error ) {
				button.disabled = false;
				connectionMessage( error.message || i18n.requestFailed );
			} );
		} );
	}
	load();
}() );
