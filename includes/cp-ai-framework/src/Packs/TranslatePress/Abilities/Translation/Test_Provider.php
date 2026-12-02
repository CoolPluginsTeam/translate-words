<?php
/** Test AI Provider ability. @package CoolPluginsAiFramework */
declare( strict_types=1 );
namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Translation;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Admin_Ability;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Test AI Provider. @since 1.3.0 */
final class Test_Provider extends Admin_Ability {
	const SLUG = 'test-provider';
	const LABEL = 'Test AI Provider';
	const DESCRIPTION = 'AutoTP: translate a sample of at most 500 characters using an enabled OpenAI, Google Gemini or Anthropic provider and its configured model and custom prompt. Uses the site owner\'s AI credits without saving translations. Requires provider, sample and target_language from get-site-info. Tests are throttled to one per provider per 30 seconds. Read success, rate_limited and errors.';
	const WRITES = true;
	const PAID = true;
}
