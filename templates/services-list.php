<?php if ( ! defined( 'ABSPATH' ) ) exit;
$by_category = [];
foreach ( $services as $s ) $by_category[ $s->category ][] = $s;
?>
<div class="rb-services-wrap">
    <?php if ( $by_category ) : ?>
    <?php foreach ( $by_category as $cat => $cat_services ) : ?>
    <div class="rb-service-category">
        <h3 class="rb-cat-label"><?php echo esc_html( $cat ); ?></h3>
        <div class="rb-services-grid rb-services-grid-display">
            <?php foreach ( $cat_services as $s ) : ?>
            <div class="rb-service-card rb-service-card-display">
                <div class="rb-svc-name"><?php echo esc_html( $s->name ); ?>
                    <?php if ( $s->is_free ) : ?><span class="rb-svc-free-tag">FREE</span><?php endif; ?>
                </div>
                <?php if ( $s->description ) : ?><div class="rb-svc-desc"><?php echo esc_html( $s->description ); ?></div><?php endif; ?>
                <div class="rb-svc-meta">
                    <span class="rb-svc-duration">⏱ <?php echo esc_html( $s->duration ); ?> min</span>
                    <?php if ( $s->buffer_time > 0 ) : ?><span class="rb-svc-buffer">+ <?php echo esc_html( $s->buffer_time ); ?> buffer</span><?php endif; ?>
                    <span class="rb-svc-price"><?php echo $s->is_free ? '<strong>Free</strong>' : esc_html( $s->currency ).' $'.number_format($s->price,2); ?></span>
                </div>
                <?php if ( $s->steps ) : ?>
                <div class="rb-svc-steps"><strong>Steps:</strong><br><?php echo nl2br( esc_html( $s->steps ) ); ?></div>
                <?php endif; ?>
                <?php if ( $s->benefits ) : ?>
                <div class="rb-svc-benefits"><strong>Benefits:</strong> <?php echo esc_html( $s->benefits ); ?></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <?php else : ?>
    <p>No services available at the moment.</p>
    <?php endif; ?>
</div>
