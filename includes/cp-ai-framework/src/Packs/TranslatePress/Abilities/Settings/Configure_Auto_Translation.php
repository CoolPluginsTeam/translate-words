<?php
/** Configure Automatic Translation ability. @package CoolPluginsAiFramework */
declare( strict_types=1 );
namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Settings;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Admin_Ability;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Configure Automatic Translation. @since 1.3.0 */
final class Configure_Auto_Translation extends Admin_Ability {
	const SLUG = 'configure-auto-translation';
	const LABEL = 'Configure Automatic Translation';
	const DESCRIPTION = 'AutoTP: update automatic frontend translation on page visits. Supply enabled, provider, daily_word_limit_enabled or daily_word_limit; omitted values are preserved. Enabling requires a license, an enabled provider with a saved API key, and TranslatePress core machine translation switched off. Future page visits may spend AI credits. Does not translate a page immediately. Read back the effective settings.';
	const WRITES = true;
	const PAID = false;
}
