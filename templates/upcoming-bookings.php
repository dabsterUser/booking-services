<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div class="rb-upcoming-wrap">
    <?php if ( empty( $bookings ) ) : ?>
    <div class="rb-empty-box">
        <div class="rb-empty-icon">📭</div>
        <p>No upcoming bookings found.</p>
    </div>
    <?php else : ?>
    <div class="rb-upcoming-list">
        <?php foreach ( $bookings as $b ) : ?>
        <div class="rb-upcoming-card">
            <div class="rb-uc-date-block">
                <div class="rb-uc-month"><?php echo esc_html( date( 'M', strtotime( $b->booking_date ) ) ); ?></div>
                <div class="rb-uc-day"><?php echo esc_html( date( 'j', strtotime( $b->booking_date ) ) ); ?></div>
                <div class="rb-uc-dow"><?php echo esc_html( date( 'D', strtotime( $b->booking_date ) ) ); ?></div>
            </div>
            <div class="rb-uc-body">
                <div class="rb-uc-service"><?php echo esc_html( $b->service_name ); ?></div>
                <div class="rb-uc-time">
                    ⏰ <?php echo esc_html( substr( $b->start_time, 0, 5 ) . ' – ' . substr( $b->end_time, 0, 5 ) ); ?>
                    <?php if ( $b->buffer_time > 0 ) : ?>
                    <span class="rb-buffer-tag">+<?php echo esc_html( $b->buffer_time ); ?> min buffer</span>
                    <?php endif; ?>
                </div>
                <div class="rb-uc-customer">
                    👤 <?php echo esc_html( $b->customer_name ); ?>
                    <?php if ( $show_email ) : ?>
                    — <span class="rb-muted"><?php echo esc_html( $b->customer_email ); ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="rb-uc-meta">
                <span class="rb-badge rb-badge-<?php echo esc_attr( $b->status ); ?>"><?php echo esc_html( ucfirst( $b->status ) ); ?></span>
                <div class="rb-uc-id">#<?php echo esc_html( $b->id ); ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
