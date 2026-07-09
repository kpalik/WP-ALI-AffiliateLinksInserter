<?php
defined( 'ABSPATH' ) || exit;

/**
 * Import / Export – CSV-based bulk operations.
 *
 * CSV columns (order matters):
 *   id | keywords | url | label | nofollow | new_tab | max_per_post | is_active
 *
 * On import the id column is ignored (new records are always inserted).
 * Empty rows and the header row are skipped automatically.
 */
class ALI_Import_Export {

    const CSV_HEADERS = [ 'id', 'keywords', 'url', 'label', 'nofollow', 'new_tab', 'max_per_post', 'is_active', 'require_at' ];

    // ── EXPORT ────────────────────────────────────────────────────────────────

    /**
     * Stream a CSV file to the browser and exit.
     * Called from the admin action handler.
     */
    public static function export(): void {
        $links = ALI_DB::get_all_links();

        $filename = 'affiliate-links-' . date( 'Y-m-d' ) . '.csv';

        header( 'Content-Type: text/csv; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
        header( 'Pragma: no-cache' );
        header( 'Expires: 0' );

        $out = fopen( 'php://output', 'w' );

        // UTF-8 BOM so Excel opens it correctly.
        fwrite( $out, "\xEF\xBB\xBF" );

        fputcsv( $out, self::CSV_HEADERS, ',', '"', '\\' );

        foreach ( $links as $link ) {
            fputcsv( $out, [
                $link['id'],
                $link['keywords'],
                $link['url'],
                $link['label'],
                $link['nofollow'],
                $link['new_tab'],
                $link['max_per_post'],
                $link['is_active'],
                $link['require_at'],
            ], ',', '"', '\\' );
        }

        fclose( $out );
        exit;
    }

    // ── IMPORT ────────────────────────────────────────────────────────────────

    /**
     * Parse an uploaded CSV file and insert rows into the database.
     *
     * @param  string $file_path  Absolute path to the temporary uploaded file.
     * @return array{ inserted: int, skipped: int, errors: string[] }
     */
    public static function import( string $file_path ): array {
        $result = [ 'inserted' => 0, 'skipped' => 0, 'errors' => [] ];

        if ( ! is_readable( $file_path ) ) {
            $result['errors'][] = __( 'Uploaded file is not readable.', 'affiliate-links-inserter' );
            return $result;
        }

        $handle = fopen( $file_path, 'r' );
        if ( ! $handle ) {
            $result['errors'][] = __( 'Cannot open uploaded file.', 'affiliate-links-inserter' );
            return $result;
        }

        $row_num = 0;
        while ( ( $row = fgetcsv( $handle, 4096, ',', '"', '\\' ) ) !== false ) {
            $row_num++;

            // Skip header row.
            if ( $row_num === 1 ) {
                continue;
            }

            // Skip blank rows.
            if ( empty( array_filter( $row ) ) ) {
                $result['skipped']++;
                continue;
            }

            // Map columns – be tolerant of missing trailing columns.
            $data = [
                'keywords'     => $row[1] ?? '',
                'url'          => $row[2] ?? '',
                'label'        => $row[3] ?? '',
                'nofollow'     => isset( $row[4] ) ? (int) $row[4] : 1,
                'new_tab'      => isset( $row[5] ) ? (int) $row[5] : 1,
                'max_per_post' => isset( $row[6] ) ? (int) $row[6] : 1,
                'is_active'    => isset( $row[7] ) ? (int) $row[7] : 1,
                'require_at'   => isset( $row[8] ) ? (int) $row[8] : 0,
            ];

            if ( empty( $data['url'] ) || empty( $data['keywords'] ) ) {
                $result['skipped']++;
                $result['errors'][] = sprintf(
                    /* translators: %d: row number */
                    __( 'Row %d skipped – missing url or keywords.', 'affiliate-links-inserter' ),
                    $row_num
                );
                continue;
            }

            // Check for duplicates (same keywords and url) to overwrite instead of insert.
            $clean_keywords = sanitize_textarea_field( $data['keywords'] );
            $clean_url      = esc_url_raw( $data['url'] );
            $existing_id    = ALI_DB::find_link_by_keywords_and_url( $clean_keywords, $clean_url );
            if ( $existing_id ) {
                $data['id'] = $existing_id;
            }

            $id = ALI_DB::save_link( $data );
            if ( $id ) {
                $result['inserted']++;
            } else {
                $result['skipped']++;
                $result['errors'][] = sprintf(
                    __( 'Row %d could not be saved.', 'affiliate-links-inserter' ),
                    $row_num
                );
            }
        }

        fclose( $handle );
        return $result;
    }
}
