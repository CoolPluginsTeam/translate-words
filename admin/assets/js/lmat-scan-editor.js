/**
 * Keeps the block editor screen from being built in the block scan frame.
 *
 * The scan (lmat-scan-blocks.js) only needs the registered block types. Building the editor
 * screen as well costs seconds and many REST requests, so on the scan request the editor start
 * function is replaced: it registers the core and widget blocks and stops there.
 *
 * Loaded only on the scan request, after wp-edit-post and before the editor starts.
 */
( function () {
	'use strict';

	if ( ! window.wp || ! wp.editPost ) {
		return;
	}

	/**
	 * Registers the blocks the editor would register, without building the editor screen.
	 *
	 * @return {null} Nothing: no editor is created.
	 */
	const registerBlocksOnly = () => {
		try {
			if ( wp.blockLibrary && wp.blockLibrary.registerCoreBlocks ) {
				wp.blockLibrary.registerCoreBlocks();
			}

			if ( wp.widgets && wp.widgets.registerLegacyWidgetBlock ) {
				wp.widgets.registerLegacyWidgetBlock( { inserter: false } );
				wp.widgets.registerWidgetGroupBlock( { inserter: false } );
			}
		} catch ( error ) {
			// A block that fails to register is simply not scanned.
		}

		return null;
	};

	wp.editPost = Object.assign( {}, wp.editPost, { initializeEditor: registerBlocksOnly } );
} )();
