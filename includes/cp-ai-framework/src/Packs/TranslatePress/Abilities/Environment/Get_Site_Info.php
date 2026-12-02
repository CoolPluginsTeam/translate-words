<?php
/**
 * Site and TranslatePress configuration ability.
 *
 * @package CoolPluginsAiFramework
 * @since   1.1.0
 */

declare( strict_types=1 );

namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Environment;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Abstract_Ability;
use CoolPlugins\AiFramework\Packs\TranslatePress\Services\Tp_Guard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the languages, add-on settings and the workflow to follow.
 *
 * @since 1.1.0
 */
final class Get_Site_Info extends Abstract_Ability {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Ability slug.
	 */
	protected function get_slug() {
		return 'get-site-info';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Translated label.
	 */
	public function get_label() {
		return __( 'Get Site Info', 'automatic-translate-addon-pro-for-translatepress' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return string Translated description.
	 */
	public function get_description() {
		return __( 'AutoTP: call this first. Returns the default language, the target languages to translate into, which AI providers the add-on can use, whether URL slug and SEO translation are on, the license state, any requirement that blocks translation, and translation_workflow: the steps to follow. TranslatePress translates the rendered page string by string, not posts as copies.', 'automatic-translate-addon-pro-for-translatepress' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @return array<string, mixed> JSON Schema fragment.
	 */
	public function get_input_schema() {
		return $this->empty_object_schema();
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
				'translation_workflow' => array( 'type' => 'object' ),
				'site'                 => array( 'type' => 'object' ),
				'translatepress'       => array( 'type' => 'object' ),
				'addon'                => array( 'type' => 'object' ),
				'requirements'         => array( 'type' => 'object' ),
			),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.1.0
	 * @param array<string, mixed> $input Validated input.
	 * @return array<string, mixed> Site information.
	 */
	public static function execute( array $input = array() ) {
		$blocker = Tp_Guard::unavailable_error();
		$license = Tp_Guard::license_error();

		return array(
			'translation_workflow' => self::workflow(),
			'site'                 => array(
				'name'              => get_bloginfo( 'name' ),
				'home_url'          => home_url( '/' ),
				'wordpress_version' => get_bloginfo( 'version' ),
			),
			'translatepress'       => self::translatepress_info(),
			'addon'                => array(
				'version'                   => defined( 'TPAP_VERSION' ) ? (string) TPAP_VERSION : '',
				'license_active'            => Tp_Guard::has_license(),
				'ai_providers'              => self::providers(),
				'automatic_page_translation' => self::automatic_page_translation(),
				'seo_translation_enabled'   => class_exists( 'TPA_SEO_Compatibility', false ) && \TPA_SEO_Compatibility::is_seo_translations_enabled(),
				'slug_translation_enabled'  => function_exists( 'tpa_is_seo_auto_translate_slugs_enabled' ) && tpa_is_seo_auto_translate_slugs_enabled(),
			),
			'requirements'         => array(
				'ready'          => null === $blocker,
				'can_save'       => null === $blocker && null === $license,
				'blocker'        => null === $blocker ? '' : $blocker->get_error_code(),
				'message'        => null === $blocker ? ( null === $license ? '' : $license->get_error_message() ) : $blocker->get_error_message(),
			),
		);
	}

	/**
	 * TranslatePress version and languages.
	 *
	 * @since 1.1.0
	 * @return array<string, mixed> TranslatePress section.
	 */
	private static function translatepress_info() {
		$settings = Tp_Guard::settings();
		$default  = Tp_Guard::default_language();
		$targets  = Tp_Guard::target_languages();
		$all      = array_merge( array( $default ), $targets );
		$names    = array();

		if ( Tp_Guard::has_translatepress() ) {
			$languages = \TRP_Translate_Press::get_trp_instance()->get_component( 'languages' );

			if ( is_object( $languages ) && method_exists( $languages, 'get_language_names' ) ) {
				$names = (array) $languages->get_language_names( $all, 'english_name' );
			}
		}

		$slugs     = isset( $settings['url-slugs'] ) ? (array) $settings['url-slugs'] : array();
		$published = isset( $settings['publish-languages'] ) ? array_map( 'strval', (array) $settings['publish-languages'] ) : array();
		$list      = array();

		foreach ( $all as $code ) {
			if ( '' === $code ) {
				continue;
			}

			$list[] = array(
				'code'       => $code,
				'name'       => isset( $names[ $code ] ) ? (string) $names[ $code ] : $code,
				'url_slug'   => isset( $slugs[ $code ] ) ? (string) $slugs[ $code ] : '',
				'is_default' => $code === $default,
				'published'  => in_array( $code, $published, true ),
			);
		}

		$machine = get_option( 'trp_machine_translation_settings', array() );

		return array(
			'version'                    => defined( 'TRP_PLUGIN_VERSION' ) ? (string) TRP_PLUGIN_VERSION : '',
			'default_language'           => $default,
			'target_languages'           => $targets,
			'languages'                  => $list,
			'core_machine_translation_on' => is_array( $machine ) && isset( $machine['machine-translation'] ) && 'yes' === $machine['machine-translation'],
			'language_tools_note'        => __( 'Adding or removing languages is done with TranslatePress\'s own translatepress/* tools when they are available, not with these tools.', 'automatic-translate-addon-pro-for-translatepress' ),
		);
	}

	/**
	 * AI providers the add-on can translate with.
	 *
	 * Reports only whether a key is saved, never the key.
	 *
	 * @since 1.1.0
	 * @return array<int, array<string, mixed>> Providers.
	 */
	private static function providers() {
		$ids  = function_exists( 'tpap_get_ai_provider_ids' ) ? (array) tpap_get_ai_provider_ids() : array();
		$keys = function_exists( 'tpap_get_providers_key' ) ? (array) tpap_get_providers_key( $ids ) : array();
		$list = array();

		foreach ( $ids as $id ) {
			$list[] = array(
				'id'          => (string) $id,
				'has_api_key' => ! empty( $keys[ $id ] ),
			);
		}

		return $list;
	}

	/**
	 * Automatic Page Translation settings.
	 *
	 * @since 1.1.0
	 * @return array<string, mixed> Enabled flag and provider.
	 */
	private static function automatic_page_translation() {
		$settings = get_option( 'tpap_automatic_page_translation', array() );
		$settings = is_array( $settings ) ? $settings : array();

		return array(
			'enabled'  => isset( $settings['enabled'] ) && 'yes' === $settings['enabled'],
			'provider' => isset( $settings['provider'] ) ? (string) $settings['provider'] : '',
		);
	}

	/**
	 * The workflow AI clients should follow.
	 *
	 * @since 1.1.0
	 * @return array<string, mixed> Workflow payload.
	 */
	private static function workflow() {
		$path      = dirname( __DIR__, 5 ) . '/resources/translatepress-translation-workflow.md';
		$content   = is_readable( $path ) ? file_get_contents( $path ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local bundled file.
		$available = is_string( $content );

		return array(
			'available'   => $available,
			'version'     => '1.1.0',
			'content'     => $available ? $content : '',
			'quick_rules' => array(
				__( '1. Find the post with list-posts, then call get-page-strings for it and the target language.', 'automatic-translate-addon-pro-for-translatepress' ),
				__( '2. Either translate the pending strings yourself and send them to save-translations (up to 100 per call, with each string\'s id and type), or call auto-translate-page to use the add-on\'s own AI provider.', 'automatic-translate-addon-pro-for-translatepress' ),
				__( '3. Keep HTML tags, placeholders such as %s or {name}, and URLs exactly as they are.', 'automatic-translate-addon-pro-for-translatepress' ),
				__( '4. A successful save is not completion: check not_found and rejected, then call get-translation-status and repeat until pending is 0.', 'automatic-translate-addon-pro-for-translatepress' ),
				__( '5. Give the user the review_url so they can check the translated page.', 'automatic-translate-addon-pro-for-translatepress' ),
			),
			'notice'      => $available
				? __( 'Read and follow this workflow before any translation write.', 'automatic-translate-addon-pro-for-translatepress' )
				: __( 'The workflow file could not be read; follow quick_rules.', 'automatic-translate-addon-pro-for-translatepress' ),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * Administrator-only: the payload describes the site's configuration.
	 *
	 * @since 1.1.0
	 * @param array<string, mixed> $input Validated input.
	 * @return bool True when permitted.
	 */
	public static function check_permission( array $input = array() ) {
		return self::user_can( 'manage_options', $input );
	}
}
