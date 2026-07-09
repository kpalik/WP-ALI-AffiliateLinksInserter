<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap ali-wrap">
    <h1><?php esc_html_e( 'Click Statistics', 'affiliate-links-inserter' ); ?></h1>

    <?php
    $links  = ALI_DB::get_all_links();
    $counts = ALI_DB::get_click_counts();

    // Sort by clicks descending.
    usort( $links, function ( $a, $b ) use ( $counts ) {
        return ( $counts[ $b['id'] ] ?? 0 ) <=> ( $counts[ $a['id'] ] ?? 0 );
    } );

    $total = array_sum( $counts );
    ?>

    <p><strong><?php echo esc_html( sprintf( __( 'Total clicks tracked: %d', 'affiliate-links-inserter' ), $total ) ); ?></strong></p>

    <?php if ( empty( $links ) ) : ?>
        <p><?php esc_html_e( 'No links found.', 'affiliate-links-inserter' ); ?></p>
    <?php else : ?>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th><?php esc_html_e( 'ID',       'affiliate-links-inserter' ); ?></th>
                <th><?php esc_html_e( 'Keywords', 'affiliate-links-inserter' ); ?></th>
                <th><?php esc_html_e( 'URL',      'affiliate-links-inserter' ); ?></th>
                <th><?php esc_html_e( 'Clicks',   'affiliate-links-inserter' ); ?></th>
                <th><?php esc_html_e( 'Detail',   'affiliate-links-inserter' ); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ( $links as $link ) :
            $click_count = $counts[ $link['id'] ] ?? 0;
        ?>
            <tr>
                <td><?php echo esc_html( $link['id'] ); ?></td>
                <td><?php echo esc_html( $link['keywords'] ); ?></td>
                <td><a href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $link['url'] ); ?></a></td>
                <td><strong><?php echo esc_html( $click_count ); ?></strong></td>
                <td>
                    <?php if ( $click_count > 0 ) : ?>
                    <a href="#ali-detail-<?php echo esc_attr( $link['id'] ); ?>" class="ali-toggle-detail">
                        <?php esc_html_e( 'Show recent', 'affiliate-links-inserter' ); ?>
                    </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php if ( $click_count > 0 ) : ?>
            <tr id="ali-detail-<?php echo esc_attr( $link['id'] ); ?>" class="ali-detail-row" style="display:none">
                <td colspan="5">
                    <?php
                    $recent = ALI_DB::get_clicks_for_link( (int) $link['id'], 50 );
                    ?>
                    <table class="ali-inner-table widefat">
                        <thead><tr>
                            <th><?php esc_html_e( 'Date', 'affiliate-links-inserter' ); ?></th>
                            <th><?php esc_html_e( 'Post ID', 'affiliate-links-inserter' ); ?></th>
                            <th><?php esc_html_e( 'IP Hash (SHA-256)', 'affiliate-links-inserter' ); ?></th>
                            <th><?php esc_html_e( 'User Agent', 'affiliate-links-inserter' ); ?></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ( $recent as $click ) : ?>
                            <tr>
                                <td><?php echo esc_html( $click['clicked_at'] ); ?></td>
                                <td><?php echo $click['post_id'] ? '<a href="' . esc_url( get_permalink( (int) $click['post_id'] ) ) . '">' . esc_html( $click['post_id'] ) . '</a>' : '—'; ?></td>
                                <td><code><?php echo esc_html( substr( $click['ip_hash'], 0, 16 ) . '…' ); ?></code></td>
                                <td><?php echo esc_html( $click['user_agent'] ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </td>
            </tr>
            <?php endif; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
