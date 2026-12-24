<?php
/**
 * @package Linguator
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}





/**
 * Determines whether we should load the cache compatibility
 *
 *  
 *
 * @return bool True if the cache compatibility must be loaded
 */
function linguator_is_cache_active() {
	/**
	 * Filters whether we should load the cache compatibility
	 *
	 *  
	 *
	 * @bool $is_cache True if a known cache plugin is active
	 *                 incl. WP Fastest Cache which doesn't use WP_CACHE
	 */
	return apply_filters( 'linguator_is_cache_active', ( defined( 'WP_CACHE' ) && WP_CACHE ) || defined( 'WPFC_MAIN_PATH' ) );
}

/**
 * Encodes square brackets in a URL so it can never be parsed as a shortcode.
 *
 * Must be applied right before the URL is printed, after any core decoding
 * (`add_query_arg()`, `block_core_navigation_link_maybe_urldecode()`, `esc_url()`),
 * because those can turn `%5B` / `%5D` back into raw brackets.
 *
 * @since 2.3.1
 *
 * @param string $url URL to encode.
 * @return string URL without raw square brackets.
 */
function linguator_encode_url_brackets( $url ) {
	return str_replace( array( '[', ']' ), array( '%5B', '%5D' ), (string) $url );
}

/**
 * Encodes square brackets in the href of every link of an HTML fragment.
 *
 * Used on rendered `core/navigation-link` blocks, because core may rawurldecode the link URL
 * (`block_core_navigation_link_maybe_urldecode()`) after Linguator built it.
 *
 * @since 2.3.1
 *
 * @param string $html HTML fragment.
 * @return string HTML fragment without raw square brackets in link hrefs.
 */
function linguator_encode_links_brackets( $html ) {
	$tags = new WP_HTML_Tag_Processor( (string) $html );

	while ( $tags->next_tag( array( 'tag_name' => 'a' ) ) ) {
		$href = $tags->get_attribute( 'href' );
		if ( is_string( $href ) ) {
			$tags->set_attribute( 'href', linguator_encode_url_brackets( $href ) );
		}
	}

	return $tags->get_updated_html();
}

/**
 * Get the the current requested url
 *
 *  
 *
 * @return string Requested url
 */
function linguator_get_requested_url() {
	if ( isset( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] ) ) {
		// Security: prevent encoding bypass in `esc_url()`.
		$requested_uri = str_replace( array( '[', ']' ), array( '%5B', '%5D' ), $_SERVER['REQUEST_URI'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		return set_url_scheme( sanitize_url( wp_unslash( 'http://' . $_SERVER['HTTP_HOST'] . $requested_uri ) ) );
	}

	/** @var string */
	$home_url = get_option( 'home' );

	/*
	 * In WP CLI context, few developers define superglobals in wp-config.php
	 * So let's return the unfiltered home url to avoid a bunch of notices.
	 */
	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		return $home_url;
	}

	/*
	 * When using system CRON instead of WP_CRON, the superglobals are likely undefined.
	 */
	if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
		return $home_url;
	}

	return '';
}

/**
 * Determines whether a plugin is active.
 *
 * We define our own function because `is_plugin_active()` is available only in the backend.
 *
 *  
 *
 * @param string $plugin_name Plugin basename.
 * @return bool True if activated, false otherwise.
 */
function linguator_is_plugin_active( string $plugin_name ) {
	$sitewide_plugins     = get_site_option( 'active_sitewide_plugins' );
	$sitewide_plugins     = ! empty( $sitewide_plugins ) && is_array( $sitewide_plugins ) ? array_keys( $sitewide_plugins ) : array();
	$current_site_plugins = (array) get_option( 'active_plugins', array() );
	$plugins              = array_merge( $sitewide_plugins, $current_site_plugins );

	return in_array( $plugin_name, $plugins );
}

/**
 * Prepares and registers notices.
 *
 * Wraps `add_settings_error()` to make its use more consistent.
 *
 *  
 *
 * @param WP_Error $error Error object.
 * @return void
 */
function linguator_add_notice( WP_Error $error ) {
	if ( ! $error->has_errors() ) {
		return;
	}

	foreach ( $error->get_error_codes() as $error_code ) {
		// Extract the "error" type.
		$data = $error->get_error_data( $error_code );
		$type = empty( $data ) || ! is_string( $data ) ? 'error' : $data;

		$message = wp_kses(
			implode( '<br>', $error->get_error_messages( $error_code ) ),
			array(
				'a'    => array( 'href' => true ),
				'br'   => array(),
				'code' => array(),
				'em'   => array(),
			)
		);

		add_settings_error( 'linguator-multilingual-ai-translation', (string) $error_code, $message, $type );
	}
}


/**
 * Sanitizes an ID as positive integer.
 * Kind of similar to `absint()`, but rejects negative integers instead of making them positive.
 *
 * 
 *
 * @param mixed $id A supposedly numeric ID.
 * @return int A positive integer. `0` for non numeric values and negative integers.
 *
 * @phpstan-return int<0,max>
 */
function linguator_sanitize_id( $id ) {
		$options = array(
		'options' => array(
			'min_range' => 1,
			'default'   => 0,
		),
	);
	return filter_var( $id, FILTER_VALIDATE_INT, $options );
}


/**
 * Sanitizes an array of IDs as positive integers.
 * `0` values are removed.
 *
 * 
 *
 * @param mixed $ids A supposedly array of numeric IDs.
 * @return int[]
 *
 * @phpstan-return array<positive-int>
 */

function linguator_sanitize_ids( $ids ) {
	if ( empty( $ids ) || ! is_array( $ids ) ) {
		return array();
	}

	return array_filter( array_map( 'linguator_sanitize_id', $ids ) );
	
}

/**
 * Unserializes a value only if it is serialized, without instantiating any object.
 *
 * Works like maybe_unserialize() but prevents object injection by disallowing classes.
 *
 * @param mixed $data Data that might be unserialized.
 * @return mixed Unserialized data, or the original value if not serialized.
 */
function linguator_maybe_unserialize( $data ) {
	if ( is_serialized( $data ) ) {
		return @unserialize( trim( $data ), array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
	}

	return $data;
}


if ( ! function_exists( 'linguator_extract_taxonomy_name' ) ) {
	/**
	 * Extracts taxonomy name from a URL path (helper for linguator_replace_links_with_translations).
	 *
	 * @param string               $path       URL path relative to home (may include language prefix).
	 * @param array<string,string> $terms_data Map of rewrite slug / taxonomy keys.
	 * @return string|false|null Taxonomy name, false if not resolved, null if path is empty after language strip.
	 */
	function linguator_extract_taxonomy_name( $path, $terms_data ) {
		// Remove the language prefix if using Linguator.
		$languages = linguator_languages_list();
		$segments  = explode( '/', $path );
		if ( in_array( $segments[0], $languages, true ) ) {
			array_shift( $segments );
		}

		if ( empty( $segments ) ) {
			return null;
		}

		$possible_tax = $segments[0];

		if ( taxonomy_exists( $possible_tax ) || ( isset( $terms_data[ $possible_tax ] ) && taxonomy_exists( $terms_data[ $possible_tax ] ) ) ) {
			return isset( $terms_data[ $possible_tax ] ) ? $terms_data[ $possible_tax ] : $possible_tax;
		}

		return false;
	}
}

/**
 * Replaces links with their translated versions.
 *
 * @param string $content The content to replace links in.
 * @param string $locale The locale to replace links for.
 * @return string The content with links replaced.
 */
function linguator_replace_links_with_translations($content, $locale, $current_locale){
	// Get all URLs in the content that start with the current home page URL (current domain), regardless of attribute or tag.
	$home_url = preg_quote(get_home_url(), '/');
	$pattern = '/(' . $home_url . '[^\s"\'<>]*)/i';
	
	$taxonomies=get_taxonomies([],'objects');
 
	 $terms_data=array();

	 foreach($taxonomies as $key=>$taxonomy){
		 if(isset($taxonomy->rewrite['slug'])){
			 $terms_data[$taxonomy->rewrite['slug']]=$key;
		 }else{
			 $terms_data[$key]=$key;
		 }
	 }

	if (preg_match_all($pattern, $content, $matches)) {
		foreach ($matches[1] as $href) {
			$postID = url_to_postid($href);
 
			if ($postID > 0) {
				$translatedPost = linguator_get_post($postID, $locale);
				if ($translatedPost) {
					$link = get_permalink($translatedPost);
					
					if ($link) {
						$link=esc_url(urldecode_deep($link));
						$content = str_replace($href, $link, $content);
					}
				}
			} else {
				 $path = trim(str_replace(linguator_home_url($current_locale), '', $href), '/');
				 $path_parts = array_filter(explode('/', $path));
				 $category_slug = end($path_parts);
				 $taxonomy_name=linguator_extract_taxonomy_name($path, $terms_data);
				 $taxonomy_name=$taxonomy_name ? $taxonomy_name : 'category';
 
				$category = get_term_by('slug', $category_slug, $taxonomy_name);
 
				if(!$category){
						// Remove the language prefix if using Linguator
					$languages = linguator_languages_list(); // e.g., ['en', 'fr']
					$segments = explode('/', $path);
					if (in_array($segments[0], $languages)) {
						$lang_code=$segments[0];
						$category_id=Lmat()->model->term_exists_by_slug($category_slug, $lang_code, $taxonomy_name);
 
						if($category_id){
							$category=get_term($category_id, $taxonomy_name);
						}
					}
				}
 
				
				if ($category) {
					$term_id = linguator_get_term($category->term_id, $locale);
					if ($term_id > 0) {
						$link = get_category_link($term_id);
						$content = str_replace($href, esc_url($link), $content);
					}
				}
			}
		}
	}
	
	return $content;
 }
function linguator_is_edit_rest_request(WP_REST_Request $request): bool {
	if (in_array($request->get_method(), array('PATCH', 'POST', 'PUT'), true)) {
		return true;
	}
	return 'GET' === $request->get_method() && 'edit' === $request->get_param('context');
}


/**
 * Determines whether we should load the block editor plugin or the legacy languages metabox.
 *
 *
 * @return bool True to use the block editor plugin.
 */
function linguator_use_block_editor_plugin() {
	/**
	 * Filters whether we should load the block editor plugin or the legacy languages metabox.
	 *
	 * @param bool $use_plugin True when loading the block editor plugin.
	 */
	return class_exists( 'Linguator\Modules\Editors\Screens\Abstract_Screen' ) && apply_filters( 'lmat_use_block_editor_plugin', ! defined( 'LMAT_USE_BLOCK_EDITOR_PLUGIN' ) || LMAT_USE_BLOCK_EDITOR_PLUGIN );
}

/**
 * Checks if a specific language switcher type is enabled
 *
 *  
 *
 * @param string $switcher_type The switcher type to check ('default', 'block', 'elementor')
 * @return bool True if the switcher type is enabled
 */
function linguator_is_switcher_type_enabled( $switcher_type ) {
	// Get the options instance
	global $linguator;
	
	if ( ! isset( $linguator->options ) ) {
		// Fallback to default if options not available
		return 'default' === $switcher_type;
	}
	
	$enabled_switchers = $linguator->options->get( 'lmat_language_switcher_options' );
	
	// Ensure it's an array
	if ( ! is_array( $enabled_switchers ) ) {
		$enabled_switchers = array( 'default' );
	}
	return in_array( $switcher_type, $enabled_switchers, true );
}

/**
 * Converts an absolute filesystem path under the WordPress content directory to its public URL.
 *
 * @param string $file Absolute path to a file.
 * @return string URL, or empty string if the path is not under wp_content_dir().
 */
function linguator_content_path_to_url( $file ) {
	if ( '' === $file || ! is_string( $file ) ) {
		return '';
	}

	$content_root = wp_normalize_path( untrailingslashit( wp_content_dir() ) );
	$normalized   = wp_normalize_path( $file );

	if ( 0 !== strpos( $normalized, $content_root ) ) {
		return '';
	}

	$relative = substr( $normalized, strlen( $content_root ) );
	$relative = '/' . ltrim( str_replace( '\\', '/', $relative ), '/' );

	return content_url( $relative );
}

/**
 * Server-side AI translation providers added by other plugins (for example from an add-on).
 *
 * Each provider sends its prompts through the WordPress AI Client, from the same AI batch endpoint Gemini uses.
 * The plugin that adds it handles its credentials and picks the registry provider and model through
 * `lmat_ai_batch_prepare_provider`.
 *
 * @since 2.2.3
 *
 * @return array<string, array> Provider key => details:
 *     - label        (string) Name shown in settings and the translation popups.
 *     - configured   (bool)   Whether it is ready to translate (account connected, license active...).
 *     - status_label (string) Status shown in the settings row.
 *     - action_label (string) Optional button text in the settings row, when it needs setting up.
 *     - icon_url     (string) Logo URL.
 *     - docs_url     (string) Optional documentation URL.
 *     - description  (string) Optional one-line description.
 *     - settings_panel (bool) Whether the provider's plugin fills a panel under its settings row. Linguator only
 *                             renders an empty mount point and fires `lmat:provider-panel-mount`; the other plugin
 *                             enqueues its own script, styles and data for it.
 */
function linguator_get_external_ai_providers() {
	global $wp_version;
	static $cache = array();

	// External providers use the WordPress AI Client, which ships with WordPress 7.0.
	if ( version_compare( (string) $wp_version, '7.0-alpha', '<' ) ) {
		return array();
	}

	// What a provider returns can depend on the user, for example its settings panel for administrators only.
	$user_id = get_current_user_id();
	if ( isset( $cache[ $user_id ] ) ) {
		return $cache[ $user_id ];
	}

	// Providers build translated labels, which need translations loaded on init. Options read earlier keep the
	// stored provider keys anyway, because the option schema does not drop unknown properties when loading.
	if ( ! did_action( 'init' ) && ! doing_action( 'init' ) ) {
		return array();
	}

	/**
	 * Filters the server-side AI translation providers added by other plugins.
	 *
	 * Keys must be lower-case provider keys that do not clash with the built-in ones.
	 *
	 * @since 2.2.3
	 *
	 * @param array<string, array> $providers Provider key => details.
	 */
	$providers = apply_filters( 'lmat_external_ai_providers', array() );
	$reserved  = array( 'google', 'chrome_local_ai', 'edge_local_ai', 'gemini', 'localAiTranslator', 'edgeLocalAiTranslator' );
	$clean     = array();

	foreach ( (array) $providers as $key => $provider ) {
		$key = sanitize_key( (string) $key );
		if ( '' === $key || in_array( $key, $reserved, true ) || ! is_array( $provider ) || empty( $provider['label'] ) ) {
			continue;
		}
		$clean[ $key ] = array_merge(
			array(
				'label'        => '',
				'configured'   => false,
				'status_label' => '',
				'action_label' => '',
				'icon_url'     => '',
				'docs_url'     => '',
				'description'  => '',
			),
			$provider
		);
		$clean[ $key ]['configured'] = (bool) $clean[ $key ]['configured'];
		// Optional: shown when Save Settings is pressed with the provider on but not set up (for example no API
		// key), and the settings are not saved. Empty lets them save anyway.
		$clean[ $key ]['setup_required_message'] = isset( $clean[ $key ]['setup_required_message'] )
			? sanitize_text_field( (string) $clean[ $key ]['setup_required_message'] )
			: '';
	}

	// Plugins add their providers while loading, so the list is only final once WordPress is initialised.
	if ( did_action( 'init' ) ) {
		$cache[ $user_id ] = $clean;
	}

	return $clean;
}

/**
 * External AI providers as the translation popups need them: no connection details, only what the provider
 * buttons show.
 *
 * @since 2.2.3
 *
 * @return array<string, array{label:string,configured:bool,icon_url:string,docs_url:string,status_label:string,settings_url:string}>
 */
function linguator_get_external_ai_providers_for_js() {
	$out = array();
	foreach ( linguator_get_external_ai_providers() as $key => $provider ) {
		$out[ $key ] = array(
			'label'        => (string) $provider['label'],
			'configured'   => (bool) $provider['configured'],
			'icon_url'     => esc_url_raw( (string) $provider['icon_url'] ),
			'docs_url'     => esc_url_raw( (string) $provider['docs_url'] ),
			'status_label' => (string) $provider['status_label'],
			'settings_url' => admin_url( 'admin.php?page=lmat_settings&tab=translation' ),
		);
	}
	return $out;
}

/**
 * Whether Linguator Pro's features run: Pro is active and has not switched them off.
 *
 * Pro switches its features off until its license is activated. Until then the free plugin lists the Pro
 * providers locked, as it does without Pro.
 *
 * @since 2.2.4
 *
 * @return bool
 */
function linguator_pro_features_active() {
	if ( ! defined( 'LINGUATOR_PRO_VERSION' ) ) {
		return false;
	}

	/**
	 * Filters whether Linguator Pro's features run.
	 *
	 * @since 2.2.4
	 *
	 * @param bool $active True while Pro's features run.
	 */
	return (bool) apply_filters( 'lmat_pro_features_active', true );
}

/**
 * License screen to link the locked Pro providers to, while Pro is active but its features are not.
 *
 * @since 2.2.4
 *
 * @return string License tab URL, or '' when Pro is not active or its features run.
 */
function linguator_pro_license_url() {
	if ( ! defined( 'LINGUATOR_PRO_VERSION' ) || linguator_pro_features_active() ) {
		return '';
	}

	return admin_url( 'admin.php?page=lmat_settings&tab=license' );
}

/**
 * Translation providers allowed in Linguator settings / workflows.
 *
 * WP &lt; 7.0: Google + Chrome only.
 * WP 7.0+: Google + Chrome + Gemini, plus any external providers.
 *
 * @return string[]
 */
function linguator_get_allowed_ai_providers() {
	$allowed = array( 'chrome_local_ai', 'edge_local_ai', 'google' );

	global $wp_version;
	if ( version_compare( (string) $wp_version, '7.0-alpha', '>=' ) ) {
		$allowed[] = 'gemini';
	}

	$allowed = array_merge( $allowed, array_keys( linguator_get_external_ai_providers() ) );

	/**
	 * Filter which AI translation providers Linguator may expose.
	 *
	 * @param string[] $allowed Provider keys.
	 */
	return array_values( array_unique( (array) apply_filters( 'linguator_allowed_ai_providers', $allowed ) ) );
}

/**
 * Whether a given AI translation provider is currently allowed.
 *
 * @param string $provider Provider key (google|chrome_local_ai|gemini).
 * @return bool
 */
function linguator_is_ai_provider_allowed( $provider ) {
	return in_array( (string) $provider, linguator_get_allowed_ai_providers(), true );
}

/**
 * Provider the translation popups pre-select, as the service key the popup scripts use.
 *
 * Reads the default saved in the translation settings (Google when none was saved) and
 * returns an empty string when that provider is not among the enabled ones.
 *
 * @param string[] $active_providers Service keys of the enabled providers (google, localAiTranslator, edgeLocalAiTranslator, gemini).
 * @return string Service key, or an empty string when nothing can be pre-selected.
 */
function linguator_get_default_ai_provider_service( array $active_providers ) {
	$services = array(
		'google'          => 'google',
		'chrome_local_ai' => 'localAiTranslator',
		'edge_local_ai'   => 'edgeLocalAiTranslator',
		'gemini'          => 'gemini',
	);
	foreach ( array_keys( linguator_get_external_ai_providers() ) as $external ) {
		$services[ $external ] = $external;
	}
	$setting  = 'google';

	if ( function_exists( 'LMAT' ) && property_exists( LMAT(), 'options' ) && isset( LMAT()->options['ai_translation_configuration']['default_provider'] ) ) {
		$setting = (string) LMAT()->options['ai_translation_configuration']['default_provider'];
	}

	if ( isset( $services[ $setting ] ) && in_array( $services[ $setting ], $active_providers, true ) ) {
		return $services[ $setting ];
	}

	return '';
}

/**
 * Shared Cool Plugins CPFM opt-in choice (same category as LocoAI / AutoPoly).
 *
 * Falls back to the legacy `cpfm_opt_in_choice_lmat` option and migrates it once.
 *
 * @return string|false `yes`, `no`, or false if the user has not chosen yet.
 */
function linguator_get_cpfm_opt_in_choice() {
	$choice = get_option( 'cpfm_opt_in_choice_cool_translations' );

	if ( false !== $choice ) {
		return $choice;
	}

	$legacy = get_option( 'cpfm_opt_in_choice_lmat' );
	if ( false !== $legacy ) {
		update_option( 'cpfm_opt_in_choice_cool_translations', $legacy );
		return $legacy;
	}

	return false;
}

/**
 * Enqueue shared DataTables + custom data-table assets (single handles for all admin screens).
 *
 * @return string Script handle used for wp_localize_script (lmat-custom-data-table).
 */
function linguator_enqueue_datatable_assets() {
	wp_enqueue_script(
		'lmat-datatable-script',
		plugins_url( 'admin/assets/js/dataTables.min.js', LINGUATOR_ROOT_FILE ),
		array(),
		LINGUATOR_VERSION,
		true
	);

	wp_enqueue_style(
		'lmat-custom-data-table',
		plugins_url( 'admin/assets/css/lmat-custom-data-table.min.css', LINGUATOR_ROOT_FILE ),
		array(),
		LINGUATOR_VERSION
	);

	wp_enqueue_script(
		'lmat-custom-data-table',
		plugins_url( 'admin/assets/js/lmat-custom-data-table.js', LINGUATOR_ROOT_FILE ),
		array( 'lmat-datatable-script' ),
		LINGUATOR_VERSION,
		true
	);

	return 'lmat-custom-data-table';
}

/**
 * Enqueues a JavaScript file from Linguator's build directory.
 *
 * @param string   $name         Script filename without the extension.
 * @param string[] $dependencies Optional registered script dependencies.
 * @param array    $args         Optional script loading strategies.
 * @param string   $prefix       Optional script-handle prefix.
 * @return void
 *
 * @phpstan-param non-empty-string $name
 */
function linguator_enqueue_script( string $name, array $dependencies = array(), array $args = array(), string $prefix = 'lmat-' ): void {
	linguator_register_script( $name, $dependencies, $args, $prefix );
	wp_scripts()->enqueue( $prefix . $name );
}

/**
 * Registers a JavaScript file from Linguator's build directory.
 *
 * @param string   $name         Script filename without the extension.
 * @param string[] $dependencies Optional registered script dependencies.
 * @param array    $args         Optional script loading strategies.
 * @param string   $prefix       Optional script-handle prefix.
 * @return void
 *
 * @phpstan-param non-empty-string $name
 */
function linguator_register_script( string $name, array $dependencies = array(), array $args = array(), string $prefix = 'lmat-' ): void {
	$suffix  = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
	$src     = plugins_url( "admin/assets/js/build/{$name}{$suffix}.js", LINGUATOR_ROOT_FILE );

	if ( '' === $src ) {
		return;
	}

	$version = WP_DEBUG ? time() : LINGUATOR_VERSION;

	wp_register_script( $prefix . $name, $src, array_filter( $dependencies ), (string) $version, $args );
}

/**
 * Enqueues a stylesheet from Linguator's build directory.
 *
 * @param string   $name         Stylesheet filename without the extension.
 * @param string[] $dependencies Optional registered stylesheet dependencies.
 * @param string   $prefix       Optional stylesheet-handle prefix.
 * @return void
 *
 * @phpstan-param non-empty-string $name
 */
function linguator_enqueue_style( string $name, array $dependencies = array(), string $prefix = 'lmat-' ): void {
	linguator_register_style( $name, $dependencies, $prefix );
	wp_styles()->enqueue( $prefix . $name );
}

/**
 * Registers a stylesheet from Linguator's build directory.
 *
 * @param string   $name         Stylesheet filename without the extension.
 * @param string[] $dependencies Optional registered stylesheet dependencies.
 * @param string   $prefix       Optional stylesheet-handle prefix.
 * @return void
 *
 * @phpstan-param non-empty-string $name
 */
function linguator_register_style( string $name, array $dependencies = array(), string $prefix = 'lmat-' ): void {
	$suffix  = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
	$src     = plugins_url( "admin/assets/css/build/{$name}{$suffix}.css", LINGUATOR_ROOT_FILE );

	if ( '' === $src ) {
		return;
	}

	$version = WP_DEBUG ? time() : LINGUATOR_VERSION;

	wp_register_style( $prefix . $name, $src, $dependencies, (string) $version );
}

/**
 * Status of LocoAI (free or Pro) for the settings sidebar card.
 *
 * States:
 * - hidden:    Loco Translate (the parent plugin) is not installed, so the card is not shown.
 * - activated: LocoAI free or Pro is active.
 * - activate:  LocoAI is installed but inactive (Pro is preferred over free).
 * - install:   Neither LocoAI free nor Pro is installed.
 *
 * is_pro is true when the LocoAI found (active or installed) is the Pro version.
 *
 * @return array{state:string,plugin_file:string,loco_file:string,loco_active:bool,is_pro:bool}
 */
function linguator_get_locoai_plugin_status() {
	if ( ! function_exists( 'get_plugins' ) || ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$plugins = get_plugins();

	// Exact main file first, then any plugin file inside the same folder.
	$find = static function ( $plugin_file ) use ( $plugins ) {
		if ( isset( $plugins[ $plugin_file ] ) ) {
			return $plugin_file;
		}

		$plugin_dir = trailingslashit( dirname( $plugin_file ) );
		foreach ( array_keys( $plugins ) as $candidate ) {
			if ( 0 === strpos( (string) $candidate, $plugin_dir ) ) {
				return (string) $candidate;
			}
		}

		return '';
	};

	$loco_file = $find( 'loco-translate/loco.php' );
	$free_file = $find( 'automatic-translator-addon-for-loco-translate/automatic-translator-addon-for-loco-translate.php' );
	$pro_file  = $find( 'loco-automatic-translate-addon-pro/loco-automatic-translate-addon-pro.php' );

	$free_active = '' !== $free_file && is_plugin_active( $free_file );
	$pro_active  = '' !== $pro_file && is_plugin_active( $pro_file );

	$active = $free_active || $pro_active;

	if ( '' === $loco_file ) {
		$state       = 'hidden';
		$plugin_file = '';
	} elseif ( $active ) {
		$state       = 'activated';
		$plugin_file = $pro_active ? $pro_file : $free_file;
	} elseif ( '' !== $pro_file ) {
		$state       = 'activate';
		$plugin_file = $pro_file;
	} elseif ( '' !== $free_file ) {
		$state       = 'activate';
		$plugin_file = $free_file;
	} else {
		$state       = 'install';
		$plugin_file = '';
	}

	return array(
		'state'       => $state,
		'plugin_file' => $plugin_file,
		'loco_file'   => $loco_file,
		'loco_active' => '' !== $loco_file && is_plugin_active( $loco_file ),
		'is_pro'      => '' !== $pro_file && $plugin_file === $pro_file,
	);
}

/**
 * Settings tabs whose main column is printed by PHP instead of the React settings app.
 *
 * The React app still draws the page layout and the shared sidebar around these tabs, so a
 * tab added by another plugin (the Linguator Pro License tab, for one) gets the same sidebar
 * as the built-in tabs without copying it. For each slug, the settings page fires:
 * - "lmat_settings_tab_notices_{$tab}": printed above both columns.
 * - "lmat_settings_tab_content_{$tab}": printed in the main column, next to the sidebar.
 *
 * Other plugins can test for this function to know the slot exists.
 *
 * @return string[] Tab slugs.
 */
function linguator_get_settings_server_tabs() {
	/**
	 * Filters the settings tabs rendered by PHP inside the React settings layout.
	 *
	 * @param string[] $tabs Tab slugs, e.g. array( 'license' ).
	 */
	$tabs = apply_filters( 'lmat_settings_server_tabs', array() );

	if ( ! is_array( $tabs ) ) {
		return array();
	}

	return array_values( array_unique( array_filter( array_map( 'sanitize_key', $tabs ) ) ) );
}
