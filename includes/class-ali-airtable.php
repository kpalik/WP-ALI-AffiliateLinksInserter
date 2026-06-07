<?php
defined( 'ABSPATH' ) || exit;

/**
 * Airtable integration.
 *
 * Settings stored in wp_options under 'ali_airtable':
 *   api_key      – Personal Access Token (starts with "pat…")
 *   base_id      – e.g. "appXXXXXXXXXXXXXX"
 *   table_name   – table name or ID, e.g. "AffiliateLinks"
 *   field_keywords   – Airtable field name that holds comma-separated keywords
 *   field_url        – Airtable field name for the destination URL
 *   field_label      – (optional) field name for link text label
 *   field_nofollow   – (optional) checkbox / boolean field
 *   field_new_tab    – (optional) checkbox / boolean field
 *   field_max        – (optional) number field for max_per_post
 *   field_active     – (optional) checkbox / boolean field
 *   field_require_at – (optional) checkbox / boolean field
 *   sync_interval    – cron interval: 'hourly', 'twicedaily', 'daily', or '0' to disable
 */
class ALI_Airtable {

    const OPTION_KEY   = 'ali_airtable';
    const CRON_HOOK    = 'ali_airtable_sync';
    const API_BASE_URL = 'https://api.airtable.com/v0/';

    // ── Public API ────────────────────────────────────────────────────────────

    /** Return current Airtable settings. */
    public static function get_settings(): array {
        return (array) get_option( self::OPTION_KEY, [] );
    }

    /** Persist Airtable settings and reschedule cron. */
    public static function save_settings( array $raw ): void {
        $settings = [
            'api_key'          => sanitize_text_field( $raw['api_key'] ?? '' ),
            'base_id'          => sanitize_text_field( $raw['base_id'] ?? '' ),
            'table_name'       => sanitize_text_field( $raw['table_name'] ?? '' ),
            'field_keywords'   => sanitize_text_field( $raw['field_keywords'] ?? 'Keywords' ),
            'field_url'        => sanitize_text_field( $raw['field_url'] ?? 'URL' ),
            'field_label'      => sanitize_text_field( $raw['field_label'] ?? '' ),
            'field_nofollow'   => sanitize_text_field( $raw['field_nofollow'] ?? '' ),
            'field_new_tab'    => sanitize_text_field( $raw['field_new_tab'] ?? '' ),
            'field_max'        => sanitize_text_field( $raw['field_max'] ?? '' ),
            'field_active'     => sanitize_text_field( $raw['field_active'] ?? '' ),
            'field_require_at' => sanitize_text_field( $raw['field_require_at'] ?? '' ),
            'sync_interval'    => sanitize_text_field( $raw['sync_interval'] ?? 'daily' ),
        ];
        update_option( self::OPTION_KEY, $settings );
        self::reschedule_cron( $settings['sync_interval'] );
    }

    /**
     * Fetch all records from Airtable and upsert them into the local DB.
     *
     * @return array{ synced: int, errors: string[] }
     */
    public static function sync(): array {
        $result   = [ 'synced' => 0, 'errors' => [] ];
        $settings = self::get_settings();

        if ( empty( $settings['api_key'] ) || empty( $settings['base_id'] ) || empty( $settings['table_name'] ) ) {
            $result['errors'][] = __( 'Airtable is not configured.', 'affiliate-links-inserter' );
            return $result;
        }

        $records = self::fetch_all_records( $settings, $result );
        if ( ! empty( $result['errors'] ) ) {
            return $result;
        }

        $mapped = self::map_records( $records, $settings );
        $result['synced'] = ALI_DB::upsert_from_airtable( $mapped );

        // Bust the replacer cache so new links take effect immediately.
        wp_cache_delete( 'ali_active_links', 'ali' );

        update_option( 'ali_airtable_last_sync', current_time( 'mysql' ) );
        return $result;
    }

    // ── Cron ─────────────────────────────────────────────────────────────────

    public static function register_cron(): void {
        add_action( self::CRON_HOOK, [ __CLASS__, 'sync' ] );
    }

    public static function reschedule_cron( string $interval ): void {
        $timestamp = wp_next_scheduled( self::CRON_HOOK );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, self::CRON_HOOK );
        }
        if ( $interval && $interval !== '0' && in_array( $interval, [ 'hourly', 'twicedaily', 'daily' ], true ) ) {
            wp_schedule_event( time(), $interval, self::CRON_HOOK );
        }
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Paginate through Airtable records and return them all.
     * Airtable returns max 100 records per page; we follow the offset cursor.
     */
    private static function fetch_all_records( array $settings, array &$result ): array {
        $all_records = [];
        $offset      = null;
        $endpoint    = self::API_BASE_URL . rawurlencode( $settings['base_id'] ) . '/' . rawurlencode( $settings['table_name'] );

        do {
            $url = $endpoint . '?pageSize=100';
            if ( $offset ) {
                $url .= '&offset=' . rawurlencode( $offset );
            }

            $response = wp_remote_get( $url, [
                'timeout' => 20,
                'headers' => [
                    'Authorization' => 'Bearer ' . $settings['api_key'],
                    'Content-Type'  => 'application/json',
                ],
            ] );

            if ( is_wp_error( $response ) ) {
                $result['errors'][] = $response->get_error_message();
                return $all_records;
            }

            $code = wp_remote_retrieve_response_code( $response );
            $body = wp_remote_retrieve_body( $response );
            $json = json_decode( $body, true );

            if ( $code !== 200 ) {
                $msg = $json['error']['message'] ?? sprintf( __( 'Airtable API error (HTTP %d).', 'affiliate-links-inserter' ), $code );
                $result['errors'][] = $msg;
                return $all_records;
            }

            $all_records = array_merge( $all_records, $json['records'] ?? [] );
            $offset = $json['offset'] ?? null;

        } while ( $offset );

        return $all_records;
    }

    /**
     * Map raw Airtable record objects to the shape expected by ALI_DB::save_link().
     *
     * @param  array[] $records  Raw Airtable records (each has 'id' + 'fields').
     * @param  array   $settings Plugin Airtable settings.
     * @return array[]
     */
    private static function map_records( array $records, array $settings ): array {
        $mapped = [];

        foreach ( $records as $rec ) {
            $fields = $rec['fields'] ?? [];

            $keywords = trim( $fields[ $settings['field_keywords'] ] ?? '' );
            $url      = trim( $fields[ $settings['field_url'] ] ?? '' );

            // Skip records missing mandatory fields.
            if ( empty( $keywords ) || empty( $url ) ) {
                continue;
            }

            $entry = [
                'airtable_id'  => sanitize_text_field( $rec['id'] ?? '' ),
                'keywords'     => $keywords,
                'url'          => $url,
                'label'        => '',
                'nofollow'     => 1,
                'new_tab'      => 1,
                'max_per_post' => 1,
                'is_active'    => 1,
            ];

            if ( ! empty( $settings['field_label'] ) ) {
                $entry['label'] = sanitize_text_field( $fields[ $settings['field_label'] ] ?? '' );
            }
            if ( ! empty( $settings['field_nofollow'] ) ) {
                $entry['nofollow'] = (int) ( $fields[ $settings['field_nofollow'] ] ?? 1 );
            }
            if ( ! empty( $settings['field_new_tab'] ) ) {
                $entry['new_tab'] = (int) ( $fields[ $settings['field_new_tab'] ] ?? 1 );
            }
            if ( ! empty( $settings['field_max'] ) ) {
                $entry['max_per_post'] = (int) ( $fields[ $settings['field_max'] ] ?? 1 );
            }
            if ( ! empty( $settings['field_active'] ) ) {
                $entry['is_active'] = (int) ( $fields[ $settings['field_active'] ] ?? 1 );
            }
            if ( ! empty( $settings['field_require_at'] ) ) {
                $entry['require_at'] = (int) ( $fields[ $settings['field_require_at'] ] ?? 0 );
            }

            $mapped[] = $entry;
        }

        return $mapped;
    }
}

// Register cron hook immediately (must run outside of admin check).
ALI_Airtable::register_cron();
