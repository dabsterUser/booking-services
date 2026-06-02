<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class RB_Customer {

    public static function get( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}rb_customers WHERE id = %d", $id ) );
    }

    public static function find_by_email( $email ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}rb_customers WHERE email = %s LIMIT 1", $email ) );
    }

    public static function find_by_phone( $phone ) {
        global $wpdb;
        $clean = preg_replace( '/\D/', '', $phone );
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}rb_customers WHERE REPLACE(REPLACE(REPLACE(phone,' ',''),'-',''),'(','') LIKE %s LIMIT 1", '%' . $clean . '%' ) );
    }

    /** Search by email or phone — used in admin customer search */
    public static function search( $query ) {
        global $wpdb;
        $t    = $wpdb->prefix . 'rb_customers';
        $like = '%' . $wpdb->esc_like( $query ) . '%';
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$t} WHERE email LIKE %s OR phone LIKE %s OR first_name LIKE %s OR last_name LIKE %s ORDER BY created_at DESC LIMIT 50",
            $like, $like, $like, $like
        ) );
    }

    public static function get_all( $limit = 100, $offset = 0 ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}rb_customers ORDER BY created_at DESC LIMIT %d OFFSET %d",
            $limit, $offset
        ) );
    }

    /** Upsert: create or update by email */
    public static function upsert( $data ) {
        global $wpdb;
        $t        = $wpdb->prefix . 'rb_customers';
        $existing = self::find_by_email( $data['email'] );

        $sanitized = [
            'first_name'  => sanitize_text_field( $data['first_name'] ?? '' ),
            'last_name'   => sanitize_text_field( $data['last_name']  ?? '' ),
            'email'       => sanitize_email( $data['email'] ),
            'phone'       => sanitize_text_field( $data['phone'] ?? '' ),
        ];
        if ( isset( $data['date_of_birth'] ) ) $sanitized['date_of_birth'] = sanitize_text_field( $data['date_of_birth'] );
        if ( isset( $data['notes'] ) )         $sanitized['notes']         = sanitize_textarea_field( $data['notes'] );

        if ( $existing ) {
            $wpdb->update( $t, $sanitized, [ 'id' => $existing->id ] );
            return $existing->id;
        }

        $sanitized['medical_history'] = '';
        $sanitized['consent_form']    = '';
        $wpdb->insert( $t, $sanitized );
        return $wpdb->insert_id;
    }

    /** Save medical history form (JSON blob) */
    public static function save_medical_history( $customer_id, $history_data ) {
        global $wpdb;
        return $wpdb->update(
            $wpdb->prefix . 'rb_customers',
            [ 'medical_history' => wp_json_encode( $history_data ), 'updated_at' => current_time( 'mysql' ) ],
            [ 'id' => absint( $customer_id ) ]
        );
    }

    /** Save signed consent form */
    public static function save_consent( $customer_id, $consent_text, $ip = '' ) {
        global $wpdb;
        return $wpdb->update(
            $wpdb->prefix . 'rb_customers',
            [
                'consent_form'      => sanitize_textarea_field( $consent_text ),
                'consent_signed_at' => current_time( 'mysql' ),
                'consent_ip'        => sanitize_text_field( $ip ),
                'updated_at'        => current_time( 'mysql' ),
            ],
            [ 'id' => absint( $customer_id ) ]
        );
    }

    public static function mark_patch_test( $customer_id ) {
        global $wpdb;
        return $wpdb->update(
            $wpdb->prefix . 'rb_customers',
            [ 'patch_test_done' => 1, 'patch_test_date' => current_time( 'Y-m-d' ) ],
            [ 'id' => absint( $customer_id ) ]
        );
    }

    /** Full bookings for a customer */
    public static function get_bookings( $customer_id ) {
        global $wpdb;
        $bt = $wpdb->prefix . 'rb_bookings';
        $st = $wpdb->prefix . 'rb_services';
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT b.*, s.name AS service_name, s.category, s.duration, s.buffer_time
             FROM {$bt} b LEFT JOIN {$st} s ON b.service_id = s.id
             WHERE b.customer_id = %d ORDER BY b.booking_date DESC, b.start_time DESC",
            $customer_id
        ) );
    }
}
