<?php

if ( !defined( 'YOURLS_ABSPATH' ) ) {
    die();
}

/**
 * Register the Pinned Links options page under Manage Plugins.
 */
function ypl_register_admin_page() {
    yourls_register_plugin_page(
        'ypl_pinned_links',
        yourls__( 'Pinned Links' ),
        'ypl_display_admin_page'
    );
}

/**
 * Render and process the Pinned Links options page.
 */
function ypl_display_admin_page() {
    $notice = null;

    if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['ypl_save_options'] ) ) {
        yourls_verify_nonce( 'ypl_options_nonce' );

        $mode = ( isset( $_POST['ypl_display_mode'] ) && $_POST['ypl_display_mode'] === 'compact' )
            ? 'compact'
            : 'regular';
        $compact_cols = ( isset( $_POST['ypl_compact_columns'] ) && $_POST['ypl_compact_columns'] === '2' )
            ? '2'
            : '1';
        $compact_clicks = !empty( $_POST['ypl_compact_show_clicks'] ) ? '1' : '0';
        $pagination = ( isset( $_POST['ypl_show_on_pages'] ) && $_POST['ypl_show_on_pages'] === 'first' )
            ? 'first'
            : 'all';
        $reorder = !empty( $_POST['ypl_show_reorder'] ) ? '1' : '0';
        $cleanup = !empty( $_POST['ypl_cleanup_on_deactivate'] ) ? '1' : '0';

        yourls_update_option( YPL_OPT_MODE, $mode );
        yourls_update_option( YPL_OPT_COMPACT_COLS, $compact_cols );
        yourls_update_option( YPL_OPT_COMPACT_CLICKS, $compact_clicks );
        yourls_update_option( YPL_OPT_PAGINATION, $pagination );
        yourls_update_option( YPL_OPT_REORDER, $reorder );
        yourls_update_option( YPL_OPT_CLEANUP, $cleanup );

        $notice = yourls__( 'Settings saved.' );
    }

    $mode           = ypl_get_display_mode();
    $compact_cols   = ypl_get_compact_columns();
    $compact_clicks = ypl_compact_show_clicks();
    $pagination     = ypl_get_pagination_mode();
    $reorder        = ypl_show_reorder_arrows();
    $cleanup        = ypl_cleanup_enabled();
    $pin_count      = count( ypl_get_pinned_keywords() );
    $nonce          = yourls_create_nonce( 'ypl_options_nonce' );

    echo '<div style="max-width:760px;">';
    echo '<h2>' . yourls_esc_html__( 'Pinned Links Settings' ) . '</h2>';

    if ( $notice !== null ) {
        echo '<div style="padding:10px 14px;margin:12px 0;background:#e8f7ee;border-left:4px solid #2e8b57;">'
            . yourls_esc_html( $notice ) . '</div>';
    }

    echo '<p>' . sprintf( yourls_esc_html__( 'Currently tracking %d pinned link(s).' ), (int) $pin_count ) . '</p>';

    echo '<form method="post">';
    echo '<input type="hidden" name="nonce" value="' . yourls_esc_attr( $nonce ) . '" />';
    echo '<table style="border-collapse:separate;border-spacing:0 12px;width:100%;">';

    echo '<tr>';
    echo '<th style="text-align:left;width:220px;vertical-align:top;">' . yourls_esc_html__( 'Pin Display Size' ) . '</th>';
    echo '<td>';
    echo '<label style="display:block;margin-bottom:6px;">';
    echo '<input type="radio" name="ypl_display_mode" value="regular"' . ( $mode === 'regular' ? ' checked="checked"' : '' ) . ' /> ';
    echo '<strong>' . yourls_esc_html__( 'Regular' ) . '</strong> &mdash; ';
    echo yourls_esc_html__( 'Full replica of a standard link list row with all columns and action buttons.' );
    echo '</label>';
    echo '<label style="display:block;">';
    echo '<input type="radio" name="ypl_display_mode" value="compact"' . ( $mode === 'compact' ? ' checked="checked"' : '' ) . ' /> ';
    echo '<strong>' . yourls_esc_html__( 'Compact' ) . '</strong> &mdash; ';
    echo yourls_esc_html__( 'Single-line row showing short URL | first 50 characters of title (with ellipsis) | optional clicks, plus a small unpin icon.' );
    echo '</label>';
    echo '</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<th style="text-align:left;vertical-align:top;">' . yourls_esc_html__( 'Compact Mode Layout' ) . '</th>';
    echo '<td>';
    echo '<label style="display:block;margin-bottom:6px;">';
    echo '<input type="radio" name="ypl_compact_columns" value="1"' . ( $compact_cols === '1' ? ' checked="checked"' : '' ) . ' /> ';
    echo yourls_esc_html__( '1 column (vertical list)' );
    echo '</label>';
    echo '<label style="display:block;">';
    echo '<input type="radio" name="ypl_compact_columns" value="2"' . ( $compact_cols === '2' ? ' checked="checked"' : '' ) . ' /> ';
    echo yourls_esc_html__( '2 columns at full screen width (automatically collapses to 1 column on narrower screens)' );
    echo '</label>';
    echo '</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<th style="text-align:left;vertical-align:top;">' . yourls_esc_html__( 'Compact Click Count' ) . '</th>';
    echo '<td>';
    echo '<label>';
    echo '<input type="checkbox" name="ypl_compact_show_clicks" value="1"' . ( $compact_clicks ? ' checked="checked"' : '' ) . ' /> ';
    echo yourls_esc_html__( 'Show click count number in Compact mode (e.g. short | Title | 42)' );
    echo '</label>';
    echo '</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<th style="text-align:left;vertical-align:top;">' . yourls_esc_html__( 'Admin Page Visibility' ) . '</th>';
    echo '<td>';
    echo '<label style="display:block;margin-bottom:6px;">';
    echo '<input type="radio" name="ypl_show_on_pages" value="all"' . ( $pagination === 'all' ? ' checked="checked"' : '' ) . ' /> ';
    echo yourls_esc_html__( 'Show pinned links on every admin list page (including pagination and search)' );
    echo '</label>';
    echo '<label style="display:block;">';
    echo '<input type="radio" name="ypl_show_on_pages" value="first"' . ( $pagination === 'first' ? ' checked="checked"' : '' ) . ' /> ';
    echo yourls_esc_html__( 'Show pinned links on page 1 only' );
    echo '</label>';
    echo '</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<th style="text-align:left;vertical-align:top;">' . yourls_esc_html__( 'Pin Ordering' ) . '</th>';
    echo '<td>';
    echo '<label>';
    echo '<input type="checkbox" name="ypl_show_reorder" value="1"' . ( $reorder ? ' checked="checked"' : '' ) . ' /> ';
    echo yourls_esc_html__( 'Show up/down reorder arrows on pinned links (new pins always appear at the top)' );
    echo '</label>';
    echo '</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<th style="text-align:left;vertical-align:top;">' . yourls_esc_html__( 'Deactivation Cleanup' ) . '</th>';
    echo '<td>';
    echo '<label>';
    echo '<input type="checkbox" name="ypl_cleanup_on_deactivate" value="1"' . ( $cleanup ? ' checked="checked"' : '' ) . ' /> ';
    echo yourls_esc_html__( 'Delete all saved pins and plugin settings when this plugin is deactivated' );
    echo '</label>';
    echo '</td>';
    echo '</tr>';

    echo '</table>';
    echo '<p><input type="submit" name="ypl_save_options" value="' . yourls_esc_attr__( 'Save Settings' ) . '" class="button primary" /></p>';
    echo '</form>';
    echo '</div>';
}
