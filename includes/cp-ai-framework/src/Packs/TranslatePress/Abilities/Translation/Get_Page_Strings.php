<?php
/**
 * Page strings read ability.
 *
 * @package CoolPluginsAiFramework
 * @since   1.1.0
 */

declare( strict_types=1 );

namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Translation;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Abstract_Ability;
use CoolPlugins\AiFramework\Packs\TranslatePress\Services\String_Service;
use CoolPlugins\AiFramework\Packs\TranslatePress\Services\Tp_Guard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the translatable strings TranslatePress finds on one page.
 *
 * @since 1.1.0
 */
final class Get_Page_Strings extends Abstract_Ability {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Ability slug.
	 */
	protected function get_slug() {
		return 'get-page-strings';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Translated label.
	 */
	public function get_label() {
		return __( 'Get Page Strings', 'automatic-translate-addon-pro-for-translatepress' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Translated description.
	 */
	public function get_description() {
		return __( 'AutoTP: load a published page in the target language and return every string on it: page content, SEO meta when SEO translation is on, and theme or plugin text ("gettext"). Each string has id, type, original, translated and status. By default only strings still to translate are returned (status "pending"); pass "all" to see translated ones too. Page through with offset and limit (up to 200). Also returns pending_slugs, the URL slugs still to translate. Pass id and type unchanged to save-translations. The page is rendered on each call, which takes a few seconds.', 'automatic-translate-addon-pro-for-translatepress' );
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
				'status'          => array(
					'type'        => 'string',
					'enum'        => array( 'pending', 'all' ),
					'default'     => 'pending',
					'description' => __( '"pending" for strings still to translate, "all" for every string on the page.', 'automatic-translate-addon-pro-for-translatepress' ),
				),
				'offset'          => array(
					'type'    => 'integer',
					'minimum' => 0,
					'default' => 0,
				),
				'limit'           => array(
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
				'title'           => array( 'type' => 'string' ),
				'target_language' => array( 'type' => 'string' ),
				'source_language' => array( 'type' => 'string' ),
				'review_url'      => array( 'type' => 'string' ),
				'total'           => array( 'type' => 'integer' ),
				'pending'         => array( 'type' => 'integer' ),
				'translated'      => array( 'type' => 'integer' ),
				'strings'         => array( 'type' => 'array' ),
				'pending_slugs'   => array( 'type' => 'array' ),
				'offset'          => array( 'type' => 'integer' ),
				'has_more'        => array( 'type' => 'boolean' ),
			),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * Rendering a page can register strings TranslatePress had not stored yet,
	 * exactly as a visitor's request would; nothing is translated or removed.
	 *
	 * @since 1.1.0
	 * @param array<string, mixed> $input Validated input.
	 * @return array<string, mixed>|\WP_Error Page strings, or an error.
	 */
	public static function execute( array $input = array() ) {
		$blocker = Tp_Guard::unavailable_error();

		if ( null !== $blocker ) {
			return $blocker;
		}

		$language = isset( $input['target_language'] ) ? sanitize_text_field( (string) $input['target_language'] ) : '';
		$invalid  = Tp_Guard::language_error( $language );

		if ( null !== $invalid ) {
			return $invalid;
		}

		$page = String_Service::collect( isset( $input['post_id'] ) ? (int) $input['post_id'] : 0, $language );

		if ( is_wp_error( $page ) ) {
			return $page;
		}

		$all     = isset( $input['status'] ) && 'all' === $input['status'];
		$offset  = isset( $input['offset'] ) ? max( 0, (int) $input['offset'] ) : 0;
		$limit   = isset( $input['limit'] ) ? min( String_Service::MAX_READ, max( 1, (int) $input['limit'] ) ) : 100;
		$strings = $all ? $page['strings'] : array_values(
			array_filter(
				$page['strings'],
				static function ( $string ) {
					return ! $string['is_translated'];
				}
			)
		);

		return array(
			'post_id'         => $page['post_id'],
			'title'           => $page['title'],
			'target_language' => $language,
			'source_language' => Tp_Guard::default_language(),
			'review_url'      => $page['review_url'],
			'total'           => $page['total'],
			'pending'         => $page['pending'],
			'translated'      => $page['translated'],
			'strings'         => array_slice( $strings, $offset, $limit ),
			'pending_slugs'   => $page['pending_slugs'],
			'offset'          => $offset,
			'has_more'        => count( $strings ) > $offset + $limit,
		);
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
