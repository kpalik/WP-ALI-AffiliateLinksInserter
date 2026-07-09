<?php
defined( 'ABSPATH' ) || exit;

/**
 * Database layer – creates and manages custom tables.
 *
 * Table: {prefix}ali_links
 *   id            – auto-increment primary key
 *   keywords      – comma-separated list of trigger keywords
 *   url           – destination affiliate URL
 *   label         – human-readable label / link text (optional override)
 *   nofollow      – 1 = add rel="nofollow"
 *   new_tab       – 1 = open in new tab
 *   max_per_post  – max replacements per single post (0 = unlimited)
 *   is_active     – 1 = enabled
 *   require_at    – 1 = keyword must be prefixed with @ in content to match
 *   tooltip       – text shown as link tooltip (title attribute)
 *   benefit       – short benefit text appended to tooltip ("TWOJA KORZYŚĆ: …")
 *   airtable_id   – record ID from Airtable (nullable)
 *   created_at    – timestamp
 *   updated_at    – timestamp
 *
 * Table: {prefix}ali_clicks
 *   id        – auto-increment primary key
 *   link_id   – FK → ali_links.id
 *   post_id   – WP post that contained the link (0 if unknown)
 *   clicked_at – timestamp
 *   ip_hash   – SHA-256 of visitor IP (privacy-safe)
 *   user_agent – first 255 chars of UA string
 */
class ALI_DB {

    /** Run on plugin activation. */
    public static function install(): void {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        $links   = $wpdb->prefix . ALI_TABLE_LINKS;
        $clicks  = $wpdb->prefix . ALI_TABLE_CLICKS;

        $sql = "
        CREATE TABLE {$links} (
            id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            keywords      TEXT            NOT NULL,
            url           VARCHAR(2083)   NOT NULL,
            label         VARCHAR(500)    NOT NULL DEFAULT '',
            nofollow      TINYINT(1)      NOT NULL DEFAULT 1,
            new_tab       TINYINT(1)      NOT NULL DEFAULT 1,
            max_per_post  SMALLINT        NOT NULL DEFAULT 1,
            is_active     TINYINT(1)      NOT NULL DEFAULT 1,
            require_at    TINYINT(1)      NOT NULL DEFAULT 0,
            tooltip       TEXT            NOT NULL DEFAULT '',
            benefit       VARCHAR(500)    NOT NULL DEFAULT '',
            airtable_id   VARCHAR(50)     DEFAULT NULL,
            created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY airtable_id (airtable_id)
        ) {$charset};

        CREATE TABLE {$clicks} (
            id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            link_id     BIGINT UNSIGNED NOT NULL,
            post_id     BIGINT UNSIGNED NOT NULL DEFAULT 0,
            clicked_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ip_hash     VARCHAR(64)     NOT NULL DEFAULT '',
            user_agent  VARCHAR(255)    NOT NULL DEFAULT '',
            PRIMARY KEY (id),
            KEY link_id (link_id),
            KEY post_id (post_id)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        add_option( 'ali_db_version', ALI_VERSION );

        // Initialize default Airtable settings
        add_option( 'ali_airtable', [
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
        ] );
    }

    /** Run on plugin deactivation (keeps data). */
    public static function deactivate(): void {
        wp_clear_scheduled_hook( 'ali_airtable_sync' );
    }

    // ── LINK CRUD ─────────────────────────────────────────────────────────────

    /** Return all active links ordered by id. */
    public static function get_all_links( bool $active_only = false ): array {
        global $wpdb;
        $table = $wpdb->prefix . ALI_TABLE_LINKS;
        $where = $active_only ? 'WHERE is_active = 1' : '';
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return $wpdb->get_results( "SELECT * FROM {$table} {$where} ORDER BY id ASC", ARRAY_A ) ?: [];
    }

    /** Return a single link by id. */
    public static function get_link( int $id ): ?array {
        global $wpdb;
        $table = $wpdb->prefix . ALI_TABLE_LINKS;
        $row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
        return $row ?: null;
    }

    /** Insert or update a link. Returns inserted/updated id or false on error. */
    public static function save_link( array $data ): int|false {
        global $wpdb;
        $table = $wpdb->prefix . ALI_TABLE_LINKS;

        $fields = [
            'keywords'     => sanitize_textarea_field( $data['keywords'] ?? '' ),
            'url'          => esc_url_raw( $data['url'] ?? '' ),
            'label'        => sanitize_text_field( $data['label'] ?? '' ),
            'nofollow'     => (int) ( $data['nofollow'] ?? 1 ),
            'new_tab'      => (int) ( $data['new_tab'] ?? 1 ),
            'max_per_post' => (int) ( $data['max_per_post'] ?? 1 ),
            'is_active'    => (int) ( $data['is_active'] ?? 1 ),
            'require_at'   => (int) ( $data['require_at'] ?? 0 ),
            'tooltip'      => sanitize_text_field( $data['tooltip'] ?? '' ),
            'benefit'      => sanitize_text_field( $data['benefit'] ?? '' ),
            'airtable_id'  => isset( $data['airtable_id'] ) ? sanitize_text_field( $data['airtable_id'] ) : null,
        ];

        if ( ! empty( $data['id'] ) ) {
            $wpdb->update( $table, $fields, [ 'id' => (int) $data['id'] ], null, [ '%d' ] );
            return (int) $data['id'];
        }

        $wpdb->insert( $table, $fields );
        return $wpdb->insert_id ?: false;
    }

    /** Delete a link and its click records. */
    public static function delete_link( int $id ): void {
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . ALI_TABLE_LINKS,  [ 'id' => $id ], [ '%d' ] );
        $wpdb->delete( $wpdb->prefix . ALI_TABLE_CLICKS, [ 'link_id' => $id ], [ '%d' ] );
    }

    // ── CLICK STATS ───────────────────────────────────────────────────────────

    /** Log a click event. */
    public static function log_click( int $link_id, int $post_id = 0 ): void {
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . ALI_TABLE_CLICKS,
            [
                'link_id'    => $link_id,
                'post_id'    => $post_id,
                'ip_hash'    => hash( 'sha256', $_SERVER['REMOTE_ADDR'] ?? '' ),
                'user_agent' => substr( $_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255 ),
            ],
            [ '%d', '%d', '%s', '%s' ]
        );
    }

    /**
     * Return click counts grouped by link_id.
     * @return array<int, int>  link_id => total_clicks
     */
    public static function get_click_counts(): array {
        global $wpdb;
        $table = $wpdb->prefix . ALI_TABLE_CLICKS;
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $rows = $wpdb->get_results( "SELECT link_id, COUNT(*) AS cnt FROM {$table} GROUP BY link_id", ARRAY_A ) ?: [];
        return array_column( $rows, 'cnt', 'link_id' );
    }

    /**
     * Detailed click history for a specific link.
     * @return array[]
     */
    public static function get_clicks_for_link( int $link_id, int $limit = 200 ): array {
        global $wpdb;
        $table = $wpdb->prefix . ALI_TABLE_CLICKS;
        return $wpdb->get_results(
            $wpdb->prepare( "SELECT * FROM {$table} WHERE link_id = %d ORDER BY clicked_at DESC LIMIT %d", $link_id, $limit ),
            ARRAY_A
        ) ?: [];
    }

    /** Find a link ID by keywords and url. Returns the ID or null. */
    public static function find_link_by_keywords_and_url( string $keywords, string $url ): ?int {
        global $wpdb;
        $table = $wpdb->prefix . ALI_TABLE_LINKS;
        $id = $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$table} WHERE keywords = %s AND url = %s LIMIT 1",
            $keywords,
            $url
        ) );
        return $id ? (int) $id : null;
    }

    // ── AIRTABLE UPSERT ───────────────────────────────────────────────────────

    /**
     * Upsert a batch of links that came from Airtable.
     * Existing records matched by airtable_id are updated; new ones inserted.
     *
     * The bug this fixes: save_link() only updates when $data['id'] (the local
     * auto-increment PK) is present. Records from Airtable carry airtable_id, not
     * the local id, so every call fell through to INSERT, which was then silently
     * rejected by the UNIQUE KEY on airtable_id – leaving stale data in place.
     */
    public static function upsert_from_airtable( array $records ): int {
        global $wpdb;
        $table = $wpdb->prefix . ALI_TABLE_LINKS;
        $count = 0;

        foreach ( $records as $rec ) {
            // Resolve local id for existing records so save_link() runs UPDATE.
            if ( ! empty( $rec['airtable_id'] ) && empty( $rec['id'] ) ) {
                $existing_id = $wpdb->get_var(
                    $wpdb->prepare( "SELECT id FROM {$table} WHERE airtable_id = %s", $rec['airtable_id'] )
                );
                if ( $existing_id ) {
                    $rec['id'] = (int) $existing_id;
                }
            }

            self::save_link( $rec );
            $count++;
        }

        return $count;
    }
}
