<?php

if ( !defined( 'YOURLS_ABSPATH' ) ) {
    die();
}

/**
 * Fetch database records for all pinned keywords, preserving pin order
 * and pruning any keywords that no longer exist.
 *
 * @return array<int,object>
 */
function ypl_fetch_pinned_records() {
    $keywords = ypl_get_pinned_keywords();
    if ( empty( $keywords ) ) {
        return array();
    }

    $ydb          = yourls_get_db();
    $table        = YOURLS_DB_TABLE_URL;
    $placeholders = array();
    $binds        = array();

    foreach ( $keywords as $i => $kw ) {
        $param           = 'kw' . $i;
        $placeholders[]  = ':' . $param;
        $binds[ $param ] = $kw;
    }

    $sql  = "SELECT keyword, url, title, timestamp, ip, clicks FROM `{$table}` WHERE keyword IN (" . implode( ', ', $placeholders ) . ')';
    $rows = $ydb->fetchObjects( $sql, $binds );

    $by_kw = array();
    if ( is_array( $rows ) ) {
        foreach ( $rows as $row ) {
            $by_kw[ (string) $row->keyword ] = $row;
        }
    }

    $ordered    = array();
    $valid_keys = array();

    foreach ( $keywords as $kw ) {
        if ( isset( $by_kw[ $kw ] ) ) {
            $ordered[]    = $by_kw[ $kw ];
            $valid_keys[] = $kw;
        }
    }

    if ( count( $valid_keys ) !== count( $keywords ) ) {
        ypl_save_pinned_keywords( $valid_keys );
    }

    return $ordered;
}

/**
 * Truncate a title to 50 characters with an ellipsis if it exceeds the limit.
 *
 * @param string $text  Title string.
 * @param int    $limit Max characters.
 * @return string
 */
function ypl_truncate_title( $text, $limit = 50 ) {
    $text = trim( (string) $text );
    if ( function_exists( 'mb_strlen' ) && function_exists( 'mb_substr' ) ) {
        if ( mb_strlen( $text, 'UTF-8' ) <= $limit ) {
            return $text;
        }
        return rtrim( mb_substr( $text, 0, $limit, 'UTF-8' ) ) . '…';
    }

    if ( strlen( $text ) <= $limit ) {
        return $text;
    }

    return rtrim( substr( $text, 0, $limit ) ) . '…';
}

/**
 * Build a Regular-mode row using YOURLS's native yourls_table_add_row()
 * and namespace its DOM IDs so native Edit, Share, Stats, and Delete work
 * without colliding with the matching row in #main_table.
 *
 * @param object $record      Database link object.
 * @param int    $index       Zero-based position in pinned list.
 * @param int    $total       Total pinned links.
 * @param bool   $show_arrows Whether to include reorder arrows.
 * @return string
 */
function ypl_build_regular_row( $record, $index, $total, $show_arrows ) {
    $keyword   = (string) $record->keyword;
    $url       = (string) $record->url;
    $title     = (string) $record->title;
    $ip        = (string) $record->ip;
    $clicks    = (int) $record->clicks;
    $timestamp = strtotime( (string) $record->timestamp );

    $row_html = yourls_table_add_row( $keyword, $url, $title, $ip, $clicks, $timestamp );

    $orig_id = yourls_string2htmlid( $keyword );
    $new_id  = 'ypl_' . $orig_id;
    $q_orig  = preg_quote( $orig_id, '/' );

    $row_html = preg_replace( '/id="([a-z0-9_-]+)-' . $q_orig . '"/i', 'id="$1-' . $new_id . '"', $row_html );
    $row_html = str_replace( 'id="keyword_' . $orig_id . '"', 'id="keyword_' . $new_id . '"', $row_html );
    $row_html = str_replace( "toggle_share('" . $orig_id . "')", "toggle_share('" . $new_id . "')", $row_html );
    $row_html = str_replace( "edit_link_display('" . $orig_id . "')", "edit_link_display('" . $new_id . "')", $row_html );
    $row_html = str_replace( "remove_link('" . $orig_id . "')", "remove_link('" . $new_id . "')", $row_html );

    if ( $show_arrows && $total > 1 ) {
        $arrows_html = ypl_render_reorder_controls( $keyword, $index, $total );
        $row_html    = preg_replace(
            '/(<td[^>]*class="[^"]*keyword[^"]*"[^>]*>)/i',
            '$1' . $arrows_html,
            $row_html,
            1
        );
    }

    return $row_html;
}

/**
 * Render up/down reorder arrows for a pinned item.
 *
 * @param string $keyword Link keyword.
 * @param int    $index   Zero-based index.
 * @param int    $total   Total pinned count.
 * @return string
 */
function ypl_render_reorder_controls( $keyword, $index, $total ) {
    $enc_kw = rawurlencode( $keyword );
    $html   = '<span class="ypl_reorder_wrap">';

    if ( $index > 0 ) {
        $html .= '<a href="#ypl-up-' . $enc_kw . '" class="ypl_reorder_btn ypl_move_up" title="' . yourls_esc_attr__( 'Move pin up' ) . '" onclick="yplMovePin(this, \'move_up\'); return false;">&#9650;</a>';
    } else {
        $html .= '<span class="ypl_reorder_btn ypl_reorder_disabled" aria-hidden="true">&#9650;</span>';
    }

    if ( $index < $total - 1 ) {
        $html .= '<a href="#ypl-down-' . $enc_kw . '" class="ypl_reorder_btn ypl_move_down" title="' . yourls_esc_attr__( 'Move pin down' ) . '" onclick="yplMovePin(this, \'move_down\'); return false;">&#9660;</a>';
    } else {
        $html .= '<span class="ypl_reorder_btn ypl_reorder_disabled" aria-hidden="true">&#9660;</span>';
    }

    $html .= '</span>';
    return $html;
}

/**
 * Build the complete HTML for the pinned links container.
 *
 * @return string
 */
function ypl_get_pinned_section_html() {
    $records = ypl_fetch_pinned_records();
    if ( empty( $records ) ) {
        return '<div id="ypl_pinned_container" class="ypl_empty"></div>';
    }

    $mode         = ypl_get_display_mode();
    $show_arrows  = ypl_show_reorder_arrows();
    $total        = count( $records );
    $settings_url = yourls_admin_url( 'plugins.php?page=ypl_pinned_links' );

    $html  = '<div id="ypl_pinned_container" class="ypl_mode_' . yourls_esc_attr( $mode ) . '">';
    $html .= '<div class="ypl_section_header">';
    $html .= '<span class="ypl_section_title">' . yourls_esc_html__( 'Pinned Links' ) . ' (' . (int) $total . ')</span>';
    $html .= '<a href="' . yourls_esc_attr( $settings_url ) . '" class="ypl_settings_link">' . yourls_esc_html__( 'Options' ) . '</a>';
    $html .= '</div>';

    if ( $mode === 'compact' ) {
        $compact_cols = ypl_get_compact_columns();
        $show_clicks  = ypl_compact_show_clicks();
        $list_class   = 'ypl_compact_list' . ( $compact_cols === '2' ? ' ypl_compact_cols_2' : '' );

        $html .= '<ul id="ypl_pinned_list" class="' . yourls_esc_attr( $list_class ) . '">';
        foreach ( $records as $index => $rec ) {
            $kw          = (string) $rec->keyword;
            $short_url   = yourls_link( $kw );
            $dest_url    = (string) $rec->url;
            $raw_title   = trim( (string) $rec->title ) !== '' ? (string) $rec->title : $dest_url;
            $short_title = ypl_truncate_title( $raw_title, 50 );
            $clicks      = (int) $rec->clicks;
            $enc_kw      = rawurlencode( $kw );

            $html .= '<li class="ypl_compact_item" data-keyword="' . yourls_esc_attr( $kw ) . '">';
            if ( $show_arrows && $total > 1 ) {
                $html .= ypl_render_reorder_controls( $kw, $index, $total );
            }
            $html .= '<a href="' . yourls_esc_attr( $short_url ) . '" class="ypl_compact_short" target="_blank" rel="noopener noreferrer">' . yourls_esc_html( $kw ) . '</a>';
            $html .= '<span class="ypl_compact_sep">|</span>';
            $html .= '<a href="' . yourls_esc_attr( $dest_url ) . '" class="ypl_compact_title" title="' . yourls_esc_attr( $raw_title ) . '" target="_blank" rel="noopener noreferrer">' . yourls_esc_html( $short_title ) . '</a>';
            if ( $show_clicks ) {
                $html .= '<span class="ypl_compact_sep">|</span>';
                $html .= '<span class="ypl_compact_clicks" title="' . yourls_esc_attr__( 'Clicks' ) . '">' . $clicks . '</span>';
            }
            $html .= '<a href="#ypl-pin-' . $enc_kw . '" class="ypl_compact_unpin" title="' . yourls_esc_attr__( 'Unpin link' ) . '" onclick="yplTogglePin(this); return false;" aria-label="' . yourls_esc_attr__( 'Unpin link' ) . '"></a>';
            $html .= '</li>';
        }
        $html .= '</ul>';
    } else {
        $html .= '<table id="ypl_pinned_table" class="tblSorter" cellpadding="0" cellspacing="1">';
        $html .= '<thead><tr>';
        $html .= '<th class="ypl_head_shorturl">' . yourls_esc_html__( 'Short URL' ) . '</th>';
        $html .= '<th class="ypl_head_longurl">' . yourls_esc_html__( 'Original URL' ) . '</th>';
        $html .= '<th class="ypl_head_date">' . yourls_esc_html__( 'Date' ) . '</th>';
        $html .= '<th class="ypl_head_ip">' . yourls_esc_html__( 'IP' ) . '</th>';
        $html .= '<th class="ypl_head_clicks">' . yourls_esc_html__( 'Clicks' ) . '</th>';
        $html .= '<th class="ypl_head_actions">' . yourls_esc_html__( 'Actions' ) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ( $records as $index => $rec ) {
            $html .= ypl_build_regular_row( $rec, $index, $total, $show_arrows );
        }

        $html .= '</tbody></table>';
    }

    $html .= '</div>';
    return $html;
}

/**
 * Echo the pinned links section right before #main_table.
 */
function ypl_render_pinned_section() {
    if ( !ypl_should_display_on_current_page() ) {
        return;
    }

    echo ypl_get_pinned_section_html();
}
