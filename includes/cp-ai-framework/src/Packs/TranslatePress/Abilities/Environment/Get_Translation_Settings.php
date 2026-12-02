<?php
/** Get Translation Settings ability. @package CoolPluginsAiFramework */
declare( strict_types=1 );
namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Environment;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Admin_Ability;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Get Translation Settings. @since 1.3.0 */
final class Get_Translation_Settings extends Admin_Ability {
	const SLUG = 'get-translation-settings';
	const LABEL = 'Get Translation Settings';
	const DESCRIPTION = 'AutoTP: read enabled providers, configured models, custom prompt, AI request limits, automatic frontend translation, language detection and SEO settings. Reports only whether API keys exist, never the keys.';
	const WRITES = false;
	const PAID = false;
}
