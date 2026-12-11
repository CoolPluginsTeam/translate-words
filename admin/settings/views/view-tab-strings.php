<?php
/**
 * Displays the strings translations tab in Linguator settings
 *
 * @package Linguator
 *
 * @var \Linguator\Settings\Header\Header $header An object representing the header.
 * @var Linguator_Table_String $string_table An object representing the translations list table.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Linguator\Admin\Controllers\Linguator_Admin_Base;
?>
<div class="form-wrap lmat-ui-legacy lmat-strings-page">
	<form id="string-translation" method="post" action="<?php echo esc_url( add_query_arg( 'noheader', 'true' ) ); ?>">
        <div class="lmat-page-heading"><div class="lmat-page-heading-row"><h1><?php esc_html_e( 'Static Strings', 'translate-words' ); ?></h1><button type="button" class="button button-primary" onclick="document.getElementById('submit').click();"><?php esc_html_e( 'Save Changes', 'translate-words' ); ?></button></div><p><?php esc_html_e( 'Translate WordPress site options, date and time formats, and registered plugin or theme strings across all configured languages.', 'translate-words' ); ?></p></div>
        <div class="lmat-strings-table-card">
		<input type="hidden" name="lmat_action" value="string-translation" />
		<?php
		ob_start();
		$string_table->search_box( __( 'Search translations', 'translate-words' ), 'translations' );
		$search_box = ob_get_clean();
		// Preserve the native search controls while adding the mockup's visual hint.
		echo str_replace( 'type="search"', 'type="search" placeholder="' . esc_attr__( 'Search translations...', 'translate-words' ) . '"', $search_box ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core markup with an escaped placeholder.
		wp_nonce_field( 'string-translation', '_wpnonce_string-translation' );
		$string_table->display();
        echo '</div><div class="lmat-card lmat-clean-strings">';
		printf( '<label><input name="clean" type="checkbox" value="1" /> %s</label>', esc_html__( 'Clean strings translation database', 'translate-words' ) );
		?>
		<p><?php esc_html_e( 'Use this to remove unused strings from database, for example after a plugin has been uninstalled.', 'translate-words' ); ?></p>
        </div>
		<?php
		submit_button(); // Since WP 3.1
		?>
	</form>
	<div class="metabox-holder">
		<?php
		wp_nonce_field( 'closedpostboxes', 'closedpostboxesnonce', false );
		do_meta_boxes( Linguator_Admin_Base::get_screen_id( 'strings' ), 'normal', array() );
		?>
	</div>

</div>
