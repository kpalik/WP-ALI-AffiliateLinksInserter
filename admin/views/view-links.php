<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap ali-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Affiliate Links', 'affiliate-links-inserter' ); ?></h1>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=ali-add-link' ) ); ?>" class="page-title-action">
        <?php esc_html_e( 'Add New', 'affiliate-links-inserter' ); ?>
    </a>
    <hr class="wp-header-end">

    <?php if ( isset( $_GET['saved'] ) ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Link saved.', 'affiliate-links-inserter' ); ?></p></div>
    <?php endif; ?>

    <?php
    $links  = ALI_DB::get_all_links();
    $counts = ALI_DB::get_click_counts();
    ?>

    <?php if ( empty( $links ) ) : ?>
        <p><?php esc_html_e( 'No links yet. Add your first affiliate link!', 'affiliate-links-inserter' ); ?></p>
    <?php else : ?>
    <div class="ali-bulk-bar">
        <button type="button" id="ali-bulk-delete" class="button button-secondary" disabled>
            <?php esc_html_e( 'Delete selected', 'affiliate-links-inserter' ); ?>
        </button>
        <span id="ali-bulk-count" class="ali-bulk-count"></span>
    </div>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th class="check-column"><input type="checkbox" id="ali-select-all" title="<?php esc_attr_e( 'Select all', 'affiliate-links-inserter' ); ?>"></th>
                <th><?php esc_html_e( 'ID',          'affiliate-links-inserter' ); ?></th>
                <th><?php esc_html_e( 'Keywords',    'affiliate-links-inserter' ); ?></th>
                <th><?php esc_html_e( 'URL',         'affiliate-links-inserter' ); ?></th>
                <th><?php esc_html_e( 'Clicks',      'affiliate-links-inserter' ); ?></th>
                <th><?php esc_html_e( 'Active',      'affiliate-links-inserter' ); ?></th>
                <th><?php esc_html_e( 'Airtable ID', 'affiliate-links-inserter' ); ?></th>
                <th><?php esc_html_e( 'Actions',     'affiliate-links-inserter' ); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ( $links as $link ) : ?>
            <tr data-id="<?php echo esc_attr( $link['id'] ); ?>">
                <td class="check-column"><input type="checkbox" class="ali-row-check" value="<?php echo esc_attr( $link['id'] ); ?>"></td>
                <td><?php echo esc_html( $link['id'] ); ?></td>
                <td><?php echo esc_html( $link['keywords'] ); ?></td>
                <td><a href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $link['url'] ); ?></a></td>
                <td><?php echo esc_html( $counts[ $link['id'] ] ?? 0 ); ?></td>
                <td><?php echo $link['is_active'] ? '<span class="ali-badge ali-badge--on">ON</span>' : '<span class="ali-badge ali-badge--off">OFF</span>'; ?></td>
                <td><?php echo esc_html( $link['airtable_id'] ?: '—' ); ?></td>
                <td>
                    <a href="<?php echo esc_url( add_query_arg( [ 'page' => 'ali-add-link', 'id' => $link['id'] ], admin_url( 'admin.php' ) ) ); ?>">
                        <?php esc_html_e( 'Edit', 'affiliate-links-inserter' ); ?>
                    </a>
                    &nbsp;|&nbsp;
                    <a href="#" class="ali-delete-link" data-id="<?php echo esc_attr( $link['id'] ); ?>">
                        <?php esc_html_e( 'Delete', 'affiliate-links-inserter' ); ?>
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
