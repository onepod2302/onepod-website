<?php
/**
 * Accessibility toolbar (תפריט נגישות) and the accessibility statement contact shortcode.
 *
 * Settings are kept in the visitor's browser (localStorage) and applied before the page
 * is painted, so there is no flash of the default view.
 *
 * @package amir-pinto
 */

defined( 'ABSPATH' ) || exit;

/**
 * The options the toolbar offers: key => label.
 */
function amir_a11y_options() {
	return array(
		'contrast'  => 'ניגודיות גבוהה',
		'grayscale' => 'גווני אפור',
		'links'     => 'הדגשת קישורים',
		'readable'  => 'גופן קריא',
		'spacing'   => 'ריווח טקסט',
		'motion'    => 'עצירת אנימציות',
		'cursor'    => 'סמן עכבר גדול',
		'focus'     => 'הדגשת מיקוד מקלדת',
	);
}

add_action(
	'wp_enqueue_scripts',
	function () {
		$ver = wp_get_theme( get_template() )->get( 'Version' );
		wp_enqueue_style( 'amir-a11y', get_theme_file_uri( 'assets/css/a11y.css' ), array(), $ver );
		wp_enqueue_script( 'amir-a11y', get_theme_file_uri( 'assets/js/a11y.js' ), array(), $ver, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
);

// Apply saved settings as early as possible (before the first paint).
add_action(
	'wp_head',
	function () {
		?>
<script>(function(){try{var s=JSON.parse(localStorage.getItem('amirA11y')||'{}'),c=document.documentElement.classList;for(var k in s){if(k==='size'){if(s.size>0)c.add('a11y-size-'+s.size);}else if(s[k])c.add('a11y-'+k);}}catch(e){}})();</script>
		<?php
	},
	1
);

add_action(
	'wp_footer',
	function () {
		$icon = '<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="30" height="30"><circle cx="12" cy="4.2" r="2.2" fill="currentColor"/><path fill="currentColor" d="M20.5 7.6c-2.6.7-5.4 1-8.5 1s-5.9-.3-8.5-1l-.5 1.9c2.1.6 4.4 1 6.8 1.1v3.2L8.2 21.5l1.9.6 1.9-6.4 1.9 6.4 1.9-.6-1.6-7.7v-3.2c2.4-.1 4.7-.5 6.8-1.1z"/></svg>';
		?>
<div class="a11y" id="a11y">
	<button type="button" class="a11y__toggle" aria-expanded="false" aria-controls="a11y-panel" title="תפריט נגישות">
		<?php echo $icon; // phpcs:ignore -- static SVG ?>
		<span class="screen-reader-text">פתיחת תפריט נגישות</span>
	</button>
	<div class="a11y__panel" id="a11y-panel" role="dialog" aria-modal="false" aria-labelledby="a11y-title" hidden>
		<div class="a11y__head">
			<h2 id="a11y-title" class="a11y__title">תפריט נגישות</h2>
			<button type="button" class="a11y__close" aria-label="סגירת תפריט הנגישות">✕</button>
		</div>
		<div class="a11y__size" role="group" aria-labelledby="a11y-size-label">
			<span id="a11y-size-label">גודל טקסט</span>
			<button type="button" data-a11y-size="-1" aria-label="הקטנת טקסט">א-</button>
			<output class="a11y__size-value" aria-live="polite">100%</output>
			<button type="button" data-a11y-size="1" aria-label="הגדלת טקסט">א+</button>
		</div>
		<div class="a11y__grid">
			<?php foreach ( amir_a11y_options() as $key => $label ) : ?>
			<button type="button" class="a11y__opt" data-a11y="<?php echo esc_attr( $key ); ?>" aria-pressed="false"><?php echo esc_html( $label ); ?></button>
			<?php endforeach; ?>
		</div>
		<div class="a11y__foot">
			<button type="button" class="a11y__reset">איפוס הגדרות</button>
			<a href="<?php echo esc_url( home_url( '/accessibility/' ) ); ?>">הצהרת נגישות</a>
		</div>
	</div>
</div>
		<?php
	}
);

/**
 * [amir_a11y_contact] – the accessibility coordinator's email, from Settings → General
 * (the forms email), falling back to the site admin email.
 */
add_shortcode(
	'amir_a11y_contact',
	function () {
		$email = get_option( 'amir_forms_email' );
		$email = is_email( $email ) ? $email : get_option( 'admin_email' );
		return sprintf( '<a href="mailto:%1$s">%1$s</a>', esc_html( antispambot( $email ) ) );
	}
);

/**
 * The accessibility statement page content (block markup). Used once, when the page is created;
 * after that it is edited like any other page.
 */
function amir_a11y_statement() {
	$p = function ( $t ) {
		return "<!-- wp:paragraph -->\n<p>$t</p>\n<!-- /wp:paragraph -->\n\n";
	};
	$h = function ( $t ) {
		return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$t</h2>\n<!-- /wp:heading -->\n\n";
	};
	$ul = function ( $items ) {
		$li = '';
		foreach ( $items as $i ) {
			$li .= "<!-- wp:list-item -->\n<li>$i</li>\n<!-- /wp:list-item -->\n\n";
		}
		return "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . trim( $li ) . "</ul>\n<!-- /wp:list -->\n\n";
	};
	$c  = $p( 'חשוב לי שכל אחד ואחת יוכלו לגלוש באתר, לקרוא את הסיפור שלי וליצור איתי קשר בקלות, כולל אנשים עם מוגבלות. כמי שחי עם מגבלה בעצמי, אני יודע עד כמה נגישות היא לא מותרות אלא תנאי בסיסי לשוויון.' );
	$c .= $h( 'רמת הנגישות באתר' );
	$c .= $p( 'האתר הותאם לדרישות תקנות שוויון זכויות לאנשים עם מוגבלות (התאמות נגישות לשירות), התשע"ג-2013, ולתקן הישראלי ת"י 5568, המבוסס על הנחיות WCAG 2.0 ברמה AA של ארגון W3C.' );
	$c .= $h( 'מה עשינו כדי שהאתר יהיה נגיש' );
	$c .= $ul(
		array(
			'האתר מותאם לגלישה בכל הדפדפנים המודרניים ובמכשירים ניידים.',
			'אפשר לנווט בכל האתר באמצעות המקלדת בלבד (מקש Tab), עם סימון ברור של המיקום הנוכחי, וקישור "לדלג לתוכן" בתחילת כל עמוד.',
			'מבנה העמודים מסודר בכותרות היררכיות ובאזורים מסומנים (כותרת, תפריט, תוכן, כותרת תחתונה), לטובת משתמשי קוראי מסך.',
			'לתמונות יש טקסט חלופי שמתאר אותן.',
			'הצבעים באתר עומדים ביחס הניגודיות הנדרש בין טקסט לרקע.',
			'השדות בטפסים מסומנים בתוויות ברורות, והודעות השגיאה מוסברות.',
			'האתר מכבד את הגדרת "הפחתת תנועה" של מערכת ההפעלה.',
		)
	);
	$c .= $h( 'תפריט הנגישות' );
	$c .= $p( 'בפינה התחתונה של כל עמוד יש כפתור עגול עם סמל נגישות. לחיצה עליו פותחת תפריט שבו אפשר:' );
	$c .= $ul(
		array(
			'להגדיל ולהקטין את גודל הטקסט.',
			'להפעיל ניגודיות גבוהה (רקע שחור וטקסט בהיר) או תצוגה בגווני אפור.',
			'להדגיש את כל הקישורים בעמוד.',
			'לעבור לגופן פשוט וקריא יותר ולהגדיל את הריווח בין שורות ומילים.',
			'לעצור אנימציות ותנועה.',
			'להגדיל את סמן העכבר ולהדגיש את מיקוד המקלדת.',
		)
	);
	$c .= $p( 'ההגדרות נשמרות בדפדפן שלכם ונשארות בכל מעבר בין עמודים. כפתור "איפוס הגדרות" מחזיר את התצוגה הרגילה.' );
	$c .= $h( 'חלקים שייתכן שאינם נגישים במלואם' );
	$c .= $p( 'למרות המאמצים, ייתכן שחלקים מסוימים באתר עדיין אינם נגישים במלואם, למשל תמונות בפוסטים ישנים בבלוג שהועברו מהאתר הקודם, או תוכן מאתרים חיצוניים (כמו סרטוני יוטיוב ורשתות חברתיות) שאינו בשליטתי. אם נתקלתם בבעיה, אשמח מאוד לדעת עליה.' );
	$c .= $h( 'פניות בנושא נגישות' );
	$c .= $p( 'נתקלתם בקושי? יש לכם הצעה לשיפור? אשמח לשמוע ואטפל בפנייה בהקדם.' );
	$c .= $ul(
		array(
			'רכז הנגישות: אמיר פינטו',
			'דוא"ל: [amir_a11y_contact]',
			'אפשר גם לפנות דרך <a href="' . esc_url( home_url( '/contact/' ) ) . '">טופס יצירת הקשר</a>.',
		)
	);
	$c .= $p( 'כדי שנוכל לטפל בפנייה, כדאי לציין את העמוד שבו נתקלתם בבעיה, מה ניסיתם לעשות, ובאיזה דפדפן וטכנולוגיה מסייעת השתמשתם.' );
	$c .= $p( 'הצהרה זו עודכנה לאחרונה בתאריך ' . wp_date( 'j בF Y' ) . '.' );
	return $c;
}
