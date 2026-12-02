<?php
/** Get SEO Settings ability. @package CoolPluginsAiFramework */
declare( strict_types=1 );
namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Environment;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Admin_Ability;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Get SEO Settings. @since 1.3.0 */
final class Get_Seo_Settings extends Admin_Ability {
	const SLUG = 'get-seo-settings';
	const LABEL = 'Get SEO Settings';
	const DESCRIPTION = 'AutoTP: read the effective SEO metadata and URL slug translation switches and whether the AutoTP SEO module is loaded. SEO text already uses get-page-strings and save-translations.';
	const WRITES = false;
	const PAID = false;
}
