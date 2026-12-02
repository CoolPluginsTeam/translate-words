<?php
/**
 * Server-side AI page translation ability.
 *
 * @package CoolPluginsAiFramework
 * @since   1.1.0
 */

declare( strict_types=1 );

namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Translation;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Abstract_Ability;
use CoolPlugins\AiFramework\Packs\TranslatePress\Services\String_Service;
use CoolPlugins\AiFramework\Packs\TranslatePress\Services\Tp_Guard;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Translates a page's pending strings with the AI provider set up in the add-on.
 *
 * @since 1.1.0
 */
final class Auto_Translate_Page extends Abstract_Ability {

	/**
	 * Providers tried, in order, when none is named.
	 *
	 * Same order as the add-on's Automatic Page Translation.
	 *
	 * @since 1.1.0
	 * @var string[]
	 */
	const PROVIDER_PRIORITY = array( 'google', 'openai', 'anthropic' );

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Ability slug.
	 */
	protected function get_slug() {
		return 'auto-translate-page';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Translated label.
	 */
	public function get_label() {
		return __( 'Auto Translate Page', 'automatic-translate-addon-pro-for-translatepress' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Translated description.
	 */
	public function get_description() {
		return __( 'AutoTP: translate a page\'s pending strings on the server with the AI provider configured in the add-on (OpenAI, Google Gemini or Anthropic, using the site owner\'s API key and the add-on\'s prompt), then save them. Use it instead of save-translations when the user wants the add-on\'s own AI to do the work. Each call handles up to max_strings strings (default 100, at most 200) and uses the site owner\'s AI credits; call again while "remaining" is above 0. URL slugs are not translated here: use auto-translate-slugs with the same post and language, or send pending_slugs through save-translations. Stop and tell the user if rate_limited is true.', 'automatic-translate-addon-pro-for-translatepress' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return array<string, mixed> JSON Schema fragment.
	 */
	public function get_input_schema() {
		return array(
			'type'       => 'object',
			'properties' => array(
				'post_id'         => $this->post_id_property(),
				'target_language' => $this->language_property(),
				'provider'        => array(
					'type'        => 'string',
					'enum'        => self::PROVIDER_PRIORITY,
					'description' => __( 'AI provider to use; it must have an API key (see ai_providers in get-site-info). Omit to use the first one that has a key.', 'automatic-translate-addon-pro-for-translatepress' ),
				),
				'max_strings'     => array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => String_Service::MAX_READ,
					'default' => 100,
				),
			),
			'required'   => array( 'post_id', 'target_language' ),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return array<string, mixed> JSON Schema fragment.
	 */
	public function get_output_schema() {
		return array(
			'type'       => 'object',
			'properties' => array(
				'post_id'         => array( 'type' => 'integer' ),
				'target_language' => array( 'type' => 'string' ),
				'provider'        => array( 'type' => 'string' ),
				'requested'       => array( 'type' => 'integer' ),
				'translated'      => array( 'type' => 'integer' ),
				'remaining'       => array( 'type' => 'integer' ),
				'rate_limited'    => array( 'type' => 'boolean' ),
				'errors'          => array( 'type' => 'array' ),
				'pending_slugs'   => array( 'type' => 'array' ),
				'review_url'      => array( 'type' => 'string' ),
				'complete'        => array( 'type' => 'boolean' ),
			),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * Not idempotent: each call spends AI credits and moves on to the next
	 * pending strings. Only empty translations are filled; nothing is deleted.
	 *
	 * @since 1.1.0
	 * @return array<string, mixed> Ability meta.
	 */
	public function get_meta() {
		return $this->write_meta( false );
	}

	/**
	 * Picks the provider to use.
	 *
	 * @since 1.1.0
	 * @param string $requested Provider named in the input, or empty.
	 * @return string|WP_Error Provider ID, or an error.
	 */
	private static function resolve_provider( $requested ) {
		$keys = function_exists( 'tpap_get_providers_key' ) ? (array) tpap_get_providers_key( self::PROVIDER_PRIORITY ) : array();

		if ( '' !== $requested ) {
			if ( ! empty( $keys[ $requested ] ) ) {
				return $requested;
			}

			return new WP_Error(
				'autotp_provider_not_configured',
				__( 'That AI provider has no API key in the add-on. Pick one whose has_api_key is true in get-site-info, or ask the user to add a key under Settings > AI Translation [TranslatePress]. You can also translate the strings yourself and use save-translations.', 'automatic-translate-addon-pro-for-translatepress' )
			);
		}

		foreach ( self::PROVIDER_PRIORITY as $provider ) {
			if ( ! empty( $keys[ $provider ] ) ) {
				return $provider;
			}
		}

		return new WP_Error(
			'autotp_no_provider',
			__( 'No AI provider has an API key in the add-on, so it cannot translate on the server. Translate the strings yourself with get-page-strings and save-translations, or ask the user to add an OpenAI, Google Gemini or Anthropic key under Settings > AI Translation [TranslatePress].', 'automatic-translate-addon-pro-for-translatepress' )
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @param array<string, mixed> $input Validated input.
	 * @return array<string, mixed>|WP_Error Result, or an error.
	 */
	public static function execute( array $input = array() ) {
		$blocker = Tp_Guard::unavailable_error();

		if ( null === $blocker ) {
			$blocker = Tp_Guard::license_error();
		}

		if ( null !== $blocker ) {
			return $blocker;
		}

		$language = isset( $input['target_language'] ) ? sanitize_text_field( (string) $input['target_language'] ) : '';
		$invalid  = Tp_Guard::language_error( $language );

		if ( null !== $invalid ) {
			return $invalid;
		}

		$provider = self::resolve_provider( isset( $input['provider'] ) ? sanitize_key( (string) $input['provider'] ) : '' );

		if ( is_wp_error( $provider ) ) {
			return $provider;
		}

		$max = isset( $input['max_strings'] ) ? min( String_Service::MAX_READ, max( 1, (int) $input['max_strings'] ) ) : 100;

		return String_Service::auto_translate( isset( $input['post_id'] ) ? (int) $input['post_id'] : 0, $language, $provider, $max );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Administrator-only: it spends the site owner's AI credits.
	 *
	 * @since 1.1.0
	 * @param array<string, mixed> $input Validated input.
	 * @return bool True when permitted.
	 */
	public static function check_permission( array $input = array() ) {
		return self::user_can( 'manage_options', $input );
	}
}
