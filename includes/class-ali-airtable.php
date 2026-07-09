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
 *   field_tooltip    – (optional) field name for tooltip / title attribute
 *   field_benefit    – (optional) field name for visitor benefit text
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
        $defaults = [
            'api_key'          => '',
            'base_id'          => '',
            'table_name'       => '',
            'field_keywords'   => 'keywords',
            'field_url'        => 'url',
            'field_label'      => 'label',
            'field_tooltip'    => 'tooltip',
            'field_benefit'    => 'benefit',
            'field_nofollow'   => 'nofollow',
            'field_new_tab'    => 'new_tab',
            'field_max'        => 'max',
            'field_active'     => 'active',
            'field_require_at' => 'require_at',
            'sync_interval'    => 'daily',
        ];
        return array_merge( $defaults, (array) get_option( self::OPTION_KEY, [] ) );
    }

    /** Persist Airtable settings and reschedule cron. */
    public static function save_settings( array $raw ): void {
        $settings = [
            'api_key'          => sanitize_text_field( $raw['api_key'] ?? '' ),
            'base_id'          => sanitize_text_field( $raw['base_id'] ?? '' ),
            'table_name'       => sanitize_text_field( $raw['table_name'] ?? '' ),
            'field_keywords'   => sanitize_text_field( $raw['field_keywords'] ?? 'keywords' ),
            'field_url'        => sanitize_text_field( $raw['field_url'] ?? 'url' ),
            'field_label'      => sanitize_text_field( $raw['field_label'] ?? 'label' ),
            'field_tooltip'    => sanitize_text_field( $raw['field_tooltip'] ?? 'tooltip' ),
            'field_benefit'    => sanitize_text_field( $raw['field_benefit'] ?? 'benefit' ),
            'field_nofollow'   => sanitize_text_field( $raw['field_nofollow'] ?? 'nofollow' ),
            'field_new_tab'    => sanitize_text_field( $raw['field_new_tab'] ?? 'new_tab' ),
            'field_max'        => sanitize_text_field( $raw['field_max'] ?? 'max' ),
            'field_active'     => sanitize_text_field( $raw['field_active'] ?? 'active' ),
            'field_require_at' => sanitize_text_field( $raw['field_require_at'] ?? 'require_at' ),
            'sync_interval'    => sanitize_text_field( $raw['sync_interval'] ?? 'daily' ),
        ];
        update_option( self::OPTION_KEY, $settings );
        self::reschedule_cron( $settings['sync_interval'] );
    }

    /**
     * Fetch all records from Airtable and upsert them into the local DB.
     *
     * @param  bool $debug  When true, raw API responses and mapped records are collected
     *                      and returned in $result['debug'].
     * @param  bool $purge  When true, all existing links are deleted before upsert.
     * @return array{ synced: int, errors: string[], purged?: int, debug?: array }
     */
    public static function sync( bool $debug = false, bool $purge = false ): array {
        $result   = [ 'synced' => 0, 'errors' => [] ];
        $settings = self::get_settings();

        if ( empty( $settings['api_key'] ) || empty( $settings['base_id'] ) || empty( $settings['table_name'] ) ) {
            $result['errors'][] = __( 'Airtable is not configured.', 'affiliate-links-inserter' );
            return $result;
        }

        // PHP 8 doesn't allow passing a ternary expression by reference,
        // so we always allocate the array and ignore it when debug is off.
        $raw_pages = [];
        $records   = self::fetch_all_records( $settings, $result, $raw_pages );
        if ( ! empty( $result['errors'] ) ) {
            return $result;
        }

        // Purge all existing links if requested (before inserting fresh data).
        if ( $purge ) {
            $all     = ALI_DB::get_all_links();
            $purged  = 0;
            foreach ( $all as $row ) {
                ALI_DB::delete_link( (int) $row['id'] );
                $purged++;
            }
            $result['purged'] = $purged;
        }

        $mapped = self::map_records( $records, $settings );
        $result['synced'] = ALI_DB::upsert_from_airtable( $mapped );

        if ( $debug ) {
            $result['debug'] = [
                'settings_used' => self::debug_safe_settings( $settings ),
                'raw_pages'     => $raw_pages,
                'mapped'        => $mapped,
            ];
        }

        // Bust the replacer cache so new links take effect immediately.
        wp_cache_delete( 'ali_active_links', 'ali' );

        update_option( 'ali_airtable_last_sync', current_time( 'mysql' ) );
        return $result;
    }

    /** Return settings with API key masked – safe to display. */
    private static function debug_safe_settings( array $settings ): array {
        $safe = $settings;
        if ( ! empty( $safe['api_key'] ) ) {
            $safe['api_key'] = substr( $safe['api_key'], 0, 6 ) . str_repeat( '*', 10 );
        }
        return $safe;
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
     *
     * @param  array  $settings   Plugin settings.
     * @param  array  &$result    Error accumulator.
     * @param  array  &$raw_pages Each page's decoded JSON is appended here.
     */
    private static function fetch_all_records( array $settings, array &$result, array &$raw_pages ): array {
        $all_records = [];
        $offset      = null;
        $endpoint    = self::API_BASE_URL . rawurlencode( $settings['base_id'] ) . '/' . rawurlencode( $settings['table_name'] );
        $page_num    = 0;

        do {
            $page_num++;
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

            $raw_pages[] = [
                    'page'          => $page_num,
                    'request_url'   => preg_replace( '/Bearer\s+\S+/i', 'Bearer [REDACTED]', $url ),
                    'http_status'   => $code,
                    'record_count'  => count( $json['records'] ?? [] ),
                    'has_offset'    => isset( $json['offset'] ),
                    'records'       => $json['records'] ?? [],
                ];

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
                'tooltip'      => '',
                'benefit'      => '',
                'nofollow'     => 1,
                'new_tab'      => 1,
                'max_per_post' => 1,
                'is_active'    => 1,
                'require_at'   => 0,
            ];

            if ( ! empty( $settings['field_label'] ) ) {
                $entry['label'] = sanitize_text_field( $fields[ $settings['field_label'] ] ?? '' );
            }
            if ( ! empty( $settings['field_tooltip'] ) ) {
                $entry['tooltip'] = sanitize_text_field( $fields[ $settings['field_tooltip'] ] ?? '' );
            }
            if ( ! empty( $settings['field_benefit'] ) ) {
                $entry['benefit'] = sanitize_text_field( $fields[ $settings['field_benefit'] ] ?? '' );
            }
            // Boolean/checkbox fields: Airtable omits the key entirely when unchecked.
            // If the field is mapped but absent from the record → treat as 0 (false).
            if ( ! empty( $settings['field_nofollow'] ) ) {
                $entry['nofollow'] = array_key_exists( $settings['field_nofollow'], $fields )
                    ? (int) $fields[ $settings['field_nofollow'] ]
                    : 0;
            }
            if ( ! empty( $settings['field_new_tab'] ) ) {
                $entry['new_tab'] = array_key_exists( $settings['field_new_tab'], $fields )
                    ? (int) $fields[ $settings['field_new_tab'] ]
                    : 0;
            }
            if ( ! empty( $settings['field_max'] ) ) {
                $entry['max_per_post'] = array_key_exists( $settings['field_max'], $fields )
                    ? (int) $fields[ $settings['field_max'] ]
                    : 0;
            }
            if ( ! empty( $settings['field_active'] ) ) {
                $entry['is_active'] = array_key_exists( $settings['field_active'], $fields )
                    ? (int) $fields[ $settings['field_active'] ]
                    : 0;
            }
            if ( ! empty( $settings['field_require_at'] ) ) {
                $entry['require_at'] = array_key_exists( $settings['field_require_at'], $fields )
                    ? (int) $fields[ $settings['field_require_at'] ]
                    : 0;
            }

            $mapped[] = $entry;
        }

        return $mapped;
    }
}

// Register cron hook immediately (must run outside of admin check).
ALI_Airtable::register_cron();
