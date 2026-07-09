<?php
defined( 'ABSPATH' ) || exit;

/**
 * Click tracker – handles AJAX requests for click tracking.
 *
 * Flow:
 *   1. ALI_Replacer embeds data-ali-id="N" on every inserted <a>.
 *   2. Front-end JS intercepts the click, fires an AJAX request (no-priv).
 *   3. This class validates and logs the click via ALI_DB::log_click().
 */
class ALI_Click_Tracker {

    public static function init(): void {
        // Enqueue tracking script on front end.
        add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_script' ] );

        // AJAX handler (logged-in and anonymous visitors).
        add_action( 'wp_ajax_ali_track_click',        [ __CLASS__, 'handle_ajax' ] );
        add_action( 'wp_ajax_nopriv_ali_track_click', [ __CLASS__, 'handle_ajax' ] );
    }

    public static function enqueue_script(): void {
        wp_enqueue_script(
            'ali-tracker',
            ALI_PLUGIN_URL . 'assets/js/tracker.js',
            [],
            ALI_VERSION,
            true
        );

        wp_localize_script( 'ali-tracker', 'aliTracker', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'ali_track' ),
        ] );
    }

    /** AJAX endpoint: log a click. */
    public static function handle_ajax(): void {
        // Verify nonce.
        if ( ! check_ajax_referer( 'ali_track', 'nonce', false ) ) {
            wp_send_json_error( 'invalid_nonce', 403 );
        }

        $link_id = isset( $_POST['link_id'] ) ? absint( $_POST['link_id'] ) : 0;
        $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

        if ( ! $link_id ) {
            wp_send_json_error( 'missing_link_id', 400 );
        }

        ALI_DB::log_click( $link_id, $post_id );
        wp_send_json_success();
    }
}
