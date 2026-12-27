<?php
/**
 * Plugin Name: ייבוא האתר של אמיר (מ-Wix)
 * Description: מייבא בלחיצה אחת את כל התוכן מהאתר הישן: עמודים, 20 פוסטים בבלוג, תמונות, המלצות, תפריט והגדרות. אחרי הייבוא אפשר לנטרל ולמחוק את התוסף.
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Author: Amir Pinto
 * Text Domain: amir-site-import
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Amir_Site_Import {

	const META = '_amir_import_key';

	/** @var array<string,int> */
	private $media = array();

	/** @var string[] */
	private $log = array();

	/** @var array<string,string> */
	private $image_files = array();

	/** @var int */
	private $failed_images = 0;

	public static function init() {
		$self = new self();
		add_action( 'admin_menu', array( $self, 'menu' ) );
		add_action( 'admin_notices', array( $self, 'notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
			array_unshift( $links, '<a href="' . esc_url( admin_url( 'tools.php?page=amir-site-import' ) ) . '">להפעלת הייבוא</a>' );
			return $links;
		} );
	}

	public function menu() {
		add_management_page( 'ייבוא האתר הישן', 'ייבוא האתר הישן', 'manage_options', 'amir-site-import', array( $this, 'page' ) );
	}

	public function notice() {
		if ( get_option( 'amir_site_imported' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( $screen && 'tools_page_amir-site-import' === $screen->id ) {
			return;
		}
		echo '<div class="notice notice-info"><p><strong>התוכן מהאתר הישן עוד לא יובא.</strong> <a href="' . esc_url( admin_url( 'tools.php?page=amir-site-import' ) ) . '">לחצו כאן כדי לייבא אותו</a>.</p></div>';
	}

	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap"><h1>ייבוא האתר הישן</h1>';

		if ( isset( $_POST['amir_run'] ) && check_admin_referer( 'amir_site_import' ) ) {
			$this->run();
			echo '<div class="notice notice-success"><p><strong>הייבוא הסתיים.</strong> <a href="' . esc_url( home_url( '/' ) ) . '" target="_blank">לצפייה באתר</a></p></div>';
			echo '<details open><summary>מה בוצע</summary><ul style="list-style:disc;padding-inline-start:2em">';
			foreach ( $this->log as $line ) {
				echo '<li>' . esc_html( $line ) . '</li>';
			}
			echo '</ul></details>';
			echo '<p>אפשר עכשיו לנטרל ולמחוק את התוסף הזה (תוספים ← ייבוא האתר של אמיר). התוכן נשאר באתר.</p></div>';
			return;
		}

		$theme_ok = ( 'amir-pinto' === get_stylesheet() );
		echo '<p>הייבוא יוצר את העמודים (דף הבית, הסיפור שלי, הרצאות ותוכניות ליווי, המלצות, הזמנת הרצאה, צור קשר, מדיניות האתר, בלוג), את 20 הפוסטים עם התאריכים והתמונות המקוריים, את התפריט ואת הגדרות האתר.</p>';
		echo '<p>אפשר להריץ שוב בבטחה: עמודים שכבר יובאו יתעדכנו ולא ישוכפלו. <strong>שימו לב:</strong> הרצה חוזרת דורסת שינויים שעשיתם בעמודים ובפוסטים שיובאו.</p>';
		if ( ! $theme_ok ) {
			echo '<div class="notice notice-warning inline"><p>מומלץ להפעיל קודם את ערכת העיצוב <strong>Amir Pinto</strong> (עיצוב ← ערכות עיצוב).</p></div>';
		}
		if ( get_option( 'amir_site_imported' ) ) {
			echo '<div class="notice notice-info inline"><p>הייבוא כבר הורץ בעבר (' . esc_html( get_option( 'amir_site_imported' ) ) . ').</p></div>';
		}
		echo '<form method="post">';
		wp_nonce_field( 'amir_site_import' );
		echo '<p><button class="button button-primary button-hero" name="amir_run" value="1">ייבוא התוכן עכשיו</button></p>';
		echo '<p class="description">לוקח בדרך כלל דקה-שתיים. התמונות מועתקות ישירות מהאתר הישן ב-Wix, לכן חשוב להריץ את הייבוא <strong>לפני</strong> שמבטלים את המנוי ב-Wix. אל תסגרו את החלון עד שמופיעה ההודעה שהייבוא הסתיים.</p></form></div>';
	}

	private function run() {
		@set_time_limit( 600 ); // phpcs:ignore
		wp_raise_memory_limit( 'admin' );
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$data = json_decode( file_get_contents( __DIR__ . '/content/site.json' ), true ); // phpcs:ignore

		// 1. Images.
		$this->image_files = $data['image_files'] ?? array();
		foreach ( $data['images'] as $base ) {
			$this->media[ $base ] = $this->import_image( $base );
		}
		$this->log[] = 'תמונות: ' . count( array_filter( $this->media ) ) . ' בספריית המדיה.';
		if ( $this->failed_images ) {
			$this->log[] = 'שימו לב: ' . $this->failed_images . ' תמונות לא ירדו מהאתר הישן. הריצו את הייבוא שוב בעוד כמה דקות (מה שכבר יובא לא ישוכפל).';
		}

		// 2. Settings that affect URLs come first.
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/post/%postname%/' );
		update_option( 'blogname', 'אמיר פינטו' );
		update_option( 'blogdescription', 'לא קם על רגל שמאל · הרצאות השראה וליווי בחוסן' );
		update_option( 'timezone_string', 'Asia/Jerusalem' );
		update_option( 'date_format', 'j בF Y' );
		$this->log[] = 'מבנה הקישורים הוגדר כמו באתר הישן (/post/שם-הפוסט), כך שקישורים קיימים ממשיכים לעבוד.';

		// 3. Category.
		$cat = term_exists( 'מהחיים', 'category' );
		if ( ! $cat ) {
			$cat = wp_insert_term( 'מהחיים', 'category', array( 'slug' => 'life' ) );
		}
		$cat_id = is_array( $cat ) ? (int) $cat['term_id'] : (int) $cat;

		// 4. Posts.
		$n = 0;
		foreach ( $data['posts'] as $post ) {
			$id = $this->upsert( 'post', 'post:' . $post['slug'], array(
				'post_title'    => $post['title'],
				'post_name'     => $post['slug'],
				'post_content'  => $this->fill( $post['content'] ),
				'post_status'   => 'publish',
				'post_date'     => get_date_from_gmt( $post['date'] ),
				'post_date_gmt' => $post['date'],
				'post_category' => array( $cat_id ),
			) );
			if ( $id && ! empty( $post['cover'] ) && ! empty( $this->media[ $post['cover'] ] ) ) {
				set_post_thumbnail( $id, $this->media[ $post['cover'] ] );
			}
			$n += $id ? 1 : 0;
		}
		$this->log[] = "פוסטים: $n יובאו לבלוג עם התאריכים המקוריים.";

		// 5. Pages.
		$ids = array();
		foreach ( $data['pages'] as $page ) {
			$id = $this->upsert( 'page', 'page:' . $page['slug'], array(
				'post_title'   => $page['title'],
				'post_name'    => $page['slug'],
				'post_content' => $this->fill( $page['content'] ),
				'post_status'  => 'publish',
			) );
			if ( $id ) {
				update_post_meta( $id, '_wp_page_template', $page['template'] ? $page['template'] : 'default' );
				$ids[ $page['slug'] ] = $id;
				if ( ! empty( $page['front'] ) ) {
					update_option( 'show_on_front', 'page' );
					update_option( 'page_on_front', $id );
				}
				if ( ! empty( $page['posts_page'] ) ) {
					update_option( 'page_for_posts', $id );
				}
			}
		}
		$this->log[] = 'עמודים: ' . implode( ', ', array_map( function ( $p ) { return $p['title']; }, $data['pages'] ) ) . '.';

		// 6. Navigation menu (block theme).
		$links = array(
			array( 'דף הבית', $ids['home'] ?? 0 ),
			array( 'הרצאות ותוכניות', $ids['eventlist'] ?? 0 ),
			array( 'הסיפור שלי', $ids['about'] ?? 0 ),
			array( 'המלצות', $ids['recommendations'] ?? 0 ),
			array( 'בלוג', $ids['blog'] ?? 0 ),
			array( 'צור קשר', $ids['contact'] ?? 0 ),
		);
		$nav = '';
		foreach ( $links as $l ) {
			if ( ! $l[1] ) {
				continue;
			}
			$nav .= sprintf(
				'<!-- wp:navigation-link {"label":%s,"type":"page","id":%d,"url":%s,"kind":"post-type"} /-->',
				wp_json_encode( $l[0], JSON_UNESCAPED_UNICODE ),
				$l[1],
				wp_json_encode( get_permalink( $l[1] ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE )
			);
		}
		$nav_id = $this->upsert( 'wp_navigation', 'nav:main', array(
			'post_title'   => 'תפריט ראשי',
			'post_content' => $nav,
			'post_status'  => 'publish',
		) );
		// Older navigation posts would otherwise be picked first by the header.
		foreach ( get_posts( array( 'post_type' => 'wp_navigation', 'numberposts' => -1, 'exclude' => array( $nav_id ), 'post_status' => 'publish' ) ) as $old ) {
			wp_update_post( array( 'ID' => $old->ID, 'post_status' => 'draft' ) );
		}
		$this->log[] = 'תפריט ראשי נוצר.';

		// 7. Logo + site icon from the theme.
		$logo = get_theme_file_path( 'assets/images/logo.png' );
		if ( file_exists( $logo ) ) {
			$logo_id = $this->import_file( $logo, 'logo-amir', 'אמיר - לא קם על רגל שמאל' );
			if ( $logo_id ) {
				update_option( 'site_logo', $logo_id );
				set_theme_mod( 'custom_logo', $logo_id );
				if ( ! get_option( 'site_icon' ) ) {
					update_option( 'site_icon', $logo_id );
				}
			}
		}

		// 8. Hebrew.
		if ( 'he_IL' !== get_locale() ) {
			require_once ABSPATH . 'wp-admin/includes/translation-install.php';
			$lang = function_exists( 'wp_download_language_pack' ) ? wp_download_language_pack( 'he_IL' ) : false;
			if ( $lang ) {
				update_option( 'WPLANG', $lang );
				$this->log[] = 'שפת האתר הוגדרה לעברית.';
			} else {
				$this->log[] = 'לא הצלחתי להוריד את חבילת העברית. הגדירו ידנית: הגדרות ← כללי ← שפת האתר ← עברית.';
			}
		}

		// Remove WordPress sample content.
		foreach ( array( array( 'hello-world', 'post' ), array( 'sample-page', 'page' ) ) as $sample ) {
			$p = get_page_by_path( $sample[0], OBJECT, $sample[1] );
			if ( $p && ! get_post_meta( $p->ID, self::META, true ) ) {
				wp_trash_post( $p->ID );
			}
		}

		$wp_rewrite->init();
		flush_rewrite_rules();
		update_option( 'amir_site_imported', current_time( 'mysql' ) );
	}

	/** Replace image placeholders and the latest-posts marker. */
	private function fill( $content ) {
		$content = preg_replace_callback( '/@@ID:([a-z0-9_]+)@@/', function ( $m ) {
			return (string) ( $this->media[ $m[1] ] ?? 0 );
		}, $content );
		$content = preg_replace_callback( '/@@URL:([a-z0-9_]+):([a-z_-]+)@@/', function ( $m ) {
			$id = $this->media[ $m[1] ] ?? 0;
			$url = $id ? wp_get_attachment_image_url( $id, $m[2] ) : '';
			return esc_url( $url ? $url : '' );
		}, $content );
		$content = str_replace( 'href="/', 'href="' . esc_url( home_url( '/' ) ), $content );
		$content = str_replace( '@@LATEST_POSTS@@', self::latest_posts_block(), $content );
		return $content;
	}

	private static function latest_posts_block() {
		return '<!-- wp:query {"queryId":7,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"align":"wide"} -->
<div class="wp-block-query alignwide"><!-- wp:post-template {"layout":{"type":"grid","columnCount":3,"minimumColumnWidth":"16rem"}} -->
<!-- wp:group {"className":"post-card","style":{"spacing":{"blockGap":"0.6rem","padding":{"bottom":"var:preset|spacing|40"}}},"backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group post-card has-surface-background-color has-background" style="padding-bottom:var(--wp--preset--spacing--40)"><!-- wp:post-featured-image {"isLink":true,"aspectRatio":"4/3","style":{"border":{"radius":"0px"}}} /-->

<!-- wp:group {"style":{"spacing":{"padding":{"left":"var:preset|spacing|40","right":"var:preset|spacing|40"},"blockGap":"0.5rem"}},"layout":{"type":"default"}} -->
<div class="wp-block-group" style="padding-right:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)"><!-- wp:post-date /-->

<!-- wp:post-title {"level":3,"isLink":true,"style":{"typography":{"fontSize":"1.3rem"}}} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
<!-- /wp:post-template --></div>
<!-- /wp:query -->';
	}

	private function find( $post_type, $key ) {
		$q = get_posts( array(
			'post_type'   => $post_type,
			'post_status' => 'any',
			'numberposts' => 1,
			'meta_key'    => self::META, // phpcs:ignore
			'meta_value'  => $key, // phpcs:ignore
			'fields'      => 'ids',
		) );
		return $q ? (int) $q[0] : 0;
	}

	private function upsert( $post_type, $key, $args ) {
		$args['post_type'] = $post_type;
		$existing          = $this->find( $post_type, $key );
		// Block markup must not be mangled by kses for non-unfiltered users; we run as admin.
		if ( $existing ) {
			$args['ID'] = $existing;
			$id         = wp_update_post( wp_slash( $args ), true );
		} else {
			$id = wp_insert_post( wp_slash( $args ), true );
		}
		if ( is_wp_error( $id ) ) {
			$this->log[] = 'שגיאה: ' . $args['post_title'] . ' - ' . $id->get_error_message();
			return 0;
		}
		update_post_meta( $id, self::META, $key );
		return (int) $id;
	}

	private function import_image( $base ) {
		$existing = $this->find( 'attachment', 'img:' . $base );
		if ( $existing ) {
			return $existing;
		}
		// A local copy wins (JPEGs in this plugin's images/ folder); otherwise fetch from the old Wix site.
		$path = __DIR__ . '/images/' . $base . '.jpg';
		if ( file_exists( $path ) ) {
			return $this->import_file( $path, 'amir-' . substr( $base, 0, 14 ), '', 'img:' . $base );
		}
		$name = $this->image_files[ $base ] ?? '';
		if ( ! $name ) {
			return 0;
		}
		$url = 'https://static.wixstatic.com/media/' . rawurlencode( $name ) . '/v1/fit/w_1800,h_1800,q_85/amir.jpg';
		$tmp = download_url( $url, 60 );
		if ( is_wp_error( $tmp ) ) {
			$this->failed_images++;
			return 0;
		}
		return $this->import_file( $tmp, 'amir-' . substr( $base, 0, 14 ), '', 'img:' . $base, true );
	}

	private function import_file( $path, $name, $alt = '', $key = '', $is_temp = false ) {
		$key = $key ? $key : 'file:' . $name;
		$existing = $this->find( 'attachment', $key );
		if ( $existing ) {
			return $existing;
		}
		if ( $is_temp ) {
			$tmp = $path;
			$ext = 'jpg';
		} else {
			$tmp = wp_tempnam( $name );
			copy( $path, $tmp );
			$ext = pathinfo( $path, PATHINFO_EXTENSION );
		}
		$file = array( 'name' => $name . '.' . $ext, 'tmp_name' => $tmp );
		$id   = media_handle_sideload( $file, 0 );
		if ( is_wp_error( $id ) ) {
			@unlink( $tmp ); // phpcs:ignore
			$this->log[] = 'תמונה לא עלתה: ' . $name . ' - ' . $id->get_error_message();
			return 0;
		}
		update_post_meta( $id, self::META, $key );
		if ( $alt ) {
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		}
		return (int) $id;
	}
}

Amir_Site_Import::init();
