<?php
defined( 'ABSPATH' ) || exit;
$s        = ALI_Airtable::get_settings();
$last_sync = get_option( 'ali_airtable_last_sync', '' );
?>
<div class="wrap ali-wrap">
    <h1><?php esc_html_e( 'Airtable Sync', 'affiliate-links-inserter' ); ?></h1>

    <div class="notice notice-info" style="margin: 0 0 20px 0; max-width: 860px; padding: 12px 16px;">
        <p style="margin: 0; font-size: 14px; line-height: 1.5;">
            <strong><?php esc_html_e( 'Important:', 'affiliate-links-inserter' ); ?></strong><br>
            <?php
            printf(
                __( 'If you want to use the ready-made database template
                
                <ul>
                    <li>create your free account at Airtable - You can use my referral link (<a href="https://l.palik.it/ref-airtable" target="_blank" rel="noopener">https://l.palik.it/ref-airtable</a>),</li>
                    <li>clone the base found under the link %1$s to your Airtable. </li>
                    <li>use your clonned base and table IDs in the fields below.</li>
                </ul>
                
                The entire setup process can be watched under the link %2$s. Column names in the "Field Mapping" section below are based on this template, but you can adjust them to your needs at any time.', 'affiliate-links-inserter' ),
                '<a href="https://l.palik.it/reflinksdb" target="_blank" rel="noopener">https://l.palik.it/reflinksdb</a>',
                '<a href="https://l.palik.it/reflinkstutorial" target="_blank" rel="noopener">https://l.palik.it/reflinkstutorial</a>'
            );
            ?>
        </p>
    </div>

    <?php if ( isset( $_GET['saved'] ) ) : ?>
    <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'affiliate-links-inserter' ); ?></p></div>
    <?php endif; ?>

    <?php if ( isset( $_GET['synced'] ) ) :
        $errs   = ! empty( $_GET['errors'] ) ? explode( '|', urldecode( $_GET['errors'] ) ) : [];
        $purged = absint( $_GET['purged'] ?? 0 );
    ?>
    <div class="notice notice-success is-dismissible">
        <?php if ( $purged > 0 ) : ?>
        <p><?php echo esc_html( sprintf( __( '%d existing link(s) purged before sync.', 'affiliate-links-inserter' ), $purged ) ); ?></p>
        <?php endif; ?>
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
                        <p class="description"><?php printf( __( 'Create one at <a href="%s" target="_blank" rel="noopener">airtable.com/create/tokens</a>. Make sure it has access to database with links and data.records:read and schema.bases:read scopes', 'affiliate-links-inserter' ), 'https://airtable.com/create/tokens' ); ?></p>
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
                    <td><input type="text" id="ali-f-kw" name="field_keywords" value="<?php echo esc_attr( $s['field_keywords'] ?? 'keywords' ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ali-f-url"><?php esc_html_e( 'URL field', 'affiliate-links-inserter' ); ?> <span class="required">*</span></label></th>
                    <td><input type="text" id="ali-f-url" name="field_url" value="<?php echo esc_attr( $s['field_url'] ?? 'url' ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ali-f-label"><?php esc_html_e( 'Label field (optional)', 'affiliate-links-inserter' ); ?></label></th>
                    <td><input type="text" id="ali-f-label" name="field_label" value="<?php echo esc_attr( $s['field_label'] ?? 'label' ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ali-f-tooltip"><?php esc_html_e( 'Tooltip field (optional)', 'affiliate-links-inserter' ); ?></label></th>
                    <td>
                        <input type="text" id="ali-f-tooltip" name="field_tooltip" value="<?php echo esc_attr( $s['field_tooltip'] ?? 'tooltip' ); ?>" class="regular-text">
                        <p class="description"><?php esc_html_e( 'Text field in Airtable used as the link tooltip (title attribute).', 'affiliate-links-inserter' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="ali-f-benefit"><?php esc_html_e( 'Benefit field (optional)', 'affiliate-links-inserter' ); ?></label></th>
                    <td>
                        <input type="text" id="ali-f-benefit" name="field_benefit" value="<?php echo esc_attr( $s['field_benefit'] ?? 'benefit' ); ?>" class="regular-text">
                        <p class="description"><?php esc_html_e( 'Single-line text field with the visitor benefit. Appended to the tooltip as "TWOJA KORZYŚĆ: …".', 'affiliate-links-inserter' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="ali-f-nofollow"><?php esc_html_e( 'Nofollow field (optional)', 'affiliate-links-inserter' ); ?></label></th>
                    <td><input type="text" id="ali-f-nofollow" name="field_nofollow" value="<?php echo esc_attr( $s['field_nofollow'] ?? 'nofollow' ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ali-f-newtab"><?php esc_html_e( 'New Tab field (optional)', 'affiliate-links-inserter' ); ?></label></th>
                    <td><input type="text" id="ali-f-newtab" name="field_new_tab" value="<?php echo esc_attr( $s['field_new_tab'] ?? 'new_tab' ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ali-f-max"><?php esc_html_e( 'Max Per Post field (optional)', 'affiliate-links-inserter' ); ?></label></th>
                    <td><input type="text" id="ali-f-max" name="field_max" value="<?php echo esc_attr( $s['field_max'] ?? 'max' ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ali-f-active"><?php esc_html_e( 'Active field (optional)', 'affiliate-links-inserter' ); ?></label></th>
                    <td><input type="text" id="ali-f-active" name="field_active" value="<?php echo esc_attr( $s['field_active'] ?? 'active' ); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="ali-f-require-at"><?php esc_html_e( 'Require @ field (optional)', 'affiliate-links-inserter' ); ?></label></th>
                    <td>
                        <input type="text" id="ali-f-require-at" name="field_require_at" value="<?php echo esc_attr( $s['field_require_at'] ?? 'require_at' ); ?>" class="regular-text">
                        <p class="description"><?php esc_html_e( 'Boolean/checkbox field in Airtable. When checked, the keyword is only matched when prefixed with @ in content.', 'affiliate-links-inserter' ); ?></p>
                    </td>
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
            <p>
                <label>
                    <input type="checkbox" name="purge_before_sync" value="1">
                    <?php esc_html_e( 'Purge all links before sync', 'affiliate-links-inserter' ); ?>
                </label>
                <span class="description" style="margin-left:6px"><?php esc_html_e( 'Deletes every existing link (and its click stats) before importing from Airtable. Use to do a clean full replace.', 'affiliate-links-inserter' ); ?></span>
            </p>
            <?php submit_button( __( 'Sync Now from Airtable', 'affiliate-links-inserter' ), 'secondary', 'submit', false ); ?>
        </form>
    </div>

    <?php
    // ── Debug log (shown only after a manual sync) ────────────────────────
    $debug = get_transient( 'ali_sync_debug_' . get_current_user_id() );
    if ( $debug && isset( $_GET['synced'] ) ) :
        delete_transient( 'ali_sync_debug_' . get_current_user_id() );
    ?>
    <div class="ali-card ali-debug-card" style="margin-top:24px">
        <h2><?php esc_html_e( 'Sync Debug Log', 'affiliate-links-inserter' ); ?></h2>

        <!-- Settings used -->
        <details open>
            <summary><strong><?php esc_html_e( 'Settings used', 'affiliate-links-inserter' ); ?></strong></summary>
            <pre class="ali-debug-pre"><?php echo esc_html( json_encode( $debug['settings_used'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ); ?></pre>
        </details>

        <!-- Raw pages from Airtable API -->
        <?php foreach ( $debug['raw_pages'] as $page ) : ?>
        <details style="margin-top:12px">
            <summary>
                <strong><?php echo esc_html( sprintf(
                    __( 'Page %d – HTTP %d – %d records received', 'affiliate-links-inserter' ),
                    $page['page'],
                    $page['http_status'],
                    $page['record_count']
                ) ); ?></strong>
                <?php if ( $page['has_offset'] ) : ?>
                <span class="ali-debug-badge"><?php esc_html_e( 'more pages follow', 'affiliate-links-inserter' ); ?></span>
                <?php endif; ?>
            </summary>
            <p class="ali-debug-url"><code><?php echo esc_html( $page['request_url'] ); ?></code></p>
            <?php if ( ! empty( $page['records'] ) ) : ?>
            <table class="widefat striped ali-debug-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Airtable ID', 'affiliate-links-inserter' ); ?></th>
                        <th><?php esc_html_e( 'Fields (raw)', 'affiliate-links-inserter' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ( $page['records'] as $rec ) : ?>
                    <tr>
                        <td><code><?php echo esc_html( $rec['id'] ); ?></code></td>
                        <td><pre class="ali-debug-pre ali-debug-pre--inline"><?php echo esc_html( json_encode( $rec['fields'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ); ?></pre></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else : ?>
            <p><?php esc_html_e( 'No records in this page.', 'affiliate-links-inserter' ); ?></p>
            <?php endif; ?>
        </details>
        <?php endforeach; ?>

        <!-- Mapped records saved to DB -->
        <details style="margin-top:12px">
            <summary><strong><?php echo esc_html( sprintf(
                __( 'Mapped records saved to DB (%d total)', 'affiliate-links-inserter' ),
                count( $debug['mapped'] )
            ) ); ?></strong></summary>
            <?php if ( ! empty( $debug['mapped'] ) ) : ?>
            <table class="widefat striped ali-debug-table">
                <thead>
                    <tr>
                        <th>airtable_id</th>
                        <th>keywords</th>
                        <th>url</th>
                        <th>label</th>
                        <th>tooltip</th>
                        <th>benefit</th>
                        <th>nofollow</th>
                        <th>new_tab</th>
                        <th>max</th>
                        <th>active</th>
                        <th>require_at</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ( $debug['mapped'] as $m ) : ?>
                    <tr>
                        <td><code><?php echo esc_html( $m['airtable_id'] ); ?></code></td>
                        <td><?php echo esc_html( $m['keywords'] ); ?></td>
                        <td><a href="<?php echo esc_url( $m['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $m['url'] ); ?></a></td>
                        <td><?php echo esc_html( $m['label'] ); ?></td>
                        <td><?php echo esc_html( $m['tooltip'] ); ?></td>
                        <td><?php echo esc_html( $m['benefit'] ); ?></td>
                        <td><?php echo esc_html( $m['nofollow'] ); ?></td>
                        <td><?php echo esc_html( $m['new_tab'] ); ?></td>
                        <td><?php echo esc_html( $m['max_per_post'] ); ?></td>
                        <td><?php echo esc_html( $m['is_active'] ); ?></td>
                        <td><?php echo esc_html( $m['require_at'] ); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else : ?>
            <p><?php esc_html_e( 'No records were mapped (all skipped due to missing keywords or URL).', 'affiliate-links-inserter' ); ?></p>
            <?php endif; ?>
        </details>
    </div>
    <?php endif; ?>
</div>
