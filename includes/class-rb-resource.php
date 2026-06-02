<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Resource constraint engine.
 * Enforces:
 *  1. Laser synchronicity  – only 1 laser job at a time (1 machine)
 *  2. Facial room limit    – only 1 facial at a time (1 room)
 */
class RB_Resource {

    /** Get all resources a service requires */
    public static function get_for_service( $service_id ) {
        global $wpdb;
        $rt  = $wpdb->prefix . 'rb_resources';
        $srt = $wpdb->prefix . 'rb_service_resources';
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT r.* FROM {$rt} r
             INNER JOIN {$srt} sr ON r.id = sr.resource_id
             WHERE sr.service_id = %d AND r.is_active = 1",
            $service_id
        ) );
    }

    /**
     * Check whether all required resources are free for a given date + time window.
     *
     * @param int    $service_id
     * @param string $date        Y-m-d
     * @param string $start_time  H:i
     * @param string $end_time    H:i  (service end, WITHOUT buffer)
     * @param int    $staff_id    Optional staff ID
     * @return true|WP_Error  true = available, WP_Error = resource conflict message
     */
    public static function check_availability( $service_id, $date, $start_time, $end_time, $staff_id = 0 ) {
        global $wpdb;
        $bt  = $wpdb->prefix . 'rb_bookings';
        $st  = $wpdb->prefix . 'rb_services';
        $srt = $wpdb->prefix . 'rb_service_resources';

        $resources = self::get_for_service( $service_id );
        if ( empty( $resources ) ) return true;

        foreach ( $resources as $resource ) {
            // Find all services that use this resource
            $svc_ids = $wpdb->get_col( $wpdb->prepare(
                "SELECT service_id FROM {$srt} WHERE resource_id = %d",
                $resource->id
            ) );
            if ( empty( $svc_ids ) ) continue;

            $ids_in = implode( ',', array_map( 'absint', $svc_ids ) );

            // Count overlapping confirmed/pending bookings for those services
            $overlapping = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$bt} b
                 WHERE b.service_id IN ({$ids_in})
                   AND b.booking_date = %s
                   AND b.status NOT IN ('cancelled','refused')
                   AND b.start_time < %s
                   AND b.end_time > %s",
                $date, $end_time, $start_time
            ) );

            if ( (int) $overlapping >= (int) $resource->capacity ) {
                return new WP_Error(
                    'resource_conflict',
                    sprintf(
                        'This service is not available at this time — the %s is already in use.',
                        $resource->name
                    )
                );
            }
        }

        // Also check staff availability
        $staff_table = $wpdb->prefix . 'rb_staff';
        $active_staff = $wpdb->get_results("SELECT id FROM {$staff_table} WHERE is_active = 1");
        if ( empty($active_staff) ) return true;

        if ($staff_id > 0) {
            // Specific staff member requested. Check if they are busy OR if the slot is full.
            $is_busy = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$bt}
                 WHERE staff_id = %d
                   AND booking_date = %s
                   AND status NOT IN ('cancelled','refused')
                   AND start_time < %s
                   AND end_time > %s",
                $staff_id, $date, $end_time, $start_time
            ) );
            if ( (int) $is_busy > 0 ) {
                return new WP_Error('staff_conflict', 'The selected staff member is already booked at this time.');
            }
        } else {
            // "Any Staff" requested. Ensure total bookings in this slot < total active staff.
            $busy_count = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$bt}
                 WHERE booking_date = %s
                   AND status NOT IN ('cancelled','refused')
                   AND start_time < %s
                   AND end_time > %s",
                $date, $end_time, $start_time
            ) );

            if ( (int)$busy_count >= count($active_staff) ) {
                return new WP_Error('no_staff_available', 'No staff members are available at this time.');
            }
        }

        return true;
    }

    /**
     * Filter a slot list by resource availability.
     * Used by RB_Booking::get_available_slots().
     */
    public static function filter_slots( $service_id, $date, $slots ) {
        $filtered = [];
        foreach ( $slots as $slot ) {
            $check = self::check_availability( $service_id, $date, $slot['start'], $slot['end'] );
            if ( $check === true ) {
                $filtered[] = $slot;
            }
        }
        return $filtered;
    }
}
