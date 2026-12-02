<?php
/** Bounded AI requests for AutoTP MCP. @package CoolPluginsAiFramework */
declare( strict_types=1 );
namespace CoolPlugins\AiFramework\Packs\TranslatePress\Services;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Uses the same provider, model and prompt pipeline as bulk translation. */
final class Ai_Service {

	public static function resolve_provider( $requested = '' ) {
		$settings = Settings_Service::get_settings();
		$ids = '' === $requested ? array( 'google', 'openai', 'anthropic' ) : array( $requested );
		foreach ( $ids as $id ) {
			if ( in_array( $id, Settings_Service::PROVIDERS, true ) && $settings['providers'][ $id ]['enabled'] && $settings['providers'][ $id ]['has_api_key'] ) {
				return $id;
			}
		}
		return new WP_Error( 'autotp_provider_not_configured', __( 'Choose an enabled server-side AI provider with a saved API key. Use get-translation-settings to check providers.', 'automatic-translate-addon-pro-for-translatepress' ) );
	}

	/** Never return provider credentials embedded in an upstream error. */
	private static function clean_errors( array $errors ) {
		$keys = function_exists( 'tpap_get_providers_key' ) ? (array) tpap_get_providers_key( Settings_Service::PROVIDERS ) : array();
		$secrets = array_values( array_filter( $keys, 'is_string' ) );
		return array_values( array_map( static function ( $error ) use ( $secrets ) {
			$text = wp_strip_all_tags( (string) $error );
			foreach ( $secrets as $secret ) {
				if ( '' !== $secret ) { $text = str_replace( $secret, '[redacted]', $text ); }
			}
			return substr( $text, 0, 400 );
		}, $errors ) );
	}

	/** A paid translation request without saving its result to the site. */
	public static function test_provider( array $input ) {
		$provider = self::resolve_provider( $input['provider'] );
		if ( is_wp_error( $provider ) ) { return $provider; }
		$sample = trim( sanitize_textarea_field( $input['sample'] ) );
		if ( '' === $sample ) {
			return new WP_Error( 'autotp_empty_sample', __( 'Provide non-empty sample text.', 'automatic-translate-addon-pro-for-translatepress' ) );
		}
		$lock = 'tpap_test_translation_lock_' . md5( $provider );
		if ( get_transient( $lock ) ) {
			return new WP_Error( 'autotp_test_throttled', __( 'Wait 30 seconds before testing this provider again.', 'automatic-translate-addon-pro-for-translatepress' ) );
		}
		set_transient( $lock, 1, 30 );
		$errors = array();
		$limited = false;
		$started = microtime( true );
		$bulk = \TPAP_Bulk_Translation::instance();
		try {
			$result = $bulk->tpap_perform_ai_translation( array( array( 'id' => 1, 'original' => $sample ) ), Tp_Guard::default_language(), $input['target_language'], $errors, $provider, $limited );
		} catch ( \Throwable $error ) {
			$result = array();
			$errors[] = $error->getMessage();
		}
		$translation = isset( $result[1] ) && is_string( $result[1] ) ? trim( $result[1] ) : '';
		$settings = Settings_Service::get_settings();
		return array(
			'success' => '' !== $translation && empty( $errors ) && ! $limited,
			'provider' => $provider, 'model' => $settings['providers'][ $provider ]['model'],
			'source' => $sample, 'target_language' => $input['target_language'], 'translation' => $translation,
			'ms' => (int) round( ( microtime( true ) - $started ) * 1000 ),
			'rate_limited' => (bool) $limited, 'errors' => self::clean_errors( $errors ),
			'saved_to_site' => false,
		);
	}

	/** Translate only pending slugs of one published post, at most 20 per call. */
	public static function auto_translate_slugs( array $input ) {
		if ( ! class_exists( 'TPA_SEO_Pro' ) || ! function_exists( 'tpa_is_seo_auto_translate_slugs_enabled' ) || ! tpa_is_seo_auto_translate_slugs_enabled() ) {
			return new WP_Error( 'autotp_slugs_disabled', __( 'Enable slug translation with update-seo-settings, then retry on a new request.', 'automatic-translate-addon-pro-for-translatepress' ) );
		}
		$post = get_post( $input['post_id'] );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return new WP_Error( 'autotp_post_not_public', __( 'Choose a published post using list-posts.', 'automatic-translate-addon-pro-for-translatepress' ) );
		}
		$language = $input['target_language'];
		$pending = array_values( (array) \TPA_SEO_Pro::get_pending_post_slugs( $post->ID, $language ) );
		$originals = array_slice( $pending, 0, isset( $input['max_slugs'] ) ? $input['max_slugs'] : String_Service::MAX_SLUGS );
		$provider = '';
		$errors = array();
		$limited = false;
		$report = array( 'saved' => array(), 'rejected' => array(), 'notice' => '' );
		if ( $originals ) {
			$provider = self::resolve_provider( isset( $input['provider'] ) ? $input['provider'] : '' );
			if ( is_wp_error( $provider ) ) { return $provider; }
			$strings = array();
			foreach ( $originals as $index => $original ) { $strings[] = array( 'id' => $index + 1, 'original' => (string) $original ); }
			try {
				$result = \TPAP_Bulk_Translation::instance()->tpap_perform_ai_translation( $strings, Tp_Guard::default_language(), $language, $errors, $provider, $limited );
			} catch ( \Throwable $error ) {
				$result = array();
				$errors[] = $error->getMessage();
			}
			$slugs = array();
			foreach ( $originals as $index => $original ) {
				if ( isset( $result[ $index + 1 ] ) && is_string( $result[ $index + 1 ] ) && '' !== trim( $result[ $index + 1 ] ) ) {
					$slugs[] = array( 'original' => $original, 'translated' => $result[ $index + 1 ] );
				}
			}
			if ( $slugs ) {
				$saved = String_Service::save( $language, array(), $slugs );
				$report = $saved['slugs'];
			}
		}
		$remaining = array_values( (array) \TPA_SEO_Pro::get_pending_post_slugs( $post->ID, $language ) );
		return array(
			'post_id' => (int) $post->ID, 'target_language' => $language, 'provider' => $provider,
			'requested' => count( $originals ), 'saved_count' => count( $report['saved'] ), 'slugs' => $report,
			'pending_slugs' => $remaining, 'remaining' => count( $remaining ),
			'rate_limited' => (bool) $limited, 'errors' => self::clean_errors( $errors ),
			'complete' => empty( $remaining ) && empty( $errors ) && empty( $report['rejected'] ) && ! $limited,
		);
	}
}
