<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class RB_Booking {

    public static function get_all( $args = [] ) {
        global $wpdb;
        $bt    = $wpdb->prefix . 'rb_bookings';
        $st    = $wpdb->prefix . 'rb_services';
        $where = '1=1';

        if ( ! empty( $args['service_id'] ) ) $where .= $wpdb->prepare( ' AND b.service_id = %d', $args['service_id'] );
        if ( ! empty( $args['date'] ) )       $where .= $wpdb->prepare( ' AND b.booking_date = %s', $args['date'] );
        if ( ! empty( $args['status'] ) )     $where .= $wpdb->prepare( ' AND b.status = %s', $args['status'] );
        if ( ! empty( $args['customer_id'] )) $where .= $wpdb->prepare( ' AND b.customer_id = %d', $args['customer_id'] );

        $limit  = ! empty( $args['limit'] )  ? absint( $args['limit'] )  : 200;
        $offset = ! empty( $args['offset'] ) ? absint( $args['offset'] ) : 0;

        return $wpdb->get_results(
            "SELECT b.*, s.name AS service_name, s.category, s.duration, s.buffer_time, s.price, s.deposit
             FROM {$bt} b
             LEFT JOIN {$st} s ON b.service_id = s.id
             WHERE {$where}
             ORDER BY b.booking_date DESC, b.start_time ASC
             LIMIT {$limit} OFFSET {$offset}"
        );
    }

    public static function get( $id ) {
        global $wpdb;
        $bt = $wpdb->prefix . 'rb_bookings';
        $st = $wpdb->prefix . 'rb_services';
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT b.*, s.name AS service_name, s.category, s.duration, s.buffer_time,
                    s.price, s.deposit, s.currency, s.requires_patch_test, s.requires_consultation
             FROM {$bt} b LEFT JOIN {$st} s ON b.service_id = s.id WHERE b.id = %d", $id
        ) );
    }

    /**
     * Get available slots — enforces business hours, existing bookings, blocked times, AND resource constraints.
     */
    public static function get_available_slots( $service_id, $date, $staff_id = 0 ) {
        global $wpdb;
        $service = RB_Service::get( $service_id );
        if ( ! $service ) return [];

        // Check day-of-week is allowed
        $allowed_days = get_option( 'rb_booking_days', [1,2,3,4,5] );
        $dow          = (int) date( 'N', strtotime( $date ) ); // 1=Mon … 7=Sun
        if ( ! in_array( $dow, array_map( 'intval', $allowed_days ) ) ) return [];

        // Use weekend hours for Sat (6) and Sun (7)
        $is_weekend = in_array( $dow, [ 6, 7 ] );
        $biz_start  = $is_weekend
            ? get_option( 'rb_weekend_start', '10:00' )
            : get_option( 'rb_business_start', '09:00' );
        $biz_end    = $is_weekend
            ? get_option( 'rb_weekend_end', '19:00' )
            : get_option( 'rb_business_end', '19:00' );
        $interval  = (int) get_option( 'rb_time_slot_interval', 15 );
        $duration  = (int) $service->duration;
        $buffer    = (int) $service->buffer_time;
        $block_min = $duration + $buffer;

        $start_ts = strtotime( "{$date} {$biz_start}" );
        $end_ts   = strtotime( "{$date} {$biz_end}" );
        $now_ts   = time();

        // Existing bookings for this service or this staff
        $bt = $wpdb->prefix . 'rb_bookings';
        $staff_id = absint($staff_id);

        $sql = "SELECT start_time, buffer_end_time FROM {$bt}
                WHERE booking_date = %s AND status NOT IN ('cancelled','refused')";

        if ($staff_id > 0) {
            // If specific staff selected, they must be free
            $sql .= $wpdb->prepare(" AND (service_id = %d OR staff_id = %d)", $service_id, $staff_id);
        } else {
            // No specific staff, just check service-level availability (or we might want to check if ANY staff is free)
            $sql .= $wpdb->prepare(" AND service_id = %d", $service_id);
        }

        $existing = $wpdb->get_results( $wpdb->prepare($sql, $date) );

        // Blocked times
        $blt = $wpdb->prefix . 'rb_blocked_times';
        $blocked_sql = "SELECT start_time, end_time FROM {$blt} WHERE block_date = %s";
        if ($staff_id > 0) {
            $blocked_sql .= $wpdb->prepare(" AND (staff_id = 0 OR staff_id = %d)", $staff_id);
        } else {
            $blocked_sql .= " AND staff_id = 0";
        }
        $blocked = $wpdb->get_results( $wpdb->prepare($blocked_sql, $date) );

        $slots = [];
        for ( $ts = $start_ts; $ts + $block_min * 60 <= $end_ts; $ts += $interval * 60 ) {
            if ( $ts <= $now_ts ) continue;

            $s_time    = date( 'H:i', $ts );
            $e_time    = date( 'H:i', $ts + $duration * 60 );
            $blk_end   = date( 'H:i', $ts + $block_min * 60 );

            // Check against existing bookings
            $ok = true;
            foreach ( $existing as $row ) {
                $ex_s = strtotime( "{$date} {$row->start_time}" );
                $ex_e = strtotime( "{$date} {$row->buffer_end_time}" );
                if ( $ts < $ex_e && ( $ts + $block_min * 60 ) > $ex_s ) { $ok = false; break; }
            }
            if ( ! $ok ) continue;

            // Check blocked times
            foreach ( $blocked as $blk ) {
                $bs = strtotime( "{$date} {$blk->start_time}" );
                $be = strtotime( "{$date} {$blk->end_time}" );
                if ( $ts < $be && ( $ts + $block_min * 60 ) > $bs ) { $ok = false; break; }
            }
            if ( ! $ok ) continue;

            // Check resource constraints
            $resource_check = RB_Resource::check_availability( $service_id, $date, $s_time, $e_time, $staff_id );
            if ( is_wp_error( $resource_check ) ) continue;

            $slots[] = [ 'start' => $s_time, 'end' => $e_time, 'block_end' => $blk_end ];
        }
        return $slots;
    }

    /**
     * Insert a new booking.
     * $admin = true skips deposit requirement (owner booking without payment).
     */
    public static function insert( $data, $admin = false ) {
        global $wpdb;
        $bt = $wpdb->prefix . 'rb_bookings';

        $service = RB_Service::get( absint( $data['service_id'] ) );
        if ( ! $service ) return new WP_Error( 'no_service', 'Service not found.' );

        $duration   = (int) $service->duration;
        $buffer     = (int) $service->buffer_time;
        $start_time = sanitize_text_field( $data['start_time'] );
        $date       = sanitize_text_field( $data['booking_date'] );
        $start_ts   = strtotime( "{$date} {$start_time}" );
        $end_ts     = $start_ts + $duration * 60;
        $buf_ts     = $end_ts + $buffer * 60;

        $end_time        = date( 'H:i:s', $end_ts );
        $buffer_end_time = date( 'H:i:s', $buf_ts );

        // Slot availability check
        if ( ! $admin ) {
            $slots = self::get_available_slots( $service->id, $date );
            if ( ! in_array( $start_time, array_column( $slots, 'start' ) ) ) {
                return new WP_Error( 'slot_taken', 'This time slot is no longer available.' );
            }
        }

        // Resource check
        $res_check = RB_Resource::check_availability( $service->id, $date, $start_time, $end_time );
        if ( is_wp_error( $res_check ) ) return $res_check;

        // Upsert customer
        $customer_id = 0;
        if ( ! empty( $data['customer_email'] ) ) {
            $customer_id = RB_Customer::upsert( [
                'first_name' => $data['customer_first_name'] ?? '',
                'last_name'  => $data['customer_last_name']  ?? '',
                'email'      => $data['customer_email'],
                'phone'      => $data['customer_phone'] ?? '',
            ] );
        }

        $row = [
            'service_id'      => absint( $service->id ),
            'staff_id'        => absint( $data['staff_id'] ?? 0 ),
            'customer_id'     => absint( $customer_id ),
            'customer_name'   => sanitize_text_field( trim( ( $data['customer_first_name'] ?? '' ) . ' ' . ( $data['customer_last_name'] ?? '' ) ) ),
            'customer_email'  => sanitize_email( $data['customer_email'] ),
            'customer_phone'  => sanitize_text_field( $data['customer_phone'] ?? '' ),
            'booking_date'    => $date,
            'start_time'      => $start_time,
            'end_time'        => $end_time,
            'buffer_end_time' => $buffer_end_time,
            'status'          => $admin ? 'confirmed' : 'pending',
            'payment_status'  => ( $admin || $service->is_free ) ? 'paid' : 'unpaid',
            'total_amount'    => floatval( $service->price ),
            'deposit_paid'    => 0.00,
            'notes'           => sanitize_textarea_field( $data['notes'] ?? '' ),
            'booked_by'       => $admin ? 'admin' : 'customer',
        ];

        $result = $wpdb->insert( $bt, $row );
        if ( $result === false ) return new WP_Error( 'db_error', 'Could not save booking: ' . $wpdb->last_error );
        return $wpdb->insert_id;
    }

    public static function update_status( $id, $status ) {
        global $wpdb;
        return $wpdb->update( $wpdb->prefix . 'rb_bookings',
            [ 'status' => sanitize_text_field( $status ), 'updated_at' => current_time( 'mysql' ) ],
            [ 'id' => absint( $id ) ]
        );
    }

    public static function mark_paid( $id, $stripe_pi_id, $amount ) {
        global $wpdb;
        $wpdb->update( $wpdb->prefix . 'rb_bookings', [
            'status'           => 'confirmed',
            'payment_status'   => 'deposit_paid',
            'stripe_pi_id'     => sanitize_text_field( $stripe_pi_id ),
            'deposit_paid'     => floatval( $amount ),
            'updated_at'       => current_time( 'mysql' ),
        ], [ 'id' => absint( $id ) ] );
        // Send confirmation email
        $booking = self::get( $id );
        if ( $booking ) RB_Mailer::send_confirmation( $booking );
    }

    public static function mark_completed( $id ) {
        global $wpdb;
        self::update_status( $id, 'completed' );
        $booking = self::get( $id );
        if ( $booking ) {
            RB_Mailer::send_aftercare( $booking );
            $wpdb->update( $wpdb->prefix . 'rb_bookings', [ 'aftercare_sent' => 1 ], [ 'id' => absint( $id ) ] );
        }
    }

    public static function refuse( $id, $reason, $refund_deposit = true ) {
        global $wpdb;
        $wpdb->update( $wpdb->prefix . 'rb_bookings', [
            'status'         => 'refused',
            'refusal_reason' => sanitize_textarea_field( $reason ),
            'updated_at'     => current_time( 'mysql' ),
        ], [ 'id' => absint( $id ) ] );
        // TODO: trigger Stripe refund if $refund_deposit
    }

    public static function cancel( $id ) { return self::update_status( $id, 'cancelled' ); }

    /** Check 48-hour reschedule window */
    public static function can_reschedule( $booking_id ) {
        $b = self::get( $booking_id );
        if ( ! $b ) return false;
        $hours_required = (int) get_option( 'rb_reschedule_hours', 48 );
        $appt_ts        = strtotime( $b->booking_date . ' ' . $b->start_time );
        return ( $appt_ts - time() ) > ( $hours_required * 3600 );
    }

    /** Submit a reschedule request (customer-facing) */
    public static function request_reschedule( $booking_id, $new_date, $new_time, $reason = '' ) {
        if ( ! self::can_reschedule( $booking_id ) ) {
            return new WP_Error( 'too_late', 'Rescheduling is not permitted within ' . get_option( 'rb_reschedule_hours', 48 ) . ' hours of the appointment.' );
        }
        global $wpdb;
        $wpdb->insert( $wpdb->prefix . 'rb_reschedule_requests', [
            'booking_id'     => absint( $booking_id ),
            'requested_date' => sanitize_text_field( $new_date ),
            'requested_time' => sanitize_text_field( $new_time ),
            'reason'         => sanitize_textarea_field( $reason ),
            'status'         => 'pending',
        ] );
        return $wpdb->insert_id;
    }

    /** Owner approves a reschedule request */
    public static function approve_reschedule( $request_id ) {
        global $wpdb;
        $rrt = $wpdb->prefix . 'rb_reschedule_requests';
        $req = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$rrt} WHERE id = %d", $request_id ) );
        if ( ! $req ) return false;

        $booking = self::get( $req->booking_id );
        if ( ! $booking ) return false;

        $service  = RB_Service::get( $booking->service_id );
        $duration = (int) $service->duration;
        $buffer   = (int) $service->buffer_time;
        $start_ts = strtotime( $req->requested_date . ' ' . $req->requested_time );
        $end_ts   = $start_ts + $duration * 60;
        $buf_ts   = $end_ts + $buffer * 60;

        $wpdb->update( $wpdb->prefix . 'rb_bookings', [
            'booking_date'    => $req->requested_date,
            'start_time'      => $req->requested_time,
            'end_time'        => date( 'H:i:s', $end_ts ),
            'buffer_end_time' => date( 'H:i:s', $buf_ts ),
            'updated_at'      => current_time( 'mysql' ),
        ], [ 'id' => $req->booking_id ] );

        $wpdb->update( $rrt, [
            'status'      => 'approved',
            'reviewed_at' => current_time( 'mysql' ),
            'reviewed_by' => wp_get_current_user()->user_login,
        ], [ 'id' => absint( $request_id ) ] );

        $booking = self::get( $req->booking_id );
        if ( $booking ) RB_Mailer::send_reschedule_confirmation( $booking );
        return true;
    }
}
