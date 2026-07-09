<?php
defined( 'ABSPATH' ) || exit;

/**
 * Admin controller – registers menu pages and dispatches actions.
 */
class ALI_Admin {

    public static function init(): void {
        add_action( 'admin_menu',            [ __CLASS__, 'register_menu' ] );
        add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ] );
        add_action( 'admin_init',            [ __CLASS__, 'handle_actions' ] );
        add_action( 'wp_ajax_ali_delete_link', [ __CLASS__, 'ajax_delete_link' ] );
        add_action( 'wp_ajax_ali_bulk_delete_links', [ __CLASS__, 'ajax_bulk_delete_links' ] );
        add_filter( 'admin_footer_text',     [ __CLASS__, 'admin_footer' ] );
    }

    // ── Menu ──────────────────────────────────────────────────────────────────

    public static function register_menu(): void {
        add_menu_page(
            __( 'Affiliate Links', 'affiliate-links-inserter' ),
            __( 'Affiliate Links', 'affiliate-links-inserter' ),
            'manage_options',
            'ali-links',
            [ __CLASS__, 'page_links' ],
            'dashicons-admin-links',
            58
        );
        add_submenu_page( 'ali-links', __( 'All Links',     'affiliate-links-inserter' ), __( 'All Links',     'affiliate-links-inserter' ), 'manage_options', 'ali-links',          [ __CLASS__, 'page_links' ] );
        add_submenu_page( 'ali-links', __( 'Add New',       'affiliate-links-inserter' ), __( 'Add New',       'affiliate-links-inserter' ), 'manage_options', 'ali-add-link',       [ __CLASS__, 'page_edit_link' ] );
        add_submenu_page( 'ali-links', __( 'Statistics',    'affiliate-links-inserter' ), __( 'Statistics',    'affiliate-links-inserter' ), 'manage_options', 'ali-stats',          [ __CLASS__, 'page_stats' ] );
        add_submenu_page( 'ali-links', __( 'Import/Export', 'affiliate-links-inserter' ), __( 'Import/Export', 'affiliate-links-inserter' ), 'manage_options', 'ali-import-export',  [ __CLASS__, 'page_import_export' ] );
        add_submenu_page( 'ali-links', __( 'Airtable Sync', 'affiliate-links-inserter' ), __( 'Airtable Sync', 'affiliate-links-inserter' ), 'manage_options', 'ali-airtable',       [ __CLASS__, 'page_airtable' ] );
        add_submenu_page( 'ali-links', __( 'Settings',      'affiliate-links-inserter' ), __( 'Settings',      'affiliate-links-inserter' ), 'manage_options', 'ali-settings',       [ __CLASS__, 'page_settings' ] );
    }

    // ── Assets ────────────────────────────────────────────────────────────────

    public static function enqueue_assets( string $hook ): void {
        if ( strpos( $hook, 'ali-' ) === false && strpos( $hook, 'affiliate' ) === false ) {
            return;
        }
        wp_enqueue_style(  'ali-admin', ALI_PLUGIN_URL . 'assets/css/admin.css', [], ALI_VERSION );
        wp_enqueue_script( 'ali-admin', ALI_PLUGIN_URL . 'assets/js/admin.js', [ 'jquery' ], ALI_VERSION, true );
        wp_localize_script( 'ali-admin', 'aliAdmin', [
            'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
            'nonce'             => wp_create_nonce( 'ali_admin' ),
            'confirmDelete'     => __( 'Delete this link and all its click data?', 'affiliate-links-inserter' ),
            'confirmBulkDelete' => __( 'Delete %d selected link(s) and all their click data?', 'affiliate-links-inserter' ),
            'selectedText'      => __( 'selected', 'affiliate-links-inserter' ),
        ] );
    }

    // ── Action dispatcher ─────────────────────────────────────────────────────

    public static function handle_actions(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $action = $_REQUEST['ali_action'] ?? '';

        switch ( $action ) {

            case 'save_link':
                check_admin_referer( 'ali_save_link' );
                $id = ALI_DB::save_link( $_POST );
                wp_cache_delete( 'ali_active_links', 'ali' );
                wp_safe_redirect( add_query_arg( [ 'page' => 'ali-links', 'saved' => 1 ], admin_url( 'admin.php' ) ) );
                exit;

            case 'export_csv':
                check_admin_referer( 'ali_export' );
                ALI_Import_Export::export();
                break;

            case 'import_csv':
                check_admin_referer( 'ali_import' );
                if ( ! empty( $_FILES['ali_csv']['tmp_name'] ) ) {
                    $res = ALI_Import_Export::import( $_FILES['ali_csv']['tmp_name'] );
                    wp_cache_delete( 'ali_active_links', 'ali' );
                    $qs = http_build_query( [
                        'page'     => 'ali-import-export',
                        'imported' => $res['inserted'],
                        'skipped'  => $res['skipped'],
                    ] );
                    wp_safe_redirect( admin_url( 'admin.php?' . $qs ) );
                    exit;
                }
                break;

            case 'save_airtable_settings':
                check_admin_referer( 'ali_airtable_settings' );
                ALI_Airtable::save_settings( $_POST );
                wp_safe_redirect( add_query_arg( [ 'page' => 'ali-airtable', 'saved' => 1 ], admin_url( 'admin.php' ) ) );
                exit;

            case 'airtable_sync_now':
                check_admin_referer( 'ali_airtable_sync_now' );
                $purge = ! empty( $_POST['purge_before_sync'] );
                $res   = ALI_Airtable::sync( true, $purge );
                if ( ! empty( $res['debug'] ) ) {
                    set_transient( 'ali_sync_debug_' . get_current_user_id(), $res['debug'], 300 );
                }
                $qs = http_build_query( [
                    'page'   => 'ali-airtable',
                    'synced' => $res['synced'],
                    'purged' => $res['purged'] ?? 0,
                    'errors' => implode( '|', $res['errors'] ),
                ] );
                wp_safe_redirect( admin_url( 'admin.php?' . $qs ) );
                exit;

            case 'save_settings':
                check_admin_referer( 'ali_save_settings' );
                $settings = [
                    'run_on_archives' => isset( $_POST['run_on_archives'] ) ? 1 : 0,
                    'case_sensitive'  => isset( $_POST['case_sensitive'] )  ? 1 : 0,
                ];
                update_option( 'ali_settings', $settings );
                wp_safe_redirect( add_query_arg( [ 'page' => 'ali-settings', 'saved' => 1 ], admin_url( 'admin.php' ) ) );
                exit;
        }
    }

    // ── AJAX: delete link ─────────────────────────────────────────────────────

    public static function ajax_delete_link(): void {
        check_ajax_referer( 'ali_admin', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'forbidden', 403 );
        }
        $id = absint( $_POST['id'] ?? 0 );
        if ( $id ) {
            ALI_DB::delete_link( $id );
            wp_cache_delete( 'ali_active_links', 'ali' );
        }
        wp_send_json_success();
    }

    /** AJAX: bulk delete links. */
    public static function ajax_bulk_delete_links(): void {
        check_ajax_referer( 'ali_admin', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'forbidden', 403 );
        }
        $ids = array_filter( array_map( 'absint', (array) ( $_POST['ids'] ?? [] ) ) );
        foreach ( $ids as $id ) {
            ALI_DB::delete_link( $id );
        }
        if ( ! empty( $ids ) ) {
            wp_cache_delete( 'ali_active_links', 'ali' );
        }
        wp_send_json_success( [ 'deleted' => count( $ids ) ] );
    }

    // ── Pages ─────────────────────────────────────────────────────────────────

    public static function page_links(): void {
        require ALI_PLUGIN_DIR . 'admin/views/view-links.php';
    }
    public static function page_edit_link(): void {
        require ALI_PLUGIN_DIR . 'admin/views/view-edit-link.php';
    }
    public static function page_stats(): void {
        require ALI_PLUGIN_DIR . 'admin/views/view-stats.php';
    }
    public static function page_import_export(): void {
        require ALI_PLUGIN_DIR . 'admin/views/view-import-export.php';
    }
    public static function page_airtable(): void {
        require ALI_PLUGIN_DIR . 'admin/views/view-airtable.php';
    }
    public static function page_settings(): void {
        require ALI_PLUGIN_DIR . 'admin/views/view-settings.php';
    }

    public static function admin_footer( string $text ): string {
        $screen = get_current_screen();
        if ( ! $screen || ( strpos( $screen->base, 'ali-' ) === false && strpos( $screen->base, 'affiliate' ) === false ) ) {
            return $text;
        }
        return 'If you find this plugin useful and want to support its development — <a href="https://l.palik.it/kawa" target="_blank" rel="noopener">Buy me a coffee ☕</a>';
    }
}
