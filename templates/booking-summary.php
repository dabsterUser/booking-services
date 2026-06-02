<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<?php if ( ! $booking ) : ?>
<div class="rb-alert rb-alert-danger">Booking not found.</div>
<?php return; endif; ?>

<div class="rb-summary-card">
    <div class="rb-summary-header">
        <div class="rb-summary-title">
            <span class="rb-summary-icon">📋</span>
            <div>
                <div class="rb-summary-service"><?php echo esc_html( $booking->service_name ); ?></div>
                <div class="rb-summary-id">Booking #<?php echo esc_html( $booking->id ); ?></div>
            </div>
        </div>
        <div class="rb-summary-badges">
            <span class="rb-badge rb-badge-<?php echo esc_attr( $booking->status ); ?>"><?php echo esc_html( ucfirst( $booking->status ) ); ?></span>
            <span class="rb-badge rb-badge-<?php echo esc_attr( $booking->payment_status ); ?>"><?php echo esc_html( ucfirst( $booking->payment_status ) ); ?></span>
        </div>
    </div>

    <div class="rb-summary-grid">
        <div class="rb-summary-row">
            <span class="rb-summary-label">📅 Date</span>
            <span class="rb-summary-value"><?php echo esc_html( date( 'l, F j, Y', strtotime( $booking->booking_date ) ) ); ?></span>
        </div>
        <div class="rb-summary-row">
            <span class="rb-summary-label">⏰ Time</span>
            <span class="rb-summary-value">
                <?php echo esc_html( substr( $booking->start_time, 0, 5 ) . ' – ' . substr( $booking->end_time, 0, 5 ) ); ?>
                <?php if ( $booking->buffer_time > 0 ) : ?>
                <span class="rb-buffer-tag">buffer until <?php echo esc_html( substr( $booking->buffer_end_time, 0, 5 ) ); ?></span>
                <?php endif; ?>
            </span>
        </div>
        <div class="rb-summary-row">
            <span class="rb-summary-label">👤 Customer</span>
            <span class="rb-summary-value"><?php echo esc_html( $booking->customer_name ); ?></span>
        </div>
        <div class="rb-summary-row">
            <span class="rb-summary-label">📧 Email</span>
            <span class="rb-summary-value"><?php echo esc_html( $booking->customer_email ); ?></span>
        </div>
        <?php if ( $booking->customer_phone ) : ?>
        <div class="rb-summary-row">
            <span class="rb-summary-label">📞 Phone</span>
            <span class="rb-summary-value"><?php echo esc_html( $booking->customer_phone ); ?></span>
        </div>
        <?php endif; ?>
        <div class="rb-summary-row">
            <span class="rb-summary-label">💰 Amount</span>
            <span class="rb-summary-value"><?php echo esc_html( $booking->currency ?? '' ); ?> <?php echo esc_html( number_format( $booking->amount_paid, 2 ) ); ?></span>
        </div>
        <?php if ( $booking->stripe_payment_id ) : ?>
        <div class="rb-summary-row">
            <span class="rb-summary-label">💳 Payment ID</span>
            <span class="rb-summary-value rb-mono"><?php echo esc_html( $booking->stripe_payment_id ); ?></span>
        </div>
        <?php endif; ?>
        <?php if ( $booking->notes ) : ?>
        <div class="rb-summary-row">
            <span class="rb-summary-label">📝 Notes</span>
            <span class="rb-summary-value"><?php echo esc_html( $booking->notes ); ?></span>
        </div>
        <?php endif; ?>
    </div>
</div>
