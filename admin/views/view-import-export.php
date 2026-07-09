<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap ali-wrap">
    <h1><?php esc_html_e( 'Import / Export', 'affiliate-links-inserter' ); ?></h1>

    <?php if ( isset( $_GET['imported'] ) ) : ?>
    <div class="notice notice-success is-dismissible">
        <p><?php echo esc_html( sprintf(
            /* translators: 1: inserted count, 2: skipped count */
            __( 'Import complete. Inserted: %1$d, Skipped: %2$d.', 'affiliate-links-inserter' ),
            absint( $_GET['imported'] ),
            absint( $_GET['skipped'] ?? 0 )
        ) ); ?></p>
    </div>
    <?php endif; ?>

    <div class="ali-card">
        <h2><?php esc_html_e( 'Export', 'affiliate-links-inserter' ); ?></h2>
        <p><?php esc_html_e( 'Download all affiliate links as a CSV file. You can re-import this file later or edit it in a spreadsheet.', 'affiliate-links-inserter' ); ?></p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
            <?php wp_nonce_field( 'ali_export' ); ?>
            <input type="hidden" name="ali_action" value="export_csv">
            <input type="hidden" name="page"       value="ali-import-export">
            <?php submit_button( __( 'Download CSV', 'affiliate-links-inserter' ), 'secondary', 'submit', false ); ?>
        </form>
    </div>

    <div class="ali-card" style="margin-top:24px">
        <h2><?php esc_html_e( 'Import', 'affiliate-links-inserter' ); ?></h2>
        <p><?php esc_html_e( 'Upload a CSV file. Expected columns:', 'affiliate-links-inserter' ); ?>
            <code>id, keywords, url, label, nofollow, new_tab, max_per_post, is_active, require_at</code><br>
            <?php esc_html_e( 'Note: The first row must contain column headers and is skipped. The id column is ignored. Links with the same keywords and URL will overwrite existing database records instead of creating duplicates.', 'affiliate-links-inserter' ); ?>
        </p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" enctype="multipart/form-data">
            <?php wp_nonce_field( 'ali_import' ); ?>
            <input type="hidden" name="ali_action" value="import_csv">
            <input type="hidden" name="page"       value="ali-import-export">
            <table class="form-table" role="presentation">
                <tr>
                    <th><label for="ali-csv"><?php esc_html_e( 'CSV file', 'affiliate-links-inserter' ); ?></label></th>
                    <td><input type="file" id="ali-csv" name="ali_csv" accept=".csv,text/csv" required></td>
                </tr>
            </table>
            <?php submit_button( __( 'Import CSV', 'affiliate-links-inserter' ), 'primary', 'submit', false ); ?>
        </form>
    </div>
</div>
