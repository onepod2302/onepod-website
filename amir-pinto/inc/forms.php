<?php
/**
 * Lightweight contact / lecture-booking forms.
 *
 * Usage: [amir_form type="lecture"] or [amir_form type="contact"]
 * Every submission is emailed and also stored under "פניות מהאתר" in the dashboard,
 * so nothing is lost if the host's email delivery fails.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Leads post type (admin only). */
add_action( 'init', function () {
	register_post_type( 'amir_lead', array(
		'labels'          => array(
			'name'          => 'פניות מהאתר',
			'singular_name' => 'פנייה',
			'all_items'     => 'כל הפניות',
			'edit_item'     => 'פנייה',
			'search_items'  => 'חיפוש פניות',
			'not_found'     => 'אין עדיין פניות',
		),
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => true,
		'menu_icon'       => 'dashicons-email-alt',
		'menu_position'   => 25,
		'supports'        => array( 'title', 'editor' ),
		'capability_type' => 'post',
		'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'    => true,
	) );
} );

/** Settings → General: where to send leads. */
add_action( 'admin_init', function () {
	register_setting( 'general', 'amir_forms_email', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_email' ) );
	add_settings_field(
		'amir_forms_email',
		'אימייל לקבלת פניות מהאתר',
		function () {
			printf(
				'<input type="email" class="regular-text ltr" name="amir_forms_email" value="%s" placeholder="%s"><p class="description">%s</p>',
				esc_attr( get_option( 'amir_forms_email', '' ) ),
				esc_attr( get_option( 'admin_email' ) ),
				'אם ריק, הפניות יישלחו לאימייל של מנהל האתר.'
			);
		},
		'general'
	);
} );

function amir_forms_definitions() {
	return array(
		'lecture' => array(
			'title'  => 'הזמנת הרצאה / תוכנית ליווי',
			'button' => 'שליחה',
			'fields' => array(
				'first_name' => array( 'label' => 'שם פרטי', 'type' => 'text', 'required' => true, 'half' => true ),
				'last_name'  => array( 'label' => 'שם משפחה', 'type' => 'text', 'required' => true, 'half' => true ),
				'email'      => array( 'label' => 'אימייל', 'type' => 'email', 'required' => true, 'half' => true ),
				'phone'      => array( 'label' => 'טלפון', 'type' => 'tel', 'required' => true, 'half' => true ),
				'company'    => array( 'label' => 'שם הארגון (לא חובה)', 'type' => 'text', 'required' => false, 'half' => true ),
				'service'    => array(
					'label'    => 'מה מעניין אתכם?',
					'type'     => 'select',
					'required' => false,
					'half'     => true,
					'options'  => array( 'הרצאת השראה "לא קם על רגל שמאל"', 'סדנת חוסן לצוותים', 'תוכנית ליווי לארגונים', 'תוכנית ליווי פרטנית', 'מעגל גברים סביב המדורה', 'עוד לא בטוח/ה' ),
				),
				'message'    => array( 'label' => 'ספרו לי קצת (מועד, מספר משתתפים, קהל)', 'type' => 'textarea', 'required' => false ),
			),
		),
		'contact' => array(
			'title'  => 'יצירת קשר',
			'button' => 'שליחה',
			'fields' => array(
				'first_name' => array( 'label' => 'שם פרטי', 'type' => 'text', 'required' => true, 'half' => true ),
				'last_name'  => array( 'label' => 'שם משפחה', 'type' => 'text', 'required' => true, 'half' => true ),
				'email'      => array( 'label' => 'אימייל', 'type' => 'email', 'required' => true, 'half' => true ),
				'phone'      => array( 'label' => 'טלפון', 'type' => 'tel', 'required' => false, 'half' => true ),
				'reason'     => array( 'label' => 'סיבת הפנייה', 'type' => 'text', 'required' => true ),
				'message'    => array( 'label' => 'הודעה (לא חובה)', 'type' => 'textarea', 'required' => false ),
			),
		),
	);
}

add_shortcode( 'amir_form', function ( $atts ) {
	$atts  = shortcode_atts( array( 'type' => 'contact' ), $atts, 'amir_form' );
	$forms = amir_forms_definitions();
	$type  = isset( $forms[ $atts['type'] ] ) ? $atts['type'] : 'contact';
	$form  = $forms[ $type ];

	$status = isset( $_GET['amir_form'] ) ? sanitize_key( wp_unslash( $_GET['amir_form'] ) ) : '';
	ob_start();
	echo '<div class="amir-form" id="amir-form-' . esc_attr( $type ) . '">';
	if ( 'sent' === $status ) {
		echo '<div class="amir-form__notice amir-form__notice--ok" role="status"><strong>איזה כיף, הפנייה התקבלה!</strong> אחזור אליכם בהקדם.</div>';
	} elseif ( 'error' === $status ) {
		echo '<div class="amir-form__notice amir-form__notice--err" role="alert">משהו לא הסתדר. בדקו שמילאתם את כל שדות החובה ונסו שוב.</div>';
	}
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="amir-form__form">
		<input type="hidden" name="action" value="amir_form">
		<input type="hidden" name="amir_type" value="<?php echo esc_attr( $type ); ?>">
		<input type="hidden" name="amir_ts" value="<?php echo esc_attr( time() ); ?>">
		<input type="hidden" name="amir_back" value="<?php echo esc_url( get_permalink() ); ?>">
		<?php wp_nonce_field( 'amir_form_' . $type, 'amir_nonce' ); ?>
		<div class="amir-form__hp" aria-hidden="true"><label>אל תמלאו שדה זה <input type="text" name="amir_website" tabindex="-1" autocomplete="off"></label></div>
		<div class="amir-form__grid">
		<?php foreach ( $form['fields'] as $key => $f ) :
			$id    = 'af-' . $type . '-' . $key;
			$req   = $f['required'] ? ' required' : '';
			$class = 'amir-form__field' . ( ! empty( $f['half'] ) ? ' amir-form__field--half' : '' );
			?>
			<p class="<?php echo esc_attr( $class ); ?>">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $f['label'] ); ?><?php echo $f['required'] ? ' <span aria-hidden="true">*</span>' : ''; ?></label>
				<?php if ( 'textarea' === $f['type'] ) : ?>
					<textarea id="<?php echo esc_attr( $id ); ?>" name="amir[<?php echo esc_attr( $key ); ?>]" rows="4"<?php echo $req; ?>></textarea>
				<?php elseif ( 'select' === $f['type'] ) : ?>
					<select id="<?php echo esc_attr( $id ); ?>" name="amir[<?php echo esc_attr( $key ); ?>]"<?php echo $req; ?>>
						<?php foreach ( $f['options'] as $opt ) : ?>
							<option><?php echo esc_html( $opt ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php else : ?>
					<input id="<?php echo esc_attr( $id ); ?>" type="<?php echo esc_attr( $f['type'] ); ?>" name="amir[<?php echo esc_attr( $key ); ?>]"<?php echo $req; ?><?php echo in_array( $f['type'], array( 'email', 'tel' ), true ) ? ' dir="ltr"' : ''; ?> autocomplete="<?php echo esc_attr( array( 'first_name' => 'given-name', 'last_name' => 'family-name', 'email' => 'email', 'phone' => 'tel', 'company' => 'organization' )[ $key ] ?? 'off' ); ?>">
				<?php endif; ?>
			</p>
		<?php endforeach; ?>
		</div>
		<p class="amir-form__submit"><button type="submit" class="wp-element-button"><?php echo esc_html( $form['button'] ); ?></button></p>
	</form>
	<?php
	echo '</div>';
	return ob_get_clean();
} );

function amir_form_handle() {
	$forms = amir_forms_definitions();
	$type  = isset( $_POST['amir_type'] ) ? sanitize_key( wp_unslash( $_POST['amir_type'] ) ) : '';
	$back  = isset( $_POST['amir_back'] ) ? esc_url_raw( wp_unslash( $_POST['amir_back'] ) ) : home_url( '/' );
	$back  = wp_validate_redirect( $back, home_url( '/' ) );
	$fail  = add_query_arg( 'amir_form', 'error', $back ) . '#amir-form-' . $type;

	if ( ! isset( $forms[ $type ] ) || ! isset( $_POST['amir_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['amir_nonce'] ) ), 'amir_form_' . $type ) ) {
		wp_safe_redirect( $fail );
		exit;
	}
	// Spam traps: hidden field filled, or submitted faster than 3 seconds.
	$ts = isset( $_POST['amir_ts'] ) ? (int) $_POST['amir_ts'] : 0;
	if ( ! empty( $_POST['amir_website'] ) || ( time() - $ts ) < 3 ) {
		wp_safe_redirect( add_query_arg( 'amir_form', 'sent', $back ) . '#amir-form-' . $type );
		exit;
	}

	$raw    = isset( $_POST['amir'] ) && is_array( $_POST['amir'] ) ? wp_unslash( $_POST['amir'] ) : array();
	$values = array();
	foreach ( $forms[ $type ]['fields'] as $key => $f ) {
		$v = isset( $raw[ $key ] ) ? (string) $raw[ $key ] : '';
		$v = 'textarea' === $f['type'] ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
		if ( 'email' === $f['type'] ) {
			$v = sanitize_email( $v );
			if ( $v && ! is_email( $v ) ) {
				$v = '';
			}
		}
		if ( $f['required'] && '' === $v ) {
			wp_safe_redirect( $fail );
			exit;
		}
		$values[ $key ] = $v;
	}

	$name  = trim( ( $values['first_name'] ?? '' ) . ' ' . ( $values['last_name'] ?? '' ) );
	$lines = array();
	foreach ( $forms[ $type ]['fields'] as $key => $f ) {
		if ( '' !== $values[ $key ] ) {
			$lines[] = $f['label'] . ': ' . $values[ $key ];
		}
	}
	$body    = implode( "\n", $lines );
	$subject = $forms[ $type ]['title'] . ' - ' . $name;

	wp_insert_post( array(
		'post_type'    => 'amir_lead',
		'post_status'  => 'private',
		'post_title'   => $subject,
		'post_content' => $body,
	) );

	$to      = get_option( 'amir_forms_email' ) ? get_option( 'amir_forms_email' ) : get_option( 'admin_email' );
	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	if ( ! empty( $values['email'] ) ) {
		$headers[] = 'Reply-To: ' . str_replace( array( "\r", "\n", '<', '>', '"' ), '', $name ) . ' <' . $values['email'] . '>';
	}
	wp_mail( $to, $subject, $body . "\n\n-- \nנשלח מהטופס באתר: " . $back, $headers );

	wp_safe_redirect( add_query_arg( 'amir_form', 'sent', $back ) . '#amir-form-' . $type );
	exit;
}
add_action( 'admin_post_amir_form', 'amir_form_handle' );
add_action( 'admin_post_nopriv_amir_form', 'amir_form_handle' );
