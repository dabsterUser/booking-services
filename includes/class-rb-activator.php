<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class RB_Activator {

    public static function activate() {
        self::create_tables();
        self::add_default_options();
        self::seed_services();
        self::seed_resources();
        flush_rewrite_rules();
    }

    public static function deactivate() {
        wp_clear_scheduled_hook( 'rb_daily_reminders' );
        flush_rewrite_rules();
    }

    public static function create_tables() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();

        // ── Services ───────────────────────────────────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}rb_services (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  name varchar(255) NOT NULL DEFAULT '',
  category varchar(100) NOT NULL DEFAULT '',
  category_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  description text NOT NULL,
  steps text NOT NULL,
  benefits text NOT NULL,
  duration int(11) NOT NULL DEFAULT 60,
  buffer_time int(11) NOT NULL DEFAULT 10,
  price decimal(10,2) NOT NULL DEFAULT 0.00,
  deposit decimal(10,2) NOT NULL DEFAULT 0.00,
  currency varchar(10) NOT NULL DEFAULT 'CAD',
  thumbnail_url varchar(500) NOT NULL DEFAULT '',
  is_free tinyint(1) NOT NULL DEFAULT 0,
  requires_consultation tinyint(1) NOT NULL DEFAULT 0,
  sort_order int(11) NOT NULL DEFAULT 0,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY category (category)
) {$charset};" );

        // ── Resources (laser machine, facial room) ─────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}rb_resources (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  name varchar(255) NOT NULL DEFAULT '',
  type varchar(50) NOT NULL DEFAULT '',
  capacity int(11) NOT NULL DEFAULT 1,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY  (id)
) {$charset};" );

        // ── Service ↔ Resource mapping ─────────────────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}rb_service_resources (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  service_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  resource_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY service_id (service_id),
  KEY resource_id (resource_id)
) {$charset};" );

        // ── Customers ──────────────────────────────────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}rb_customers (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  first_name varchar(100) NOT NULL DEFAULT '',
  last_name varchar(100) NOT NULL DEFAULT '',
  email varchar(255) NOT NULL DEFAULT '',
  phone varchar(50) NOT NULL DEFAULT '',
  date_of_birth date DEFAULT NULL,
  medical_history longtext NOT NULL,
  consent_form longtext NOT NULL,
  consent_signed_at datetime DEFAULT NULL,
  consent_ip varchar(45) NOT NULL DEFAULT '',
  patch_test_done tinyint(1) NOT NULL DEFAULT 0,
  patch_test_date date DEFAULT NULL,
  notes text NOT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY email (email),
  KEY phone (phone)
) {$charset};" );

        // ── Bookings ───────────────────────────────────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}rb_bookings (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  service_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  customer_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  customer_name varchar(255) NOT NULL DEFAULT '',
  customer_email varchar(255) NOT NULL DEFAULT '',
  customer_phone varchar(50) NOT NULL DEFAULT '',
  booking_date date NOT NULL,
  start_time time NOT NULL,
  end_time time NOT NULL,
  buffer_end_time time NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',
  payment_status varchar(20) NOT NULL DEFAULT 'unpaid',
  stripe_payment_id varchar(255) NOT NULL DEFAULT '',
  stripe_pi_id varchar(255) NOT NULL DEFAULT '',
  deposit_paid decimal(10,2) NOT NULL DEFAULT 0.00,
  total_amount decimal(10,2) NOT NULL DEFAULT 0.00,
  deposit_forfeited tinyint(1) NOT NULL DEFAULT 0,
  medical_cleared tinyint(1) NOT NULL DEFAULT 0,
  consent_received tinyint(1) NOT NULL DEFAULT 0,
  aftercare_sent tinyint(1) NOT NULL DEFAULT 0,
  reminder_sent tinyint(1) NOT NULL DEFAULT 0,
  staff_note text NOT NULL,
  refusal_reason text NOT NULL,
  notes text NOT NULL,
  booked_by varchar(20) NOT NULL DEFAULT 'customer',
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY service_id (service_id),
  KEY customer_id (customer_id),
  KEY booking_date (booking_date),
  KEY status (status)
) {$charset};" );

        // ── Staff ──────────────────────────────────────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}rb_staff (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  name varchar(100) NOT NULL DEFAULT '',
  is_active tinyint(1) NOT NULL DEFAULT 1,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id)
) {$charset};" );

        // ── Categories ─────────────────────────────────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}rb_categories (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  name varchar(255) NOT NULL DEFAULT '',
  sort_order int(11) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id)
) {$charset};" );

        // ── Blocked times (staff/owner blocks) ─────────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}rb_blocked_times (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  block_date date NOT NULL,
  start_time time NOT NULL,
  end_time time NOT NULL,
  reason varchar(255) NOT NULL DEFAULT '',
  blocked_by varchar(100) NOT NULL DEFAULT '',
  staff_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY block_date (block_date)
) {$charset};" );

        // ── Reschedule requests ────────────────────────────────────
        dbDelta( "CREATE TABLE {$wpdb->prefix}rb_reschedule_requests (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  requested_date date NOT NULL,
  requested_time time NOT NULL,
  reason text NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',
  requested_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at datetime DEFAULT NULL,
  reviewed_by varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY booking_id (booking_id)
) {$charset};" );

        update_option( 'rb_db_version', RB_VERSION );

        // For existing installs: add category_id column if missing in services
        $cols = $wpdb->get_col( "SHOW COLUMNS FROM {$wpdb->prefix}rb_services LIKE 'category_id'" );
        if ( empty( $cols ) ) {
            $wpdb->query( "ALTER TABLE {$wpdb->prefix}rb_services ADD COLUMN category_id bigint(20) UNSIGNED NOT NULL DEFAULT 0 AFTER category" );
        }

        // For existing installs: add staff_id column if missing in bookings
        $cols = $wpdb->get_col( "SHOW COLUMNS FROM {$wpdb->prefix}rb_bookings LIKE 'staff_id'" );
        if ( empty( $cols ) ) {
            $wpdb->query( "ALTER TABLE {$wpdb->prefix}rb_bookings ADD COLUMN staff_id bigint(20) UNSIGNED NOT NULL DEFAULT 0 AFTER booked_by" );
        }
        // Add staff_id to blocked_times if missing
        $cols = $wpdb->get_col( "SHOW COLUMNS FROM {$wpdb->prefix}rb_blocked_times LIKE 'staff_id'" );
        if ( empty( $cols ) ) {
            $wpdb->query( "ALTER TABLE {$wpdb->prefix}rb_blocked_times ADD COLUMN staff_id bigint(20) UNSIGNED NOT NULL DEFAULT 0 AFTER blocked_by" );
        }

        // For existing installs: add thumbnail_url column if missing
        $cols = $wpdb->get_col( "SHOW COLUMNS FROM {$wpdb->prefix}rb_services LIKE 'thumbnail_url'" );
        if ( empty( $cols ) ) {
            $wpdb->query( "ALTER TABLE {$wpdb->prefix}rb_services ADD COLUMN thumbnail_url varchar(500) NOT NULL DEFAULT '' AFTER currency" );
        }
        // Drop requires_patch_test column if present (no longer used)
        $pt = $wpdb->get_col( "SHOW COLUMNS FROM {$wpdb->prefix}rb_services LIKE 'requires_patch_test'" );
        if ( ! empty( $pt ) ) {
            $wpdb->query( "ALTER TABLE {$wpdb->prefix}rb_services DROP COLUMN requires_patch_test" );
        }

        // Log table status
        $tables = [
            'rb_services', 'rb_resources', 'rb_service_resources',
            'rb_customers', 'rb_bookings', 'rb_blocked_times', 'rb_reschedule_requests'
        ];
        $status = [];
        foreach ( $tables as $t ) {
            $full = $wpdb->prefix . $t;
            $status[ $t ] = $wpdb->get_var( "SHOW TABLES LIKE '{$full}'" ) === $full ? 'ok' : 'missing';
        }
        $status['last_error'] = $wpdb->last_error;
        $status['checked']    = current_time( 'mysql' );
        update_option( 'rb_table_status', $status );
    }

    public static function seed_services( $force = false ) {
        global $wpdb;
        $t = $wpdb->prefix . 'rb_services';

        // Bail if data already exists (unless forced by repair button)
        if ( ! $force && (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" ) > 0 ) return;

        // If forcing, wipe existing rows first so we don't duplicate
        if ( $force ) {
            $wpdb->query( "DELETE FROM {$t}" );
            // Reset auto-increment
            $wpdb->query( "ALTER TABLE {$t} AUTO_INCREMENT = 1" );
        }

        $services = [
            // Laser Hair Removal
            [ 'Laser Hair Removal', 'Full Body Laser',               99.00, 60,  10, 'Deep full-body laser hair removal using Soprano ICE Platinum.',           'Laser Hair Removal', 1, 0 ],
            [ 'Laser Hair Removal', 'Face Laser',                    35.00, 20,  10, 'Precision laser treatment for facial hair.',                              'Laser Hair Removal', 1, 0 ],
            [ 'Laser Hair Removal', 'Upper Lip & Chin',              20.00, 15,  10, 'Targeted upper lip and chin laser hair removal.',                         'Laser Hair Removal', 1, 0 ],
            [ 'Laser Hair Removal', 'Underarms',                     30.00, 20,  10, 'Quick and effective underarm laser treatment.',                           'Laser Hair Removal', 1, 0 ],
            [ 'Laser Hair Removal', 'Brazilian',                     40.00, 20,  10, 'Brazilian laser hair removal treatment.',                                  'Laser Hair Removal', 1, 0 ],
            [ 'Laser Hair Removal', 'Full Arms + Underarms',         50.00, 30,  10, 'Full arms and underarms laser treatment combo.',                          'Laser Hair Removal', 1, 0 ],
            [ 'Laser Hair Removal', 'Full Legs',                     50.00, 30,  10, 'Complete leg laser hair removal.',                                        'Laser Hair Removal', 1, 0 ],
            [ 'Laser Hair Removal', 'Full Legs + Brazilian',         70.00, 40,  10, 'Full legs and Brazilian laser combo.',                                    'Laser Hair Removal', 1, 0 ],
            // Laser Combo Packages
            [ 'Laser Combo Packages', 'Face + Underarms + Brazilian', 70.00, 30, 10, 'Triple combo: face, underarms and Brazilian.',                            'Laser Hair Removal', 1, 0 ],
            [ 'Laser Combo Packages', 'Face + Underarms',             40.00, 25, 10, 'Face and underarms laser combo.',                                        'Laser Hair Removal', 1, 0 ],
            [ 'Laser Combo Packages', 'Face + Brazilian',             55.00, 30, 10, 'Face and Brazilian laser combo.',                                        'Laser Hair Removal', 1, 0 ],
            [ 'Laser Combo Packages', 'Underarms + Brazilian',        50.00, 20, 10, 'Underarms and Brazilian laser combo.',                                   'Laser Hair Removal', 1, 0 ],
            // Facial Treatments
            [ 'Facial Treatments', 'Classic Facial',               60.00, 60,  15, 'Deep cleansing, steam, customized exfoliation, manual extractions, facial massage, targeted treatment mask, and Derma layer.', 'Facial Room', 0, 0 ],
            [ 'Facial Treatments', 'Signature Facial',             95.00, 70,  15, 'Double cleanse using premium Dermalogica products, specialized facial massage, and professional-grade LED light therapy.', 'Facial Room', 0, 0 ],
            [ 'Facial Treatments', 'High Frequency Facial',        70.00, 60,  15, 'Deep pore cleansing, exfoliation, and high-frequency glass electrode to targeted areas.', 'Facial Room', 0, 0 ],
            [ 'Facial Treatments', 'Hydra Facial + LED',           80.00, 60,  15, 'Vortex cleansing, chemical peel, painless extractions, ultrasound infusion, RF tightening, oxygenation, and LED therapy.', 'Facial Room', 0, 0 ],
            [ 'Facial Treatments', 'Microdermabrasion Facial',     70.00, 60,  15, 'Surface cleansing, mechanical exfoliation using a diamond-tip wand or crystals, extractions, and soothing post-treatment balm.', 'Facial Room', 0, 0 ],
            [ 'Facial Treatments', 'Dermaplaning Facial',          75.00, 60,  15, 'Gentle cleansing, professional-grade blade exfoliation to remove peach fuzz and dead skin, and deep-pore extraction.', 'Facial Room', 0, 0 ],
            [ 'Facial Treatments', 'Korean Facial',                80.00, 60,  15, 'Double cleansing, intensive glass skin hydration layering, sheet masking, and stimulating lymphatic drainage massage.', 'Facial Room', 0, 0 ],
            [ 'Facial Treatments', 'Back Facial',                  80.00, 40,  15, 'Deep steam, exfoliation scrub, extractions for bacne, and a relaxing back massage.', 'Facial Room', 0, 0 ],
            // Consultation
            [ 'Consultation',      'Consultation + Patch Test',     0.00, 15,  10, 'Free consultation and patch test required for all new laser clients. Medical history and consent documentation will be completed on-site at the time of your appointment.', 'Laser Hair Removal', 1, 1 ],
        ];

        $i = 1;
        foreach ( $services as $s ) {
            $result = $wpdb->insert( $t, [
                'category'              => $s[0],
                'name'                  => $s[1],
                'price'                 => $s[2],
                'deposit'               => $s[2] > 0 ? 20.00 : 0.00,
                'duration'              => $s[3],
                'buffer_time'           => $s[4],
                'description'           => $s[5],
                'steps'                 => '',
                'benefits'              => '',
                'currency'              => 'CAD',
                'thumbnail_url'         => '',
                'is_free'               => $s[2] == 0 ? 1 : 0,
                'requires_consultation' => $s[8] ?? 0,
                'sort_order'            => $i,
                'is_active'             => 1,
            ] );
            $i++;
        }
    }

    public static function seed_resources( $force = false ) {
        global $wpdb;
        $rt  = $wpdb->prefix . 'rb_resources';
        $st  = $wpdb->prefix . 'rb_services';
        $srt = $wpdb->prefix . 'rb_service_resources';

        if ( ! $force && (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$rt}" ) > 0 ) return;

        if ( $force ) {
            $wpdb->query( "DELETE FROM {$srt}" );
            $wpdb->query( "DELETE FROM {$rt}" );
            $wpdb->query( "ALTER TABLE {$rt}  AUTO_INCREMENT = 1" );
            $wpdb->query( "ALTER TABLE {$srt} AUTO_INCREMENT = 1" );
        }

        // Insert the two shared resources
        $wpdb->insert( $rt, [ 'name' => 'Soprano ICE Platinum Laser', 'type' => 'laser_machine', 'capacity' => 1, 'is_active' => 1 ] );
        $laser_id = $wpdb->insert_id;

        $wpdb->insert( $rt, [ 'name' => 'Facial Suite', 'type' => 'facial_room', 'capacity' => 1, 'is_active' => 1 ] );
        $facial_id = $wpdb->insert_id;

        // Map laser services → laser_machine
        $laser_services = $wpdb->get_results( "SELECT id FROM {$st} WHERE category IN ('Laser Hair Removal','Laser Combo Packages','Consultation')" );
        foreach ( $laser_services as $svc ) {
            $wpdb->insert( $srt, [ 'service_id' => $svc->id, 'resource_id' => $laser_id ] );
        }

        // Map facial services → facial_room
        $facial_services = $wpdb->get_results( "SELECT id FROM {$st} WHERE category = 'Facial Treatments'" );
        foreach ( $facial_services as $svc ) {
            $wpdb->insert( $srt, [ 'service_id' => $svc->id, 'resource_id' => $facial_id ] );
        }

        // Seed Staff
        $staff_table = $wpdb->prefix . 'rb_staff';
        if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$staff_table}" ) === 0 ) {
            $wpdb->insert( $staff_table, [ 'name' => 'Neelam',   'is_active' => 1 ] );
            $wpdb->insert( $staff_table, [ 'name' => 'Manpreet', 'is_active' => 1 ] );
        }
    }

    private static function add_default_options() {
        $defaults = [
            'rb_stripe_mode'            => 'test',
            'rb_stripe_test_pk'         => '',
            'rb_stripe_test_sk'         => '',
            'rb_stripe_live_pk'         => '',
            'rb_stripe_live_sk'         => '',
            'rb_currency'               => 'CAD',
            'rb_time_slot_interval'     => 15,
            'rb_business_start'         => '09:00',
            'rb_business_end'           => '19:00',
            'rb_weekend_start'          => '10:00',
            'rb_weekend_end'            => '19:00',
            'rb_booking_days'           => [ 1, 2, 3, 4, 5, 6, 7 ], // Mon–Sun
            'rb_email_admin'            => get_option( 'admin_email' ),
            'rb_sms_enabled'            => '0',
            'rb_deposit_amount'         => '20.00',   // Flat deposit per booking in CAD
            'rb_deposit_default'        => '20',
            'rb_reschedule_hours'       => '48',
            'rb_cancel_hours'           => '48',
            'rb_late_arrival_minutes'   => '15',
            'rb_business_name'          => 'Booking Services',
            'rb_terms_conditions'       => self::default_terms(),
            'rb_aftercare_laser'        => self::default_aftercare_laser(),
            'rb_aftercare_facial'       => self::default_aftercare_facial(),
        ];
        foreach ( $defaults as $key => $val ) {
            if ( get_option( $key ) === false ) add_option( $key, $val );
        }
    }

    private static function default_terms() {
        return "BOOKING POLICY\n\n• A $20 CAD booking fee is charged at the time of booking to confirm your appointment.\n• The remaining service balance is due at time of service.\n• We require at least 48 hours notice for cancellations or rescheduling.\n• Less than 48 hours: no rescheduling or cancellation permitted. The $20 booking fee is non-refundable.\n• If you are more than 15 minutes late, your appointment may be shortened or forfeited.\n• No-show will result in forfeiture of the $20 booking fee.\n\nMEDICAL & SAFETY\n\n• New laser clients must complete a free consultation and patch test before treatment.\n• Medical history and consent documentation will be completed on-site at the time of your appointment.\n• Please notify us of any new medications or skincare actives used within 7 days of your appointment.\n• Our specialists reserve the right to decline treatment if deemed unsafe. The $20 booking fee will be refunded in this case.";
    }

    private static function default_aftercare_laser() {
        return "LASER HAIR REMOVAL AFTERCARE\n\n• Avoid sun exposure and tanning for at least 2 weeks.\n• Apply SPF 30+ sunscreen daily to treated areas.\n• Do not use hot baths, saunas or steam rooms for 24-48 hours.\n• Avoid perfumed products on treated areas for 24 hours.\n• Redness and mild swelling is normal and should subside within a few hours.\n• Do not shave treated area for 5-7 days.\n• Contact us immediately if you notice blistering or severe reactions.";
    }

    private static function default_aftercare_facial() {
        return "FACIAL TREATMENT AFTERCARE\n\n• Avoid touching your face unnecessarily for 24 hours.\n• Use a gentle, fragrance-free moisturizer.\n• Apply SPF 30+ sunscreen daily.\n• Avoid makeup for at least 12 hours post-treatment.\n• Do not use active ingredients (Retinol, AHA/BHA) for 48 hours.\n• Stay hydrated and drink plenty of water.\n• Mild redness is normal and should subside within a few hours.";
    }
}
