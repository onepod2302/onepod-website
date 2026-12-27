<?php
/**
 * Title: קריאה לפעולה בסוף פוסט
 * Slug: amir-pinto/post-cta
 * Categories: amir-pinto, call-to-action
 */
?>
<!-- wp:group {"className":"cta-box","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50","left":"var:preset|spacing|50","right":"var:preset|spacing|50"},"margin":{"top":"var:preset|spacing|60"}},"border":{"radius":"24px"}},"backgroundColor":"cream","layout":{"type":"constrained"}} -->
<div class="wp-block-group cta-box has-cream-background-color has-background" style="border-radius:24px;margin-top:var(--wp--preset--spacing--60);padding-top:var(--wp--preset--spacing--50);padding-right:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50);padding-left:var(--wp--preset--spacing--50)"><!-- wp:heading {"level":2,"style":{"typography":{"fontSize":"1.6rem"}}} -->
<h2 class="wp-block-heading" style="font-size:1.6rem">רוצים לשמוע את הסיפור מקרוב?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>אני מגיע לארגונים, לבתי ספר ולקהילות עם הרצאה, סדנת חוסן או תוכנית ליווי מותאמת. פרונטלי או אונליין.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/orderalecture/' ) ); ?>">להזמנת הרצאה</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/eventlist/' ) ); ?>">כל התוכניות</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
