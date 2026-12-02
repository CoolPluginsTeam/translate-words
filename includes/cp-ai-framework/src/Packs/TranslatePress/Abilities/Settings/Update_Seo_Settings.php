<?php
/** Update SEO Settings ability. @package CoolPluginsAiFramework */
declare( strict_types=1 );
namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Settings;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Admin_Ability;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Update SEO Settings. @since 1.3.0 */
final class Update_Seo_Settings extends Admin_Ability {
	const SLUG = 'update-seo-settings';
	const LABEL = 'Update SEO Settings';
	const DESCRIPTION = 'AutoTP: enable or disable seo_translation_enabled and slug_translation_enabled. Omitted switches are preserved. Changes take full effect on the next request and do not remove existing translations. Use auto-translate-slugs to translate missing slugs after enabling them.';
	const WRITES = true;
	const PAID = false;
}
