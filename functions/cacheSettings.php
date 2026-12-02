<?php


namespace AlphaAlpaka\Defaults;

use function Env\env;

/**
 * Class CacheSettings
 *
 * Utility Class to handle Cache management and custom URL-based cache clearing.
 */
class CacheSettings
{
    // Constants for cache-clearing parameters
    private const CLEAR_CACHE_PARAMETER = 'clearcache';

    // Alter, öffentlich bekannter Key - gilt nur, solange die .env keinen CLEAR_CACHE_KEY
    // setzt, damit bestehende Deploys nicht brechen.
    private const FALLBACK_CLEAR_CACHE_KEY = 'qwd12e12r23f23f';

    /**
     * Initializes the cache settings
     */
    public static function initialize()
    {
        // disables caching on development and staging envs (if WP_CACHE is not already defined)
        if (env('WP_ENV') !== 'production' && !defined('WP_CACHE')) {
            define('WP_CACHE', false);
        }
    }

    /**
     * Deactivates caching plugins if ENV is not production.
     */

    public static function deactivateCachingPlugins()
    {
        $pluginsToDisable = array(
            'autoptimize/autoptimize.php',
            'wp-rocket/wp-rocket.php',
            'redis-cache/redis-cache.php',
        );

        disablePlugins($pluginsToDisable);
    }

    /**
     * Clears the WP Rocket Cache if the required functions are available.
     *
     * @return bool True if the cache was cleared, false if WP Rocket is unavailable.
     */
    public static function clearWPRocketCache()
    {
        if (
            !function_exists('rocket_clean_domain') ||
            !function_exists('rocket_clean_minify')
        ) {
            return false;
        }

        rocket_clean_domain();
        rocket_clean_minify();

        return true;
    }

    /**
     * Clears the Comet Cache if the plugin is active.
     *
     * @return bool True if the cache was cleared, false if Comet Cache is unavailable.
     */
    public static function clearCometCache()
    {
        // Die API-Klasse gibt es nur, solange Comet Cache aktiv ist.
        if (!class_exists('comet_cache')) {
            return false;
        }

        // wipe() statt clear(): clear() leert nur den Host der aktuellen Anfrage.
        \comet_cache::wipe();

        return true;
    }

    /**
     * Clears the compiled Blade views.
     *
     * They survive a deploy, so without this the previously compiled version keeps
     * being rendered and template changes only show up much later.
     *
     * @return int Number of deleted files.
     */
    public static function clearCompiledViews()
    {
        $compiled = null;

        // Acorn knows its own path - do not guess it here.
        if (function_exists('Roots\\app')) {
            try {
                $compiled = \Roots\app('config')->get('view.compiled');
            } catch (\Throwable $e) {
                $compiled = null;
            }
        }

        if (!is_string($compiled) || $compiled === '') {
            $compiled = WP_CONTENT_DIR . '/cache/acorn/framework/views';
        }

        if (!is_dir($compiled)) {
            return 0;
        }

        $cleared = 0;

        foreach (glob(rtrim($compiled, '/') . '/*.php') ?: [] as $file) {
            if (@unlink($file)) {
                $cleared++;
            }
        }

        return $cleared;
    }

    /**
     * Checks the URL parameter to clear the page cache (WP Rocket or Comet Cache) and triggers cache clearing.
     *
     * @return void
     */
    public static function addURLToPurgeCache()
    {
        // Check if the custom parameter exists and matches the key
        if (isset($_GET[self::CLEAR_CACHE_PARAMETER])) {
            // Der Key gehört in die .env - dieses Repo ist öffentlich.
            $key = env('CLEAR_CACHE_KEY') ?: self::FALLBACK_CLEAR_CACHE_KEY;
            $given = wp_unslash($_GET[self::CLEAR_CACHE_PARAMETER]);

            // 403 statt still weiterrendern, sonst merkt ein Deploy mit altem Key nicht,
            // dass nichts geleert wurde.
            if (!is_string($key) || !is_string($given) || !hash_equals($key, $given)) {
                wp_die('Cache clear denied.', 'Forbidden', ['response' => 403]);
            }

            self::clearCompiledViews();

            // Ein persistenter Object Cache (z. B. Redis) überlebt sonst den Deploy. Vor dem
            // Rocket-Purge, damit das Preload schon mit frischen Daten rendert.
            wp_cache_flush();

            if (self::clearWPRocketCache()) {
                return;
            }

            try {
                if (self::clearCometCache()) {
                    return;
                }
            } catch (\Throwable $e) {
                // Kein Fatal Error samt Recovery-Mail an die Admin-Adresse, Details nur ins Log.
                error_log('aa-wp-defaults: Comet Cache could not be wiped: ' . $e->getMessage());
                wp_die(
                    'Cache clear failed: Comet Cache could not be wiped.',
                    'Cache clear failed',
                    ['response' => 500]
                );
            }

            // Auf Staging/Dev sind die Cache-Plugins absichtlich deaktiviert - nur auf Production
            // ist ein wirkungsloser Purge ein Fehler, den der Deploy sehen muss.
            if (env('WP_ENV') === 'production') {
                wp_die(
                    'Cache clear failed: neither WP Rocket nor Comet Cache is active.',
                    'Cache clear failed',
                    ['response' => 500]
                );
            }
        }
    }
}

// Initialize the CacheSettings class and add the custom URL parameter functionality.
add_action('init', function () {
    CacheSettings::initialize();
    CacheSettings::addURLToPurgeCache();
});
