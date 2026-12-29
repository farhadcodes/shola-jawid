<?php
/**
 * Editable subject-line options for the contact form's "موضوع پیام"
 * dropdown, stored as a plugin option (not a CPT/taxonomy — this isn't
 * content, it's a small piece of site configuration) so editors can
 * add/remove/reorder options from wp-admin instead of editing Contact
 * Form 7's form-tag syntax directly.
 *
 * @package SholaCore
 */

namespace SholaCore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings screen + CF7 dynamic-form-tag bridge for the contact topics list.
 */
class Contact_Settings {

	/**
	 * Option name storing the topic list (array of strings).
	 *
	 * @var string
	 */
	const OPTION_NAME = 'shcore_contact_topics';

	/**
	 * Option name storing the official contact email shown on the contact
	 * page — added 2026-10-01 (spec-audit gap B2): this was previously a
	 * literal address hardcoded in page-contact.php, not editable from
	 * admin at all.
	 *
	 * @var string
	 */
	const EMAIL_OPTION_NAME = 'shcore_contact_email';

	/**
	 * Option name storing the English topic list — added 2026-11-27: the
	 * dropdown used to always show the Persian list on the English
	 * contact page too, since CF7's `data:contact_topics` tag had no
	 * language concept at all. Falls back to the English default topics
	 * (not the Persian ones) when empty.
	 *
	 * @var string
	 */
	const OPTION_NAME_EN = 'shcore_contact_topics_en';

	/**
	 * Default/fallback email — the same address page-contact.php had
	 * hardcoded before this setting existed, so an un-configured site
	 * keeps showing the same real address rather than a placeholder.
	 *
	 * @var string
	 */
	const DEFAULT_EMAIL = 'info.sholajawid@gmail.com';

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_email_setting' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_english_setting' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_create_english_form' ) );
		add_filter( 'wpcf7_form_tag_data_option', array( __CLASS__, 'filter_data_option' ), 10, 2 );
	}

	/**
	 * Default topic list — matches body-contact.html's original 5 options,
	 * used both as the option's default value and as a hard fallback if
	 * the option is ever empty.
	 *
	 * @return string[]
	 */
	public static function get_default_topics() {
		return array(
			'پیشنهاد مقاله',
			'پرسش تحریری',
			'همکاری ترجمه',
			'گزارش خطا در سایت',
			'سایر موارد',
		);
	}

	/**
	 * English default topic list — plain English equivalents of
	 * get_default_topics(), used the same way for the English contact form.
	 *
	 * @return string[]
	 */
	public static function get_default_topics_en() {
		return array(
			'Article pitch',
			'Editorial question',
			'Translation collaboration',
			'Report a site error',
			'Other',
		);
	}

	/**
	 * Read the current topic list — Persian or English, by the request's
	 * actual language.
	 *
	 * @return string[]
	 */
	public static function get_topics() {
		if ( class_exists( '\SholaCore\Language' ) && 'en' === \SholaCore\Language::current() ) {
			return self::get_topics_en();
		}

		$topics = get_option( self::OPTION_NAME, self::get_default_topics() );

		if ( empty( $topics ) || ! is_array( $topics ) ) {
			return self::get_default_topics();
		}

		return $topics;
	}

	/**
	 * Read the current English topic list.
	 *
	 * @return string[]
	 */
	public static function get_topics_en() {
		$topics = get_option( self::OPTION_NAME_EN, self::get_default_topics_en() );

		if ( empty( $topics ) || ! is_array( $topics ) ) {
			return self::get_default_topics_en();
		}

		return $topics;
	}

	/**
	 * Read the current official contact email, falling back to
	 * DEFAULT_EMAIL if the option is empty or invalid.
	 *
	 * @return string
	 */
	public static function get_email() {
		$email = get_option( self::EMAIL_OPTION_NAME, self::DEFAULT_EMAIL );

		return is_email( $email ) ? $email : self::DEFAULT_EMAIL;
	}

	/**
	 * Register the email option and its sanitize callback.
	 *
	 * @return void
	 */
	public static function register_email_setting() {
		register_setting(
			'shcore_contact_settings',
			self::EMAIL_OPTION_NAME,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_email_setting' ),
				'default'           => self::DEFAULT_EMAIL,
			)
		);
	}

	/**
	 * Sanitize the submitted email — falls back to DEFAULT_EMAIL rather
	 * than saving an invalid address, same "never save garbage" approach
	 * as sanitize_topics() below.
	 *
	 * @param string $raw Raw email value from the settings form.
	 * @return string
	 */
	public static function sanitize_email_setting( $raw ) {
		$email = sanitize_email( trim( (string) $raw ) );

		return is_email( $email ) ? $email : self::DEFAULT_EMAIL;
	}

	/**
	 * CF7's `wpcf7_form_tag_data_option` filter: fires for every form-tag
	 * that has a `data:xxx` pipe (e.g. the your-topic tag's
	 * `"data:contact_topics"`). $options holds the data-option names
	 * present on that tag (["contact_topics"]); only respond when ours is
	 * present, so this doesn't affect any other form/tag on the site.
	 *
	 * @param mixed $value   Current filtered value (null unless another
	 *                       callback already handled this tag).
	 * @param array $options Data-option names present on the form-tag.
	 * @return mixed
	 */
	public static function filter_data_option( $value, $options ) {
		if ( in_array( 'contact_topics', (array) $options, true ) ) {
			// By the form's own language: a sent message is checked at an
			// address without /en/, so the page language is unknown there.
			$form = class_exists( 'WPCF7_ContactForm' ) ? \WPCF7_ContactForm::get_current() : null;
			if ( $form && 0 === strpos( (string) $form->locale(), 'en' ) ) {
				return self::get_topics_en();
			}
			return self::get_topics();
		}

		return $value;
	}

	/**
	 * Register the option and its sanitize callback.
	 *
	 * @return void
	 */
	public static function register_setting() {
		register_setting(
			'shcore_contact_settings',
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_topics' ),
				'default'           => self::get_default_topics(),
			)
		);
	}

	/**
	 * Sanitize the submitted textarea (one option per line) into a clean
	 * array of non-empty, sanitized strings.
	 *
	 * @param string $raw Raw textarea value from the settings form.
	 * @return string[]
	 */
	public static function sanitize_topics( $raw ) {
		$lines  = is_array( $raw ) ? $raw : explode( "\n", (string) $raw );
		$topics = array();

		foreach ( $lines as $line ) {
			$line = sanitize_text_field( trim( $line ) );
			if ( '' !== $line ) {
				$topics[] = $line;
			}
		}

		return empty( $topics ) ? self::get_default_topics() : $topics;
	}

	/**
	 * Register the English topics option and its sanitize callback.
	 *
	 * @return void
	 */
	public static function register_english_setting() {
		register_setting(
			'shcore_contact_settings',
			self::OPTION_NAME_EN,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_topics_en' ),
				'default'           => self::get_default_topics_en(),
			)
		);
	}

	/**
	 * Same line-per-topic sanitizing as sanitize_topics(), falling back to
	 * the English defaults instead of the Persian ones.
	 *
	 * @param string $raw Raw textarea value from the settings form.
	 * @return string[]
	 */
	public static function sanitize_topics_en( $raw ) {
		// Already a list when WordPress sanitizes a first save a second time.
		$lines  = is_array( $raw ) ? $raw : explode( "\n", (string) $raw );
		$topics = array();

		foreach ( $lines as $line ) {
			$line = sanitize_text_field( trim( $line ) );
			if ( '' !== $line ) {
				$topics[] = $line;
			}
		}

		return empty( $topics ) ? self::get_default_topics_en() : $topics;
	}

	/**
	 * Register the settings page under Settings → Contact Topics.
	 *
	 * @return void
	 */
	public static function add_settings_page() {
		add_options_page(
			__( 'موضوعات فرم تماس', 'shola-core' ),
			__( 'موضوعات فرم تماس', 'shola-core' ),
			'manage_options',
			'shcore-contact-topics',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Render the settings page: one textarea, one topic per line.
	 *
	 * @return void
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$topics    = self::get_topics();
		$topics_en = self::get_topics_en();
		$email     = self::get_email();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'موضوعات فرم تماس', 'shola-core' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'shcore_contact_settings' ); ?>
				<h2><?php esc_html_e( 'ایمیل رسمی حزب', 'shola-core' ); ?></h2>
				<p><?php esc_html_e( 'نشانی ایمیلی که در پایین فرم تماس، برای پاسخگویی مستقیم مخاطبان، نمایش داده می‌شود.', 'shola-core' ); ?></p>
				<input
					type="email"
					name="<?php echo esc_attr( self::EMAIL_OPTION_NAME ); ?>"
					value="<?php echo esc_attr( $email ); ?>"
					class="regular-text"
					dir="ltr"
				>
				<h2><?php esc_html_e( 'موضوعات فرم تماس', 'shola-core' ); ?></h2>
				<p><?php esc_html_e( 'هر سطر یک گزینه برای فهرست کشویی «موضوع پیام» در فرم تماس است. سطرهای خالی نادیده گرفته می‌شوند.', 'shola-core' ); ?></p>
				<textarea
					name="<?php echo esc_attr( self::OPTION_NAME ); ?>"
					rows="8"
					cols="50"
					class="large-text"
					dir="rtl"
				><?php echo esc_textarea( implode( "\n", $topics ) ); ?></textarea>
				<h2><?php esc_html_e( 'موضوعات فرم تماس — نسخهٔ انگلیسی', 'shola-core' ); ?></h2>
				<p><?php esc_html_e( 'همان فهرست بالا، برای فرم تماس در نسخهٔ انگلیسی سایت. هر سطر یک گزینه.', 'shola-core' ); ?></p>
				<textarea
					name="<?php echo esc_attr( self::OPTION_NAME_EN ); ?>"
					rows="8"
					cols="50"
					class="large-text"
					dir="ltr"
				><?php echo esc_textarea( implode( "\n", $topics_en ) ); ?></textarea>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * The contact form for a language. The English one is looked up by its
	 * language, since its ID differs between installs, and created once
	 * from the Persian form if it's missing.
	 *
	 * @param string $lang 'fa' or 'en'.
	 * @return int Contact Form 7 form ID, 0 if there is none.
	 */
	public static function get_form_id( $lang ) {
		$id = (int) get_option( 'shcore_contact_form_id_' . ( 'en' === $lang ? 'en' : 'fa' ), 0 );
		if ( $id && 'wpcf7_contact_form' === get_post_type( $id ) ) {
			return $id;
		}

		$forms = get_posts(
			array(
				'post_type'   => 'wpcf7_contact_form',
				'post_status' => 'any',
				'numberposts' => 20,
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		);
		foreach ( $forms as $form ) {
			// Both of this site's forms use the topic list from Settings.
			$fields     = (string) get_post_meta( $form->ID, '_form', true );
			$is_english = 0 === strpos( (string) get_post_meta( $form->ID, '_locale', true ), 'en' );
			if ( false !== strpos( $fields, 'contact_topics' ) && ( 'en' === $lang ) === $is_english ) {
				return $form->ID;
			}
		}

		return 0;
	}

	/**
	 * Creates the English contact form when the site doesn't have one.
	 *
	 * @return void
	 */
	public static function maybe_create_english_form() {
		if ( ! class_exists( 'WPCF7_ContactForm' ) || get_option( 'shcore_english_contact_form_checked' ) ) {
			return;
		}
		update_option( 'shcore_english_contact_form_checked', 1 );

		$persian = self::get_form_id( 'en' ) ? null : \WPCF7_ContactForm::get_instance( self::get_form_id( 'fa' ) );
		if ( ! $persian ) {
			return;
		}

		$mail            = $persian->prop( 'mail' );
		$mail['subject'] = 'New message from the website contact form: [your-topic]';
		$mail['body']    = "Name: [your-name]\nEmail: [your-email]\nSubject: [your-topic]\n\nMessage:\n[your-message]";

		$english = \WPCF7_ContactForm::get_template(
			array(
				'locale' => 'en_US',
				'title'  => 'Contact Form (English)',
			)
		);
		$english->set_properties(
			array(
				'form'     => '<div><label class="label" for="c-name">Name</label>[text* your-name class:field id:c-name]</div>' . "\n"
					. '<div><label class="label" for="c-email">Email Address</label>[email* your-email class:field id:c-email]</div>' . "\n"
					. '<div><label class="label" for="c-topic">Message Subject</label>[select your-topic class:field id:c-topic data:contact_topics]</div>' . "\n"
					. '<div><label class="label" for="c-msg">Message</label>[textarea* your-message class:field id:c-msg rows:6]</div>' . "\n"
					. '[submit class:btn class:btn-primary "Send Message"]',
				'mail'     => $mail,
				'messages' => array(
					'mail_sent_ok'     => 'Thank you for your message. It has been sent successfully.',
					'mail_sent_ng'     => 'There was an error trying to send your message. Please try again later.',
					'validation_error' => 'One or more fields have an error. Please check and try again.',
					'spam'             => 'There was an error trying to send your message. Please try again later.',
					'invalid_required' => 'This field is required.',
					'invalid_email'    => 'Please enter an email address.',
				),
			)
		);
		$english->save();
	}
}
