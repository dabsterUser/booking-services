<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class RB_Mailer {

    private static function biz_name() {
        return get_option( 'rb_business_name', get_bloginfo( 'name' ) );
    }

    private static function from_header() {
        return 'From: ' . self::biz_name() . ' <' . get_option( 'admin_email' ) . '>';
    }

    /* ────────────────────────────────────────────────
     * 1. Booking Confirmation + T&C
     * ──────────────────────────────────────────────── */
    public static function send_confirmation( $booking ) {
        $terms   = get_option( 'rb_terms_conditions', '' );
        $subject = 'Booking Confirmed ✅ — ' . $booking->service_name . ' on ' . date( 'F j, Y', strtotime( $booking->booking_date ) );

        $body = self::header( '✅ You\'re Booked!' )
            . self::hero(
                '🎉 Booking Confirmed!',
                'Hi ' . esc_html( $booking->customer_name ) . ', your appointment is confirmed. We look forward to seeing you!',
                '#2563eb'
              )
            . self::booking_card( $booking )
            . self::info_box(
                '📋 Medical History & Consent',
                'Medical history and consent documentation will be completed on-site at the time of your appointment. No prior forms are required.',
                '#eff6ff', '#bfdbfe', '#1e40af'
              )
            . self::info_box(
                '💳 Payment Summary',
                self::payment_summary_text( $booking ),
                '#f0fdf4', '#bbf7d0', '#15803d'
              )
            . ( $terms ? self::terms_box( $terms ) : '' )
            . self::policy_reminder()
            . self::footer();

        self::send( $booking->customer_email, $subject, $body );
        self::notify_admin(
            '🆕 New Booking: ' . $booking->service_name . ' — ' . $booking->customer_name . ' (' . $booking->booking_date . ')',
            $body
        );
    }

    /* ────────────────────────────────────────────────
     * 2. 24-Hour Reminder — called by daily cron
     * ──────────────────────────────────────────────── */
    public static function send_upcoming_reminders() {
        global $wpdb;
        $bt       = $wpdb->prefix . 'rb_bookings';
        $tomorrow = date( 'Y-m-d', strtotime( '+1 day' ) );
        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT b.*, s.name AS service_name, s.category, s.currency
             FROM {$bt} b
             LEFT JOIN {$wpdb->prefix}rb_services s ON b.service_id = s.id
             WHERE b.booking_date = %s
               AND b.status = 'confirmed'
               AND b.reminder_sent = 0",
            $tomorrow
        ) );
        foreach ( $bookings as $b ) {
            self::send_reminder( $b );
            $wpdb->update( $bt, [ 'reminder_sent' => 1 ], [ 'id' => $b->id ] );
        }
    }

    public static function send_reminder( $booking ) {
        $date_fmt = date( 'l, F j, Y', strtotime( $booking->booking_date ) );
        $subject  = '⏰ Reminder: Your appointment is tomorrow — ' . $booking->service_name;

        $body = self::header( '⏰ Appointment Tomorrow' )
            . self::hero(
                '⏰ See You Tomorrow!',
                'Hi ' . esc_html( $booking->customer_name ) . ', this is your 24-hour reminder. Your appointment is scheduled for tomorrow.',
                '#d97706'
              )
            . self::booking_card( $booking )
            . self::info_box(
                '📋 Medical History & Consent',
                'Medical history and consent documentation will be completed on-site at the time of your appointment. No prior forms are required.',
                '#eff6ff', '#bfdbfe', '#1e40af'
              )
            . self::info_box(
                '🚗 Getting Here',
                'Please arrive a few minutes early so we can get you settled in. If you are more than 15 minutes late, your appointment may be shortened or forfeited.',
                '#fefce8', '#fde68a', '#92400e'
              )
            . self::warning_box(
                '⚠️ Cancellation Policy',
                'Cancellations and rescheduling are <strong>not permitted within 48 hours</strong> of your appointment. If you need to make changes, please contact us as soon as possible.'
              )
            . self::footer();

        self::send( $booking->customer_email, $subject, $body );
    }

    /* ────────────────────────────────────────────────
     * 3. Aftercare email on completion
     * ──────────────────────────────────────────────── */
    public static function send_aftercare( $booking ) {
        $is_laser  = stripos( $booking->category ?? $booking->service_name, 'laser' ) !== false
                  || stripos( $booking->category ?? $booking->service_name, 'consultation' ) !== false;
        $aftercare = get_option( $is_laser ? 'rb_aftercare_laser' : 'rb_aftercare_facial', '' );
        $subject   = 'Your aftercare instructions — ' . $booking->service_name;

        $body = self::header( '✨ Thank You!' )
            . self::hero(
                '✨ Thank You for Your Visit!',
                'We hope you enjoyed your ' . esc_html( $booking->service_name ) . ' treatment. Here are your personalised aftercare instructions.',
                '#16a34a'
              )
            . self::aftercare_box( $aftercare )
            . self::info_box(
                '📅 Book Your Next Session',
                'For best results, we recommend booking your next session in 4–6 weeks. Use the link below to book online.',
                '#f0fdf4', '#bbf7d0', '#15803d'
              )
            . self::footer();

        self::send( $booking->customer_email, $subject, $body );
    }

    /* ────────────────────────────────────────────────
     * 4. Reschedule confirmation
     * ──────────────────────────────────────────────── */
    public static function send_reschedule_confirmation( $booking ) {
        $subject = '📅 Appointment Rescheduled — ' . $booking->service_name;
        $body    = self::header( '📅 Rescheduled' )
            . self::hero( '📅 Your Appointment Has Been Rescheduled', 'Hi ' . esc_html( $booking->customer_name ) . ', here are your updated appointment details.', '#7c3aed' )
            . self::booking_card( $booking )
            . self::footer();
        self::send( $booking->customer_email, $subject, $body );
    }

    /* ────────────────────────────────────────────────
     * 5. Refusal notification
     * ──────────────────────────────────────────────── */
    public static function send_refusal( $booking, $reason ) {
        $subject = 'Important notice regarding your appointment — ' . $booking->service_name;
        $body    = self::header( 'Appointment Notice' )
            . self::hero( 'Regarding Your Appointment', 'Dear ' . esc_html( $booking->customer_name ) . ', we have an important update about your upcoming appointment.', '#dc2626' )
            . "<div style='padding:0 0 20px'>"
            . "<p style='font-size:14px;color:#1e293b;line-height:1.7'>After careful review, our specialist has determined that the requested treatment may not be safe at this time.</p>"
            . "<p style='font-size:14px;color:#1e293b'><strong>Reason:</strong> " . esc_html( $reason ) . "</p>"
            . "</div>"
            . self::info_box( '💳 Booking Fee Refund', 'As per our policy, your $20 booking fee will be fully refunded to your original payment method. Please allow 3–5 business days.', '#f0fdf4', '#bbf7d0', '#15803d' )
            . self::info_box( '📅 Book a Consultation', 'We encourage you to book a free Consultation + Patch Test to discuss alternative options and find the best treatment plan for you.', '#eff6ff', '#bfdbfe', '#1e40af' )
            . self::footer();
        self::send( $booking->customer_email, $subject, $body );
    }

    /* ════════════════════════════════════════════════
       PRIVATE HTML BUILDERS
       ════════════════════════════════════════════════ */

    private static function header( $preview_text = '' ) {
        $biz = esc_html( self::biz_name() );
        return "<!DOCTYPE html><html><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width,initial-scale=1'>
        " . ( $preview_text ? "<meta name='description' content='" . esc_attr( $preview_text ) . "'>" : "" ) . "
        </head><body style='margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,\"Segoe UI\",Roboto,sans-serif'>
        <div style='max-width:600px;margin:32px auto;padding:0 16px'>
        <!-- Header bar -->
        <div style='background:#1a1a1a;border-radius:12px 12px 0 0;padding:20px 28px;display:flex;align-items:center;justify-content:space-between'>
            <div>
                <div style='color:#ffffff;font-size:18px;font-weight:800;letter-spacing:-0.02em'>{$biz}</div>
                <div style='color:#94a3b8;font-size:12px;margin-top:2px'>Laser Hair Removal &amp; Facial Treatments</div>
            </div>
        </div>
        <!-- Card body -->
        <div style='background:#ffffff;padding:32px 28px;border:1px solid #e2e8f0;border-top:none;border-radius:0 0 12px 12px'>";
    }

    private static function hero( $title, $subtitle, $color = '#2563eb' ) {
        return "<div style='border-left:4px solid {$color};padding:4px 0 4px 16px;margin-bottom:24px'>
            <h2 style='margin:0 0 6px;font-size:20px;font-weight:800;color:{$color}'>" . $title . "</h2>
            <p style='margin:0;font-size:14px;color:#475569;line-height:1.6'>" . $subtitle . "</p>
        </div>";
    }

    private static function booking_card( $booking ) {
        $rows = [
            [ '🛎️ Service',    esc_html( $booking->service_name ) ],
            [ '📅 Date',       esc_html( date( 'l, F j, Y', strtotime( $booking->booking_date ) ) ) ],
            [ '⏰ Time',       esc_html( substr( $booking->start_time, 0, 5 ) . ' – ' . substr( $booking->end_time, 0, 5 ) ) ],
            [ '🆔 Booking ID', '#' . esc_html( $booking->id ) ],
        ];
        if ( $booking->deposit_paid > 0 ) {
            $rows[] = [ '💳 Booking Fee Paid', esc_html( $booking->currency ?? 'CAD' ) . ' $' . number_format( $booking->deposit_paid, 2 ) ];
            $balance = max( 0, $booking->total_amount - $booking->deposit_paid );
            $rows[]  = [ '💵 Balance at Service', esc_html( $booking->currency ?? 'CAD' ) . ' $' . number_format( $balance, 2 ) ];
        }

        $html = "<div style='background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;margin-bottom:20px'>
            <div style='background:#1a1a1a;padding:12px 18px'>
                <span style='color:#ffffff;font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.06em'>Booking Details</span>
            </div>
            <table style='width:100%;border-collapse:collapse'>";
        foreach ( $rows as $i => [$label, $value] ) {
            $bg = $i % 2 === 0 ? '#ffffff' : '#f8fafc';
            $html .= "<tr style='background:{$bg}'>
                <td style='padding:11px 18px;font-size:13px;color:#64748b;width:45%'>{$label}</td>
                <td style='padding:11px 18px;font-size:13px;font-weight:600;color:#1e293b'>{$value}</td>
            </tr>";
        }
        $html .= "</table></div>";
        return $html;
    }

    private static function info_box( $title, $body, $bg, $border, $color ) {
        return "<div style='background:{$bg};border:1px solid {$border};border-radius:10px;padding:16px 18px;margin-bottom:16px'>
            <div style='font-size:14px;font-weight:700;color:{$color};margin-bottom:6px'>{$title}</div>
            <div style='font-size:13px;color:#1e293b;line-height:1.7'>{$body}</div>
        </div>";
    }

    private static function warning_box( $title, $body ) {
        return "<div style='background:#fff7ed;border:1px solid #fed7aa;border-radius:10px;padding:16px 18px;margin-bottom:16px'>
            <div style='font-size:14px;font-weight:700;color:#c2410c;margin-bottom:6px'>{$title}</div>
            <div style='font-size:13px;color:#1e293b;line-height:1.7'>{$body}</div>
        </div>";
    }

    private static function terms_box( $terms ) {
        return "<div style='background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:16px 18px;margin-bottom:16px'>
            <div style='font-size:14px;font-weight:700;color:#1e293b;margin-bottom:10px'>📄 Terms &amp; Conditions</div>
            <pre style='margin:0;white-space:pre-wrap;font-size:12px;color:#475569;font-family:inherit;line-height:1.7'>" . esc_html( $terms ) . "</pre>
        </div>";
    }

    private static function aftercare_box( $text ) {
        return "<div style='background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:16px 18px;margin-bottom:16px'>
            <div style='font-size:14px;font-weight:700;color:#15803d;margin-bottom:10px'>📋 Your Aftercare Instructions</div>
            <pre style='margin:0;white-space:pre-wrap;font-size:13px;color:#1e293b;font-family:inherit;line-height:1.8'>" . esc_html( $text ) . "</pre>
        </div>";
    }

    private static function policy_reminder() {
        return "<div style='border-top:1px solid #e2e8f0;padding-top:16px;margin-top:4px'>
            <p style='font-size:12px;color:#94a3b8;margin:0 0 4px'><strong style='color:#475569'>Cancellation Policy:</strong> 48 hours notice required for changes or cancellations.</p>
            <p style='font-size:12px;color:#94a3b8;margin:0'>If you are more than 15 minutes late, your appointment may be shortened or forfeited.</p>
        </div>";
    }

    private static function payment_summary_text( $booking ) {
        if ( $booking->deposit_paid > 0 ) {
            $balance = max( 0, $booking->total_amount - $booking->deposit_paid );
            return '<strong>$' . number_format( $booking->deposit_paid, 2 ) . ' ' . esc_html( $booking->currency ?? 'CAD' ) . ' booking fee</strong> has been charged. '
                 . 'The remaining <strong>$' . number_format( $balance, 2 ) . ' ' . esc_html( $booking->currency ?? 'CAD' ) . '</strong> is due at the time of service.';
        }
        return 'This service is complimentary. No payment is required.';
    }

    private static function footer() {
        $biz = esc_html( self::biz_name() );
        return "</div>
        <!-- Footer -->
        <div style='padding:16px 0 32px;text-align:center'>
            <p style='font-size:12px;color:#94a3b8;margin:0 0 4px'>© " . date('Y') . " {$biz}. All rights reserved.</p>
            <p style='font-size:12px;color:#94a3b8;margin:0'>Please do not reply to this email.</p>
        </div>
        </div></body></html>";
    }

    private static function send( $to, $subject, $html_body ) {
        add_filter( 'wp_mail_content_type', fn() => 'text/html' );
        wp_mail( $to, $subject, $html_body, [ self::from_header() ] );
        remove_filter( 'wp_mail_content_type', fn() => 'text/html' );
    }

    private static function notify_admin( $subject, $body ) {
        $admin = get_option( 'rb_email_admin', get_option( 'admin_email' ) );
        if ( $admin ) self::send( $admin, $subject, $body );
    }
}
