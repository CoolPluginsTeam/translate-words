/**
 * Scan popup for the Supported Blocks list.
 *
 * A Scan button or link (data-lmat-scan) points to the custom block editor, which runs the scan
 * (lmat-scan-blocks.js). Here that editor is loaded in a hidden frame, so the person stays on the
 * Supported Blocks page and only sees a popup: progress, the status the scanned blocks got, and a
 * close button that stops the scan. Without this script the link still works and opens the editor.
 */
( function () {
	'use strict';

	const config = window.lmatScanPopup;

	if ( ! config || ! config.i18n ) {
		return;
	}

	const START_TIMEOUT = 90000;
	const DONE_DELAY = 2000;
	const COUNTED = [ 'supported', 'unsupported', 'no-text' ];
	const labels = config.i18n.labels || {};
	let running = false;

	/**
	 * Creates an element with a class and optional text.
	 *
	 * @param {string} tag       Tag name.
	 * @param {string} className Class name.
	 * @param {string} text      Optional text.
	 * @return {HTMLElement} The element.
	 */
	const el = ( tag, className, text ) => {
		const node = document.createElement( tag );
		node.className = className;
		if ( text ) {
			node.textContent = text;
		}
		return node;
	};

	/**
	 * Block names that wait for a scan among the rows the table filters show (all pages).
	 *
	 * @return {string[]|null} Block names, or null when the table is not ready.
	 */
	const getFilteredNames = () => {
		const $ = window.jQuery;

		if ( ! $ || ! $.fn.dataTable || ! $.fn.dataTable.isDataTable( '#lmat-custom-datatable' ) ) {
			return null;
		}

		return $( '#lmat-custom-datatable' )
			.DataTable()
			.rows( { search: 'applied' } )
			.nodes()
			.toArray()
			.filter( ( row ) => 'needs-scan' === row.getAttribute( 'data-block-status' ) )
			.map( ( row ) => row.cells[ 1 ].textContent.trim() );
	};

	// The Scan button counts the waiting blocks of the current filters and hides when there are none.
	const updateButton = () => {
		const button = document.querySelector( 'a[data-lmat-scan="all"]' );
		const names = getFilteredNames();

		if ( ! button || null === names ) {
			return;
		}

		button.textContent = ( 1 === names.length ? config.i18n.scanOne : config.i18n.scanMany ).replace( '%d', names.length );
		button.parentNode.style.display = names.length ? '' : 'none';
	};

	/**
	 * Runs one scan in a hidden frame and shows the popup.
	 *
	 * @param {string}        url       Editor URL that runs the scan.
	 * @param {string}        blockName Block name, or "all".
	 * @param {string[]|null} only      For "all": scan only these blocks. Null scans every waiting block.
	 * @param {string}        group     For "all": name of the chosen block category, or an empty string.
	 */
	const startScan = ( url, blockName, only, group ) => {
		running = true;

		// Read by lmat-scan-blocks.js in the frame.
		window.lmatScanOnly = only;

		const single = 'all' !== blockName;
		const overlay = el( 'div', 'lmat-scan-popup' );
		const box = el( 'div', 'lmat-scan-popup-box' );
		const close = el( 'button', 'lmat-scan-popup-close' );
		const spinner = el( 'span', 'lmat-scan-popup-spinner' );
		// A scan of many blocks says how many it covers and, with a category chosen, which one.
		const bulkTitle = Array.isArray( only )
			? ( 1 === only.length ? config.i18n.titleCountOne : config.i18n.titleCountMany ).replace( '%d', only.length )
			: config.i18n.titleAll;
		const title = el( 'h2', 'lmat-scan-popup-title', single ? config.i18n.titleOne : bulkTitle );
		const name = el( single ? 'code' : 'span', 'lmat-scan-popup-name', single ? blockName : group );
		const bar = el( 'div', 'lmat-scan-popup-bar' );
		const fill = el( 'span', 'lmat-scan-popup-bar-fill' );
		const status = el( 'p', 'lmat-scan-popup-status', config.i18n.starting );
		const result = el( 'div', 'lmat-scan-popup-result' );
		const note = el( 'p', 'lmat-scan-popup-note', config.i18n.wait );
		const cancelButton = el( 'button', 'button lmat-scan-popup-cancel', config.i18n.cancelButton );
		const frame = document.createElement( 'iframe' );

		cancelButton.type = 'button';

		overlay.setAttribute( 'role', 'dialog' );
		overlay.setAttribute( 'aria-modal', 'true' );
		overlay.setAttribute( 'aria-label', title.textContent );
		status.setAttribute( 'role', 'status' );
		spinner.setAttribute( 'aria-hidden', 'true' );

		close.type = 'button';
		close.setAttribute( 'aria-label', config.i18n.cancel );
		close.title = config.i18n.cancel;
		close.appendChild( el( 'span', 'dashicons dashicons-no-alt' ) );

		frame.className = 'lmat-scan-popup-frame';
		frame.setAttribute( 'aria-hidden', 'true' );
		frame.setAttribute( 'tabindex', '-1' );
		frame.title = title.textContent;

		bar.appendChild( fill );
		box.append( close, spinner, title );
		if ( single || group ) {
			box.appendChild( name );
		}
		box.append( bar, status, result, note, cancelButton );
		overlay.append( box, frame );
		document.body.appendChild( overlay );
		close.focus();

		let timer = 0;

		const stop = () => {
			window.clearTimeout( timer );
			window.removeEventListener( 'message', onMessage );
			document.removeEventListener( 'keydown', onKey );
			frame.remove();
		};

		// Close or Escape: stop the scan and leave the page as it is, no result is shown.
		const cancel = () => {
			stop();
			running = false;
			overlay.remove();
		};

		const onKey = ( event ) => {
			if ( 'Escape' === event.key ) {
				cancel();
			}
		};

		/**
		 * The scan could not go on.
		 *
		 * @param {string}  message Text to show.
		 * @param {boolean} reload  Reload the list on close, because some blocks were scanned.
		 */
		const fail = ( message, reload ) => {
			stop();
			running = false;
			spinner.remove();
			bar.remove();
			note.remove();
			result.remove();
			status.textContent = 'string' === typeof message ? message : config.i18n.failed;
			close.setAttribute( 'aria-label', config.i18n.close );
			close.title = config.i18n.close;
			cancelButton.textContent = config.i18n.close;
			close.onclick = () => ( reload ? window.location.reload() : overlay.remove() );
			cancelButton.onclick = close.onclick;
		};

		/**
		 * Shows what the scanned blocks became: one status for a single block, counts for many.
		 *
		 * @param {Object} statuses List status by block name.
		 */
		const showResult = ( statuses ) => {
			const names = Object.keys( statuses || {} );

			result.textContent = '';

			if ( ! names.length ) {
				return;
			}

			if ( single ) {
				const key = statuses[ blockName ] || statuses[ names[ 0 ] ];
				const pill = el( 'span', 'lmat-scan-popup-pill', labels[ key ] || key );

				pill.setAttribute( 'data-status', key );
				result.append( el( 'span', 'lmat-scan-popup-result-label', config.i18n.status ), pill );
				return;
			}

			COUNTED.forEach( ( key ) => {
				const count = names.filter( ( blockKey ) => statuses[ blockKey ] === key ).length;
				const pill = el( 'span', 'lmat-scan-popup-pill', ( labels[ key ] || key ) + ': ' + count );

				pill.setAttribute( 'data-status', key );
				result.appendChild( pill );
			} );
		};

		const onMessage = ( event ) => {
			const data = event.data;

			if ( event.origin !== window.location.origin || event.source !== frame.contentWindow || ! data || 'lmat-scan-blocks' !== data.source ) {
				return;
			}

			const done = parseInt( data.done, 10 ) || 0;
			const total = parseInt( data.total, 10 ) || 0;
			const statuses = data.statuses && 'object' === typeof data.statuses ? data.statuses : {};

			window.clearTimeout( timer );
			timer = window.setTimeout( fail, START_TIMEOUT );

			if ( total > 0 ) {
				fill.style.width = Math.round( ( done / total ) * 100 ) + '%';
				status.textContent = done + ' / ' + total;
			}

			// Counts grow while many blocks are scanned; one block shows its status at the end.
			if ( ! single ) {
				showResult( statuses );
			}

			// The server stopped answering in the middle of the scan.
			if ( 'error' === data.type ) {
				fail( config.i18n.stopped, done > 0 );
				return;
			}

			if ( 'done' === data.type ) {
				stop();
				fill.style.width = '100%';
				spinner.classList.add( 'is-done' );
				close.remove();
				cancelButton.remove();
				note.remove();
				status.textContent = config.i18n.done;
				showResult( statuses );

				// Leave the result up for a moment, then close by loading the updated list.
				window.setTimeout( () => window.location.reload(), DONE_DELAY );
			}
		};

		close.onclick = cancel;
		cancelButton.onclick = cancel;
		document.addEventListener( 'keydown', onKey );
		window.addEventListener( 'message', onMessage );
		timer = window.setTimeout( fail, START_TIMEOUT );
		frame.src = url;
	};

	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest ? event.target.closest( 'a[data-lmat-scan]' ) : null;

		if ( ! link ) {
			return;
		}

		event.preventDefault();

		if ( running ) {
			return;
		}

		const blockName = link.getAttribute( 'data-lmat-scan' );

		const category = document.querySelector( '#lmat-blocks-category' );
		const group = category && 'all' !== category.value && category.selectedOptions.length ? category.selectedOptions[ 0 ].textContent.trim() : '';

		if ( 'all' === blockName ) {
			startScan( link.href, blockName, getFilteredNames(), group );
		} else {
			startScan( link.href, blockName, null, '' );
		}
	} );

	// Keep the button in step with the filters, search and page of the table.
	if ( window.jQuery ) {
		window.jQuery( document ).on( 'draw.dt', '#lmat-custom-datatable', updateButton );
		window.jQuery( updateButton );
	}
} )();
