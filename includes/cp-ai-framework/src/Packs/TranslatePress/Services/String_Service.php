<?php
/**
 * Reads and writes TranslatePress strings for the TranslatePress pack.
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
 * Page strings: discovery, reading and saving.
 *
 * Discovery and saving go through the add-on's TPAP_Bulk_Translation, so a
 * page is read and written exactly as the Bulk Translate screen does it. This
 * class adds reading of every row (not only pending ones) and the validation an
 * agent needs: which IDs were saved, which were not found and which rejected.
 *
 * @since 1.1.0
 */
final class String_Service {

	/**
	 * Most strings returned by one read.
	 *
	 * @since 1.1.0
	 * @var int
	 */
	const MAX_READ = 200;

	/**
	 * Most strings accepted by one write.
	 *
	 * @since 1.1.0
	 * @var int
	 */
	const MAX_WRITE = 100;

	/**
	 * Most slugs accepted by one write.
	 *
	 * @since 1.1.0
	 * @var int
	 */
	const MAX_SLUGS = 20;

	/**
	 * String type for dictionary (page content) rows.
	 *
	 * @since 1.1.0
	 * @var string
	 */
	const TYPE_REGULAR = 'regular';

	/**
	 * String type for gettext (theme and plugin text) rows.
	 *
	 * @since 1.1.0
	 * @var string
	 */
	const TYPE_GETTEXT = 'gettext';

	/**
	 * TranslatePress status codes and their names.
	 *
	 * @since 1.1.0
	 * @var array<int, string>
	 */
	const STATUS_NAMES = array(
		0 => 'not_translated',
		1 => 'machine_translated',
		2 => 'human_reviewed',
		3 => 'similar_translated',
		4 => 'translated_in_language_file',
	);

	/**
	 * The add-on's bulk translation service.
	 *
	 * @since 1.1.0
	 * @return \TPAP_Bulk_Translation Instance.
	 */
	private static function bulk() {
		return \TPAP_Bulk_Translation::instance();
	}

	/**
	 * Validated dictionary and gettext table names for a target language.
	 *
	 * @since 1.1.0
	 * @param string $language Target language code.
	 * @return array{regular: string, gettext: string} Table names; empty when the table does not exist.
	 */
	public static function tables( $language ) {
		$bulk   = self::bulk();
		$tables = $bulk->tpap_get_tables( Tp_Guard::default_language(), (string) $language );

		return array(
			self::TYPE_REGULAR => $bulk->tpap_is_allowed_trp_table( $tables['dict'] ) ? $tables['dict'] : '',
			self::TYPE_GETTEXT => $bulk->tpap_is_allowed_trp_table( $tables['gettext'] ) ? $tables['gettext'] : '',
		);
	}

	/**
	 * Renders a post in the target language and returns every string on it.
	 *
	 * @since 1.1.0
	 * @param int    $post_id  Post ID.
	 * @param string $language Target language code.
	 * @return array<string, mixed>|WP_Error Page strings and counts, or an error.
	 */
	public static function collect( $post_id, $language ) {
		$post = get_post( (int) $post_id );

		if ( ! $post || 'publish' !== $post->post_status ) {
			return new WP_Error(
				'autotp_post_not_public',
				__( 'No published post has that ID. TranslatePress translates what visitors see, so only published content can be read. Use list-posts to find the ID.', 'automatic-translate-addon-pro-for-translatepress' )
			);
		}

		if ( function_exists( 'tpap_raise_ai_execution_time_limit' ) ) {
			tpap_raise_ai_execution_time_limit();
		}

		$crawl = self::bulk()->tpap_crawl_page_string_ids( (int) $post->ID, (string) $language );

		if ( is_wp_error( $crawl ) ) {
			return new WP_Error(
				'autotp_page_unreadable',
				sprintf(
					/* translators: %s: reason the page could not be loaded */
					__( 'The page could not be loaded to find its strings: %s Tell the user; if a firewall or security plugin blocks the site from requesting its own pages, it must allow it. Retrying is useful only for a timeout.', 'automatic-translate-addon-pro-for-translatepress' ),
					$crawl->get_error_message()
				)
			);
		}

		$tables  = self::tables( $language );
		$strings = array_merge(
			self::rows( $crawl['dict_ids'], $tables[ self::TYPE_REGULAR ], self::TYPE_REGULAR ),
			self::rows( $crawl['gettext_ids'], $tables[ self::TYPE_GETTEXT ], self::TYPE_GETTEXT )
		);

		$pending = 0;
		foreach ( $strings as $string ) {
			if ( ! $string['is_translated'] ) {
				++$pending;
			}
		}

		$slugs = class_exists( 'TPA_SEO_Pro', false ) ? \TPA_SEO_Pro::get_pending_post_slugs( (int) $post->ID, (string) $language ) : array();

		return array(
			'post_id'       => (int) $post->ID,
			'title'         => get_the_title( $post ),
			'url'           => $crawl['url'],
			'review_url'    => $crawl['review_url'],
			'strings'       => $strings,
			'total'         => count( $strings ),
			'pending'       => $pending,
			'translated'    => count( $strings ) - $pending,
			'pending_slugs' => array_values( array_map( 'strval', (array) $slugs ) ),
		);
	}

	/**
	 * Reads rows by ID from one TranslatePress table.
	 *
	 * @since 1.1.0
	 * @param int[]  $ids   Row IDs.
	 * @param string $table Validated table name.
	 * @param string $type  String type for the result.
	 * @return array<int, array<string, mixed>> Rows in the order of $ids.
	 */
	private static function rows( array $ids, $table, $type ) {
		global $wpdb;

		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );

		if ( empty( $ids ) || '' === $table || ! function_exists( 'tpap_validate_table_name' ) || ! tpap_validate_table_name( $table ) ) {
			return array();
		}

		$safe_table   = esc_sql( $table );
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$sql          = "SELECT id, original, translated, status FROM `{$safe_table}` WHERE id IN ($placeholders)";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- TranslatePress custom table, validated and escaped; IDs prepared.
		$found = $wpdb->get_results( $wpdb->prepare( $sql, ...$ids ), ARRAY_A );
		$by_id = array();

		foreach ( (array) $found as $row ) {
			$by_id[ (int) $row['id'] ] = $row;
		}

		$rows = array();
		foreach ( $ids as $id ) {
			if ( ! isset( $by_id[ $id ] ) ) {
				continue;
			}

			$row        = $by_id[ $id ];
			$status     = (int) $row['status'];
			$translated = (string) $row['translated'];

			$rows[] = array(
				'id'            => $id,
				'type'          => $type,
				'original'      => (string) $row['original'],
				'translated'    => $translated,
				'status'        => isset( self::STATUS_NAMES[ $status ] ) ? self::STATUS_NAMES[ $status ] : 'not_translated',
				'is_translated' => $status > 0 && '' !== trim( $translated ),
			);
		}

		return $rows;
	}

	/**
	 * Which of the given IDs exist in a table.
	 *
	 * @since 1.1.0
	 * @param int[]  $ids   Row IDs.
	 * @param string $table Validated table name.
	 * @return int[] Existing IDs.
	 */
	private static function existing_ids( array $ids, $table ) {
		global $wpdb;

		if ( empty( $ids ) || '' === $table || ! function_exists( 'tpap_validate_table_name' ) || ! tpap_validate_table_name( $table ) ) {
			return array();
		}

		$safe_table   = esc_sql( $table );
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$sql          = "SELECT id FROM `{$safe_table}` WHERE id IN ($placeholders)";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- TranslatePress custom table, validated and escaped; IDs prepared.
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( $sql, ...$ids ) ) );
	}

	/**
	 * Saves translations by row ID, and optional URL slug translations.
	 *
	 * Rows are written through the add-on's batch writer, so rows sharing an
	 * original are updated together and saved as reviewed (status 2), the same
	 * as the Bulk Translate screen.
	 *
	 * @since 1.1.0
	 * @param string                           $language     Target language code.
	 * @param array<int, array<string, mixed>> $translations Items with id, type and translated.
	 * @param array<int, array<string, mixed>> $slugs        Items with original and translated.
	 * @return array<string, mixed> Write report.
	 */
	public static function save( $language, array $translations, array $slugs = array() ) {
		$tables   = self::tables( $language );
		$rejected = array();
		$by_type  = array(
			self::TYPE_REGULAR => array(),
			self::TYPE_GETTEXT => array(),
		);

		foreach ( array_slice( $translations, 0, self::MAX_WRITE ) as $index => $item ) {
			$item = is_array( $item ) ? $item : array();
			$id   = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
			$type = isset( $item['type'] ) ? (string) $item['type'] : self::TYPE_REGULAR;
			$text = isset( $item['translated'] ) ? trim( wp_kses_post( (string) $item['translated'] ) ) : '';

			if ( ! $id || ! isset( $by_type[ $type ] ) ) {
				$rejected[] = array(
					'index'  => (int) $index,
					'id'     => $id,
					'reason' => __( 'Missing id or unknown type; type must be "regular" or "gettext".', 'automatic-translate-addon-pro-for-translatepress' ),
				);
				continue;
			}

			if ( '' === $text ) {
				$rejected[] = array(
					'index'  => (int) $index,
					'id'     => $id,
					'reason' => __( 'Empty translation after removing disallowed HTML.', 'automatic-translate-addon-pro-for-translatepress' ),
				);
				continue;
			}

			$by_type[ $type ][ $id ] = $text;
		}

		$saved     = array();
		$not_found = array();

		foreach ( $by_type as $type => $map ) {
			if ( empty( $map ) ) {
				continue;
			}

			$existing = '' === $tables[ $type ] ? array() : self::existing_ids( array_keys( $map ), $tables[ $type ] );
			$write    = array_intersect_key( $map, array_flip( $existing ) );

			foreach ( array_diff( array_keys( $map ), $existing ) as $missing ) {
				$not_found[] = array(
					'id'   => (int) $missing,
					'type' => $type,
				);
			}

			if ( ! empty( $write ) ) {
				self::bulk()->tpap_save_translations_batch( $write, $tables[ $type ] );

				foreach ( array_keys( $write ) as $id ) {
					$saved[] = array(
						'id'   => (int) $id,
						'type' => $type,
					);
				}
			}
		}

		$slug_report = self::save_slugs( $language, $slugs );

		if ( ! empty( $saved ) || ! empty( $slug_report['saved'] ) ) {
			self::invalidate_caches();
		}

		return array(
			'target_language' => (string) $language,
			'saved_count'     => count( $saved ),
			'saved'           => $saved,
			'not_found'       => $not_found,
			'rejected'        => $rejected,
			'slugs'           => $slug_report,
		);
	}

	/**
	 * Saves URL slug translations through the add-on's SEO module.
	 *
	 * @since 1.1.0
	 * @param string                           $language Target language code.
	 * @param array<int, array<string, mixed>> $slugs    Items with original and translated.
	 * @return array{saved: string[], rejected: array<int, array<string, string>>, notice: string} Report.
	 */
	private static function save_slugs( $language, array $slugs ) {
		$report = array(
			'saved'    => array(),
			'rejected' => array(),
			'notice'   => '',
		);

		if ( empty( $slugs ) ) {
			return $report;
		}

		$enabled = class_exists( 'TPA_SEO_Pro', false )
			&& function_exists( 'tpa_is_seo_auto_translate_slugs_enabled' )
			&& tpa_is_seo_auto_translate_slugs_enabled()
			&& method_exists( 'TPA_SEO_Pro', 'save_slug_translations' );

		if ( ! $enabled ) {
			$report['notice'] = __( 'URL slug translation is turned off in the add-on settings, so no slug was saved. Tell the user if translated URLs were wanted.', 'automatic-translate-addon-pro-for-translatepress' );

			return $report;
		}

		$map = array();
		foreach ( array_slice( $slugs, 0, self::MAX_SLUGS ) as $item ) {
			$item       = is_array( $item ) ? $item : array();
			$original   = isset( $item['original'] ) ? sanitize_text_field( (string) $item['original'] ) : '';
			$translated = isset( $item['translated'] ) ? sanitize_text_field( (string) $item['translated'] ) : '';

			if ( '' === $original || '' === sanitize_title( $translated ) ) {
				$report['rejected'][] = array(
					'original' => $original,
					'reason'   => __( 'Missing original or translated slug.', 'automatic-translate-addon-pro-for-translatepress' ),
				);
				continue;
			}

			$map[ $original ] = $translated;
		}

		if ( ! empty( $map ) && \TPA_SEO_Pro::instance()->save_slug_translations( $map, (string) $language, 'post' ) ) {
			$report['saved'] = array_keys( $map );
		}

		$report['notice'] = __( 'A slug that already has a translation is kept as it is; only missing slug translations are added.', 'automatic-translate-addon-pro-for-translatepress' );

		return $report;
	}

	/**
	 * Lets visitors see new translations at once.
	 *
	 * The add-on's batch writer updates the tables directly, so TranslatePress's
	 * dynamic cache and object cache group are cleared here.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public static function invalidate_caches() {
		if ( class_exists( 'TRP_Dynamic_Cache' ) && method_exists( 'TRP_Dynamic_Cache', 'invalidate' ) ) {
			\TRP_Dynamic_Cache::invalidate();
		}

		if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) && function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( 'trp' );
		}
	}

	/**
	 * Translates a page's pending strings with the add-on's AI provider and saves them.
	 *
	 * @since 1.1.0
	 * @param int    $post_id     Post ID.
	 * @param string $language    Target language code.
	 * @param string $provider_id AI provider ID.
	 * @param int    $max         Most strings to translate in this call.
	 * @return array<string, mixed>|WP_Error Result, or an error.
	 */
	public static function auto_translate( $post_id, $language, $provider_id, $max ) {
		$started = time();
		$page    = self::collect( $post_id, $language );

		if ( is_wp_error( $page ) ) {
			return $page;
		}

		$pending = array(
			self::TYPE_REGULAR => array(),
			self::TYPE_GETTEXT => array(),
		);
		$count   = 0;

		foreach ( $page['strings'] as $string ) {
			if ( $string['is_translated'] || $count >= $max ) {
				continue;
			}

			$pending[ $string['type'] ][] = array(
				'id'       => $string['id'],
				'original' => $string['original'],
			);
			++$count;
		}

		$tables     = self::tables( $language );
		$errors     = array();
		$rate_limit = false;
		$saved      = 0;
		$characters = 0;

		foreach ( $pending as $type => $strings ) {
			if ( empty( $strings ) || '' === $tables[ $type ] || $rate_limit ) {
				continue;
			}

			$requested    = wp_list_pluck( $strings, 'id' );
			$translations = self::bulk()->tpap_perform_ai_translation( $strings, Tp_Guard::default_language(), (string) $language, $errors, (string) $provider_id, $rate_limit );
			$translations = array_intersect_key( (array) $translations, array_flip( $requested ) );

			if ( ! empty( $translations ) ) {
				self::bulk()->tpap_save_translations_batch( $translations, $tables[ $type ] );
				$saved += count( $translations );

				foreach ( $strings as $string ) {
					if ( isset( $translations[ $string['id'] ] ) ) {
						$characters += mb_strlen( (string) $string['original'] );
					}
				}
			}
		}

		if ( $saved > 0 ) {
			self::invalidate_caches();
			self::log_to_dashboard( $page, (string) $language, (string) $provider_id, $saved, $characters, max( 1, time() - $started ) );
		}

		$remaining = max( 0, (int) $page['pending'] - $saved );

		return array(
			'post_id'         => $page['post_id'],
			'target_language' => (string) $language,
			'provider'        => (string) $provider_id,
			'requested'       => $count,
			'translated'      => $saved,
			'remaining'       => $remaining,
			'rate_limited'    => (bool) $rate_limit,
			'errors'          => array_values( array_map( 'strval', $errors ) ),
			'pending_slugs'   => $page['pending_slugs'],
			'review_url'      => $page['review_url'],
			'complete'        => 0 === $remaining && empty( $errors ),
		);
	}

	/**
	 * Records an AI run on the add-on's dashboard, like Bulk Translate does.
	 *
	 * @since 1.1.0
	 * @param array<string, mixed> $page       Collected page.
	 * @param string               $language   Target language code.
	 * @param string               $provider   Provider ID.
	 * @param int                  $saved      Strings saved.
	 * @param int                  $characters Characters translated.
	 * @param int                  $seconds    Time taken.
	 * @return void
	 */
	private static function log_to_dashboard( array $page, $language, $provider, $saved, $characters, $seconds ) {
		if ( ! class_exists( 'Tpap_Dashboard' ) || ! method_exists( 'Tpap_Dashboard', 'store_options' ) ) {
			return;
		}

		\Tpap_Dashboard::store_options(
			'tpa',
			'post_id',
			'update',
			array(
				'post_id'          => $page['post_id'],
				'post_title'       => $page['title'],
				'service_provider' => $provider,
				'source_language'  => Tp_Guard::default_language(),
				'target_language'  => $language,
				'time_taken'       => $seconds,
				'string_count'     => $saved,
				'character_count'  => $characters,
				'date_time'        => current_time( 'Y-m-d H:i:s' ),
				'version_type'     => 'pro',
				'review_url'       => $page['review_url'],
			)
		);
	}
}
