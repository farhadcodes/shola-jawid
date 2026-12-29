<?php
// inc/customizer.php — Customizer control tweaks (Site Identity → Logo,
// footer tagline).

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a short help sentence under the native Site Identity → Logo
 * upload control (2026-09-14, `logo` masthead_section layout) — Farhad's
 * explicit ask: whoever uploads a replacement logo should see the
 * recommended size/format right there, not have to guess. Modifies the
 * existing `custom_logo` control WP core already registers (from
 * add_theme_support('custom-logo') in inc/setup.php) rather than adding
 * a second, separate logo field — one logo, one native place to set it.
 *
 * Also adds a new `shola_footer_tagline` setting/control to the same
 * native Site Identity section — 2026-10-03, per Farhad's ask: the party
 * description shown under the footer logo (`.footer-tagline`,
 * footer.php) was a hardcoded string, so changing it meant editing code
 * and re-deploying. A `textarea` theme_mod control puts it in
 * Appearance → Customize → Site Identity, right alongside the logo and
 * native Site Title/Tagline fields it sits next to visually in the
 * footer — no new admin page needed for one field. `sanitize_textarea_field`
 * (plain text, no HTML/links) matches what this field actually is. One
 * field per language since 2026-12-29.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager instance.
 * @return void
 */
function shola_customize_register( $wp_customize ) {
	$logo_control = $wp_customize->get_control( 'custom_logo' );
	if ( $logo_control ) {
		$logo_control->description = __( 'برای بهترین کیفیت، تصویر PNG یا WebP با پس‌زمینهٔ شفاف و حداقل ۴۰۰ در ۴۰۰ پیکسل بارگذاری کنید.', 'shola-jawid' );
	}

	$fields = array(
		'fa' => __( 'توضیح پانویس (زیر نشان حزب)', 'shola-jawid' ),
		'en' => __( 'توضیح پانویس در نسخهٔ انگلیسی', 'shola-jawid' ),
	);
	foreach ( $fields as $lang => $label ) {
		$setting_id = ( 'en' === $lang ) ? 'shola_footer_tagline_en' : 'shola_footer_tagline';
		$wp_customize->add_setting(
			$setting_id,
			array(
				'default'           => shola_get_default_footer_tagline( $lang ),
				'sanitize_callback' => 'sanitize_textarea_field',
			)
		);
		$wp_customize->add_control(
			$setting_id,
			array(
				'type'        => 'textarea',
				'section'     => 'title_tagline',
				'label'       => $label,
				'description' => __( 'متنی که زیر نشان و نام سایت، در پانویس هر صفحه نمایش داده می‌شود.', 'shola-jawid' ),
				'input_attrs' => array( 'dir' => ( 'en' === $lang ) ? 'ltr' : 'rtl' ),
			)
		);
	}
}
add_action( 'customize_register', 'shola_customize_register' );

/**
 * Default footer text in one language. Deliberately not a `__()` string:
 * the dashboard's language must not decide which one the Customizer shows.
 *
 * @param string $lang 'fa' or 'en'.
 * @return string
 */
function shola_get_default_footer_tagline( $lang ) {
	if ( 'en' === $lang ) {
		return "The Communist (Maoist) Party of Afghanistan is the political party of the proletariat and its vanguard in the country. Marxism-Leninism-Maoism is the ideological basis of the Party's political program and strategic line of struggle. The Party's minimum and maximum program is the New Democratic and socialist revolution and the advance toward a worldwide communist society.";
	}
	return 'حزب کمونیست (مائوئیست) افغانستان، حزب سیاسی پرولتاریا و پیشاهنگ پرولتاریا در کشور است. مارکسیسم-لنینیسم-مائوئیسم اساس ایدئولوژیک برنامه سیاسی و مشی استراتژیک مبارزاتی حزب را می‌سازد. برنامه حداقل و حداکثر حزب، انقلاب دموکراتیک نوین و سوسیالیستی و پیشروی به سوی ایجاد جامعه کمونیستی جهانی است.';
}

/**
 * The footer text for one language: the saved Customizer text, else the
 * default.
 *
 * @param string $lang 'fa' or 'en'.
 * @return string
 */
function shola_get_footer_tagline( $lang ) {
	$default = shola_get_default_footer_tagline( $lang );
	$saved   = (string) get_theme_mod( 'en' === $lang ? 'shola_footer_tagline_en' : 'shola_footer_tagline', $default );

	// The pre-2026-12-29 default, if it was ever saved as-is, counts as "not customised".
	if ( 0 === strpos( $saved, 'پلتفرم نشر دوزبانه برای مقالات، یادداشت‌ها و اسناد' ) ) {
		return $default;
	}
	return $saved;
}
