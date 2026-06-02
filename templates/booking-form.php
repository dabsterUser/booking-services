<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$preselect_id = isset( $preselect_id ) ? (int) $preselect_id : 0;
$by_category  = [];
foreach ( $services as $s ) {
    $cat_name = $s->category ?: 'Uncategorized';
    $by_category[ $cat_name ][] = $s;
}

// Per-service image: use uploaded thumbnail, fall back to category placeholder
$fallback_images = [
    'Laser Hair Removal'   => 'https://images.unsplash.com/photo-1629109438701-b2e640536455?w=200&h=140&fit=crop&auto=format',
    'Laser Combo Packages' => 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?w=200&h=140&fit=crop&auto=format',
    'Facial Treatments'    => 'https://images.unsplash.com/photo-1616394584738-fc6e612e71b9?w=200&h=140&fit=crop&auto=format',
    'Consultation'         => 'https://images.unsplash.com/photo-1576091160550-2173dba999ef?w=200&h=140&fit=crop&auto=format',
];
?>
<div class="rb-booking-wrap" id="rb-booking-app" data-preselect="<?php echo esc_attr( $preselect_id ); ?>">

    <!-- Step 1: Choose Service -->
    <div class="rb-step" id="rb-step-1">

        <?php foreach ( $by_category as $cat => $cat_services ) : ?>
        <div class="rb-service-section">
            <h2 class="rb-section-heading"><?php echo esc_html( $cat ); ?></h2>

            <div class="rb-svc-list">
                <?php foreach ( $cat_services as $s ) :
                    // Use uploaded thumbnail, fall back to category placeholder
                    $img = ! empty( $s->thumbnail_url )
                        ? esc_url( $s->thumbnail_url )
                        : ( $fallback_images[ $cat ] ?? $fallback_images['Laser Hair Removal'] );
                    $duration_label = $s->duration >= 60
                        ? ( $s->duration % 60 === 0
                            ? ( $s->duration / 60 ) . ' hour' . ( $s->duration > 60 ? 's' : '' )
                            : floor( $s->duration / 60 ) . ' hr ' . ( $s->duration % 60 ) . ' mins' )
                        : $s->duration . ' mins';
                ?>
                <div class="rb-svc-row"
                     data-id="<?php echo esc_attr( $s->id ); ?>"
                     data-name="<?php echo esc_attr( $s->name ); ?>"
                     data-price="<?php echo esc_attr( $s->price ); ?>"
                     data-currency="<?php echo esc_attr( $s->currency ); ?>"
                     data-duration="<?php echo esc_attr( $s->duration ); ?>"
                     data-buffer="<?php echo esc_attr( $s->buffer_time ); ?>"
                     data-free="<?php echo esc_attr( $s->is_free ); ?>"
                     data-patch="<?php echo esc_attr( $s->requires_patch_test ); ?>">

                    <!-- Left: text info -->
                    <div class="rb-svc-info">
                        <div class="rb-svc-title">
                            <?php echo esc_html( $s->name ); ?>
                            <?php if ( $s->is_free ) : ?>
                            <span class="rb-free-pill">FREE</span>
                            <?php endif; ?>
                        </div>
                        <div class="rb-svc-sub">
                            <?php if ( $s->is_free ) : ?>
                                Free | <?php echo esc_html( $duration_label ); ?>
                            <?php else : ?>
                                $<?php echo number_format( $s->price, 0 ); ?> | <?php echo esc_html( $duration_label ); ?>
                            <?php endif; ?>
                        </div>
                        <?php if ( $s->description ) : ?>
                        <div class="rb-svc-tagline"><?php echo esc_html( wp_trim_words( $s->description, 10 ) ); ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Right: image + book button -->
                    <div class="rb-svc-right">
                        <img src="<?php echo esc_url( $img ); ?>"
                             alt="<?php echo esc_attr( $s->name ); ?>"
                             class="rb-svc-img" loading="lazy">
                        <button type="button" class="rb-btn-book rb-btn-select">Book</button>
                    </div>
                </div><!-- .rb-svc-row -->
                <?php endforeach; ?>
            </div><!-- .rb-svc-list -->
        </div><!-- .rb-service-section -->
        <?php endforeach; ?>

    </div><!-- #rb-step-1 -->

    <!-- Step 1.5: Choose Staff -->
    <div class="rb-step rb-hidden" id="rb-step-1-5">
        <div class="rb-flow-wrap">
            <div class="rb-progress">
                <div class="rb-progress-step rb-prog-done"><div class="rb-prog-dot">✓</div><span>Service</span></div>
                <div class="rb-progress-line rb-prog-line-done"></div>
                <div class="rb-progress-step rb-prog-active"><div class="rb-prog-dot">1.5</div><span>Staff</span></div>
                <div class="rb-progress-line"></div>
                <div class="rb-progress-step"><div class="rb-prog-dot">2</div><span>Date &amp; Time</span></div>
                <div class="rb-progress-line"></div>
                <div class="rb-progress-step"><div class="rb-prog-dot">3</div><span>Details</span></div>
            </div>

            <div class="rb-panel-heading">👩‍⚕️ Choose a Staff Member</div>
            <div class="rb-staff-grid">
                <?php
                global $wpdb;
                $staff_list = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}rb_staff WHERE is_active = 1");
                ?>
                <button type="button" class="rb-staff-card rb-staff-selected" data-id="0">
                    <div class="rb-staff-avatar">👥</div>
                    <div class="rb-staff-name">Any Staff</div>
                </button>
                <?php foreach($staff_list as $staff): ?>
                <button type="button" class="rb-staff-card" data-id="<?php echo $staff->id; ?>">
                    <div class="rb-staff-avatar">👩‍⚕️</div>
                    <div class="rb-staff-name"><?php echo esc_html($staff->name); ?></div>
                </button>
                <?php endforeach; ?>
            </div>

            <div class="rb-step-nav">
                <button type="button" class="rb-btn rb-btn-back" id="rb-back-to-1">← Back to Services</button>
                <button type="button" class="rb-btn rb-btn-primary" id="rb-proceed-to-2">Continue →</button>
            </div>
        </div>
    </div>

    <!-- ═══ STEP 2: Date & Time ═══ -->
    <div class="rb-step rb-hidden" id="rb-step-2">
        <div class="rb-flow-wrap">

            <!-- Progress bar -->
            <div class="rb-progress">
                <div class="rb-progress-step rb-prog-done">
                    <div class="rb-prog-dot">✓</div>
                    <span>Service</span>
                </div>
                <div class="rb-progress-line rb-prog-line-done"></div>
                <div class="rb-progress-step rb-prog-active">
                    <div class="rb-prog-dot">2</div>
                    <span>Date &amp; Time</span>
                </div>
                <div class="rb-progress-line"></div>
                <div class="rb-progress-step">
                    <div class="rb-prog-dot">3</div>
                    <span>Your Details</span>
                </div>
                <div class="rb-progress-line"></div>
                <div class="rb-progress-step">
                    <div class="rb-prog-dot">4</div>
                    <span>Payment</span>
                </div>
            </div>

            <!-- Selected service recap -->
            <div class="rb-selected-service-banner" id="rb-selected-banner"></div>

            <div class="rb-dt-layout">

                <!-- Date picker panel -->
                <div class="rb-dt-panel">
                    <div class="rb-panel-heading">📅 Select a Date</div>
                    <input type="date" id="rb-date-picker" class="rb-date-input">
                    <p class="rb-dt-hint">Choose your preferred appointment date. Availability is shown in real time.</p>
                </div>

                <!-- Slots panel -->
                <div class="rb-dt-panel">
                    <div class="rb-panel-heading">⏰ Available Times</div>
                    <div id="rb-slots-loading" class="rb-slots-loading rb-hidden">
                        <div class="rb-mini-spinner"></div> Checking availability…
                    </div>
                    <div id="rb-slots-wrap" class="rb-hidden">
                        <div id="rb-slots" class="rb-slots-grid"></div>
                    </div>
                    <div id="rb-no-slots" class="rb-no-slots-msg rb-hidden">
                        😔 No slots available for this date.<br>
                        <small>Please try another day or contact us directly.</small>
                    </div>
                    <div id="rb-slots-placeholder" class="rb-slots-placeholder">
                        Pick a date on the left to see available times.
                    </div>
                </div>

            </div><!-- .rb-dt-layout -->

            <div class="rb-step-nav">
                <button type="button" class="rb-btn rb-btn-back" id="rb-back-to-1">← Back to Services</button>
            </div>
        </div>
    </div>

    <!-- ═══ STEP 3: Your Details ═══ -->
    <div class="rb-step rb-hidden" id="rb-step-3">
        <div class="rb-flow-wrap">

            <!-- Progress bar -->
            <div class="rb-progress">
                <div class="rb-progress-step rb-prog-done">
                    <div class="rb-prog-dot">✓</div><span>Service</span>
                </div>
                <div class="rb-progress-line rb-prog-line-done"></div>
                <div class="rb-progress-step rb-prog-done">
                    <div class="rb-prog-dot">✓</div><span>Date &amp; Time</span>
                </div>
                <div class="rb-progress-line rb-prog-line-done"></div>
                <div class="rb-progress-step rb-prog-active">
                    <div class="rb-prog-dot">3</div><span>Your Details</span>
                </div>
                <div class="rb-progress-line"></div>
                <div class="rb-progress-step">
                    <div class="rb-prog-dot">4</div><span>Payment</span>
                </div>
            </div>

            <!-- Booking recap card -->
            <div class="rb-recap-card" id="rb-booking-summary"></div>

            <!-- Details form -->
            <div class="rb-details-card">
                <div class="rb-details-heading">👤 Your Information</div>

                <div class="rb-fields-grid">
                    <div class="rb-field-group">
                        <label class="rb-field-label">First Name <span class="rb-req">*</span></label>
                        <input type="text" id="rb-first-name" class="rb-field-input" placeholder="Jane" required>
                    </div>
                    <div class="rb-field-group">
                        <label class="rb-field-label">Last Name <span class="rb-req">*</span></label>
                        <input type="text" id="rb-last-name" class="rb-field-input" placeholder="Smith" required>
                    </div>
                    <div class="rb-field-group">
                        <label class="rb-field-label">Email Address <span class="rb-req">*</span></label>
                        <input type="email" id="rb-email" class="rb-field-input" placeholder="jane@email.com" required>
                    </div>
                    <div class="rb-field-group">
                        <label class="rb-field-label">Phone Number <span class="rb-req">*</span></label>
                        <input type="tel" id="rb-phone" class="rb-field-input" placeholder="+1 (416) 555-0100" required>
                    </div>
                    <div class="rb-field-group rb-field-full">
                        <label class="rb-field-label">Notes <span class="rb-field-opt">optional</span></label>
                        <textarea id="rb-notes" class="rb-field-input rb-field-textarea" rows="3"
                            placeholder="Any special requests, health conditions, or notes for our team…"></textarea>
                    </div>
                </div>
            </div>

            <!-- Policy box -->
            <div class="rb-policy-card">
                <div class="rb-policy-heading">📋 Booking Policy</div>
                <div class="rb-policy-items">
                    <div class="rb-policy-item">
                        <span class="rb-policy-icon">💳</span>
                        <span>A <strong>$<?php echo number_format( RB_DB::deposit_amount(), 0 ); ?> CAD booking fee</strong> is charged now to confirm your appointment. The remaining balance is due at time of service.</span>
                    </div>
                    <div class="rb-policy-item">
                        <span class="rb-policy-icon">⏰</span>
                        <span>We require <strong>48 hours notice</strong> for any cancellations or rescheduling requests.</span>
                    </div>
                    <div class="rb-policy-item">
                        <span class="rb-policy-icon">🚶</span>
                        <span>If you arrive more than <strong>15 minutes late</strong>, your appointment may be shortened or forfeited.</span>
                    </div>
                    <div class="rb-policy-item">
                        <span class="rb-policy-icon">📄</span>
                        <span>Medical history and consent documentation will be completed on-site at the time of your appointment.</span>
                    </div>
                </div>
                <label class="rb-agree-row">
                    <input type="checkbox" id="rb-policy-agree" class="rb-agree-check">
                    <span class="rb-agree-text">I have read and agree to the booking policy and terms &amp; conditions.</span>
                </label>
            </div>

            <div class="rb-step-nav">
                <button type="button" class="rb-btn rb-btn-back" id="rb-back-to-2">← Back</button>
                <button type="button" class="rb-btn rb-btn-primary rb-btn-continue" id="rb-proceed-payment">
                    Continue to Payment →
                </button>
            </div>
        </div>
    </div>

    <!-- ═══ STEP 4: Payment ═══ -->
    <div class="rb-step rb-hidden" id="rb-step-4">
        <div class="rb-flow-wrap">

            <div class="rb-progress">
                <div class="rb-progress-step rb-prog-done"><div class="rb-prog-dot">✓</div><span>Service</span></div>
                <div class="rb-progress-line rb-prog-line-done"></div>
                <div class="rb-progress-step rb-prog-done"><div class="rb-prog-dot">✓</div><span>Date &amp; Time</span></div>
                <div class="rb-progress-line rb-prog-line-done"></div>
                <div class="rb-progress-step rb-prog-done"><div class="rb-prog-dot">✓</div><span>Your Details</span></div>
                <div class="rb-progress-line rb-prog-line-done"></div>
                <div class="rb-progress-step rb-prog-active"><div class="rb-prog-dot">4</div><span>Payment</span></div>
            </div>

            <div class="rb-recap-card" id="rb-payment-summary"></div>

            <div class="rb-payment-card">
                <div class="rb-payment-heading">🔒 Secure Payment</div>

                <div id="rb-booking-fee-note" class="rb-fee-banner rb-hidden">
                    <span class="rb-fee-icon">💳</span>
                    <div>
                        <strong id="rb-fee-amount"></strong>
                        <span id="rb-fee-desc"></span>
                    </div>
                </div>

                <div id="rb-free-booking-note" class="rb-free-banner rb-hidden">
                    <span>🎉</span>
                    <div><strong>This service is completely free.</strong><br>No payment required — just click confirm below.</div>
                </div>

                <div id="rb-stripe-wrap">
                    <label class="rb-field-label" style="margin-bottom:8px">Card Details</label>
                    <div id="rb-card-element" class="rb-card-element"></div>
                    <div id="rb-card-errors" class="rb-card-error rb-hidden"></div>
                    <div class="rb-stripe-trust">
                        <span>🔒 Secured by Stripe</span>
                        <span>·</span>
                        <span>256-bit SSL encryption</span>
                    </div>
                </div>
            </div>

            <div class="rb-step-nav">
                <button type="button" class="rb-btn rb-btn-back" id="rb-back-to-3">← Back</button>
                <button type="button" class="rb-btn rb-btn-pay" id="rb-pay-btn">
                    <span id="rb-pay-label">Pay Booking Fee</span>
                    <span id="rb-pay-spinner" class="rb-hidden">⏳ Processing…</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ═══ STEP 5: Confirmed ═══ -->
    <div class="rb-step rb-hidden" id="rb-step-5">
        <div class="rb-flow-wrap">
            <div class="rb-confirmed-wrap">
                <div class="rb-confirmed-icon">✅</div>
                <h2 class="rb-confirmed-title">You're all booked!</h2>
                <p class="rb-confirmed-sub">A confirmation email with our terms &amp; conditions has been sent to <strong id="rb-confirm-email"></strong>.</p>

                <div class="rb-confirmed-card" id="rb-confirm-details"></div>

                <div class="rb-confirmed-reminders">
                    <div class="rb-reminder-item">📋 Medical history and consent documentation will be completed on-site at the time of your appointment.</div>
                    <div class="rb-reminder-item">⏰ You'll receive an <strong>email reminder</strong> 24 hours before your visit.</div>
                </div>
            </div>
        </div>
    </div>

    <div id="rb-loading" class="rb-loading rb-hidden">
        <div class="rb-spinner"></div><span>Please wait…</span>
    </div>
</div>
