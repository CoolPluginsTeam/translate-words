<?php
/** Automatically Translate Slugs ability. @package CoolPluginsAiFramework */
declare( strict_types=1 );
namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Translation;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Admin_Ability;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Automatically Translate Slugs. @since 1.3.0 */
final class Auto_Translate_Slugs extends Admin_Ability {
	const SLUG = 'auto-translate-slugs';
	const LABEL = 'Automatically Translate Slugs';
	const DESCRIPTION = 'AutoTP: translate and save only missing URL slugs of one published post using the configured server-side AI provider. Requires post_id and target_language; provider is optional. Handles max_slugs (at most 20) per call. Requires slug translation enabled and uses the site owner\'s AI credits. Existing translated slugs are preserved. Read saved_count, slugs.rejected, errors and pending_slugs; repeat while remaining is above zero, and stop when rate_limited is true.';
	const WRITES = true;
	const PAID = true;
}
