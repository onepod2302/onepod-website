<?php
/**
 * SEO and AI search: meta description, social sharing tags, structured data (JSON-LD),
 * robots.txt and /llms.txt.
 *
 * Each page's description comes from its "Excerpt" (תקציר) box in the editor; pages without
 * one use the defaults below, and posts use the start of their text.
 *
 * Turns itself off if a dedicated SEO plugin (Yoast, Rank Math, AIOSEO, SEOPress) is active,
 * so the tags are never printed twice.
 *
 * @package amir-pinto
 */

defined( 'ABSPATH' ) || exit;

const AMIR_SEO_SOCIAL = array(
	'https://www.facebook.com/onepod78/',
	'https://www.instagram.com/amir_onepod_pinto/',
	'https://www.youtube.com/@Amir-onepod',
);

function amir_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/**
 * Default descriptions for the main pages, by slug.
 */
function amir_seo_defaults() {
	return array(
		'home'            => 'אמיר פינטו, קטוע רגל ומרצה השראה: הרצאת "לא קם על רגל שמאל", סדנאות חוסן לצוותים ותוכניות ליווי לארגונים, לחינוך ולקהילה. פרונטלי או אונליין.',
		'about'           => 'הסיפור של אמיר פינטו: תאונת אופנוע בגיל 22, החתימה על טופס הקטיעה, השיקום והבחירה לנצח. על החיים עם מגבלה, משפחה, ספורט והתנדבות.',
		'eventlist'       => 'הרצאות, סדנאות ותוכניות ליווי של אמיר פינטו: הרצאת השראה, סדנת חוסן לצוותים, ליווי לאנשים עם מגבלה ולארגוני הייטק, ומעגל גברים.',
		'recommendations' => 'המלצות על ההרצאות של אמיר פינטו ממשתתפים, ארגונים, בתי ספר וקהילות.',
		'orderalecture'   => 'הזמנת הרצאת "לא קם על רגל שמאל" או תוכנית ליווי עם אמיר פינטו. השאירו פרטים ונחזור אליכם לתיאום.',
		'contact'         => 'יצירת קשר עם אמיר פינטו: שאלות, בקשות ותיאום הרצאות.',
		'blog'            => 'הבלוג של אמיר פינטו: חוויות מהחיים עם קטיעה, חוסן, ספורט, משפחה והתנדבות.',
		'accessibility'   => 'הצהרת הנגישות של אתר אמיר פינטו: רמת הנגישות, ההתאמות שבוצעו ודרכי פנייה בנושא נגישות.',
	);
}

function amir_seo_clean( $text, $len = 160 ) {
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( $text ) ) ) );
	if ( mb_strlen( $text ) > $len ) {
		$text = rtrim( mb_substr( $text, 0, $len - 1 ) ) . '…';
	}
	return $text;
}

/**
 * Description for the current request.
 */
function amir_seo_description() {
	$defaults = amir_seo_defaults();
	if ( is_front_page() ) {
		$id = (int) get_option( 'page_on_front' );
		return amir_seo_clean( $id && has_excerpt( $id ) ? get_the_excerpt( $id ) : $defaults['home'] );
	}
	if ( is_home() ) {
		$id = (int) get_option( 'page_for_posts' );
		return amir_seo_clean( $id && has_excerpt( $id ) ? get_the_excerpt( $id ) : $defaults['blog'] );
	}
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( has_excerpt( $post ) ) {
			return amir_seo_clean( $post->post_excerpt );
		}
		if ( 'page' === $post->post_type && isset( $defaults[ $post->post_name ] ) ) {
			return $defaults[ $post->post_name ];
		}
		return amir_seo_clean( $post->post_content );
	}
	if ( is_category() || is_tag() ) {
		$d = term_description();
		return $d ? amir_seo_clean( $d ) : amir_seo_clean( 'פוסטים בנושא ' . single_term_title( '', false ) . ' בבלוג של אמיר פינטו.' );
	}
	return get_bloginfo( 'description' );
}

/**
 * Image for social sharing: the post's featured image, else the main photo of the home page.
 */
function amir_seo_image() {
	if ( is_singular() && has_post_thumbnail() ) {
		$src = wp_get_attachment_image_src( get_post_thumbnail_id(), 'large' );
		if ( $src ) {
			return $src;
		}
	}
	$hero = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids',
		'meta_key' => '_amir_import_key', 'meta_value' => 'img:f44f9f_8e496f057143477c8c5e5e17346f5599' ) );
	if ( $hero ) {
		return wp_get_attachment_image_src( $hero[0], 'large' );
	}
	return array( get_theme_file_uri( 'screenshot.png' ), 1200, 900 );
}

// Let pages have an "Excerpt" box, used as their search description.
add_action( 'init', function () {
	add_post_type_support( 'page', 'excerpt' );
} );

add_action(
	'wp_head',
	function () {
		if ( amir_seo_plugin_active() || is_404() || is_search() ) {
			return;
		}
		$desc  = amir_seo_description();
		$title = wp_get_document_title();
		$url   = is_singular() ? get_permalink() : ( is_front_page() ? home_url( '/' ) : '' );
		if ( ! $url ) {
			global $wp;
			$url = home_url( trailingslashit( $wp->request ) );
		}
		$img  = amir_seo_image();
		$type = is_singular( 'post' ) ? 'article' : 'website';

		printf( "<meta name=\"description\" content=\"%s\" />\n", esc_attr( $desc ) );
		$og = array(
			'og:locale'      => 'he_IL',
			'og:type'        => $type,
			'og:site_name'   => get_bloginfo( 'name' ),
			'og:title'       => $title,
			'og:description' => $desc,
			'og:url'         => $url,
			'og:image'       => $img[0],
			'og:image:width' => $img[1],
			'og:image:height'=> $img[2],
		);
		if ( 'article' === $type ) {
			$og['article:published_time'] = get_the_date( 'c' );
			$og['article:modified_time']  = get_the_modified_date( 'c' );
		}
		foreach ( $og as $k => $v ) {
			printf( "<meta property=\"%s\" content=\"%s\" />\n", esc_attr( $k ), esc_attr( $v ) );
		}
		printf( "<meta name=\"twitter:card\" content=\"summary_large_image\" />\n" );

		echo '<script type="application/ld+json">' . wp_json_encode( amir_seo_schema( $desc, $url, $img ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
	},
	2
);

/**
 * Structured data: who Amir is, what he offers, and what this page is.
 */
function amir_seo_schema( $desc, $url, $img ) {
	$home   = home_url( '/' );
	$person = array(
		'@type'       => 'Person',
		'@id'         => $home . '#amir',
		'name'        => 'אמיר פינטו',
		'alternateName' => 'Amir Pinto',
		'url'         => $home,
		'image'       => amir_seo_image()[0],
		'jobTitle'    => 'מרצה השראה ומלווה בחוסן',
		'description' => amir_seo_defaults()['home'],
		'knowsAbout'  => array( 'חוסן', 'הרצאות השראה', 'קטיעת רגל', 'שיקום', 'שילוב אנשים עם מוגבלות', 'מניעת שחיקה' ),
		'sameAs'      => AMIR_SEO_SOCIAL,
	);
	$graph  = array(
		array(
			'@type'      => 'WebSite',
			'@id'        => $home . '#website',
			'url'        => $home,
			'name'       => get_bloginfo( 'name' ) . ' – לא קם על רגל שמאל',
			'inLanguage' => 'he-IL',
			'publisher'  => array( '@id' => $home . '#amir' ),
		),
		$person,
		array(
			'@type'      => 'ProfessionalService',
			'@id'        => $home . '#service',
			'name'       => 'אמיר פינטו – הרצאות השראה וליווי בחוסן',
			'url'        => $home,
			'image'      => amir_seo_image()[0],
			'founder'    => array( '@id' => $home . '#amir' ),
			'areaServed' => array( '@type' => 'Country', 'name' => 'ישראל' ),
			'availableLanguage' => 'he',
			'sameAs'     => AMIR_SEO_SOCIAL,
			'hasOfferCatalog' => array(
				'@type' => 'OfferCatalog',
				'name'  => 'הרצאות, סדנאות ותוכניות ליווי',
				'itemListElement' => array_map(
					function ( $name ) {
						return array( '@type' => 'Offer', 'itemOffered' => array( '@type' => 'Service', 'name' => $name ) );
					},
					array( 'הרצאת השראה "לא קם על רגל שמאל"', 'סדנת חוסן לצוותים', 'תוכנית ליווי לאנשים עם מגבלה', 'תוכנית ליווי לארגוני הייטק וסטארטאפים', 'מעגל גברים סביב המדורה' )
				),
			),
		),
	);

	$page = array(
		'@type'      => is_singular( 'post' ) ? 'WebPage' : ( is_page( 'about' ) ? 'AboutPage' : ( is_page( 'contact' ) ? 'ContactPage' : 'WebPage' ) ),
		'@id'        => $url . '#webpage',
		'url'        => $url,
		'name'       => wp_get_document_title(),
		'description'=> $desc,
		'inLanguage' => 'he-IL',
		'isPartOf'   => array( '@id' => $home . '#website' ),
		'primaryImageOfPage' => array( '@type' => 'ImageObject', 'url' => $img[0] ),
	);
	if ( is_front_page() || is_page( 'about' ) ) {
		$page['about'] = array( '@id' => $home . '#amir' );
	}
	$graph[] = $page;

	if ( is_singular( 'post' ) ) {
		$graph[] = array(
			'@type'            => 'BlogPosting',
			'@id'              => $url . '#article',
			'headline'         => get_the_title(),
			'description'      => $desc,
			'image'            => $img[0],
			'datePublished'    => get_the_date( 'c' ),
			'dateModified'     => get_the_modified_date( 'c' ),
			'author'           => array( '@id' => $home . '#amir' ),
			'publisher'        => array( '@id' => $home . '#amir' ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
			'inLanguage'       => 'he-IL',
		);
	}

	// Breadcrumbs for inner pages.
	if ( ! is_front_page() && ( is_singular() || is_home() ) ) {
		$items = array( array( 'דף הבית', $home ) );
		if ( is_singular( 'post' ) ) {
			$blog    = (int) get_option( 'page_for_posts' );
			$items[] = array( $blog ? get_the_title( $blog ) : 'בלוג', $blog ? get_permalink( $blog ) : $home );
		}
		$items[] = array( is_home() ? 'בלוג' : get_the_title(), $url );
		$graph[] = array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => array_map(
				function ( $i, $n ) {
					return array( '@type' => 'ListItem', 'position' => $n + 1, 'name' => $i[0], 'item' => $i[1] );
				},
				$items,
				array_keys( $items )
			),
		);
	}

	return array( '@context' => 'https://schema.org', '@graph' => $graph );
}

/**
 * robots.txt: search engines and AI assistants are welcome (so the site can be found and
 * quoted in AI answers); admin and search-result pages are not indexed.
 */
add_filter(
	'robots_txt',
	function ( $output, $public ) {
		if ( ! $public ) {
			return $output;
		}
		$output .= "\n# AI search and assistants are welcome to read and cite this site.\n";
		foreach ( array( 'OAI-SearchBot', 'ChatGPT-User', 'GPTBot', 'ClaudeBot', 'Claude-User', 'Claude-SearchBot', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended' ) as $bot ) {
			$output .= "User-agent: $bot\nAllow: /\n\n";
		}
		return $output;
	},
	10,
	2
);

/**
 * /llms.txt – a plain summary of the site for AI assistants (llmstxt.org format).
 */
add_action(
	'template_redirect',
	function () {
		$path = trim( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' ); // phpcs:ignore
		$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		if ( ltrim( substr( $path, strlen( $home ) ), '/' ) !== 'llms.txt' ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		echo amir_llms_txt(); // phpcs:ignore -- plain text
		exit;
	},
	0
);

function amir_llms_txt() {
	$d   = amir_seo_defaults();
	$out = "# אמיר פינטו – לא קם על רגל שמאל\n\n";
	$out .= '> ' . $d['home'] . "\n\n";
	$out .= "אמיר פינטו איבד את רגלו בתאונת אופנוע בגיל 22. היום הוא מרצה ומלווה ארגונים, צוותים, בתי ספר וקהילות בנושאי חוסן, התמודדות, הפחתת שחיקה ושילוב אנשים עם מגבלה. ההרצאות בעברית, פרונטלי או אונליין, לקבוצות של עד 250 משתתפים. פעיל בעמותת \"הצעד הבא\".\n\n";
	$out .= "## עמודים עיקריים\n\n";
	foreach ( array( 'about', 'eventlist', 'recommendations', 'orderalecture', 'contact' ) as $slug ) {
		$p = get_page_by_path( $slug );
		if ( $p && 'publish' === $p->post_status ) {
			$out .= sprintf( "- [%s](%s): %s\n", get_the_title( $p ), get_permalink( $p ), $d[ $slug ] ?? '' );
		}
	}
	$out .= "\n## מהבלוג\n\n";
	foreach ( get_posts( array( 'numberposts' => 20 ) ) as $p ) {
		$out .= sprintf( "- [%s](%s): %s\n", get_the_title( $p ), get_permalink( $p ), amir_seo_clean( has_excerpt( $p ) ? $p->post_excerpt : $p->post_content, 140 ) );
	}
	$out .= "\n## נוסף\n\n";
	foreach ( AMIR_SEO_SOCIAL as $s ) {
		$out .= "- $s\n";
	}
	return $out;
}
