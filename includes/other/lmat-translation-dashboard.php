<?php
namespace Linguator\Includes\Other;

if(!defined('ABSPATH')){
    exit;
}

require_once __DIR__ . '/class-cpt-translation-stats.php';

/**
 * Dashboard
 * 
 * example:
 * 
 * Dashbord initialize
 * if(!class_exists('Linguator_Translation_Dashboard')){
 * $dashboard=Linguator_Translation_Dashboard::get_instance();
 * }
 * 
 * Store options
 * if(class_exists('Linguator_Translation_Dashboard')){
 *  Linguator_Translation_Dashboard::store_options(
 *      'prefix', // Required plugin prefix
 *      'unique_key',// Optional unique key is used to update the data based on post/page id or plugin/themes name
 *      'update', // Optional preview string count or character count update or replace
 *      array(
 *           'post/page or theme/plugin name' => 'name or id',
 *          'post_title (optional)' => 'Post Title',
 *          'service_provider' => 'google', // don't change this key
 *          'source_language' => 'en', // don't change this key
 *          'target_language' => 'fr', // don't change this key
 *          'time_taken' => '10', // don't change this key
 *          'string_count'=>10, 
 *          'character_count'=>100, 
 *          'date_time' => date('Y-m-d H:i:s'),
 *      ) // Required data array
 *  );
 * }
 * 
 * Add Tabs
 * add_filter('Linguator_Translation_Dashboard_tabs', function($tabs){
 *  $tabs[]=array(
 *      'prefix'=>'tab_name', // Required
 *      'tab_name'=>'Tab Name', // Required
 *      'columns'=>array(
 *          'post_id or plugin_name'=>'Post Id or Plugin Name',
 *          'post_title (optional)'=>'Post Title',
 *          'string_count'=>'String Count',
 *           'character_count'=>'Character Count',
 *           'service_provider'=>'Service Provider',
 *           'time_taken'=>'Time Taken',
 *           'date_time'=>'Date Time',
 *      ) // columns Required
 *  );
 *  return $tabs;
 * });
 * 
 * Display review notice
 * if(class_exists('Linguator_Translation_Dashboard')){
 *  Linguator_Translation_Dashboard::review_notice(
 *      'prefix', // Required
 *      'plugin_name', // Required
 *      'url', // Required
 *      'icon' // Optional
 *  );
 * }
 * 
 * Get translation data
 * if(class_exists('Linguator_Translation_Dashboard')){
 *  Linguator_Translation_Dashboard::get_translation_data(
 *      'prefix', // Required
 *      array(
 *          'editor_type' => 'gutenberg', // optional return data based on editor type
 *          'post_id' => '123', // optional return data based on post id
 *      ) // Optional
 *  );
 * }
 */

if(!class_exists('Linguator_Translation_Dashboard')){
    class Linguator_Translation_Dashboard{

        /**
         * Post/term meta key marking objects translated by Linguator (used for the unique count).
         */
        const OBJECT_META = '_cpt_stats_translated';

        /**
         * Init
         * @var object
         */
        private static $init;

        /**
         * Tabs data
         * @var array
         */
        private $tabs_data=array();

        /**
         * Instance
         * @return object
         */
        public static function get_instance(){
            if(!isset(self::$init)){
                self::$init = new self();
            }
            return self::$init;
        }

        public function __construct(){
            add_action('admin_init', array(__CLASS__, 'maybe_migrate'), 20, 0);
        }

        /**
         * Move Linguator's old statistics rows into the shared statistics option.
         *
         * @return void
         */
        public static function maybe_migrate(){
            \CPT_Translation_Stats::maybe_migrate('lmat', LINGUATOR_VERSION);
        }

        /**
         * Add a finished translation to the translation statistics.
         *
         * @param string $prefix     Stats prefix.
         * @param string $unique_key Unused, kept for existing callers.
         * @param string $old_data   Unused, kept for existing callers.
         * @param array  $data       Translation data; string_count and character_count are required.
         * @return void
         */
        public static function store_options($prefix='', $unique_key='', $old_data='update', array $data = array()){
            if(empty($prefix) || !isset($data['string_count']) || !isset($data['character_count'])){
                return;
            }

            $object_id = isset($data['post_id']) ? absint($data['post_id']) : 0;
            $is_term   = isset($data['editor_type']) && 'taxonomy' === $data['editor_type'];
            $taxonomy  = '';

            if($is_term){
                $term     = $object_id > 0 ? get_term($object_id) : null;
                $taxonomy = $term instanceof \WP_Term ? $term->taxonomy : (isset($data['taxonomy']) ? (string) $data['taxonomy'] : '');
            }

            \CPT_Translation_Stats::record(
                $prefix,
                array(
                    'provider'         => isset($data['service_provider']) ? (string) $data['service_provider'] : '',
                    'mode'             => isset($data['mode']) ? (string) $data['mode'] : 'unknown',
                    'editor'           => isset($data['editor_type']) ? (string) $data['editor_type'] : '',
                    'object_id'        => $object_id,
                    'object_kind'      => $is_term ? 'term' : 'post',
                    'object_type'      => $is_term ? 'taxonomy' : '',
                    'taxonomy'         => $taxonomy,
                    'source_language'  => isset($data['source_language']) ? (string) $data['source_language'] : '',
                    'target_language'  => isset($data['target_language']) ? (string) $data['target_language'] : '',
                    'characters'       => absint($data['character_count']),
                    'words'            => isset($data['word_count']) ? absint($data['word_count']) : 0,
                    'strings'          => absint($data['string_count']),
                    'duration_seconds' => isset($data['time_taken']) ? absint($data['time_taken']) : 0,
                )
            );
        }

        /**
         * Get the translation totals of a plugin.
         *
         * @param string $prefix     Stats prefix.
         * @param array  $key_exists Unused, kept for existing callers.
         * @return array
         */
        public static function get_translation_data($prefix, $key_exists=array()){
            $summary = \CPT_Translation_Stats::get_summary($prefix);

            return array(
                'prefix' => sanitize_key($prefix),
                'total_string_count' => $summary['strings'],
                'total_character_count' => $summary['characters'],
                'total_time_taken' => $summary['duration_seconds'],
                'total_pages' => $summary['unique_objects'],
                // Another plugin can have loaded an older copy of the class without this method.
                'service_providers' => is_callable(array('CPT_Translation_Stats', 'get_used_providers')) ? \CPT_Translation_Stats::get_used_providers($prefix) : array(),
            );
        }
    }

    \CPT_Translation_Stats::set_object_meta( 'lmat', Linguator_Translation_Dashboard::OBJECT_META );
}
