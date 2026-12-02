<?php
/**
 * Published content listing ability.
 *
 * @package CoolPluginsAiFramework
 * @since   1.1.0
 */

declare( strict_types=1 );

namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Content;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Abstract_Ability;
use CoolPlugins\AiFramework\Packs\TranslatePress\Services\Tp_Guard;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists published posts, pages and other public content to translate.
 *
 * @since 1.1.0
 */
final class List_Posts extends Abstract_Ability {

	/**
	 * Most items per page.
	 *
	 * @since 1.1.0
	 * @var int
	 */
	const MAX_PER_PAGE = 50;

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Ability slug.
	 */
	protected function get_slug() {
		return 'list-posts';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Translated label.
	 */
	public function get_label() {
		return __( 'List Posts', 'automatic-translate-addon-pro-for-translatepress' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Translated description.
	 */
	public function get_description() {
		return __( 'AutoTP: list published pages, posts and other public content, with their IDs and URLs, to choose what to translate. Filter by post_type and search, and page through with page and per_page (up to 50). With TranslatePress every language shares the same post; the ID is what get-page-strings needs.', 'automatic-translate-addon-pro-for-translatepress' );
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
				'post_type' => array(
					'type'        => 'string',
					'description' => __( 'A public post type such as "page", "post" or "product". Omit for all public types.', 'automatic-translate-addon-pro-for-translatepress' ),
				),
				'search'    => array(
					'type'        => 'string',
					'description' => __( 'Words to search for in titles and content.', 'automatic-translate-addon-pro-for-translatepress' ),
				),
				'page'      => array(
					'type'    => 'integer',
					'minimum' => 1,
					'default' => 1,
				),
				'per_page'  => array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => self::MAX_PER_PAGE,
					'default' => 20,
				),
			),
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
				'items'       => array( 'type' => 'array' ),
				'total'       => array( 'type' => 'integer' ),
				'page'        => array( 'type' => 'integer' ),
				'total_pages' => array( 'type' => 'integer' ),
				'post_types'  => array( 'type' => 'array' ),
			),
		);
	}

	/**
	 * Public post types, without attachments.
	 *
	 * @since 1.1.0
	 * @return string[] Post type names.
	 */
	private static function public_types() {
		$types = get_post_types( array( 'public' => true ), 'names' );

		unset( $types['attachment'] );

		return array_values( $types );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @param array<string, mixed> $input Validated input.
	 * @return array<string, mixed>|\WP_Error Listing, or an error.
	 */
	public static function execute( array $input = array() ) {
		$blocker = Tp_Guard::unavailable_error();

		if ( null !== $blocker ) {
			return $blocker;
		}

		$types     = self::public_types();
		$post_type = isset( $input['post_type'] ) ? sanitize_key( (string) $input['post_type'] ) : '';

		if ( '' !== $post_type && ! in_array( $post_type, $types, true ) ) {
			return new \WP_Error(
				'autotp_invalid_post_type',
				sprintf(
					/* translators: %s: comma-separated post type names */
					__( 'Not a public post type. Use one of: %s.', 'automatic-translate-addon-pro-for-translatepress' ),
					implode( ', ', $types )
				)
			);
		}

		$page     = isset( $input['page'] ) ? max( 1, (int) $input['page'] ) : 1;
		$per_page = isset( $input['per_page'] ) ? min( self::MAX_PER_PAGE, max( 1, (int) $input['per_page'] ) ) : 20;
		$search   = isset( $input['search'] ) ? sanitize_text_field( (string) $input['search'] ) : '';

		$query = new WP_Query(
			array(
				'post_type'              => '' === $post_type ? $types : $post_type,
				'post_status'            => 'publish',
				's'                      => $search,
				'paged'                  => $page,
				'posts_per_page'         => $per_page,
				'orderby'                => 'menu_order title',
				'order'                  => 'ASC',
				'ignore_sticky_posts'    => true,
				'no_found_rows'          => false,
				'update_post_term_cache' => false,
			)
		);

		$items = array();
		foreach ( $query->posts as $post ) {
			$items[] = array(
				'id'        => (int) $post->ID,
				'title'     => get_the_title( $post ),
				'post_type' => $post->post_type,
				'url'       => (string) get_permalink( $post ),
				'modified'  => (string) $post->post_modified_gmt,
			);
		}

		return array(
			'items'       => $items,
			'total'       => (int) $query->found_posts,
			'page'        => $page,
			'total_pages' => (int) $query->max_num_pages,
			'post_types'  => $types,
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
