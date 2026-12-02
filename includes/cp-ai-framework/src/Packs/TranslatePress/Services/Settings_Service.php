<?php
/** AutoTP configuration exposed through MCP. @package CoolPluginsAiFramework */
declare( strict_types=1 );
namespace CoolPlugins\AiFramework\Packs\TranslatePress\Services;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Reads only documented settings and writes only explicitly supplied fields. */
final class Settings_Service {

	const PROVIDERS = array( 'openai', 'google', 'anthropic' );
	const PROVIDER_OPTIONS = array(
		'openai' => 'tpa_provider_openai_enabled',
		'google' => 'tpa_provider_gemini_enabled',
		'anthropic' => 'tpa_provider_anthropic_enabled',
		'chrome' => 'tpa_provider_chrome_enabled',
		'edge' => 'tpa_provider_edge_enabled',
	);

	/** JSON Schema shared by runtime validation and ability discovery. */
	public static function schema( $action ) {
		$boolean = array( 'type' => 'boolean' );
		$provider = array( 'type' => 'string', 'enum' => self::PROVIDERS );
		$properties = array();
		$required = array();
		if ( 'update-translation-settings' === $action ) {
			$flags = array_fill_keys( array_keys( self::PROVIDER_OPTIONS ), $boolean );
			$models = array_fill_keys( self::PROVIDERS, array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 128, 'pattern' => '^[A-Za-z0-9][A-Za-z0-9._:/-]*$' ) );
			$properties = array(
				'providers' => array( 'type' => 'object', 'properties' => $flags, 'additionalProperties' => false, 'minProperties' => 1 ),
				'models' => array( 'type' => 'object', 'properties' => $models, 'additionalProperties' => false, 'minProperties' => 1 ),
				'custom_prompt' => array( 'type' => 'string', 'maxLength' => 10000 ),
				'tokens_per_request' => array( 'type' => 'integer', 'minimum' => 100, 'maximum' => 10000 ),
				'batch_size' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 10 ),
				'timeout' => array( 'type' => 'integer', 'minimum' => 10, 'maximum' => 1200 ),
			);
		} elseif ( 'configure-auto-translation' === $action ) {
			$properties = array(
				'enabled' => $boolean, 'provider' => $provider,
				'daily_word_limit_enabled' => $boolean,
				'daily_word_limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 2147483647 ),
			);
		} elseif ( 'configure-language-detection' === $action ) {
			$properties = array(
				'enabled' => $boolean,
				'detection_method' => array( 'type' => 'string', 'enum' => array( 'browser-ip', 'ip-browser', 'browser', 'ip' ) ),
			);
		} elseif ( 'update-seo-settings' === $action ) {
			$properties = array( 'seo_translation_enabled' => $boolean, 'slug_translation_enabled' => $boolean );
		} elseif ( 'test-provider' === $action || 'auto-translate-slugs' === $action ) {
			$properties = array(
				'provider' => $provider,
				'target_language' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 30 ),
			);
			$required = array( 'target_language' );
			if ( 'test-provider' === $action ) {
				$properties['sample'] = array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 500 );
				$required[] = 'provider';
				$required[] = 'sample';
			} else {
				$properties['post_id'] = array( 'type' => 'integer', 'minimum' => 1 );
				$properties['max_slugs'] = array( 'type' => 'integer', 'minimum' => 1, 'maximum' => String_Service::MAX_SLUGS );
				$required[] = 'post_id';
			}
		}
		$schema = array( 'type' => 'object', 'properties' => $properties, 'additionalProperties' => false );
		if ( $required ) { $schema['required'] = $required; }
		if ( in_array( $action, array( 'update-translation-settings', 'configure-auto-translation', 'configure-language-detection', 'update-seo-settings' ), true ) ) {
			$schema['minProperties'] = 1;
		}
		return $schema;
	}

	/** Raw array options are never returned to a client without selecting fields. */
	private static function option_array( $name ) {
		$value = get_option( $name, array() );
		return is_array( $value ) ? $value : array();
	}

	public static function automatic_settings() {
		$settings = self::option_array( 'tpap_automatic_page_translation' );
		return array(
			'enabled' => isset( $settings['enabled'] ) && 'yes' === $settings['enabled'],
			'provider' => isset( $settings['provider'] ) ? (string) $settings['provider'] : 'openai',
			'daily_word_limit_enabled' => ! isset( $settings['daily_word_limit_enabled'] ) || 'yes' === $settings['daily_word_limit_enabled'],
			'daily_word_limit' => isset( $settings['daily_word_limit'] ) ? max( 1, absint( $settings['daily_word_limit'] ) ) : 100000,
		);
	}

	public static function detection_settings() {
		$settings = self::option_array( 'tpap_ald_settings' );
		return array(
			'enabled' => isset( $settings['enabled'] ) && 'yes' === $settings['enabled'],
			'detection_method' => isset( $settings['detection_method'] ) ? (string) $settings['detection_method'] : 'browser-ip',
		);
	}

	public static function seo_settings() {
		$available = class_exists( 'TPA_SEO_Compatibility' );
		return array(
			'module_available' => $available,
			'seo_translation_enabled' => $available && \TPA_SEO_Compatibility::is_seo_translations_enabled(),
			'slug_translation_enabled' => $available && \TPA_SEO_Compatibility::is_slug_translation_enabled(),
			'notice' => __( 'SEO and slug setting changes take full effect on the next request. Existing translations are preserved.', 'automatic-translate-addon-pro-for-translatepress' ),
		);
	}

	public static function get_settings() {
		$models = self::option_array( 'tpap_ai_models' );
		$keys = function_exists( 'tpap_get_providers_key' ) ? (array) tpap_get_providers_key( self::PROVIDERS ) : array();
		$defaults = function_exists( 'tpap_get_default_ai_models' ) ? tpap_get_default_ai_models() : array();
		$providers = array();
		foreach ( self::PROVIDER_OPTIONS as $id => $option ) {
			$providers[ $id ] = array(
				'enabled' => '1' === get_option( $option, in_array( $id, self::PROVIDERS, true ) ? '1' : '0' ),
				'server_side' => in_array( $id, self::PROVIDERS, true ),
				'has_api_key' => ! empty( $keys[ $id ] ),
				'model' => isset( $models[ $id ] ) ? (string) $models[ $id ] : ( isset( $defaults[ $id ] ) ? (string) $defaults[ $id ] : '' ),
			);
		}
		return array(
			'providers' => $providers,
			'custom_prompt' => (string) get_option( 'tpap_custom_prompt', '' ),
			'tokens_per_request' => (int) get_option( 'tpap_ai_request_token_per_request', 500 ),
			'batch_size' => (int) get_option( 'tpap_ai_request_batch_size', 5 ),
			'timeout' => (int) get_option( 'tpap_ai_request_timeout', 120 ),
			'automatic_translation' => self::automatic_settings(),
			'language_detection' => self::detection_settings(),
			'seo' => self::seo_settings(),
		);
	}

	/** Daily counter is UTC in AutoTP and covers frontend automatic translation only. */
	public static function usage() {
		$settings = self::automatic_settings();
		$today = gmdate( 'Y-m-d' );
		$used = $today === get_option( 'tpap_apt_daily_word_counter_date', '' ) ? max( 0, (int) get_option( 'tpap_apt_daily_word_counter', 0 ) ) : 0;
		return array(
			'date' => $today, 'timezone' => 'UTC', 'scope' => 'automatic_frontend_translation',
			'words_used' => $used, 'limit_enabled' => $settings['daily_word_limit_enabled'],
			'daily_word_limit' => $settings['daily_word_limit'],
			'remaining_words' => $settings['daily_word_limit_enabled'] ? max( 0, $settings['daily_word_limit'] - $used ) : null,
			'notice' => __( 'This counter excludes manual bulk translation, MCP translation and provider account billing.', 'automatic-translate-addon-pro-for-translatepress' ),
		);
	}

	/** Validate the entire update before writing any option. */
	public static function update_settings( array $input ) {
		$models = self::option_array( 'tpap_ai_models' );
		foreach ( isset( $input['models'] ) ? $input['models'] : array() as $id => $model ) {
			$keys = function_exists( 'tpap_get_providers_key' ) ? tpap_get_providers_key( array( $id ) ) : array();
			if ( empty( $keys[ $id ] ) ) {
				return new WP_Error( 'autotp_provider_not_configured', __( 'Save an API key in AutoTP before selecting a model for this provider.', 'automatic-translate-addon-pro-for-translatepress' ) );
			}
			$models[ $id ] = sanitize_text_field( $model );
		}
		$writes = array();
		foreach ( isset( $input['providers'] ) ? $input['providers'] : array() as $id => $enabled ) {
			$writes[ self::PROVIDER_OPTIONS[ $id ] ] = $enabled ? '1' : '0';
		}
		if ( isset( $input['models'] ) ) { $writes['tpap_ai_models'] = $models; }
		if ( array_key_exists( 'custom_prompt', $input ) ) { $writes['tpap_custom_prompt'] = sanitize_textarea_field( $input['custom_prompt'] ); }
		foreach ( array( 'tokens_per_request' => 'tpap_ai_request_token_per_request', 'batch_size' => 'tpap_ai_request_batch_size', 'timeout' => 'tpap_ai_request_timeout' ) as $key => $option ) {
			if ( isset( $input[ $key ] ) ) { $writes[ $option ] = $input[ $key ]; }
		}
		return self::persist( $writes, 'get_settings' );
	}

	public static function configure_auto( array $input ) {
		$settings = array_merge( self::automatic_settings(), $input );
		if ( $settings['enabled'] ) {
			if ( empty( Tp_Guard::target_languages() ) ) {
				return new WP_Error( 'autotp_no_target_languages', __( 'Add a target language in TranslatePress before enabling automatic translation.', 'automatic-translate-addon-pro-for-translatepress' ) );
			}
			$machine = self::option_array( 'trp_machine_translation_settings' );
			if ( isset( $machine['machine-translation'] ) && 'yes' === $machine['machine-translation'] ) {
				return new WP_Error( 'autotp_core_mt_conflict', __( 'Disable TranslatePress core machine translation before enabling AutoTP automatic page translation.', 'automatic-translate-addon-pro-for-translatepress' ) );
			}
			$provider = Ai_Service::resolve_provider( $settings['provider'] );
			if ( is_wp_error( $provider ) ) { return $provider; }
		}
		$stored = self::option_array( 'tpap_automatic_page_translation' );
		foreach ( $settings as $key => $value ) {
			$stored[ $key ] = is_bool( $value ) ? ( $value ? 'yes' : 'no' ) : $value;
		}
		return self::persist( array( 'tpap_automatic_page_translation' => $stored ), 'automatic_settings' );
	}

	public static function configure_detection( array $input ) {
		$settings = self::option_array( 'tpap_ald_settings' );
		foreach ( $input as $key => $value ) {
			$settings[ $key ] = is_bool( $value ) ? ( $value ? 'yes' : 'no' ) : $value;
		}
		return self::persist( array( 'tpap_ald_settings' => $settings ), 'detection_settings' );
	}

	public static function update_seo( array $input ) {
		if ( ! class_exists( 'TPA_SEO_Compatibility' ) ) {
			return new WP_Error( 'autotp_seo_unavailable', __( 'The AutoTP SEO module is not loaded.', 'automatic-translate-addon-pro-for-translatepress' ) );
		}
		$writes = array();
		foreach ( array( 'seo_translation_enabled' => 'tpa_seo_translations_enabled', 'slug_translation_enabled' => 'tpa_slug_translation_enabled' ) as $key => $option ) {
			if ( array_key_exists( $key, $input ) ) { $writes[ $option ] = $input[ $key ] ? '1' : '0'; }
		}
		return self::persist( $writes, 'seo_settings' );
	}

	/** Return effective stored settings, including partial failures. */
	private static function persist( array $writes, $reader ) {
		$failed = array();
		foreach ( $writes as $option => $value ) {
			update_option( $option, $value );
			$stored = get_option( $option );
			// WordPress can return an unchanged scalar option as a string.
			$matches = is_scalar( $value ) && is_scalar( $stored ) ? (string) $stored === (string) $value : $stored === $value;
			if ( ! $matches ) { $failed[] = $option; }
		}
		return array( 'updated' => empty( $failed ), 'failed_options' => $failed, 'settings' => call_user_func( array( __CLASS__, $reader ) ) );
	}
}
