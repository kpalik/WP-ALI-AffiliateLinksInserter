<?php
/**
 * Plugin Name: Affiliate Links Inserter
 * Plugin URI:  https://example.com/affiliate-links-inserter
 * Description: Automatically inserts affiliate links into your content based on keywords. Includes click statistics, import/export, and Airtable integration.
 * Version:     1.0.0
 * Author:      Your Name
 * License:     GPL-2.0+
 * Text Domain: affiliate-links-inserter
 * Domain Path: /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'ALI_VERSION',     '1.0.0' );
define( 'ALI_PLUGIN_FILE', __FILE__ );
define( 'ALI_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'ALI_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'ALI_TABLE_LINKS', 'ali_links' );
define( 'ALI_TABLE_CLICKS','ali_clicks' );

// ── Autoload ──────────────────────────────────────────────────────────────────
require_once ALI_PLUGIN_DIR . 'includes/class-ali-db.php';
require_once ALI_PLUGIN_DIR . 'includes/class-ali-replacer.php';
require_once ALI_PLUGIN_DIR . 'includes/class-ali-click-tracker.php';
require_once ALI_PLUGIN_DIR . 'includes/class-ali-import-export.php';
require_once ALI_PLUGIN_DIR . 'includes/class-ali-airtable.php';
require_once ALI_PLUGIN_DIR . 'admin/class-ali-admin.php';

// ── Activation / Deactivation ────────────────────────────────────────────────
register_activation_hook(   __FILE__, [ 'ALI_DB', 'install' ] );
register_deactivation_hook( __FILE__, [ 'ALI_DB', 'deactivate' ] );

// ── Boot ──────────────────────────────────────────────────────────────────────
add_action( 'plugins_loaded', function () {
    load_plugin_textdomain( 'affiliate-links-inserter', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

    // Run DB upgrade if version changed (e.g. new column added).
    if ( get_option( 'ali_db_version' ) !== ALI_VERSION ) {
        ALI_DB::install();
        update_option( 'ali_db_version', ALI_VERSION );
    }

    ALI_Replacer::init();
    ALI_Click_Tracker::init();
    if ( is_admin() ) {
        ALI_Admin::init();
    }
} );
