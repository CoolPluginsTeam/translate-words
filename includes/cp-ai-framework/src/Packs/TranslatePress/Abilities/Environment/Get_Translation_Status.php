<?php
/**
 * Translation progress ability.
 *
 * @package CoolPluginsAiFramework
 * @since   1.1.0
 */

declare( strict_types=1 );

namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Environment;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Abstract_Ability;
use CoolPlugins\AiFramework\Packs\TranslatePress\Services\String_Service;
use CoolPlugins\AiFramework\Packs\TranslatePress\Services\Tp_Guard;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reports how much of each page is translated in each language.
 *
 * @since 1.1.0
 */
final class Get_Translation_Status extends Abstract_Ability {

	/**
	 * Most page and language pairs checked in one call.
	 *
	 * Each pair renders one page, so this bounds the request time.
	 *
	 * @since 1.1.0
	 * @var int
	 */
	const MAX_PAIRS = 10;

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Ability slug.
	 */
	protected function get_slug() {
		return 'get-translation-status';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Translated label.
	 */
	public function get_label() {
		return __( 'Get Translation Status', 'automatic-translate-addon-pro-for-translatepress' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Translated description.
	 */
	public function get_description() {
		return __( 'AutoTP: check how much of each page is translated. For each post and language returns total, translated and pending string counts, pending_slugs and the review_url, plus complete: true when nothing is pending. Omit languages to check every target language. Up to 10 post and language pairs per call, since each one renders the page. Call this to verify a job before reporting it done.', 'automatic-translate-addon-pro-for-translatepress' );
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
				'post_ids'  => array(
					'type'     => 'array',
					'minItems' => 1,
					'maxItems' => self::MAX_PAIRS,
					'items'    => array( 'type' => 'integer' ),
				),
				'languages' => array(
					'type'        => 'array',
					'items'       => array( 'type' => 'string' ),
					'description' => __( 'Target language codes; omit for all target languages.', 'automatic-translate-addon-pro-for-translatepress' ),
				),
			),
			'required'   => array( 'post_ids' ),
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
				'items'    => array( 'type' => 'array' ),
				'complete' => array( 'type' => 'boolean' ),
				'skipped'  => array( 'type' => 'array' ),
			),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @param array<string, mixed> $input Validated input.
	 * @return array<string, mixed>|WP_Error Status report, or an error.
	 */
	public static function execute( array $input = array() ) {
		$blocker = Tp_Guard::unavailable_error();

		if ( null !== $blocker ) {
			return $blocker;
		}

		$post_ids  = array_values( array_unique( array_filter( array_map( 'absint', self::normalize_list( isset( $input['post_ids'] ) ? $input['post_ids'] : array() ) ) ) ) );
		$languages = array_values( array_unique( array_map( 'sanitize_text_field', array_map( 'strval', self::normalize_list( isset( $input['languages'] ) ? $input['languages'] : array() ) ) ) ) );
		$languages = empty( $languages ) ? Tp_Guard::target_languages() : $languages;

		if ( empty( $post_ids ) ) {
			return new WP_Error( 'autotp_no_posts', __( 'Pass at least one post ID in post_ids.', 'automatic-translate-addon-pro-for-translatepress' ) );
		}

		foreach ( $languages as $language ) {
			$invalid = Tp_Guard::language_error( $language );

			if ( null !== $invalid ) {
				return $invalid;
			}
		}

		$items    = array();
		$skipped  = array();
		$complete = true;

		foreach ( $post_ids as $post_id ) {
			foreach ( $languages as $language ) {
				if ( count( $items ) >= self::MAX_PAIRS ) {
					$skipped[] = array(
						'post_id'  => $post_id,
						'language' => $language,
					);
					$complete  = false;
					continue;
				}

				$page = String_Service::collect( $post_id, $language );

				if ( is_wp_error( $page ) ) {
					$items[]  = array(
						'post_id'  => $post_id,
						'language' => $language,
						'error'    => $page->get_error_message(),
						'complete' => false,
					);
					$complete = false;
					continue;
				}

				$done     = 0 === $page['pending'] && empty( $page['pending_slugs'] );
				$complete = $complete && $done;
				$items[]  = array(
					'post_id'       => $post_id,
					'title'         => $page['title'],
					'language'      => $language,
					'total'         => $page['total'],
					'translated'    => $page['translated'],
					'pending'       => $page['pending'],
					'pending_slugs' => $page['pending_slugs'],
					'review_url'    => $page['review_url'],
					'complete'      => $done,
				);
			}
		}

		return array(
			'items'    => $items,
			'complete' => $complete,
			'skipped'  => $skipped,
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
