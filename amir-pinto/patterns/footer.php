<?php
/**
 * Title: כותרת תחתונה
 * Slug: amir-pinto/footer
 * Categories: footer
 * Block Types: core/template-part/footer
 * Inserter: no
 */
?>
<!-- wp:group {"tagName":"footer","className":"site-footer","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|40"},"margin":{"top":"0"}},"elements":{"link":{"color":{"text":"var:preset|color|base"}}}},"backgroundColor":"navy","textColor":"base","layout":{"type":"constrained","contentSize":"1200px"}} -->
<footer class="wp-block-group site-footer has-base-color has-navy-background-color has-text-color has-background has-link-color" style="margin-top:0;padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--40)"><!-- wp:columns {"style":{"spacing":{"blockGap":{"left":"var:preset|spacing|50"}}}} -->
<div class="wp-block-columns"><!-- wp:column {"width":"40%"} -->
<div class="wp-block-column" style="flex-basis:40%"><!-- wp:image {"width":"120px","sizeSlug":"full","linkDestination":"custom","className":"footer-logo","style":{"border":{"radius":"0px"}}} -->
<figure class="wp-block-image size-full is-resized has-custom-border footer-logo"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/logo-white.png' ) ); ?>" alt="אמיר - לא קם על רגל שמאל" style="border-radius:0px;width:120px"/></a></figure>
<!-- /wp:image -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"1.05rem"}}} -->
<p style="font-size:1.05rem">הרצאות השראה, סדנאות חוסן ותוכניות ליווי לארגונים ולאנשים פרטיים. פרונטלי או אונליין, בכל רחבי הארץ.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"style":{"typography":{"fontSize":"1.15rem"}},"textColor":"sun"} -->
<h2 class="wp-block-heading has-sun-color has-text-color" style="font-size:1.15rem">ניווט</h2>
<!-- /wp:heading -->

<!-- wp:list {"className":"footer-links"} -->
<ul class="wp-block-list footer-links"><!-- wp:list-item -->
<li><a href="<?php echo esc_url( home_url( "/eventlist/" ) ); ?>">הרצאות ותוכניות ליווי</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo esc_url( home_url( "/about/" ) ); ?>">הסיפור שלי</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo esc_url( home_url( "/recommendations/" ) ); ?>">המלצות</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo esc_url( home_url( "/blog/" ) ); ?>">בלוג</a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"style":{"typography":{"fontSize":"1.15rem"}},"textColor":"sun"} -->
<h2 class="wp-block-heading has-sun-color has-text-color" style="font-size:1.15rem">בואו נדבר</h2>
<!-- /wp:heading -->

<!-- wp:list {"className":"footer-links"} -->
<ul class="wp-block-list footer-links"><!-- wp:list-item -->
<li><a href="<?php echo esc_url( home_url( "/orderalecture/" ) ); ?>">להזמנת הרצאה</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo esc_url( home_url( "/contact/" ) ); ?>">צור קשר</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo esc_url( home_url( "/websitepolicy/" ) ); ?>">מדיניות האתר</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo esc_url( home_url( "/accessibility/" ) ); ?>">הצהרת נגישות</a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:social-links {"iconColor":"navy","iconColorValue":"#14264B","iconBackgroundColor":"base","iconBackgroundColorValue":"#FBF8F3","className":"is-style-default"} -->
<ul class="wp-block-social-links has-icon-color has-icon-background-color is-style-default"><!-- wp:social-link {"url":"https://www.facebook.com/onepod78/","service":"facebook","label":"פייסבוק"} /-->

<!-- wp:social-link {"url":"https://www.instagram.com/amir_onepod_pinto/","service":"instagram","label":"אינסטגרם"} /-->

<!-- wp:social-link {"url":"https://www.youtube.com/@Amir-onepod","service":"youtube","label":"יוטיוב"} /--></ul>
<!-- /wp:social-links --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:separator {"className":"is-style-wide","style":{"color":{"background":"#ffffff26"}}} -->
<hr class="wp-block-separator has-text-color has-alpha-channel-opacity has-background is-style-wide" style="background-color:#ffffff26;color:#ffffff26"/>
<!-- /wp:separator -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9rem"}}} -->
<p style="font-size:0.9rem">© <?php echo esc_html( gmdate( 'Y' ) ); ?> אמיר פינטו - לא קם על רגל שמאל</p>
<!-- /wp:paragraph --></footer>
<!-- /wp:group -->
