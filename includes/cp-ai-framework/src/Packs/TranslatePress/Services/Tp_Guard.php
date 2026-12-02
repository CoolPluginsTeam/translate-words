<?php
/**
 * Requirement checks for the TranslatePress pack.
 *
 * @package CoolPluginsAiFramework
 * @since   1.1.0
 */

declare( strict_types=1 );

namespace CoolPlugins\AiFramework\Packs\TranslatePress\Services;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says whether TranslatePress and the add-on are ready, and why not.
 *
 * The error messages address the calling agent directly, because they are
 * what it sees instead of a result. Each says whether retrying is worthwhile.
 *
 * @since 1.1.0
 */
final class Tp_Guard {

	/**
	 * Option holding the add-on's license key.
	 *
	 * @since 1.1.0
	 * @var string
	 */
	const LICENSE_OPTION = 'TranslatepressAutomaticTranslateAddonPro_lic_Key';

	/**
	 * Whether TranslatePress core is loaded.
	 *
	 * @since 1.1.0
	 * @return bool True when TranslatePress is active.
	 */
	public static function has_translatepress() {
		return class_exists( 'TRP_Translate_Press' );
	}

	/**
	 * Whether the add-on classes the tools call into are loaded.
	 *
	 * @since 1.1.0
	 * @return bool True when the bulk translation class is available.
	 */
	public static function has_addon() {
		return defined( 'TPAP_VERSION' ) && class_exists( 'TPAP_Bulk_Translation' );
	}

	/**
	 * Whether a license key is saved.
	 *
	 * Same check the add-on uses before its own translation features.
	 *
	 * @since 1.1.0
	 * @return bool True when a key is stored.
	 */
	public static function has_license() {
		$key = get_option( self::LICENSE_OPTION, '' );

		return ! empty( $key ) && 'No' !== $key;
	}

	/**
	 * TranslatePress settings array.
	 *
	 * @since 1.1.0
	 * @return array<string, mixed> Settings, or an empty array.
	 */
	public static function settings() {
		if ( self::has_translatepress() ) {
			$trp      = \TRP_Translate_Press::get_trp_instance();
			$settings = $trp ? $trp->get_component( 'settings' ) : null;

			if ( is_object( $settings ) && method_exists( $settings, 'get_settings' ) ) {
				$values = $settings->get_settings();

				if ( is_array( $values ) ) {
					return $values;
				}
			}
		}

		$values = get_option( 'trp_settings', array() );

		return is_array( $values ) ? $values : array();
	}

	/**
	 * The site's default (source) language code.
	 *
	 * @since 1.1.0
	 * @return string Language code, e.g. "en_US".
	 */
	public static function default_language() {
		$settings = self::settings();

		return isset( $settings['default-language'] ) ? (string) $settings['default-language'] : '';
	}

	/**
	 * Language codes the site translates into (default language excluded).
	 *
	 * @since 1.1.0
	 * @return string[] Language codes.
	 */
	public static function target_languages() {
		$settings  = self::settings();
		$languages = isset( $settings['translation-languages'] ) ? array_map( 'strval', (array) $settings['translation-languages'] ) : array();

		return array_values( array_diff( $languages, array( self::default_language() ) ) );
	}

	/**
	 * A WP_Error naming the first unmet requirement, or null when ready.
	 *
	 * @since 1.1.0
	 * @return WP_Error|null Error describing the blocker, or null.
	 */
	public static function unavailable_error() {
		if ( ! self::has_translatepress() ) {
			return new WP_Error(
				'autotp_translatepress_missing',
				__( 'TranslatePress is not active, so the site has no languages to translate into. Tell the user to install and activate TranslatePress - Multilingual under Plugins. Do not retry.', 'automatic-translate-addon-pro-for-translatepress' )
			);
		}

		if ( ! self::has_addon() ) {
			return new WP_Error(
				'autotp_addon_missing',
				__( 'AI Translation For TranslatePress (Pro) is not fully loaded in this request. Tell the user to check that the plugin is active and up to date. Do not retry.', 'automatic-translate-addon-pro-for-translatepress' )
			);
		}

		if ( empty( self::target_languages() ) ) {
			return new WP_Error(
				'autotp_no_target_languages',
				__( 'TranslatePress has no language to translate into yet. Ask the user which language to add, then add it under Settings > TranslatePress > General (or with the translatepress/add-language tool if it is available). Retry once a language is added.', 'automatic-translate-addon-pro-for-translatepress' )
			);
		}

		return null;
	}

	/**
	 * Error for write tools when no license key is saved.
	 *
	 * @since 1.1.0
	 * @return WP_Error|null Error, or null when licensed.
	 */
	public static function license_error() {
		if ( self::has_license() ) {
			return null;
		}

		return new WP_Error(
			'autotp_license_required',
			__( 'AI Translation For TranslatePress (Pro) has no active license, so translations cannot be saved through these tools. Reading strings and status still works. Tell the user to activate their license under Settings > AI Translation [TranslatePress] > License. Retry once they confirm it is done.', 'automatic-translate-addon-pro-for-translatepress' )
		);
	}

	/**
	 * Validates a target language code.
	 *
	 * @since 1.1.0
	 * @param string $language Language code from the input.
	 * @return WP_Error|null Error, or null when the code is a target language.
	 */
	public static function language_error( $language ) {
		$language = (string) $language;

		if ( in_array( $language, self::target_languages(), true ) ) {
			return null;
		}

		if ( '' !== $language && self::default_language() === $language ) {
			return new WP_Error(
				'autotp_default_language',
				__( 'That is the site\'s default language, which is the source text and is not translated. Use one of target_languages from get-site-info.', 'automatic-translate-addon-pro-for-translatepress' )
			);
		}

		return new WP_Error(
			'autotp_invalid_language',
			sprintf(
				/* translators: %s: comma-separated language codes */
				__( 'Unknown target language. Use one of these TranslatePress codes exactly: %s.', 'automatic-translate-addon-pro-for-translatepress' ),
				implode( ', ', self::target_languages() )
			)
		);
	}
}
