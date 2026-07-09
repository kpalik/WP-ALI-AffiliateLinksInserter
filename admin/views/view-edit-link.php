<?php
defined( 'ABSPATH' ) || exit;

$id   = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
$link = $id ? ALI_DB::get_link( $id ) : null;

$defaults = [
    'id'           => 0,
    'keywords'     => '',
    'url'          => '',
    'label'        => '',
    'tooltip'      => '',
    'benefit'      => '',
    'nofollow'     => 1,
    'new_tab'      => 1,
    'max_per_post' => 1,
    'is_active'    => 1,
    'require_at'   => 0,
    'airtable_id'  => '',
];
$link = $link ? array_merge( $defaults, $link ) : $defaults;
?>
<div class="wrap ali-wrap">
    <h1><?php echo $id ? esc_html__( 'Edit Link', 'affiliate-links-inserter' ) : esc_html__( 'Add New Link', 'affiliate-links-inserter' ); ?></h1>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
        <?php wp_nonce_field( 'ali_save_link' ); ?>
        <input type="hidden" name="ali_action" value="save_link">
        <input type="hidden" name="id"         value="<?php echo esc_attr( $link['id'] ); ?>">

        <table class="form-table" role="presentation">
            <tr>
                <th><label for="ali-keywords"><?php esc_html_e( 'Keywords', 'affiliate-links-inserter' ); ?></label></th>
                <td>
                    <textarea id="ali-keywords" name="keywords" rows="4" class="large-text" required><?php echo esc_textarea( $link['keywords'] ); ?></textarea>
                    <p class="description"><?php esc_html_e( 'Comma-separated or one per line. Case-insensitive by default.', 'affiliate-links-inserter' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="ali-url"><?php esc_html_e( 'Affiliate URL', 'affiliate-links-inserter' ); ?></label></th>
                <td>
                    <input type="url" id="ali-url" name="url" value="<?php echo esc_url( $link['url'] ); ?>" class="large-text" required>
                </td>
            </tr>
            <tr>
                <th><label for="ali-label"><?php esc_html_e( 'Link Label (optional)', 'affiliate-links-inserter' ); ?></label></th>
                <td>
                    <input type="text" id="ali-label" name="label" value="<?php echo esc_attr( $link['label'] ); ?>" class="large-text">
                    <p class="description"><?php esc_html_e( 'Override the anchor text. Leave blank to use the matched keyword.', 'affiliate-links-inserter' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="ali-tooltip"><?php esc_html_e( 'Tooltip (optional)', 'affiliate-links-inserter' ); ?></label></th>
                <td>
                    <input type="text" id="ali-tooltip" name="tooltip" value="<?php echo esc_attr( $link['tooltip'] ); ?>" class="large-text">
                    <p class="description"><?php esc_html_e( 'Text displayed on hover (title attribute). Leave blank to show no tooltip.', 'affiliate-links-inserter' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="ali-benefit"><?php esc_html_e( 'Benefit (optional)', 'affiliate-links-inserter' ); ?></label></th>
                <td>
                    <input type="text" id="ali-benefit" name="benefit" value="<?php echo esc_attr( $link['benefit'] ); ?>" class="large-text">
                    <p class="description"><?php esc_html_e( 'Short benefit for the visitor (e.g. "10% rabatu"). Shown in the tooltip as "TWOJA KORZYŚĆ: …".', 'affiliate-links-inserter' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Options', 'affiliate-links-inserter' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="nofollow" value="1" <?php checked( $link['nofollow'], 1 ); ?>>
                        <?php esc_html_e( 'Add rel="nofollow sponsored"', 'affiliate-links-inserter' ); ?>
                    </label><br>
                    <label>
                        <input type="checkbox" name="new_tab" value="1" <?php checked( $link['new_tab'], 1 ); ?>>
                        <?php esc_html_e( 'Open in new tab', 'affiliate-links-inserter' ); ?>
                    </label><br>
                    <label>
                        <input type="checkbox" name="is_active" value="1" <?php checked( $link['is_active'], 1 ); ?>>
                        <?php esc_html_e( 'Active', 'affiliate-links-inserter' ); ?>
                    </label><br>
                    <label>
                        <input type="checkbox" name="require_at" value="1" <?php checked( $link['require_at'], 1 ); ?>>
                        <?php esc_html_e( 'Require @ prefix (match only @keyword in content)', 'affiliate-links-inserter' ); ?>
                    </label>
                    <p class="description"><?php esc_html_e( 'When enabled, the keyword is only replaced when written as e.g. @NazwaProductu. The @ sign is removed from the visible link text.', 'affiliate-links-inserter' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="ali-max"><?php esc_html_e( 'Max replacements per post', 'affiliate-links-inserter' ); ?></label></th>
                <td>
                    <input type="number" id="ali-max" name="max_per_post" value="<?php echo esc_attr( $link['max_per_post'] ); ?>" min="0" step="1" style="width:80px">
                    <p class="description"><?php esc_html_e( '0 = unlimited', 'affiliate-links-inserter' ); ?></p>
                </td>
            </tr>
        </table>

        <?php submit_button( $id ? __( 'Update Link', 'affiliate-links-inserter' ) : __( 'Save Link', 'affiliate-links-inserter' ) ); ?>
    </form>
</div>
