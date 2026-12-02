<?php
/** Configure Language Detection ability. @package CoolPluginsAiFramework */
declare( strict_types=1 );
namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Settings;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Admin_Ability;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Configure Language Detection. @since 1.3.0 */
final class Configure_Language_Detection extends Admin_Ability {
	const SLUG = 'configure-language-detection';
	const LABEL = 'Configure Language Detection';
	const DESCRIPTION = 'AutoTP: update browser/IP language detection using enabled and detection_method (browser-ip, ip-browser, browser or ip). Omitted settings are preserved. This changes how visitors are redirected to their language; it does not add languages or translate content.';
	const WRITES = true;
	const PAID = false;
}
