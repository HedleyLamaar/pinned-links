<?php
/*
Plugin Name: Pinned Links
Plugin URI: https://github.com/HedleyLamaar/pinned-links
Description: Pin important short links to the top of the YOURLS admin interface with Regular and Compact display modes.
Version: 1.0.2
Author: HedleyLamaar
Author URI: https://github.com/HedleyLamaar
*/

// Prevent direct execution outside YOURLS.
if ( !defined( 'YOURLS_ABSPATH' ) ) {
    die();
}

define( 'YPL_VERSION', '1.0.2' );
define( 'YPL_DIR', dirname( __FILE__ ) );

// Option keys stored in the YOURLS options table.
define( 'YPL_OPT_PINS', 'ypl_pinned_keywords' );
define( 'YPL_OPT_MODE', 'ypl_display_mode' );
define( 'YPL_OPT_COMPACT_COLS', 'ypl_compact_columns' );
define( 'YPL_OPT_COMPACT_CLICKS', 'ypl_compact_show_clicks' );
define( 'YPL_OPT_PAGINATION', 'ypl_show_on_pages' );
define( 'YPL_OPT_REORDER', 'ypl_show_reorder' );
define( 'YPL_OPT_CLEANUP', 'ypl_cleanup_on_deactivate' );

require_once YPL_DIR . '/includes/render.php';
require_once YPL_DIR . '/includes/admin.php';

// Register plugin options page.
yourls_add_action( 'plugins_loaded', 'ypl_register_admin_page' );

// Load CSS/JS on the admin index page.
yourls_add_action( 'html_head', 'ypl_html_head' );

// Render pinned links between the manual URL entry box and the main link list.
yourls_add_action( 'admin_page_before_table', 'ypl_render_pinned_section' );

// Add the pushpin action button to the left of the Stats button.
yourls_add_filter( 'table_add_row_action_array', 'ypl_add_pin_action_button', 10, 2 );

// AJAX endpoint for pin/unpin, reorder, and refresh.
yourls_add_action( 'yourls_ajax_ypl_action', 'ypl_handle_ajax' );

// Keep pinned list in sync when links are deleted or edited.
yourls_add_action( 'delete_link', 'ypl_on_delete_link' );
yourls_add_action( 'edit_link', 'ypl_on_edit_link' );

// Optional cleanup on plugin deactivation (avoids YOURLS 1.10.6 uninstall.php bug).
yourls_add_action( 'deactivated_' . yourls_plugin_basename( __FILE__ ), 'ypl_on_deactivate' );

/**
 * Retrieve the ordered array of pinned keywords.
 *
 * @return array<int,string>
 */
function ypl_get_pinned_keywords() {
    $raw = yourls_get_option( YPL_OPT_PINS, array() );
    if ( is_string( $raw ) ) {
        $decoded = json_decode( $raw, true );
        $raw     = is_array( $decoded ) ? $decoded : array();
    }

    if ( !is_array( $raw ) ) {
        return array();
    }

    $clean = array();
    foreach ( $raw as $kw ) {
        $kw = trim( (string) $kw );
        if ( $kw !== '' && !in_array( $kw, $clean, true ) ) {
            $clean[] = $kw;
        }
    }

    return $clean;
}

/**
 * Persist the ordered array of pinned keywords.
 *
 * @param array<int,string> $keywords Ordered keywords (newest pinned first).
 */
function ypl_save_pinned_keywords( $keywords ) {
    $clean = array();
    foreach ( (array) $keywords as $kw ) {
        $kw = trim( (string) $kw );
        if ( $kw !== '' && !in_array( $kw, $clean, true ) ) {
            $clean[] = $kw;
        }
    }

    yourls_update_option( YPL_OPT_PINS, json_encode( array_values( $clean ) ) );
}

/**
 * Check whether a keyword is currently pinned.
 *
 * @param string $keyword Short URL keyword.
 * @return bool
 */
function ypl_is_pinned( $keyword ) {
    return in_array( (string) $keyword, ypl_get_pinned_keywords(), true );
}

/**
 * Get display mode: 'regular' or 'compact'.
 *
 * @return string
 */
function ypl_get_display_mode() {
    $mode = (string) yourls_get_option( YPL_OPT_MODE, 'regular' );
    return $mode === 'compact' ? 'compact' : 'regular';
}

/**
 * Get Compact mode column layout: '1' or '2'.
 *
 * @return string
 */
function ypl_get_compact_columns() {
    $cols = (string) yourls_get_option( YPL_OPT_COMPACT_COLS, '1' );
    return $cols === '2' ? '2' : '1';
}

/**
 * Check whether click counts are shown in Compact mode.
 *
 * @return bool
 */
function ypl_compact_show_clicks() {
    return yourls_get_option( YPL_OPT_COMPACT_CLICKS, '0' ) === '1';
}

/**
 * Get pagination visibility setting: 'all' or 'first'.
 *
 * @return string
 */
function ypl_get_pagination_mode() {
    $mode = (string) yourls_get_option( YPL_OPT_PAGINATION, 'all' );
    return $mode === 'first' ? 'first' : 'all';
}

/**
 * Check whether up/down reorder arrows are enabled.
 *
 * @return bool
 */
function ypl_show_reorder_arrows() {
    return yourls_get_option( YPL_OPT_REORDER, '1' ) === '1';
}

/**
 * Check whether deactivation should delete saved pins and options.
 *
 * @return bool
 */
function ypl_cleanup_enabled() {
    return yourls_get_option( YPL_OPT_CLEANUP, '0' ) === '1';
}

/**
 * Determine if the pinned section should be shown on the current admin page.
 *
 * @return bool
 */
function ypl_should_display_on_current_page() {
    if ( ypl_get_pagination_mode() === 'all' ) {
        return true;
    }

    $page = isset( $_GET['page'] ) ? (int) $_GET['page'] : 1;
    return $page <= 1;
}

/**
 * Enqueue CSS and JS on the YOURLS admin index page.
 *
 * @param array $args Action arguments from html_head.
 */
function ypl_html_head( $args ) {
    $context = is_array( $args ) && isset( $args[0] ) ? (string) $args[0] : (string) $args;
    if ( $context !== 'index' ) {
        return;
    }

    $base_url = rtrim( yourls_plugin_url( YPL_DIR ), '/' );
    $css_url  = $base_url . '/assets/pinned-links.css?v=' . rawurlencode( YPL_VERSION );
    $js_url   = $base_url . '/assets/pinned-links.js?v=' . rawurlencode( YPL_VERSION );

    $config = array(
        'nonce'      => yourls_create_nonce( 'ypl_ajax_nonce' ),
        'pinTitle'   => yourls__( 'Pin link to top' ),
        'unpinTitle' => yourls__( 'Unpin link' ),
        'pinText'    => yourls__( 'Pin' ),
        'unpinText'  => yourls__( 'Unpin' ),
        'mode'       => ypl_get_display_mode(),
    );

    echo '<link rel="stylesheet" href="' . yourls_esc_attr( $css_url ) . '" type="text/css" media="screen" />' . "\n";
    echo '<script>var yplConfig = ' . json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';</script>' . "\n";
    echo '<script src="' . yourls_esc_attr( $js_url ) . '" type="text/javascript"></script>' . "\n";
}

/**
 * Prepend the pushpin button to the left of the Stats button in the Actions column.
 *
 * @param array  $actions Existing action buttons array.
 * @param string $keyword Row keyword.
 * @return array
 */
function ypl_add_pin_action_button( $actions, $keyword ) {
    $id        = yourls_string2htmlid( $keyword );
    $is_pinned = ypl_is_pinned( $keyword );
    $key       = $is_pinned ? 'ypl_pin_active' : 'ypl_pin';

    $pin_button = array(
        $key => array(
            'href'    => '#ypl-pin-' . rawurlencode( $keyword ),
            'id'      => 'ypl-pin-button-' . $id,
            'title'   => $is_pinned ? yourls__( 'Unpin link' ) : yourls__( 'Pin link to top' ),
            'anchor'  => $is_pinned ? yourls__( 'Unpin' ) : yourls__( 'Pin' ),
            'onclick' => 'yplTogglePin(this); return false;',
        ),
    );

    return array_merge( $pin_button, $actions );
}

/**
 * Handle AJAX pin/unpin, reorder, and refresh operations.
 */
function ypl_handle_ajax() {
    yourls_verify_nonce( 'ypl_ajax_nonce' );

    $op      = isset( $_POST['ypl_op'] ) ? (string) $_POST['ypl_op'] : '';
    $keyword = isset( $_POST['keyword'] ) ? trim( (string) $_POST['keyword'] ) : '';
    $pins    = ypl_get_pinned_keywords();
    $pinned  = false;

    if ( $op === 'toggle' && $keyword !== '' ) {
        $idx = array_search( $keyword, $pins, true );
        if ( $idx !== false ) {
            array_splice( $pins, $idx, 1 );
            $pinned = false;
        } else {
            if ( yourls_keyword_is_taken( $keyword ) ) {
                array_unshift( $pins, $keyword );
                $pinned = true;
            }
        }
        ypl_save_pinned_keywords( $pins );
    } elseif ( ( $op === 'move_up' || $op === 'move_down' ) && $keyword !== '' ) {
        $idx = array_search( $keyword, $pins, true );
        if ( $idx !== false ) {
            $target = $op === 'move_up' ? $idx - 1 : $idx + 1;
            if ( isset( $pins[ $target ] ) ) {
                $tmp             = $pins[ $target ];
                $pins[ $target ] = $pins[ $idx ];
                $pins[ $idx ]    = $tmp;
                ypl_save_pinned_keywords( $pins );
            }
            $pinned = true;
        }
    } elseif ( $op === 'refresh' ) {
        $pinned = $keyword !== '' ? in_array( $keyword, $pins, true ) : false;
    } else {
        header( 'Content-Type: application/json; charset=utf-8' );
        echo json_encode( array( 'ok' => false, 'error' => 'Invalid operation.' ) );
        die();
    }

    header( 'Content-Type: application/json; charset=utf-8' );
    echo json_encode( array(
        'ok'       => true,
        'pinned'   => $pinned,
        'keyword'  => $keyword,
        'keywords' => ypl_get_pinned_keywords(),
        'html'     => ypl_get_pinned_section_html(),
    ) );
    die();
}

/**
 * Automatically unpin a link if it is deleted.
 *
 * @param array $args Action arguments from delete_link.
 */
function ypl_on_delete_link( $args ) {
    $keyword = is_array( $args ) && isset( $args[0] ) ? (string) $args[0] : (string) $args;
    if ( $keyword === '' ) {
        return;
    }

    $pins = ypl_get_pinned_keywords();
    $idx  = array_search( $keyword, $pins, true );
    if ( $idx !== false ) {
        array_splice( $pins, $idx, 1 );
        ypl_save_pinned_keywords( $pins );
    }
}

/**
 * Keep pinned keyword synced if an admin renames a short URL's keyword.
 *
 * @param array $args Action arguments from edit_link.
 */
function ypl_on_edit_link( $args ) {
    if ( !is_array( $args ) || count( $args ) < 3 ) {
        return;
    }

    $old_keyword = (string) $args[1];
    $new_keyword = (string) $args[2];

    if ( $old_keyword === '' || $new_keyword === '' || $old_keyword === $new_keyword ) {
        return;
    }

    $pins = ypl_get_pinned_keywords();
    $idx  = array_search( $old_keyword, $pins, true );
    if ( $idx !== false ) {
        $pins[ $idx ] = $new_keyword;
        ypl_save_pinned_keywords( $pins );
    }
}

/**
 * Clean up plugin options on deactivation when enabled.
 */
function ypl_on_deactivate() {
    if ( !ypl_cleanup_enabled() ) {
        return;
    }

    yourls_delete_option( YPL_OPT_PINS );
    yourls_delete_option( YPL_OPT_MODE );
    yourls_delete_option( YPL_OPT_COMPACT_COLS );
    yourls_delete_option( YPL_OPT_COMPACT_CLICKS );
    yourls_delete_option( YPL_OPT_PAGINATION );
    yourls_delete_option( YPL_OPT_REORDER );
    yourls_delete_option( YPL_OPT_CLEANUP );
}
