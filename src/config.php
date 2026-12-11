<?php
/**
 * Icon Manager config.php
 *
 * This file exists only as a template for the Icon Manager settings.
 * It does nothing on its own.
 *
 * Don't edit this file, instead copy it to 'craft/config' as 'icon-manager.php'
 * and make your changes there to override default settings.
 *
 * Once copied to 'craft/config', this file will be multi-environment aware as
 * well, so you can have different settings groups for each environment, just as
 * you do for 'general.php'
 *
 * @since 1.0.0
 */


return [
    // Global settings
    '*' => [
        // ========================================
        // GENERAL SETTINGS
        // ========================================
        // Basic plugin configuration and paths

        'pluginName' => 'Icon Manager',
        'iconSetsPath' => '@root/icons',
        // Optional defaults for new asset-volume sets; existing sets keep their own source.
        // 'iconSetsVolumeUid' => null,
        // 'iconSetsFolderUid' => null, // Null uses the selected volume root.
        'logLevel' => 'error',             // Options: 'debug', 'info', 'warning', 'error'


        // ========================================
        // ICON TYPES
        // ========================================
        // Enable/disable specific icon set types

        'enabledIconTypes' => [
            'svg-folder' => true,
            'svg-sprite' => true,
            'font-awesome' => false,
            'material-icons' => false,
            'web-font' => false,
        ],


        // ========================================
        // INTERFACE SETTINGS
        // ========================================
        // Control panel interface options

        'itemsPerPage' => 100,                // Items per page in CP (10-500)


        // ========================================
        // CACHE SETTINGS
        // ========================================
        // Icon caching configuration

        // Cache Storage Method
        // 'file' = File system (default, single server)
        // 'redis' or 'craft' = Craft application cache (portable shared storage)
        'cacheStorageMethod' => 'file',

        'enableCache' => true,
        'cacheDuration' => 86400,             // 24 hours


        // ========================================
        // BASE PLUGIN OVERRIDES
        // ========================================
        // These settings override lindemannrock-base defaults for this plugin only.
        // Global defaults: config/lindemannrock-base.php
        // To customize globally: copy to config/lindemannrock-base.php

        /**
         * Date/time formatting overrides
         * Override base plugin date/time display settings for this plugin
         * Defaults: from config/lindemannrock-base.php
         */
        // 'timeFormat' => '24',      // '12' (AM/PM) or '24' (military)
        // 'monthFormat' => 'short',  // 'numeric' (01), 'short' (Jan), 'long' (January)
        // 'dateOrder' => 'dmy',      // 'dmy', 'mdy', 'ymd'
        // 'dateSeparator' => '/',    // '/', '-', '.'
        // 'showSeconds' => false,    // Show seconds in time display
    ],

    // Dev environment settings
    'dev' => [
        'iconSetsPath' => '@root/icons',
        'logLevel' => 'info',                 // More detailed logging in development
        'enabledIconTypes' => [
            'svg-folder' => true,
            'svg-sprite' => true,
            'font-awesome' => true,
            'material-icons' => true,
            'web-font' => true,
        ],
        'enableCache' => true,
        'cacheDuration' => 3600,              // 1 hour
    ],

    // Staging environment settings
    'staging' => [
        'iconSetsPath' => '@webroot/dist/assets/icons',
        'logLevel' => 'warning',              // Moderate logging for staging
        'enableCache' => true,
        'cacheDuration' => 86400,             // 1 day
    ],

    // Production environment settings
    'production' => [
        'iconSetsPath' => '@webroot/dist/assets/icons',
        'logLevel' => 'error',                // Minimal logging in production
        'enabledIconTypes' => [
            'svg-folder' => true,
            'svg-sprite' => false,            // Beta
            'font-awesome' => false,          // Beta
            'material-icons' => false,        // Beta
            'web-font' => false,              // Beta
        ],
        'cacheStorageMethod' => 'craft',      // Use Craft's configured application cache
        'enableCache' => true,
        'cacheDuration' => 604800,            // 7 days
    ],
];
