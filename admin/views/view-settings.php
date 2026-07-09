<?php
defined( 'ABSPATH' ) || exit;
$settings = get_option( 'ali_settings', [] );
?>
<div class="wrap ali-wrap">
    <h1><?php esc_html_e( 'Settings', 'affiliate-links-inserter' ); ?></h1>

    <?php if ( isset( $_GET['saved'] ) ) : ?>
    <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'affiliate-links-inserter' ); ?></p></div>
    <?php endif; ?>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
        <?php wp_nonce_field( 'ali_save_settings' ); ?>
        <input type="hidden" name="ali_action" value="save_settings">
        <input type="hidden" name="page"       value="ali-settings">

        <table class="form-table" role="presentation">
            <tr>
                <th><?php esc_html_e( 'Run on archive pages', 'affiliate-links-inserter' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="run_on_archives" value="1" <?php checked( ! empty( $settings['run_on_archives'] ) ); ?>>
                        <?php esc_html_e( 'Also replace keywords on category / tag / archive pages', 'affiliate-links-inserter' ); ?>
                    </label>
                </td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Case sensitive', 'affiliate-links-inserter' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="case_sensitive" value="1" <?php checked( ! empty( $settings['case_sensitive'] ) ); ?>>
                        <?php esc_html_e( 'Match keywords case-sensitively', 'affiliate-links-inserter' ); ?>
                    </label>
                </td>
            </tr>
        </table>

        <?php submit_button( __( 'Save Settings', 'affiliate-links-inserter' ) ); ?>
    </form>
</div>
