<?php
/** Update Translation Settings ability. @package CoolPluginsAiFramework */
declare( strict_types=1 );
namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Settings;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Admin_Ability;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Update Translation Settings. @since 1.3.0 */
final class Update_Translation_Settings extends Admin_Ability {
	const SLUG = 'update-translation-settings';
	const LABEL = 'Update Translation Settings';
	const DESCRIPTION = 'AutoTP: change only the supplied provider toggles, models, custom prompt, tokens_per_request (100-10000), batch_size (1-10) or timeout (10-1200 seconds). Google means Gemini; chrome and edge are browser-only providers. Models need an existing API key. Changes affect future translations; existing translations are preserved. Read updated, failed_options and settings in the result.';
	const WRITES = true;
	const PAID = false;
}
