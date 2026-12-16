<?php
/**
 * Keep WooCommerce translations exclusive to licensed Linguator Pro sites.
 *
 * @package Linguator
 */

namespace Linguator\Includes\Core;

use Linguator\Admin\Controllers\Linguator_Admin_Notices;

defined( 'ABSPATH' ) || exit;

final class WooCommerce_Translation {
	private const PRODUCTS   = array( 'product', 'product_variation' );
	private const TAXONOMIES = array( 'product_cat', 'product_tag', 'product_brand', 'product_type', 'product_visibility', 'product_shipping_class' );

	public static function init() {
		add_filter( 'lmat_get_post_types', array( self::class, 'filter_posts' ), PHP_INT_MAX );
		add_filter( 'lmat_get_taxonomies', array( self::class, 'filter_taxonomies' ), PHP_INT_MAX );
		add_action( 'current_screen', array( self::class, 'register_prompt' ) );
	}

	/** Avoid reserving product slugs on sites that use unrelated custom types. */
	public static function locked( $type, $taxonomy = false ) {
		if ( ! class_exists( 'WooCommerce', false ) ) {
			return false;
		}

		$is_product = $taxonomy
			? in_array( $type, self::TAXONOMIES, true ) || ( is_string( $type ) && 0 === strpos( $type, 'pa_' ) && ( ! taxonomy_exists( $type ) || is_object_in_taxonomy( 'product', $type ) ) )
			: in_array( $type, self::PRODUCTS, true );

		return $is_product && ! linguator_pro_features_active();
	}

	/** Resolve the actual type when a translation request only carries an ID. */
	public static function locked_object( $id, $taxonomy = false ) {
		if ( ! $id || ! class_exists( 'WooCommerce', false ) ) {
			return false;
		}
		if ( $taxonomy ) {
			$term = get_term( $id );
			return $term instanceof \WP_Term && self::locked( $term->taxonomy, true );
		}

		return self::locked( get_post_type( $id ) );
	}

	public static function filter_posts( $types ) {
		return array_filter( $types, static function ( $type ) {
			return ! self::locked( $type );
		} );
	}

	public static function filter_taxonomies( $types ) {
		return array_filter( $types, static function ( $type ) {
			return ! self::locked( $type, true );
		} );
	}

	public static function error() {
		return new \WP_Error( 'lmat_woocommerce_pro_required', __( 'WooCommerce translation requires an active Linguator Pro license.', 'translate-words' ), array( 'status' => 403 ) );
	}

	public static function register_prompt( $screen ) {
		$is_term = 'edit-tags' === $screen->base;
		if ( ! $is_term && 'edit' !== $screen->base ) {
			return;
		}

		$type = $is_term ? $screen->taxonomy : $screen->post_type;
		if ( ! self::locked( $type, $is_term ) ) {
			return;
		}

		$object = $is_term ? get_taxonomy( $type ) : get_post_type_object( $type );
		if ( ! $object || ! current_user_can( $is_term ? $object->cap->edit_terms : $object->cap->edit_posts ) ) {
			return;
		}

		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_action( 'admin_footer', array( self::class, 'prompt' ) );
	}

	public static function assets() {
		$path = 'admin/assets/';
		wp_enqueue_style( 'lmat-woo-pro', plugins_url( $path . 'css/woocommerce-pro.css', LINGUATOR_ROOT_FILE ), array(), (string) filemtime( dirname( LINGUATOR_ROOT_FILE ) . '/admin/assets/css/woocommerce-pro.css' ) );
		wp_enqueue_script( 'lmat-woo-pro', plugins_url( $path . 'js/woocommerce-pro.js', LINGUATOR_ROOT_FILE ), array(), LINGUATOR_VERSION, true );
	}

	public static function prompt() {
		$license  = linguator_pro_license_url();
		$activate = $license && current_user_can( 'manage_options' );
		$taxonomy = (string) get_current_screen()->taxonomy;
		$types    = array(
			''              => 'product',
			'product_tag'   => 'tag',
			'product_cat'   => 'category',
			'product_brand' => 'brand',
		);
		$type     = 0 === strpos( $taxonomy, 'pa_' ) ? 'attribute' : ( $types[ $taxonomy ] ?? $taxonomy );
		$url      = $activate ? $license : add_query_arg(
			'utm_content',
			'popup_woocommerce_' . $type,
			Linguator_Admin_Notices::WOOCOMMERCE_PRO_URL
		);
		?>
		<template id="lmat-woo-trigger">
			<button type="button" class="button lmat-woo-translate" aria-haspopup="dialog" aria-controls="lmat-woo-dialog"><?php esc_html_e( 'AI Translate', 'translate-words' ); ?></button>
		</template>
		<dialog id="lmat-woo-dialog" aria-labelledby="lmat-woo-heading" aria-describedby="lmat-woo-description">
			<header>
				<span class="dashicons dashicons-translation" aria-hidden="true"></span>
				<?php esc_html_e( 'AI Translation', 'translate-words' ); ?>
				<button type="button" class="lmat-woo-close" aria-label="<?php esc_attr_e( 'Close', 'translate-words' ); ?>" autofocus>&times;</button>
			</header>
			<section>
				<h2 id="lmat-woo-heading"><?php esc_html_e( 'Build a Multilingual WooCommerce Store', 'translate-words' ); ?>&nbsp;<span class="dashicons dashicons-cart" aria-hidden="true"></span></h2>
				<p id="lmat-woo-description"><?php esc_html_e( 'Translate your product content, categories, tags, and more with Linguator Pro.', 'translate-words' ); ?></p>
				<?php if ( $license && ! $activate ) : ?>
					<p><?php esc_html_e( 'Ask your site administrator to activate Linguator Pro.', 'translate-words' ); ?></p>
				<?php else : ?>
					<a class="lmat-woo-action" href="<?php echo esc_url( $url ); ?>">
						<?php echo $activate ? esc_html__( 'Activate License', 'translate-words' ) : esc_html__( 'Get Linguator Pro', 'translate-words' ); ?>
					</a>
				<?php endif; ?>
			</section>
		</dialog>
		<?php
	}
}
