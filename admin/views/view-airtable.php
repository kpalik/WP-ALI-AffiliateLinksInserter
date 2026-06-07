<?php
defined( 'ABSPATH' ) || exit;
$s        = ALI_Airtable::get_settings();
$last_sync = get_option( 'ali_airtable_last_sync', '' );
?>
<div class="wrap ali-wrap">
    <h1><?php esc_html_e( 'Airtable Sync', 'affiliate-links-inserter' ); ?></h1>

    <?php if ( isset( $_GET['saved'] ) ) : ?>
    <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'affiliate-links-inserter' ); ?></p></div>
    <?php endif; ?>

    <?php if ( isset( $_GET['synced'] ) ) :
        $errs = ! empty( $_GET['errors'] ) ? explode( '|', urldecode( $_GET['errors'] ) ) : [];
    ?>
    <div class="notice notice-success is-dismissible">
        <p><?php echo esc_html( sprintf( __( 'Sync complete. %d records upserted.', 'affiliate-links-inserter' ), absint( $_GET['synced'] ) ) ); ?></p>
        <?php foreach ( $errs as $err ) : ?>
        <p class="ali-warn"><?php echo esc_html( $err ); ?></p>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- ── Connection settings ────────────────────────────────────────────── -->
    <div class="ali-card">
        <h2><?php esc_html_e( 'Connection', 'affiliate-links-inserter' ); ?></h2>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
            <?php wp_nonce_field( 'ali_airtable_settings' ); ?>
            <input type="hidden" name="ali_action" value="save_airtable_settings">
            <input type="hidden" name="page"       value="ali-airtable">

            <table class="form-table" role="presentation">
                <tr>
                    <th><label for="ali-at-key"><?php esc_html_e( 'Personal Access Token', 'affiliate-links-inserter' ); ?></label></th>
                    <td>
                        <input type="password" id="ali-at-key" name="api_key" value="<?php echo esc_attr( $s['api_key'] ?? '' ); ?>" class="large-text" autocomplete="new-password">
                        <p class="description"><?php printf( __( 'Create one at <a href="%s" target="_blank" rel="noopener">airtable.com/create/tokens</a>.', 'affiliate-links-inserter' ), 'https://airtable.com/create/tokens' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="ali-at-base"><?php esc_html_e( 'Base ID', 'affiliate-links-inserter' ); ?></label></th>
                    <td>
                        <input type="text" id="ali-at-base" name="base_id" value="<?php echo esc_attr( $s['base_id'] ?? '' ); ?>" class="regular-text" placeholder="appXXXXXXXXXXXXXX">
                    </td>
                </tr>
                <tr>
                    <th><label for="ali-at-table"><?php esc_html_e( 'Table Name / ID', 'affiliate-links-inserter' ); ?></label></th>
                    <td>
                        <input type="text" id="ali-at-table" name="table_name" value="<?php echo esc_attr( $s['table_name'] ?? '' ); ?>" class="regular-text" placeholder="AffiliateLinks">
                    </td>
                </tr>
            </table>

            <h3><?php esc_html_e( 'Field Mapping', 'affiliate-links-inserter' ); ?></h3>
            <p class="description"><?php esc_html_e( 'Enter the exact Airtable field names as they appear in your table.', 'affiliate-links-inserter' ); ?></p>
            <table class="form-table" role="presentation">
                <tr>
                    <th><label for="ali-f-kw"><?php esc_html_e( 'Keywords field', 'affiliate-links-inserter' ); ?> <span class="required">*</span></label></th>
                    <td><input type="text" id="ali-f-kw" name="field_keywords" value="<?php echo esc_attr( $s['field_keywords'] ?? 'Keywords' ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ali-f-url"><?php esc_html_e( 'URL field', 'affiliate-links-inserter' ); ?> <span class="required">*</span></label></th>
                    <td><input type="text" id="ali-f-url" name="field_url" value="<?php echo esc_attr( $s['field_url'] ?? 'URL' ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ali-f-label"><?php esc_html_e( 'Label field (optional)', 'affiliate-links-inserter' ); ?></label></th>
                    <td><input type="text" id="ali-f-label" name="field_label" value="<?php echo esc_attr( $s['field_label'] ?? '' ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ali-f-nofollow"><?php esc_html_e( 'Nofollow field (optional)', 'affiliate-links-inserter' ); ?></label></th>
                    <td><input type="text" id="ali-f-nofollow" name="field_nofollow" value="<?php echo esc_attr( $s['field_nofollow'] ?? '' ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ali-f-newtab"><?php esc_html_e( 'New Tab field (optional)', 'affiliate-links-inserter' ); ?></label></th>
                    <td><input type="text" id="ali-f-newtab" name="field_new_tab" value="<?php echo esc_attr( $s['field_new_tab'] ?? '' ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ali-f-max"><?php esc_html_e( 'Max Per Post field (optional)', 'affiliate-links-inserter' ); ?></label></th>
                    <td><input type="text" id="ali-f-max" name="field_max" value="<?php echo esc_attr( $s['field_max'] ?? '' ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ali-f-active"><?php esc_html_e( 'Active field (optional)', 'affiliate-links-inserter' ); ?></label></th>
                    <td><input type="text" id="ali-f-active" name="field_active" value="<?php echo esc_attr( $s['field_active'] ?? '' ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ali-f-require-at"><?php esc_html_e( 'Require @ field (optional)', 'affiliate-links-inserter' ); ?></label></th>
                    <td><input type="text" id="ali-f-require-at" name="field_require_at" value="<?php echo esc_attr( $s['field_require_at'] ?? '' ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ali-at-interval"><?php esc_html_e( 'Auto-sync interval', 'affiliate-links-inserter' ); ?></label></th>
                    <td>
                        <select id="ali-at-interval" name="sync_interval">
                            <?php
                            $current  = $s['sync_interval'] ?? 'daily';
                            $options  = [
                                '0'          => __( 'Disabled',    'affiliate-links-inserter' ),
                                'hourly'     => __( 'Hourly',      'affiliate-links-inserter' ),
                                'twicedaily' => __( 'Twice Daily', 'affiliate-links-inserter' ),
                                'daily'      => __( 'Daily',       'affiliate-links-inserter' ),
                            ];
                            foreach ( $options as $val => $label ) :
                            ?>
                            <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $current, $val ); ?>><?php echo esc_html( $label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
            </table>

            <?php submit_button( __( 'Save Settings', 'affiliate-links-inserter' ) ); ?>
        </form>
    </div>

    <!-- ── Manual sync ───────────────────────────────────────────────────── -->
    <div class="ali-card" style="margin-top:24px">
        <h2><?php esc_html_e( 'Manual Sync', 'affiliate-links-inserter' ); ?></h2>
        <?php if ( $last_sync ) : ?>
        <p><?php echo esc_html( sprintf( __( 'Last sync: %s', 'affiliate-links-inserter' ), $last_sync ) ); ?></p>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
            <?php wp_nonce_field( 'ali_airtable_sync_now' ); ?>
            <input type="hidden" name="ali_action" value="airtable_sync_now">
            <input type="hidden" name="page"       value="ali-airtable">
            <?php submit_button( __( 'Sync Now from Airtable', 'affiliate-links-inserter' ), 'secondary', 'submit', false ); ?>
        </form>
    </div>
</div>
