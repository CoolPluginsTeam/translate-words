<?php
/**
 * Base class for the TranslatePress pack's abilities.
 *
 * @package CoolPluginsAiFramework
 * @since   1.1.0
 */

declare( strict_types=1 );

namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities;

use CoolPlugins\AiFramework\Core\Abstract_Ability as Core_Ability;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sets the pack's name prefix, category and capability filter.
 *
 * The prefix is not "translatepress": TranslatePress core registers its own
 * "translatepress/*" abilities for language management.
 *
 * @since 1.1.0
 */
abstract class Abstract_Ability extends Core_Ability {

	/**
	 * Ability name prefix.
	 *
	 * @since 1.1.0
	 * @var string
	 */
	const ABILITY_NAMESPACE = 'autotp';

	/**
	 * Ability category slug.
	 *
	 * @since 1.1.0
	 * @var string
	 */
	const ABILITY_CATEGORY = 'autotp-translatepress';

	/**
	 * Capability filter name.
	 *
	 * @since 1.1.0
	 * @var string
	 */
	const CAPABILITY_FILTER = 'tpap_ability_required_capability';

	/**
	 * Whether the current user may translate with TranslatePress.
	 *
	 * Uses TranslatePress's own translating capability, so translator accounts
	 * that TranslatePress lets into its editor may also use the tools.
	 *
	 * @since 1.1.0
	 * @param array<string, mixed> $input Validated input.
	 * @return bool True when permitted.
	 */
	protected static function user_can_translate( array $input = array() ) {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- TranslatePress core filter.
		$capability = (string) apply_filters( 'trp_translating_capability', 'manage_options' );

		return self::user_can( $capability, $input );
	}

	/**
	 * Schema fragment for a target language code.
	 *
	 * @since 1.1.0
	 * @return array<string, mixed> JSON Schema fragment.
	 */
	protected function language_property() {
		return array(
			'type'        => 'string',
			'description' => __( 'TranslatePress language code to translate into, exactly as listed in target_languages by get-site-info, for example "fr_FR".', 'automatic-translate-addon-pro-for-translatepress' ),
		);
	}

	/**
	 * Schema fragment for a post ID.
	 *
	 * @since 1.1.0
	 * @return array<string, mixed> JSON Schema fragment.
	 */
	protected function post_id_property() {
		return array(
			'type'        => 'integer',
			'minimum'     => 1,
			'description' => __( 'ID of a published post, page or product, from list-posts.', 'automatic-translate-addon-pro-for-translatepress' ),
		);
	}

	/**
	 * Meta for a tool that writes but deletes nothing.
	 *
	 * destructive is false on purpose: MCP servers such as Easy MCP AI treat a
	 * write without it as destructive and hold it for approval.
	 *
	 * @since 1.1.0
	 * @param bool $idempotent Whether repeating the call gives the same result.
	 * @return array<string, mixed> Meta array.
	 */
	protected function write_meta( $idempotent ) {
		return array(
			'annotations'  => array(
				'readonly'    => false,
				'destructive' => false,
				'idempotent'  => (bool) $idempotent,
			),
			'show_in_rest' => true,
		);
	}
}
