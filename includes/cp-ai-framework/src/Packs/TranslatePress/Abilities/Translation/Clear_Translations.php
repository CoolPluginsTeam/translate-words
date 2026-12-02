<?php
/**
 * Translation reset ability.
 *
 * @package CoolPluginsAiFramework
 * @since   1.1.0
 */

declare( strict_types=1 );

namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Translation;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Abstract_Ability;
use CoolPlugins\AiFramework\Packs\TranslatePress\Services\Tp_Guard;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes one page's translations in one language, like the Clear Translation action.
 *
 * @since 1.1.0
 */
final class Clear_Translations extends Abstract_Ability {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Ability slug.
	 */
	protected function get_slug() {
		return 'clear-translations';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Translated label.
	 */
	public function get_label() {
		return __( 'Clear Translations', 'automatic-translate-addon-pro-for-translatepress' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Translated description.
	 */
	public function get_description() {
		return __( 'AutoTP: delete the saved translations of one page in one language, including its URL slug translation, so it can be translated again from scratch. This cannot be undone and also affects any other page that shows the same text. Use it only when the user explicitly asks to remove or redo a translation, and confirm the page and language with them first.', 'automatic-translate-addon-pro-for-translatepress' );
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
				'strings_cleared' => array( 'type' => 'integer' ),
				'message'         => array( 'type' => 'string' ),
			),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * Destructive: saved translations are removed.
	 *
	 * @since 1.1.0
	 * @return array<string, mixed> Ability meta.
	 */
	public function get_meta() {
		return array(
			'annotations'  => array(
				'readonly'    => false,
				'destructive' => true,
				'idempotent'  => true,
			),
			'show_in_rest' => true,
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

		if ( ! class_exists( 'TPAP_Clear_Translation' ) || ! method_exists( 'TPAP_Clear_Translation', 'tpap_clear_post_language' ) ) {
			return new WP_Error( 'autotp_clear_unavailable', __( 'The add-on\'s Clear Translation feature is not loaded. Tell the user to update the plugin. Do not retry.', 'automatic-translate-addon-pro-for-translatepress' ) );
		}

		$post_id  = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
		$language = isset( $input['target_language'] ) ? sanitize_text_field( (string) $input['target_language'] ) : '';
		$invalid  = Tp_Guard::language_error( $language );

		if ( null !== $invalid ) {
			return $invalid;
		}

		$result = \TPAP_Clear_Translation::instance()->tpap_clear_post_language( $post_id, $language );

		if ( is_wp_error( $result ) ) {
			if ( 'tpap_clear_no_translations' !== $result->get_error_code() ) {
				return $result;
			}

			$result = 0;
		}

		return array(
			'post_id'         => $post_id,
			'target_language' => $language,
			'strings_cleared' => (int) $result,
			'message'         => 0 === (int) $result
				? __( 'Nothing was cleared: the page has no saved translations in that language.', 'automatic-translate-addon-pro-for-translatepress' )
				: __( 'Translations cleared. Cached pages may show the old text until the site cache is purged.', 'automatic-translate-addon-pro-for-translatepress' ),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * Administrator-only, like the Clear Translation action.
	 *
	 * @since 1.1.0
	 * @param array<string, mixed> $input Validated input.
	 * @return bool True when permitted.
	 */
	public static function check_permission( array $input = array() ) {
		return self::user_can( 'manage_options', $input );
	}
}
