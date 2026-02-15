<?php

/**
 * Uninstall script for Wordpress PWA App
 * 
 * This file is executed when the plugin is deleted from WordPress.
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin options
delete_option('wppwa_settings');

// Clear any cached data
wp_cache_flush();
