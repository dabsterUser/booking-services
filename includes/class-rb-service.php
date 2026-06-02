<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class RB_Service {

    public static function get_all( $active_only = true ) {
        global $wpdb;
        $t = $wpdb->prefix . 'rb_services';
        $w = $active_only ? 'WHERE is_active = 1' : '';
        return $wpdb->get_results( "SELECT * FROM {$t} {$w} ORDER BY sort_order ASC, id ASC" );
    }

    public static function get_by_category() {
        global $wpdb;
        $ct = $wpdb->prefix . 'rb_categories';
        $categories = $wpdb->get_results("SELECT * FROM {$ct} ORDER BY sort_order ASC, name ASC");

        $all  = self::get_all();
        $cats = [];

        // Initialize all categories (even if empty)
        foreach ($categories as $cat) {
            $cats[$cat->name] = [];
        }

        foreach ( $all as $s ) {
            $cat_name = $s->category ?: 'Uncategorized';
            $cats[ $cat_name ][] = $s;
        }

        // Remove empty categories if desired, or keep them.
        return array_filter($cats);
    }

    public static function get( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}rb_services WHERE id = %d", $id ) );
    }

    public static function get_by_name( $name ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}rb_services WHERE LOWER(name) = LOWER(%s) AND is_active = 1 LIMIT 1", $name
        ) );
    }

    public static function insert( $data ) {
        global $wpdb;
        $result = $wpdb->insert( $wpdb->prefix . 'rb_services', self::sanitize( $data ) );
        if ( $result === false ) return false;
        return $wpdb->insert_id;
    }

    public static function update( $id, $data ) {
        global $wpdb;
        return $wpdb->update( $wpdb->prefix . 'rb_services', self::sanitize( $data ), [ 'id' => absint( $id ) ] );
    }

    public static function delete( $id ) {
        global $wpdb;
        return $wpdb->update( $wpdb->prefix . 'rb_services', [ 'is_active' => 0 ], [ 'id' => absint( $id ) ] );
    }

    private static function sanitize( $d ) {
        return [
            'name'                  => sanitize_text_field( $d['name'] ),
            'category'              => sanitize_text_field( $d['category'] ?? 'General' ),
            'category_id'           => absint( $d['category_id'] ?? 0 ),
            'description'           => sanitize_textarea_field( $d['description'] ?? '' ),
            'steps'                 => sanitize_textarea_field( $d['steps'] ?? '' ),
            'benefits'              => sanitize_textarea_field( $d['benefits'] ?? '' ),
            'duration'              => absint( $d['duration'] ),
            'buffer_time'           => absint( $d['buffer_time'] ?? 10 ),
            'price'                 => floatval( $d['price'] ),
            'deposit'               => floatval( $d['deposit'] ?? 0 ),
            'currency'              => sanitize_text_field( $d['currency'] ?? 'CAD' ),
            'thumbnail_url'         => esc_url_raw( $d['thumbnail_url'] ?? '' ),
            'is_free'               => ! empty( $d['is_free'] ) ? 1 : ( floatval( $d['price'] ?? 1 ) == 0 ? 1 : 0 ),
            'requires_consultation' => ! empty( $d['requires_consultation'] ) ? 1 : 0,
            'sort_order'            => absint( $d['sort_order'] ?? 0 ),
            'is_active'             => ! empty( $d['is_active'] ) ? 1 : 0,
        ];
    }
}
