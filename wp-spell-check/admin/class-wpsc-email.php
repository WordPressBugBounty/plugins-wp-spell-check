<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wpscx_Email {
	function email_admin() {
			global $wpdb;
			$table_name  = $wpdb->prefix . 'spellcheck_options';
			$words_table = $wpdb->prefix . 'spellcheck_words';
			$empty_table = $wpdb->prefix . 'spellcheck_empty';
		$html_table      = $wpdb->prefix . 'spellcheck_html';
		set_time_limit( 600 );
		sleep( 2 );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: $wpdb->prefix . 'spellcheck_options', no user input
		$settings = $wpdb->get_results( 'SELECT option_value FROM ' . $table_name . ' WHERE option_name="email_address";' );

		$to_address = ( isset( $settings[0]->option_value ) && is_string( $settings[0]->option_value ) ) ? $settings[0]->option_value : ( empty( $settings ) ? 'none_no_row' : 'none_empty' );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: $wpdb->prefix . 'spellcheck_words', no user input
		$words_list = $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $words_table . ' WHERE ignore_word is false' );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: $wpdb->prefix . 'spellcheck_empty', no user input
		$empty_list = $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $empty_table . ' WHERE ignore_word is false' );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: $wpdb->prefix . 'spellcheck_html', no user input
		$html_list = $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $html_table . ' WHERE ignore_word is false' );

		$blogname    = get_option( 'blogname' );
		$date        = wp_date( __( 'l, F j, Y \a\t g:i a', 'wp-spell-check' ) );
		$results_url = admin_url( 'admin.php?page=wp-spellcheck.php' );
		$options_url = admin_url( 'admin.php?page=wp-spellcheck-options.php' );
		$logo_url    = esc_url( plugin_dir_url( __FILE__ ) . 'images/logo.png' );
		$email_width = '520';

		$words_fmt = number_format_i18n( (int) $words_list );
		$empty_fmt = number_format_i18n( (int) $empty_list );
		$html_fmt  = number_format_i18n( (int) $html_list );

		$font = "-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";

		$output  = '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>';
		$output .= '<body style="margin:0;padding:24px 12px;background:#eef0f2;">';
		$output .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td align="center">';
		$output .= '<table role="presentation" width="' . esc_attr( $email_width ) . '" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:' . esc_attr( $email_width ) . 'px;background:#ffffff;border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">';
		$output .= '<tr><td style="background:#ffffff;padding:22px 24px;text-align:center;border-bottom:1px solid #e2e4e7;">';
		$output .= '<img src="' . $logo_url . '" alt="' . esc_attr__( 'WP Spell Check', 'wp-spell-check' ) . '" width="168" style="display:block;margin:0 auto;height:auto;border:0;outline:none;text-decoration:none;" /></td></tr>';
		$output .= '<tr><td align="center" style="padding:28px 24px 8px;font-family:' . $font . ';color:#1d2327;text-align:center;">';
		$output .= '<p style="margin:0 0 6px;font-size:22px;font-weight:700;line-height:1.3;text-align:center;">' . esc_html( $blogname ) . '</p>';
		$output .= '<p style="margin:0 0 4px;font-size:13px;font-weight:600;letter-spacing:0.02em;text-transform:uppercase;color:#27ae60;text-align:center;">' . esc_html__( 'Scheduled scan complete', 'wp-spell-check' ) . '</p>';
		$output .= '<p style="margin:0 0 22px;font-size:14px;color:#646970;text-align:center;">' . esc_html( $date ) . '</p>';
		$output .= '<p style="margin:0 0 10px;font-size:15px;font-weight:600;color:#1d2327;text-align:center;">' . esc_html__( 'Summary', 'wp-spell-check' ) . '</p>';
		$output .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:' . esc_attr( $email_width ) . 'px;border-collapse:separate;border-spacing:0;background:#f6f7f7;border:1px solid #e2e4e7;border-radius:8px;overflow:hidden;">';
		$output .= '<tr><td style="padding:14px 16px;font-family:' . $font . ';font-size:14px;color:#3c434a;border-bottom:1px solid #e2e4e7;background:#ffffff;">' . esc_html__( 'Spelling errors', 'wp-spell-check' ) . '</td>';
		$output .= '<td align="right" style="padding:14px 16px;font-family:' . $font . ';font-size:16px;font-weight:700;color:#1d2327;border-bottom:1px solid #e2e4e7;background:#ffffff;white-space:nowrap;">' . esc_html( $words_fmt ) . '</td></tr>';
		$output .= '<tr><td style="padding:14px 16px;font-family:' . $font . ';font-size:14px;color:#3c434a;border-bottom:1px solid #e2e4e7;">' . esc_html__( 'Empty fields (SEO gaps)', 'wp-spell-check' ) . '</td>';
		$output .= '<td align="right" style="padding:14px 16px;font-family:' . $font . ';font-size:16px;font-weight:700;color:#1d2327;border-bottom:1px solid #e2e4e7;white-space:nowrap;">' . esc_html( $empty_fmt ) . '</td></tr>';
		$output .= '<tr><td style="padding:14px 16px;font-family:' . $font . ';font-size:14px;color:#3c434a;">' . esc_html__( 'Broken code (HTML / shortcodes)', 'wp-spell-check' ) . '</td>';
		$output .= '<td align="right" style="padding:14px 16px;font-family:' . $font . ';font-size:16px;font-weight:700;color:#1d2327;white-space:nowrap;">' . esc_html( $html_fmt ) . '</td></tr>';
		$output .= '</table>';
		$output .= '<p style="margin:18px 0 0;font-family:' . $font . ';font-size:14px;line-height:1.55;color:#646970;text-align:center;">' . esc_html__( 'These numbers are errors we found on your site. Review and fix them to improve readability and SEO.', 'wp-spell-check' ) . '</p>';
		$output .= '</td></tr>';
		$review_label = esc_html__( 'Review results in WordPress', 'wp-spell-check' );
		$review_url   = esc_url( $results_url );
		$output      .= '<tr><td align="center" style="padding:16px 24px 32px;font-family:' . $font . ';">';
		$output      .= '<!--[if mso]><v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="' . $review_url . '" style="height:50px;v-text-anchor:middle;width:300px;" arcsize="26%" stroke="f" fillcolor="#27ae60"><w:anchorlock/><center style="color:#ffffff;font-family:Arial,sans-serif;font-size:16px;font-weight:bold;">' . $review_label . '</center></v:roundrect><![endif]-->';
		$output      .= '<!--[if !mso]><!--><a href="' . $review_url . '" target="_blank" style="display:inline-block;padding:16px 42px;font-family:' . $font . ';font-size:16px;font-weight:700;line-height:1.2;color:#ffffff !important;background-color:#27ae60;border-radius:12px;text-decoration:none !important;text-align:center;border:1px solid #219a52;box-shadow:0 4px 14px rgba(39,174,96,0.35);">' . $review_label . '</a><!--<![endif]-->';
		$output      .= '</td></tr>';
		$output .= '<tr><td style="padding:20px 24px;background:#f6f7f7;border-top:1px solid #e2e4e7;font-family:' . $font . ';font-size:12px;line-height:1.5;color:#787c82;text-align:center;">';
		$output .= sprintf(
			/* translators: %s: site name. */
			esc_html__( 'Sent automatically from %s.', 'wp-spell-check' ),
			esc_html( $blogname )
		) . ' <a href="' . esc_url( $options_url ) . '" style="color:#2271b1;text-decoration:none;font-weight:600;">' . esc_html__( 'Email settings', 'wp-spell-check' ) . '</a>';
		$output .= '</td></tr></table></td></tr></table></body></html>';

		$headers  = "MIME-Version: 1.0\r\n";
		$headers .= "Content-type: text/html; charset=UTF-8\r\n";

		$to_emails = explode( ',', $settings[0]->option_value );

		/* translators: %s: site name. */
		$subject = sprintf( __( '%s — WP Spell Check scan report', 'wp-spell-check' ), $blogname );

		$mail_result = wp_mail( $to_emails, $subject, $output, $headers );
	}

	function check_email_site_scan() {
		global $wpsc_settings;
		$scan_in_progress = wpscx_check_scan_progress();
		if ( 'true' === $wpsc_settings[0]->option_value && ! $scan_in_progress ) {
			$this->email_admin();
		}
	}

	function send_test_email() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'spellcheck_options';
		set_time_limit( 600 );

	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: $wpdb->prefix . 'spellcheck_options', no user input
		$settings = $wpdb->get_results( 'SELECT option_value FROM ' . $table_name . ' WHERE option_name="email_address";' );

		$output   = 'This is a test email sent from WP Spell Check on ' . get_option( 'blogname' );
		$headers  = "MIME-Version: 1.0\r\n";
		$headers .= "Content-type: text/html; charset=iso-8859-1\r\n";

		$to_emails   = explode( ',', $settings[0]->option_value );
		$valid_email = false;
		foreach ( $to_emails as $email_test ) {
			if ( ! filter_var( $email_test, FILTER_VALIDATE_EMAIL ) === false ) {
				$valid_email = true;
			}
		}
		if ( ! $valid_email ) {
			return 'Please enter a valid email address';
		}
		if ( wp_mail( $to_emails, 'Test Email from WP Spell Check', $output, $headers ) ) {
			return 'A test email has been sent. Check your email and make sure you have received it. If you did not get it, install and setup WP Mail SMTP plugin.';
		} else {
			return 'An error has occurring in sending the test email';
		}
	}
}
