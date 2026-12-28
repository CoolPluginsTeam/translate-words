/**
 * Block scan for the Supported Blocks list.
 *
 * Runs in the custom block editor, which the Supported Blocks page loads in a hidden frame. For
 * every block to scan it fills the block's attributes with test values, builds the saved markup
 * the way the editor does, and sends it to the server. The server renders it and checks whether
 * a test value shows up as text. Nothing is inserted into the post.
 *
 * In the frame it reports progress to the page that opened it (lmat-scan-popup.js). Opened
 * directly, it shows its own message and goes back to Supported Blocks when done.
 */
( function () {
	'use strict';

	const config = window.lmatScanBlocks;

	if ( ! config || ! window.wp || ! wp.blocks || ! Array.isArray( config.blocks ) ) {
		return;
	}

	// Blocks per request: starts small and grows while the server answers fast.
	const BATCH_SIZE = 5;
	const MAX_BATCH_SIZE = 20;
	const FAST_BATCH = 2500;
	const SLOW_BATCH = 8000;
	const READY_WAIT = 1500;
	const MAX_DEPTH = 4;
	// Second pass: most variants of one block, and most variants in one request.
	const MAX_ALONE = 60;
	const ALONE_PER_REQUEST = 150;
	const skipKeys = Array.isArray( config.skip ) ? config.skip : [];
	const framed = window.parent !== window;

	/**
	 * Tells the Supported Blocks page how far the scan is.
	 *
	 * @param {string} type     Message type: progress or done.
	 * @param {number} done     Blocks scanned so far.
	 * @param {number} total    Blocks to scan.
	 * @param {Object} statuses List status of every block scanned so far, by block name.
	 */
	const report = ( type, done, total, statuses ) => {
		window.parent.postMessage( { source: 'lmat-scan-blocks', type, done, total, statuses }, window.location.origin );
	};

	/**
	 * Shows a full page message while the scan runs.
	 *
	 * @return {Function} Updates the progress text.
	 */
	const showOverlay = () => {
		const overlay = document.createElement( 'div' );
		overlay.setAttribute( 'role', 'status' );
		overlay.style.cssText =
			'position:fixed;inset:0;z-index:999999;background:rgba(255,255,255,.96);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;font-size:16px;color:#1d2327;text-align:center;padding:20px;';

		const title = document.createElement( 'strong' );
		const progress = document.createElement( 'span' );
		const note = document.createElement( 'span' );

		title.textContent = config.i18n.scanning;
		note.textContent = config.i18n.wait;
		note.style.cssText = 'font-size:13px;color:#646970;';

		overlay.append( title, progress, note );
		document.body.appendChild( overlay );

		return ( done, total ) => {
			progress.textContent = done + ' / ' + total;
		};
	};

	/**
	 * Prepares the test values of one block.
	 *
	 * @param {string} name Block name.
	 * @return {Object|null} markers (test value => attribute path) and buildAttributes( flag ), or
	 *                       null when the editor does not know the block.
	 */
	const prepare = ( name ) => {
		const blockType = wp.blocks.getBlockType( name );

		if ( ! blockType ) {
			return null;
		}

		const markers = {};
		const byPath = {};
		let count = 0;

		// One test value per attribute path, the same in every variant.
		const mark = ( path ) => {
			if ( ! byPath[ path ] ) {
				byPath[ path ] = 'lmatscan' + ++count + 'x';
				markers[ byPath[ path ] ] = path;
			}
			return byPath[ path ];
		};

		const typesOf = ( schema ) => [].concat( ( schema && schema.type ) || [] );
		const isText = ( schema ) => {
			const types = typesOf( schema );
			return ( types.includes( 'string' ) || types.includes( 'rich-text' ) ) && ! schema.enum;
		};

		// Replaces every string of a default value with a test value, keeping its shape.
		const fillValue = ( value, path, depth ) => {
			if ( depth > MAX_DEPTH ) {
				return value;
			}
			if ( 'string' === typeof value ) {
				return mark( path );
			}
			if ( Array.isArray( value ) ) {
				return value.map( ( item ) => fillValue( item, path + '/*', depth + 1 ) );
			}
			if ( value && 'object' === typeof value ) {
				const filled = {};
				Object.keys( value ).forEach( ( key ) => {
					filled[ key ] = fillValue( value[ key ], path + '/' + key, depth + 1 );
				} );
				return filled;
			}
			return value;
		};

		// Builds a value from a schema (properties, items or query) when there is no default to copy.
		const fromSchema = ( schema, path, depth ) => {
			if ( ! schema || depth > MAX_DEPTH ) {
				return undefined;
			}
			if ( isText( schema ) ) {
				return mark( path );
			}

			const fromProperties = ( properties, base ) => {
				const filled = {};
				Object.keys( properties ).forEach( ( key ) => {
					const value = fromSchema( properties[ key ], base + '/' + key, depth + 1 );
					if ( undefined !== value ) {
						filled[ key ] = value;
					}
				} );
				return Object.keys( filled ).length ? filled : undefined;
			};

			if ( schema.query && 'object' === typeof schema.query ) {
				const item = fromProperties( schema.query, path + '/*' );
				return item ? [ item ] : undefined;
			}
			if ( schema.properties && 'object' === typeof schema.properties ) {
				return fromProperties( schema.properties, path );
			}
			if ( schema.items && 'object' === typeof schema.items ) {
				const item = schema.items.properties
					? fromProperties( schema.items.properties, path + '/*' )
					: fromSchema( schema.items, path + '/*', depth + 1 );
				return undefined !== item ? [ item ] : undefined;
			}
			return undefined;
		};

		const isEmpty = ( value ) =>
			undefined === value ||
			null === value ||
			( Array.isArray( value ) && ! value.length ) ||
			( 'object' === typeof value && ! Array.isArray( value ) && ! Object.keys( value ).length );

		// flag: null keeps on or off settings as they are, true turns all on, false turns all off.
		const buildAttributes = ( flag ) => {
			const attributes = {};

			Object.keys( blockType.attributes || {} ).forEach( ( key ) => {
				const schema = blockType.attributes[ key ];

				if ( skipKeys.includes( key ) || ! schema || schema.enum ) {
					return;
				}

				const types = typesOf( schema );
				let value;

				if ( isText( schema ) ) {
					value = mark( key );
				} else if ( types.includes( 'boolean' ) ) {
					value = null === flag ? undefined : flag;
				} else if ( types.includes( 'array' ) || types.includes( 'object' ) ) {
					value = isEmpty( schema.default )
						? fromSchema( schema, key, 0 )
						: fillValue( JSON.parse( JSON.stringify( schema.default ) ), key, 0 );
				}

				if ( undefined !== value ) {
					attributes[ key ] = value;
				}
			} );

			return attributes;
		};

		return { markers, buildAttributes };
	};

	/**
	 * Saved markup of a block with the given attributes.
	 *
	 * @param {string} name       Block name.
	 * @param {Object} attributes Block attributes.
	 * @return {string} Markup, or an empty string when the block cannot be built with these values.
	 */
	const toMarkup = ( name, attributes ) => {
		try {
			return wp.blocks.serialize( [ wp.blocks.createBlock( name, attributes, [] ) ] ) || '';
		} catch ( error ) {
			return '';
		}
	};

	/**
	 * Builds the scan data of one block: saved markup variants and their test values. Every text
	 * attribute is filled at once; the variants differ in the on or off settings.
	 *
	 * @param {string} name Block name.
	 * @return {Object} Item for the server.
	 */
	const buildItem = ( name ) => {
		const prepared = prepare( name );

		// The server fills blocks the editor does not know.
		if ( ! prepared ) {
			return { name, variants: [], markers: {} };
		}

		const variants = [];

		// null keeps on or off settings as they are, true turns all on, false turns all off.
		[ null, true, false ].forEach( ( flag ) => {
			const markup = toMarkup( name, prepared.buildAttributes( flag ) );

			if ( markup && ! variants.includes( markup ) ) {
				variants.push( markup );
			}
		} );

		return { name, variants, markers: prepared.markers };
	};

	/**
	 * Builds the second pass of one block: each attribute that was not found yet is filled alone,
	 * with every other attribute at its default. A test value in a setting can hide the text of
	 * another attribute, so the first pass alone misses some.
	 *
	 * @param {string}   name  Block name.
	 * @param {string[]} found Attribute paths the first pass found.
	 * @return {Object|null} Item for the server, or null when nothing is left to test.
	 */
	const buildAloneItem = ( name, found ) => {
		const prepared = prepare( name );

		if ( ! prepared ) {
			return null;
		}

		const attributes = prepared.buildAttributes( null );
		const paths = Object.values( prepared.markers );
		const variants = [];

		Object.keys( attributes ).forEach( ( key ) => {
			const own = paths.filter( ( path ) => path === key || 0 === path.indexOf( key + '/' ) );

			if ( variants.length >= MAX_ALONE || ! own.length || own.every( ( path ) => found.includes( path ) ) ) {
				return;
			}

			const markup = toMarkup( name, { [ key ]: attributes[ key ] } );

			if ( markup && ! variants.includes( markup ) ) {
				variants.push( markup );
			}
		} );

		return variants.length ? { name, variants, markers: prepared.markers, confirm: true } : null;
	};

	/**
	 * Sends scanned blocks to the server.
	 *
	 * @param {Array} items Items built by buildItem().
	 * @return {Promise} Resolves with the server data: statuses (list status of each saved block, by
	 *                   block name) and confirm (attribute paths found as text, by block name).
	 */
	const send = async ( items ) => {
		const body = new URLSearchParams();
		body.append( 'action', config.action );
		body.append( 'nonce', config.nonce );
		body.append( 'blocks', JSON.stringify( items ) );

		const response = await fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body } );
		const result = response.ok ? await response.json() : null;

		if ( ! result || ! result.success ) {
			throw new Error( 'Block scan request failed.' );
		}

		return result.data || {};
	};

	/**
	 * Scans blocks, then runs the second pass: attributes not found yet are tested alone.
	 *
	 * @param {Array}  items    Items built by buildItem().
	 * @param {Object} statuses Collects the list status of saved blocks.
	 * @return {Promise} Rejects when the first pass fails.
	 */
	const scan = async ( items, statuses ) => {
		const data = await send( items );
		const confirm = data.confirm && 'object' === typeof data.confirm ? data.confirm : {};
		const second = Object.keys( confirm )
			.map( ( name ) => buildAloneItem( name, [].concat( confirm[ name ] || [] ) ) )
			.filter( Boolean );

		Object.assign( statuses, data.statuses || {} );

		// Sent in groups that stay small: one block can hold many variants.
		while ( second.length ) {
			const group = [];
			let size = 0;

			while ( second.length && ( ! group.length || size + second[ 0 ].variants.length <= ALONE_PER_REQUEST ) ) {
				size += second[ 0 ].variants.length;
				group.push( second.shift() );
			}

			try {
				const answer = await send( group );
				Object.assign( statuses, answer.statuses || {} );
			} catch ( error ) {
				// The first result stays as it is.
			}
		}
	};

	/**
	 * Blocks to scan: all waiting blocks, or only the ones the Supported Blocks page asked for
	 * (the rows its filters show).
	 *
	 * @return {string[]} Block names.
	 */
	const getNames = () => {
		let only = null;

		try {
			only = framed ? window.parent.lmatScanOnly : null;
		} catch ( error ) {
			only = null;
		}

		return Array.isArray( only ) ? config.blocks.filter( ( name ) => only.includes( name ) ) : config.blocks;
	};

	/**
	 * Waits until the server answers again (an empty request), for about 15 seconds.
	 *
	 * @return {Promise<boolean>} False when it still does not answer.
	 */
	const serverIsBack = async () => {
		for ( const delay of [ 2000, 4000, 8000 ] ) {
			await new Promise( ( resolve ) => window.setTimeout( resolve, delay ) );

			try {
				await send( [] );
				return true;
			} catch ( error ) {
				// Try again after the next delay.
			}
		}

		return false;
	};

	/**
	 * Scans one block after its batch failed. A block that fails twice while the server answers
	 * is saved as not rendered, so the scan can go on.
	 *
	 * @param {Object} item     Item built by buildItem().
	 * @param {Object} statuses Collects the list status of saved blocks.
	 * @return {Promise<boolean>} False when the server stopped answering and the scan has to stop.
	 */
	const scanAlone = async ( item, statuses ) => {
		for ( const payload of [ item, item, { name: item.name, failed: true } ] ) {
			try {
				await scan( [ payload ], statuses );
				return true;
			} catch ( error ) {
				if ( ! ( await serverIsBack() ) ) {
					return false;
				}
			}
		}

		// Even the note that it failed was refused: leave the block unscanned.
		return true;
	};

	const run = async () => {
		const names = getNames();
		const statuses = {};
		const update = framed ? ( done, total ) => report( 'progress', done, total, statuses ) : showOverlay();
		let done = 0;

		update( done, names.length );

		let size = BATCH_SIZE;

		for ( let index = 0; index < names.length; ) {
			const items = names.slice( index, index + size ).map( buildItem );
			const started = Date.now();

			let serverDown = false;

			index += items.length;

			try {
				await scan( items, statuses );

				// A fast answer means the server has room: send more blocks next time. A slow one: send fewer.
				const took = Date.now() - started;

				if ( took < FAST_BATCH ) {
					size = Math.min( size * 2, MAX_BATCH_SIZE );
				} else if ( took > SLOW_BATCH ) {
					size = Math.max( Math.ceil( size / 2 ), 2 );
				}
			} catch ( error ) {
				size = BATCH_SIZE;

				// One block may have stopped the request: wait for the server, then send them one by one.
				serverDown = ! ( await serverIsBack() );

				for ( const item of items ) {
					if ( serverDown ) {
						break;
					}

					serverDown = ! ( await scanAlone( item, statuses ) );
				}
			}

			// The server does not answer any more: stop here, the blocks left keep their Scan button.
			if ( serverDown ) {
				if ( framed ) {
					report( 'error', done, names.length, statuses );
					return;
				}

				break;
			}

			done += items.length;
			update( done, names.length );
		}

		if ( framed ) {
			report( 'done', done, names.length, statuses );
			return;
		}

		window.location.replace( config.returnUrl );
	};

	// Start as soon as the editor has registered the blocks to scan, without waiting for the editor screen itself.
	wp.domReady( () => {
		const started = Date.now();

		const start = () => {
			const ready = getNames().every( ( name ) => wp.blocks.getBlockType( name ) );

			if ( ready || Date.now() - started >= READY_WAIT ) {
				run();
				return;
			}

			window.setTimeout( start, 100 );
		};

		start();
	} );
} )();
