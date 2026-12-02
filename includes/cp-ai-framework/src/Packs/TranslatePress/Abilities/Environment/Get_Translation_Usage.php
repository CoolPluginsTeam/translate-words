<?php
/** Get Translation Usage ability. @package CoolPluginsAiFramework */
declare( strict_types=1 );
namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Environment;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Admin_Ability;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Get Translation Usage. @since 1.3.0 */
final class Get_Translation_Usage extends Admin_Ability {
	const SLUG = 'get-translation-usage';
	const LABEL = 'Get Translation Usage';
	const DESCRIPTION = 'AutoTP: read today\'s UTC word usage, daily limit and remaining allowance for automatic frontend translation on page visits. This counter excludes bulk and MCP translation and is not the provider account balance. remaining_words is null when the daily limit is disabled.';
	const WRITES = false;
	const PAID = false;
}
