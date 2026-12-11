<?php

/**
 * Displays the languages tab in Linguator settings
 *
 * @package Linguator
 *
 * @var Linguator_Table_Languages $list_table An object representing the languages list table.
 */


if (! defined('ABSPATH')) {
	exit;
}


use Linguator\Includes\Other\Linguator_Language;
use Linguator\Settings\Controllers\Linguator_Settings;
use Linguator\Admin\Controllers\Linguator_Admin_Base;

?>
<section class="lmat-ui-legacy lmat-languages-page">
<div class="lmat-page-heading"><h1><?php esc_html_e( 'Manage Languages', 'translate-words' ); ?></h1><p><?php esc_html_e( 'Add new site languages, configure WordPress locales, and manage your default language.', 'translate-words' ); ?></p></div>
<div id="col-container">
	<div id="main-col-container">
			
		<div id="col-right">
			<div class="lmat-language-table-card">
                <div class="lmat-language-toolbar"><h2 class="lmat-table-title"><?php esc_html_e( 'Configured Languages', 'translate-words' ); ?></h2><label class="lmat-language-search"><span class="dashicons dashicons-search" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Filter languages on this page', 'translate-words' ); ?></span><input type="search" data-lmat-language-filter placeholder="<?php esc_attr_e( 'Filter languages...', 'translate-words' ); ?>" /></label></div>
				<?php
				// Displays the language list in a table
				$list_table->display();
				?>
				<div class="lmat-language-filter-feedback" data-lmat-language-empty hidden>
					<p role="status"><?php esc_html_e( 'No languages match your search on this page.', 'translate-words' ); ?></p>
					<button type="button" class="button" data-lmat-language-clear><?php esc_html_e( 'Clear search', 'translate-words' ); ?></button>
				</div>
				<div class="metabox-holder">
					<?php
					wp_nonce_field('closedpostboxes', 'closedpostboxesnonce', false);
					do_meta_boxes( Linguator_Admin_Base::get_screen_id( 'lang' ), 'normal', array() );
					?>
				</div>
			</div>
			<!-- col-wrap -->
		</div>
		<!-- col-right -->

		<div id="col-left">
			<div class="col-wrap">

				<div class="form-wrap">
					
					<h2><?php echo ! empty($edit_lang) ? esc_html__('Edit language', 'translate-words') : esc_html__('Add New Language', 'translate-words'); ?></h2>
					<p class="lmat-language-form-description"><?php esc_html_e( 'Select a preset language or enter custom locale details below.', 'translate-words' ); ?></p>
					<?php
					// Displays the add ( or edit ) language form
					// Adds noheader=true in the action url to allow using wp_redirect when processing the form
					?>
					<form id="add-lang" method="post" action="admin.php?page=lmat&amp;noheader=true" class="validate">
						<?php
						wp_nonce_field('add-lang', '_wpnonce_add-lang');

						if (! empty($edit_lang)) {
						?>
							<input type="hidden" name="lmat_action" value="update" />
							<input type="hidden" name="lang_id" value="<?php echo esc_attr($edit_lang->term_id); ?>" />
						<?php
						} else {
						?>
							<input type="hidden" name="lmat_action" value="add" />
						<?php
						}
						?>
						<div class="form-field">
							<label for="lang_list"><?php esc_html_e('Choose a language', 'translate-words'); ?></label>
							<select name="lang_list" id="lang_list">
                                <option value=""><?php esc_html_e( 'Select a language preset...', 'translate-words' ); ?></option>
								<?php
								// Get existing languages
								// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
								$existing_languages = $list_table->items;
								// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
								$existing_locales = array();
								// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
								foreach ($existing_languages as $lang) {
									// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
									$existing_locales[] = $lang->locale;
								}

								// Get predefined languages and filter out existing ones
								// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
								$predefined_languages = Linguator_Settings::get_predefined_languages();
								// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
								foreach ($predefined_languages as $language) {
									// Skip if this language is already added
									if (in_array($language['locale'], $existing_locales)) {
										continue;
									}
									printf(
										'<option value="%1$s:%2$s:%3$s:%4$s" data-flag-html="%6$s">%5$s - %2$s</option>' . "\n",
										esc_attr($language['code']),
										esc_attr($language['locale']),
										'rtl' == $language['dir'] ? '1' : '0',
										esc_attr($language['flag']),
										esc_html($language['name']),
										esc_attr(Linguator_Language::get_predefined_flag($language['flag']))
									);
								}
								?>
							</select>
							<p><?php esc_html_e('Select a preset language or enter custom locale details below.', 'translate-words'); ?></p>
						</div>

						<div class="form-field form-required">
							<label for="lang_name"><?php esc_html_e('Full name', 'translate-words'); ?></label>
							<?php
							printf(
                                '<input name="name" id="lang_name" type="text" value="%1$s" placeholder="%2$s" size="40" aria-required="true" />',
                                ! empty($edit_lang) ? esc_attr($edit_lang->name) : '',
                                esc_attr__( 'e.g., English', 'translate-words' )
							);
							?>
							<p><?php esc_html_e('Displayed in your language switcher.', 'translate-words'); ?></p>
						</div>

						<div class="form-field form-required">
							<label for="lang_locale"><?php esc_html_e('Locale', 'translate-words'); ?></label>
							<?php
							printf(
                                '<input name="locale" id="lang_locale" type="text" value="%s" placeholder="en_US" size="40" aria-required="true"  />',
								! empty($edit_lang) ? esc_attr($edit_lang->locale) : ''
							);
							?>
                            <p><?php esc_html_e('WordPress locale (e.g., en_US) and 2-letter ISO 639-1 code.', 'translate-words'); ?></p>
						</div>

						<div class="form-field">
							<label for="lang_slug"><?php esc_html_e('Language code', 'translate-words'); ?></label>
							<?php
							printf(
                                '<input name="slug" id="lang_slug" type="text" value="%s" placeholder="en" size="40"/>',
								! empty($edit_lang) ? esc_attr($edit_lang->slug) : ''
							);
							?>
							<p><?php esc_html_e('2-letter ISO 639-1 code.', 'translate-words'); ?></p>
						</div>

						<div class="form-field">
							<fieldset>
								<legend class="lmat-legend"><?php esc_html_e('Text direction', 'translate-words'); ?></legend>
								<?php
								printf(
									'<label><input name="rtl" type="radio" value="0" %s /> %s</label>',
									checked(! empty($edit_lang) && $edit_lang->is_rtl, false, false),
									esc_html__('Left to right', 'translate-words')
								);
								printf(
									'<label><input name="rtl" type="radio" value="1" %s /> %s</label>',
									checked(! empty($edit_lang) && $edit_lang->is_rtl, true, false),
									esc_html__('Right to left', 'translate-words')
								);
								?>
								<p><?php esc_html_e('Choose the text direction for the language', 'translate-words'); ?></p>
							</fieldset>
						</div>

						<div class="form-field">
							<label for="flag_list"><?php esc_html_e('Flag', 'translate-words'); ?></label>
							<select name="flag" id="flag_list">
                                <option value=""><?php esc_html_e( 'Select flag...', 'translate-words' ); ?></option>
								<?php
								// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
								$flags = include __DIR__ . '/../controllers/flags.php';
								// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
								foreach ($flags as $code => $label) {
									printf(
										'<option value="%s" data-flag-html="%s"%s>%s</option>' . "\n",
										esc_attr($code),
										esc_html(Linguator_Language::get_flag_html(Linguator_Language::get_flag_information($code))),
										selected(isset($edit_lang->flag_code) && $edit_lang->flag_code === $code, true, false),
										esc_html($label)
									);
								}
								?>
							</select>
							<p><?php esc_html_e('Choose a flag for the language.', 'translate-words'); ?></p>
						</div>

						<div class="form-field">
							<label for="lang_order"><?php esc_html_e('Order', 'translate-words'); ?></label>
							<?php
							printf(
								'<input name="term_group" id="lang_order" type="text" value="%d" />',
								! empty($edit_lang) ? esc_attr($edit_lang->term_group) : ''
							);
							?>
							<p><?php esc_html_e('Position of the language in the language switcher', 'translate-words'); ?></p>
						</div>
						<?php
						if (! empty($edit_lang)) {
							/**
							 * Fires after the Edit Language form fields are displayed.
							 *
							 *  
							 *
							 * @param Linguator_Language $lang language being edited.
							 */
							do_action('lmat_language_edit_form_fields', $edit_lang);
						} else {
							/**
							 * Fires after the Add Language form fields are displayed.
							 *
							 *  
							 */
							do_action('lmat_language_add_form_fields');
						}

						submit_button(! empty($edit_lang) ? __('Update', 'translate-words') : __('+ Add New Language', 'translate-words')); // since WP 3.1
						?>
					</form>
				</div><!-- form-wrap -->
			</div><!-- col-wrap -->
		</div><!-- col-left -->
	</div><!-- main-col-container -->
</div><!-- col-container -->
</section>
