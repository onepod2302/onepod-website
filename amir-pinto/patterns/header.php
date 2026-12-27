<?php
/**
 * Title: כותרת עליונה
 * Slug: amir-pinto/header
 * Categories: header
 * Block Types: core/template-part/header
 * Inserter: no
 */
?>
<!-- wp:group {"tagName":"div","className":"site-header","style":{"spacing":{"padding":{"top":"0.75rem","bottom":"0.75rem"}}},"backgroundColor":"base","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group site-header has-base-background-color has-background" style="padding-top:0.75rem;padding-bottom:0.75rem"><!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group"><!-- wp:site-logo {"width":92,"shouldSyncIcon":false} /-->

<!-- wp:group {"style":{"spacing":{"blockGap":"1.5rem"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group"><!-- wp:navigation {"overlayMenu":"mobile","overlayBackgroundColor":"base","overlayTextColor":"navy","layout":{"type":"flex","justifyContent":"left"},"style":{"spacing":{"blockGap":"1.6rem"}}} /-->

<!-- wp:buttons {"className":"header-cta"} -->
<div class="wp-block-buttons header-cta"><!-- wp:button {"className":"is-style-sun"} -->
<div class="wp-block-button is-style-sun"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( "/orderalecture/" ) ); ?>">להזמנת הרצאה</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
