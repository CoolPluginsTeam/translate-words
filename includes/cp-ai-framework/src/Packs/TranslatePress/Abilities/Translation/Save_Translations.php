<?php
/**
 * Translation write ability.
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
 * Saves translations the agent wrote for TranslatePress strings and slugs.
 *
 * @since 1.1.0
 */
final class Save_Translations extends Abstract_Ability {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Ability slug.
	 */
	protected function get_slug() {
		return 'save-translations';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Translated label.
	 */
	public function get_label() {
		return __( 'Save Translations', 'automatic-translate-addon-pro-for-translatepress' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Translated description.
	 */
	public function get_description() {
		return __( 'AutoTP: save translations you wrote. Send up to 100 strings, each with the "id" and "type" from get-page-strings and the "translated" text; keep its HTML tags and placeholders. Saving again overwrites, so a retry is safe. Translations are saved as reviewed and appear on the site at once. Optionally send "slugs" (from pending_slugs) with a translated URL slug for each. Read saved, not_found and rejected in the result: a string is done only when it is in saved.', 'automatic-translate-addon-pro-for-translatepress' );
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
				'target_language' => $this->language_property(),
				'translations'    => array(
					'type'        => 'array',
					'maxItems'    => String_Service::MAX_WRITE,
					'description' => __( 'Strings to save.', 'automatic-translate-addon-pro-for-translatepress' ),
					'items'       => array(
						'type'       => 'object',
						'properties' => array(
							'id'         => array( 'type' => 'integer' ),
							'type'       => array(
								'type' => 'string',
								'enum' => array( String_Service::TYPE_REGULAR, String_Service::TYPE_GETTEXT ),
							),
							'translated' => array( 'type' => 'string' ),
						),
						'required'   => array( 'id', 'type', 'translated' ),
					),
				),
				'slugs'           => array(
					'type'        => 'array',
					'maxItems'    => String_Service::MAX_SLUGS,
					'description' => __( 'URL slugs to translate: "original" from pending_slugs and the "translated" slug, lowercase words joined by hyphens.', 'automatic-translate-addon-pro-for-translatepress' ),
					'items'       => array(
						'type'       => 'object',
						'properties' => array(
							'original'   => array( 'type' => 'string' ),
							'translated' => array( 'type' => 'string' ),
						),
						'required'   => array( 'original', 'translated' ),
					),
				),
			),
			'required'   => array( 'target_language' ),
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
				'target_language' => array( 'type' => 'string' ),
				'saved_count'     => array( 'type' => 'integer' ),
				'saved'           => array( 'type' => 'array' ),
				'not_found'       => array( 'type' => 'array' ),
				'rejected'        => array( 'type' => 'array' ),
				'slugs'           => array( 'type' => 'object' ),
			),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * Writes translations only; nothing is deleted and saving the same text
	 * twice leaves the same result.
	 *
	 * @since 1.1.0
	 * @return array<string, mixed> Ability meta.
	 */
	public function get_meta() {
		return $this->write_meta( true );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @param array<string, mixed> $input Validated input.
	 * @return array<string, mixed>|WP_Error Write report, or an error.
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

		$translations = array_values( self::normalize_list( isset( $input['translations'] ) ? $input['translations'] : array() ) );
		$slugs        = array_values( self::normalize_list( isset( $input['slugs'] ) ? $input['slugs'] : array() ) );

		if ( empty( $translations ) && empty( $slugs ) ) {
			return new WP_Error(
				'autotp_nothing_to_save',
				__( 'Send at least one entry in translations or slugs.', 'automatic-translate-addon-pro-for-translatepress' )
			);
		}

		if ( count( $translations ) > String_Service::MAX_WRITE ) {
			return new WP_Error(
				'autotp_too_many_strings',
				sprintf(
					/* translators: %d: maximum number of strings */
					__( 'Send at most %d translations per call; split the rest into further calls.', 'automatic-translate-addon-pro-for-translatepress' ),
					String_Service::MAX_WRITE
				)
			);
		}

		return String_Service::save( $language, $translations, $slugs );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @param array<string, mixed> $input Validated input.
	 * @return bool True when permitted.
	 */
	public static function check_permission( array $input = array() ) {
		return self::user_can_translate( $input );
	}
}
