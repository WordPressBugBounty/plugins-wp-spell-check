<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ============================================================================
// DEBUG LOG
// ============================================================================

define( 'WPSCX_DEBUG_LOGGING_ENABLED', false );
// ============================================================================
// END DEBUG LOGGING SETTINGS
// ============================================================================

/**
 * Normalize a post title or ignore-list keyword for matching.
 * Decodes HTML entities so "&amp;" and "&" are treated as the same title.
 *
 * @since 12.12
 * @param string $text Title or ignore keyword.
 * @return string
 */
function wpscx_normalize_ignore_title( $text ) {
	return strtoupper( trim( wp_specialchars_decode( (string) $text, ENT_QUOTES ) ) );
}

/**
 * True when a Spell Check Results row Page column shows a page or post title.
 *
 * @since 12.12
 * @param string $page_type Results page_type label.
 * @return bool
 */
function wpscx_results_row_is_page_or_post_title( $page_type ) {
	$page_type = (string) $page_type;
	$core      = array(
		'Page Content',
		'Page Excerpt',
		'Page Title',
		'Page Slug',
		'Page Custom Field',
		'Post Content',
		'Post Excerpt',
		'Post Title',
		'Post Slug',
		'Post Custom Field',
		'SEO Page Title',
		'SEO Page Description',
		'SEO Post Title',
		'SEO Post Description',
		'SEO Page Title & Description',
		'SEO Post Title & Description',
		'Yoast SEO Page Title',
		'Yoast SEO Page Description',
		'Yoast SEO Post Title',
		'Yoast SEO Post Description',
		'All in One SEO Page Title',
		'All in One SEO Page Description',
		'All in One SEO Post Title',
		'All in One SEO Post Description',
		'SEO Title',
		'SEO Description',
		'All in One SEO Focus Keyphrase',
	);
	if ( in_array( $page_type, $core, true ) ) {
		return true;
	}
	if ( function_exists( 'wpscx_seedprod_page_types' ) && in_array( $page_type, array_values( wpscx_seedprod_page_types() ), true ) ) {
		return true;
	}
	if ( function_exists( 'wpscx_yoast_page_type_to_postmeta_key' ) && null !== wpscx_yoast_page_type_to_postmeta_key( $page_type ) ) {
		return true;
	}
	if ( function_exists( 'wpscx_rank_math_page_type_to_postmeta_key' ) && null !== wpscx_rank_math_page_type_to_postmeta_key( $page_type ) ) {
		return true;
	}
	if ( function_exists( 'wpscx_aioseo_page_type_to_postmeta_key' ) && null !== wpscx_aioseo_page_type_to_postmeta_key( $page_type ) ) {
		return true;
	}
	return false;
}

/**
 * Append a page/post title to the Options ignore list if it is not already present.
 * Does not clear existing ignore rows. Duplicate match uses the same rules as scans.
 *
 * @since 12.12
 * @param string $page_name Title as shown on Results.
 * @return bool True when the title is on the list after this call.
 */
function wpscx_add_page_title_to_ignore_list( $page_name ) {
	global $wpdb;

	$page_name = sanitize_text_field( (string) $page_name );
	if ( '' === $page_name ) {
		return false;
	}

	$ignore_table = $wpdb->prefix . 'spellcheck_ignore';
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: $wpdb->prefix + hardcoded 'spellcheck_ignore'.
	$existing     = $wpdb->get_results( $wpdb->prepare( 'SELECT keyword FROM ' . $ignore_table . ' WHERE type = %s', 'page' ) );
	$needle       = wpscx_normalize_ignore_title( $page_name );

	if ( is_array( $existing ) ) {
		foreach ( $existing as $row ) {
			if ( isset( $row->keyword ) && $needle === wpscx_normalize_ignore_title( $row->keyword ) ) {
				return true;
			}
		}
	}

	$inserted = $wpdb->insert(
		$ignore_table,
		array(
			'keyword' => $page_name,
			'type'    => 'page',
		),
		array( '%s', '%s' )
	);

	return false !== $inserted;
}

/**
 * Delete Spell Check result rows whose page title matches the ignored title.
 * Uses the same title match as scans so "&amp;" and "&" count as the same page.
 *
 * @since 12.12
 * @param string $page_name Title as shown on Results.
 * @return bool True when matching rows were removed or none were found.
 */
function wpscx_delete_results_for_page_title( $page_name ) {
	global $wpdb;

	$page_name = sanitize_text_field( (string) $page_name );
	if ( '' === $page_name ) {
		return false;
	}

	$table_name = $wpdb->prefix . 'spellcheck_words';
	$needle     = wpscx_normalize_ignore_title( $page_name );
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: $wpdb->prefix + hardcoded 'spellcheck_words'.
	$stored     = $wpdb->get_results( 'SELECT DISTINCT page_name FROM ' . $table_name );

	if ( ! is_array( $stored ) ) {
		return false;
	}

	foreach ( $stored as $row ) {
		if ( ! isset( $row->page_name ) || $needle !== wpscx_normalize_ignore_title( $row->page_name ) ) {
			continue;
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: $wpdb->prefix + hardcoded 'spellcheck_words'.
		$deleted = $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . $table_name . ' WHERE page_name = %s', $row->page_name ) );
		if ( false === $deleted ) {
			return false;
		}
	}

	return true;
}

/**
 * Pro scan requires base helpers added in 12.12.1.
 *
 * @since 12.12.1
 * @return bool
 */
function wpscx_scan_pro_helpers_ready() {
	return function_exists( 'wpscx_normalize_ignore_title' ) && function_exists( 'wpscx_spellcheck_post_title_is_ignored' );
}

/**
 * Returns true when post_title matches ignore list (same rules as scanner).
 *
 * @param string $post_title Post title.
 * @param array  $ignore_rows Rows from spellcheck_ignore.
 * @param array  $context Optional post context (unused).
 * @return bool
 */
function wpscx_spellcheck_post_title_is_ignored( $post_title, $ignore_rows, $context = array() ) {
	unset( $context );
	$title_cmp = wpscx_normalize_ignore_title( $post_title );
	if ( ! is_array( $ignore_rows ) ) {
		return false;
	}
	foreach ( $ignore_rows as $ignore_check ) {
		if ( ! isset( $ignore_check->keyword ) ) {
			continue;
		}
		if ( $title_cmp === wpscx_normalize_ignore_title( $ignore_check->keyword ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Check if a path is writable using WP_Filesystem API.
 * Used for debug log directory checks to satisfy WordPress coding standards.
 *
 * @param string $path Full path to file or directory.
 * @return bool True if writable, false otherwise.
 * @since 1.0.0
 */
function wpscx_path_is_writable( $path ) {
	global $wp_filesystem;
	if ( ! function_exists( 'WP_Filesystem' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	if ( ! WP_Filesystem() || ! is_object( $wp_filesystem ) || ! method_exists( $wp_filesystem, 'is_writable' ) ) {
		return false;
	}
	return $wp_filesystem->is_writable( $path );
}

/*
	Works in the background: yes
	Pro version scans the entire website: yes
	Sends email reminders: yes
	Finds place holder text: yes
	Custom Dictionary for unusual words: yes
	Scans Password Protected membership Sites: yes
	Unlimited scans on my website: Yes


	Scans Categories: Yes WP Spell Check Pro
	Scans SEO Titles: Yes WP Spell Check Pro
	Scans SEO Descriptions: Yes WP Spell Check Pro
	Scans WordPress Menus: Yes WP Spell Check Pro
	Scans Page Titles: Yes WP Spell Check Pro
	Scans Post Titles: Yes WP Spell Check Pro
	Scans Page slugs: Yes WP Spell Check Pro
	Scans Post Slugs: Yes WP Spell Check Pro
	Scans Post categories: Yes WP Spell Check Pro

	Privacy URI: https://www.wpspellcheck.com/privacy-policy/
	Pro Add-on / Home Page: https://www.wpspellcheck.com/
	Pro Add-on / Prices: https://www.wpspellcheck.com/pricing/
*/
/* WP Spell Check classes */

/* Main WP Spell Check Functions */



/**
 * Get the debug log file path
 * Creates the log directory if it doesn't exist
 * Returns false if debug logging is disabled
 *
 * @return string|false Full path to debug.log file, or false if logging disabled
 */
function wpscx_get_debug_log_path() {
	// Check if debug logging is enabled
	if ( ! defined( 'WPSCX_DEBUG_LOGGING_ENABLED' ) || ! WPSCX_DEBUG_LOGGING_ENABLED ) {
		return false;
	}

	// Get WordPress uploads directory and create log subdirectory
	$upload_dir = wp_upload_dir();
	$log_dir    = $upload_dir['basedir'] . '/wp-spell-check-logs';

	// Create directory if it doesn't exist
	if ( ! file_exists( $log_dir ) ) {
		wp_mkdir_p( $log_dir );
	}

	// Only return path if directory exists and is writable (avoids file_put_contents "Failed to open stream" warnings).
	if ( ! is_dir( $log_dir ) || ! wpscx_path_is_writable( $log_dir ) ) {
		return false;
	}

	return $log_dir . '/debug.log';
}

/**
 * Whether WPSCX debug file logging is enabled.
 *
 * @since 11.2
 * @return bool
 */
function wpscx_debug_logging_enabled() {
	return defined( 'WPSCX_DEBUG_LOGGING_ENABLED' ) && WPSCX_DEBUG_LOGGING_ENABLED;
}

/**
 * Resolve disk path and public URL for a language .pws file.
 *
 * @since 12.10.12
 * @param string $language      Dictionary code (e.g. en_CA).
 * @param bool   $ent_included  Pro scan uses Pro plugin dict folder.
 * @return array{disk:string,url:string}
 */
function wpscx_get_pws_dictionary_paths( $language, $ent_included ) {
	$language = preg_replace( '/[^a-zA-Z_]/', '', (string) $language );
	if ( '' === $language ) {
		$language = 'en_US';
	}
	if ( $ent_included ) {
		return array(
			'disk' => WP_PLUGIN_DIR . '/wp-spell-check-pro/admin/dict/' . $language . '.pws',
			'url'  => plugins_url( '/wp-spell-check-pro/admin/dict/' . $language . '.pws' ),
		);
	}
	return array(
		'disk' => plugin_dir_path( __FILE__ ) . 'dict/' . $language . '.pws',
		'url'  => plugins_url( '/dict/' . $language . '.pws', __FILE__ ),
	);
}

/**
 * Load .pws dictionary file from disk when possible; HTTP fallback.
 *
 * @since 12.10.12
 * @param string $language     Dictionary code.
 * @param bool   $ent_included Pro active.
 * @return array{contents:string,source:string,disk_path:string,url:string,http_code:mixed,http_error:string}
 */
function wpscx_load_pws_dictionary_contents( $language, $ent_included ) {
	$paths       = wpscx_get_pws_dictionary_paths( $language, $ent_included );
	$contents    = '';
	$source      = 'none';
	$http_code   = '';
	$http_error  = '';

	if ( is_readable( $paths['disk'] ) ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin dict read.
		$contents = file_get_contents( $paths['disk'] );
		if ( false !== $contents && '' !== $contents ) {
			$source = 'disk';
		} else {
			$contents = '';
		}
	}

	if ( '' === $contents ) {
		$response  = wp_remote_get( $paths['url'] );
		$http_code = is_wp_error( $response ) ? 'wp_error' : wp_remote_retrieve_response_code( $response );
		$http_error = is_wp_error( $response ) ? $response->get_error_message() : '';
		$contents  = wp_remote_retrieve_body( $response );
		$source    = 'http';
	}

	return array(
		'contents'   => (string) $contents,
		'source'     => $source,
		'disk_path'  => $paths['disk'],
		'url'        => $paths['url'],
		'http_code'  => $http_code,
		'http_error' => $http_error,
	);
}

/**
 * Match WP admin Posts/Pages "All" tab count (excludes trash and auto-draft).
 *
 * @since 11.10
 *
 * @param string $post_type Post type slug.
 * @return int
 */
function wpscx_wp_admin_all_count( $post_type ) {
	$counts = wp_count_posts( $post_type );
	if ( ! $counts ) {
		return 0;
	}

	$total = 0;
	foreach ( array( 'publish', 'future', 'draft', 'pending', 'private' ) as $status ) {
		if ( isset( $counts->$status ) ) {
			$total += (int) $counts->$status;
		}
	}

	return $total;
}

/**
 * SQL WHERE fragment for WP admin "All" tab post statuses.
 *
 * @since 11.10
 *
 * @return string
 */
function wpscx_wp_admin_all_status_where() {
	return " AND post_status IN ('publish','future','draft','pending','private')";
}

/**
 * SQL WHERE fragment for page/post scans (matches spell-check draft options).
 *
 * @since 11.11
 *
 * @param string $post_type Post type slug: `page` or `post`.
 * @return string
 */
function wpscx_scan_post_status_where( $post_type ) {
	$include_drafts = 'page' === $post_type
		? wpscx_option_is_true( 'scan_page_drafts' )
		: wpscx_option_is_true( 'scan_post_drafts' );

	if ( $include_drafts ) {
		return " AND (post_status='publish' OR post_status='draft')";
	}
	return " AND post_status='publish'";
}

/**
 * SQL WHERE fragment for scans that load pages and posts in one query.
 *
 * Why: broken-code scans use one query for both types, so the page and post
 * draft options must be applied per post type inside the same fragment.
 *
 * @since 11.11
 *
 * @return string
 */
function wpscx_scan_page_and_post_status_where() {
	$page_drafts = wpscx_option_is_true( 'scan_page_drafts' );
	$post_drafts = wpscx_option_is_true( 'scan_post_drafts' );

	$page_where = $page_drafts ? "post_status IN ('publish','draft')" : "post_status='publish'";
	$post_where = $post_drafts ? "post_status IN ('publish','draft')" : "post_status='publish'";

	return " AND ((post_type='page' AND $page_where) OR (post_type='post' AND $post_where))";
}

/**
 * Reset SEO empty scan status-poll AJAX counter (debug only).
 *
 * @since 11.2
 */
function wpscx_empty_ajax_poll_reset() {
	if ( ! wpscx_debug_logging_enabled() ) {
		return;
	}
	update_option( 'wpscx_empty_ajax_poll_count', 0, false );
}

/**
 * Increment SEO empty scan status-poll AJAX counter (debug only).
 *
 * @since 11.2
 */
function wpscx_empty_ajax_poll_increment() {
	if ( ! wpscx_debug_logging_enabled() ) {
		return;
	}
	$count = (int) get_option( 'wpscx_empty_ajax_poll_count', 0 );
	update_option( 'wpscx_empty_ajax_poll_count', $count + 1, false );
}

/**
 * SEO empty scan status-poll AJAX count since last reset (debug only).
 *
 * @since 11.2
 * @return int
 */
function wpscx_empty_ajax_poll_count() {
	if ( ! wpscx_debug_logging_enabled() ) {
		return 0;
	}
	return (int) get_option( 'wpscx_empty_ajax_poll_count', 0 );
}

/**
 * Snapshot $wpdb->num_queries at the start of a timed scan step.
 *
 * @since 11.2
 * @return int Query counter value.
 */
function wpscx_debug_queries_at_start() {
	if ( ! wpscx_debug_logging_enabled() ) {
		return 0;
	}
	global $wpdb;
	return isset( $wpdb->num_queries ) ? (int) $wpdb->num_queries : 0;
}

/**
 * Queries executed since wpscx_debug_queries_at_start().
 *
 * @since 11.2
 * @param int $query_start Value from wpscx_debug_queries_at_start().
 * @return int
 */
function wpscx_debug_queries_since( $query_start ) {
	if ( ! wpscx_debug_logging_enabled() ) {
		return 0;
	}
	global $wpdb;
	return max( 0, (int) $wpdb->num_queries - (int) $query_start );
}

/**
 * CF7 page_type labels used in scan results and save routing.
 *
 * @since 11.9
 * @return string[]
 */
function wpscx_cf7_page_types() {
	return array(
		'Contact Form 7 Form',
		'Contact Form 7 Email Notification',
		'Contact Form 7 Auto Response',
		'Contact Form 7 Messages',
	);
}

/**
 * String keys scanned/updated inside CF7 mail property arrays.
 *
 * @since 11.9
 * @return string[]
 */
function wpscx_cf7_mail_string_keys() {
	return array( 'subject', 'sender', 'body', 'recipient', 'additional_headers', 'attachments' );
}

/**
 * Collect CF7 scan text buckets from postmeta (not post_content).
 *
 * @since 11.9
 * @param int $form_id CF7 form post ID.
 * @return array<string, string> page_type => text to scan.
 */
function wpscx_cf7_collect_scan_buckets( $form_id ) {
	$form_id = (int) $form_id;
	$buckets = array();

	$form = get_post_meta( $form_id, '_form', true );
	if ( is_string( $form ) && '' !== $form ) {
		$buckets['Contact Form 7 Form'] = $form;
	}

	$mail = get_post_meta( $form_id, '_mail', true );
	if ( is_array( $mail ) ) {
		$parts = array();
		foreach ( wpscx_cf7_mail_string_keys() as $key ) {
			if ( isset( $mail[ $key ] ) && is_string( $mail[ $key ] ) && '' !== $mail[ $key ] ) {
				$parts[] = $mail[ $key ];
			}
		}
		if ( ! empty( $parts ) ) {
			$buckets['Contact Form 7 Email Notification'] = implode( ' ', $parts );
		}
	}

	$mail_2 = get_post_meta( $form_id, '_mail_2', true );
	if ( is_array( $mail_2 ) ) {
		$parts = array();
		foreach ( wpscx_cf7_mail_string_keys() as $key ) {
			if ( isset( $mail_2[ $key ] ) && is_string( $mail_2[ $key ] ) && '' !== $mail_2[ $key ] ) {
				$parts[] = $mail_2[ $key ];
			}
		}
		if ( ! empty( $parts ) ) {
			$buckets['Contact Form 7 Auto Response'] = implode( ' ', $parts );
		}
	}

	$messages = get_post_meta( $form_id, '_messages', true );
	if ( is_array( $messages ) ) {
		$parts = array();
		foreach ( $messages as $message ) {
			if ( is_string( $message ) && '' !== $message ) {
				$parts[] = $message;
			}
		}
		if ( ! empty( $parts ) ) {
			$buckets['Contact Form 7 Messages'] = implode( ' ', $parts );
		}
	}

	return $buckets;
}

/**
 * Replace a word inside a CF7 meta array (mail/messages).
 *
 * @since 11.9
 * @param mixed  $data     Meta value (array or string).
 * @param string $old_word Word to replace.
 * @param string $new_word Replacement word.
 * @return mixed
 */
function wpscx_cf7_replace_in_meta_array( $data, $old_word, $new_word ) {
	if ( is_array( $data ) ) {
		foreach ( $data as $key => $value ) {
			$data[ $key ] = wpscx_cf7_replace_in_meta_array( $value, $old_word, $new_word );
		}
		return $data;
	}
	if ( is_string( $data ) ) {
		return preg_replace( wpscx_regex_pattern( $old_word ), sanitize_textarea_field( $new_word ), $data );
	}
	return $data;
}

/**
 * Print debug information to log file
 * Only logs if WPSCX_DEBUG_LOGGING_ENABLED is set to true
 *
 * @param string   $scan Scan type identifier
 * @param float    $time Execution time
 * @param int      $sql  SQL query count (ignored when $query_start is set)
 * @param float    $memory Memory usage in KB
 * @param mixed    $error Error count or message
 * @param int|null $query_start Optional value from wpscx_debug_queries_at_start() for accurate SQL totals.
 */
function wpscx_print_debug( $scan, $time, $sql, $memory, $error, $query_start = null ) {
	// Get log path (returns false if logging disabled or path not writable)
	$loc = wpscx_get_debug_log_path();
	if ( false === $loc ) {
		return; // Logging disabled or log dir missing/unwritable, exit early
	}

	if ( null !== $query_start ) {
		$sql = wpscx_debug_queries_since( $query_start );
	}

	global $wpsc_settings;

	// Pad scan name to fixed width (25 chars) to align Time: column.
	$scan_padded = str_pad( substr( trim( $scan ), 0, 25 ), 25, ' ', STR_PAD_RIGHT );

	// Fixed-width time/memory so tabbed SQL/Memory/Errors columns line up (avoids 9.0E-5 style drift).
	$time_field   = str_pad( 'Time: ' . sprintf( '%.5f', (float) $time ) . '.', 15, ' ', STR_PAD_RIGHT );
	$memory_field = sprintf( '%.3f', (float) $memory );

	// Format: Time → SQL → Memory → Errors → Number of Options Loaded (one tab between each field)
	// Only write if directory is writable; use WP_Filesystem for host compatibility.
	if ( wpscx_path_is_writable( dirname( $loc ) ) ) {
		global $wp_filesystem;
		if ( is_object( $wp_filesystem ) && method_exists( $wp_filesystem, 'get_contents' ) && method_exists( $wp_filesystem, 'put_contents' ) ) {
			$existing = $wp_filesystem->get_contents( $loc );
			$line     = $scan_padded . ' ' . $time_field . "\tSQL: $sql\tMemory: $memory_field KB.\tErrors: $error\tNumber of Options Loaded: " . sizeof( (array) $wpsc_settings ) . "\r\n";
			$wp_filesystem->put_contents( $loc, ( false !== $existing ? $existing : '' ) . $line );
		}
	}
	// file_put_contents( $loc, "Length: $length \r\n", FILE_APPEND );
}

/**
 * Print debug end marker to log file
 * Only logs if WPSCX_DEBUG_LOGGING_ENABLED is set to true
 *
 * @param string $scan_type Type of scan being completed
 * @param int    $total_time Total execution time (unused but kept for compatibility)
 */
function wpscx_print_debug_end( $scan_type, $total_time = 0 ) {
	// Get log path (returns false if logging disabled or path not writable)
	$loc = wpscx_get_debug_log_path();
	if ( false === $loc ) {
		return; // Logging disabled or log dir missing/unwritable, exit early
	}

	// Only write if directory is writable; use WP_Filesystem for host compatibility.
	if ( wpscx_path_is_writable( dirname( $loc ) ) ) {
		global $wp_filesystem;
		if ( is_object( $wp_filesystem ) && method_exists( $wp_filesystem, 'get_contents' ) && method_exists( $wp_filesystem, 'put_contents' ) ) {
			$existing = $wp_filesystem->get_contents( $loc );
			$line     = "-------------------------$scan_type | " . gmdate( 'd-M-Y H:i:s', current_time( 'timestamp', 0 ) ) . "------------------------------\r\n\r\n\r\n";
			$wp_filesystem->put_contents( $loc, ( false !== $existing ? $existing : '' ) . $line );
		}
	}
}

function wpscx_check_word( $word, $wpsc_haystack, $wpsc_settings ) {
	if ( '' === $word || preg_match( '/^[^a-zA-ZÀÂÆÈÉÊËÎÏÔŒÙÛÜŸÁÉÍÑÓÚÜ]+$/', $word ) || ! wpscx_ignore_caps( $wpsc_settings, $word ) ) {
		return false;
	}
	if ( isset( $wpsc_haystack[ strtoupper( $word ) ] ) ) {
		if ( 1 === $wpsc_haystack[ strtoupper( $word ) ] ) {
			return false;
		}
	}

	return true;
}

function wpscx_check_empty( $field, $is_haystack = false ) {
	if ( $is_haystack ) {
		return ( 'true' !== $field );
	} else {
		return ( $field == '' );
	}
}

/**
 * Meta Slider admin edit URL. Slideshow CPT has show_ui false; use metaslider admin page.
 * For slide rows, resolve parent slideshow ID via ml-slider taxonomy (term name = slideshow post ID).
 *
 * @param int    $post_id   page_id from scan results (slideshow or slide post ID).
 * @param string $page_type Meta Slider page_type string.
 * @return string Admin URL to the slideshow editor.
 */
function wpscx_metaslider_admin_url( $post_id, $page_type = '' ) {
	$slideshow_id = (int) $post_id;

	if ( 'Meta Slider Group' !== $page_type ) {
		$post_type = get_post_type( $post_id );
		if ( 'ml-slider' !== $post_type ) {
			$terms = wp_get_object_terms( (int) $post_id, 'ml-slider' );
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				$slideshow_id = (int) $terms[0]->name;
				if ( $slideshow_id <= 0 ) {
					$slideshow_id = (int) $terms[0]->slug;
				}
			}
		}
	}

	return admin_url( 'admin.php?page=metaslider&id=' . $slideshow_id );
}

/**
 * Smart Slider 3 admin edit URL. Slide errors open the slide editor; group errors open the slider editor.
 *
 * @param int    $record_id page_id from scan results (slider or slide ID).
 * @param string $page_type Smart Slider page_type string.
 * @return string Admin URL.
 */
function wpscx_smartslider3_admin_url( $record_id, $page_type = '' ) {
	global $wpdb;

	$record_id = (int) $record_id;
	$fallback  = admin_url( 'admin.php?page=smart-slider3' );

	if ( $record_id <= 0 ) {
		return $fallback;
	}

	$slides_table = $wpdb->prefix . 'nextend2_smartslider3_slides';
	$xref_table   = $wpdb->prefix . 'nextend2_smartslider3_sliders_xref';

	$slider_id = $record_id;
	if ( 'Smart Slider Group' !== $page_type ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name built from $wpdb->prefix + fixed suffix.
		$slider_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT slider FROM {$slides_table} WHERE id = %d LIMIT 1", $record_id ) );
		if ( $slider_id <= 0 ) {
			return $fallback;
		}
	}

	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name built from $wpdb->prefix + fixed suffix.
	$group_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT group_id FROM {$xref_table} WHERE slider_id = %d LIMIT 1", $slider_id ) );

	if ( 'Smart Slider Group' === $page_type ) {
		return add_query_arg(
			array(
				'page'              => 'smart-slider3',
				'nextendcontroller' => 'slider',
				'nextendaction'     => 'edit',
				'sliderid'          => $record_id,
				'groupID'           => $group_id,
			),
			admin_url( 'admin.php' )
		);
	}

	return add_query_arg(
		array(
			'page'              => 'smart-slider3',
			'nextendcontroller' => 'slides',
			'nextendaction'     => 'edit',
			'sliderid'          => $slider_id,
			'slideid'           => $record_id,
			'groupID'           => $group_id,
		),
		admin_url( 'admin.php' )
	);
}

/**
 * Batched postmeta for Meta Slider slide SEO/link fields (one query).
 *
 * @param int[] $slide_ids Slide post IDs.
 * @return array<int, array<string, string>> post_id => meta_key => meta_value.
 */
function wpscx_metaslider_load_slide_meta( $slide_ids ) {
	global $wpdb;

	$meta_by_slide = array();
	$slide_ids     = array_unique( array_filter( array_map( 'intval', (array) $slide_ids ) ) );
	if ( empty( $slide_ids ) ) {
		return $meta_by_slide;
	}

	$meta_keys        = array(
		'ml-slider_title',
		'ml-slider_inherit_image_title',
		'ml-slider_inherit_image_alt',
		'_wp_attachment_image_alt',
		'ml-slider_link-alt',
	);
	$id_placeholders  = implode( ',', array_fill( 0, count( $slide_ids ), '%d' ) );
	$key_placeholders = implode( ',', array_fill( 0, count( $meta_keys ), '%s' ) );
	$prepare_args     = array_merge( $slide_ids, $meta_keys );
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPlaceholder -- Placeholders built from counted arrays only.
	$sql = "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id IN ($id_placeholders) AND meta_key IN ($key_placeholders)";
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Query is prepared via call_user_func_array( array( $wpdb, 'prepare' ), ... ); Plugin Check cannot detect dynamic prepare().
	$rows = $wpdb->get_results( call_user_func_array( array( $wpdb, 'prepare' ), array_merge( array( $sql ), $prepare_args ) ) );

	foreach ( (array) $rows as $row ) {
		$pid = (int) $row->post_id;
		if ( ! isset( $meta_by_slide[ $pid ] ) ) {
			$meta_by_slide[ $pid ] = array();
		}
		$meta_by_slide[ $pid ][ (string) $row->meta_key ] = (string) $row->meta_value;
	}

	return $meta_by_slide;
}

/**
 * Whether Meta Slider uses attachment title/alt for a slide field (inherit on).
 *
 * @param array<int, array<string, string>> $meta_by_slide From wpscx_metaslider_load_slide_meta().
 * @param int                               $slide_id      Slide post ID.
 * @param string                            $field         title|alt.
 * @return bool
 */
function wpscx_metaslider_inherit_enabled( $meta_by_slide, $slide_id, $field ) {
	$key = 'ml-slider_inherit_image_' . $field;
	if ( ! isset( $meta_by_slide[ $slide_id ][ $key ] ) ) {
		return false;
	}

	return filter_var( $meta_by_slide[ $slide_id ][ $key ], FILTER_VALIDATE_BOOLEAN );
}

/**
 * Spell-check a Meta Slider text value and append errors to a SplFixedArray list.
 *
 * @param string       $text          Field text.
 * @param string       $slide_label   Page name label for results.
 * @param int          $slide_id      Slide post ID.
 * @param SplFixedArray $error_list   Error list (word, page_name, page_id).
 * @param int          $error_count   Current error count (by ref).
 * @param int          $word_count    Word counter (by ref).
 * @param int          $total_words   Total words (by ref).
 * @param array        $wpsc_haystack Dictionary haystack.
 * @param array        $wpsc_settings Plugin settings.
 */
function wpscx_metaslider_add_errors_from_text( $text, $slide_label, $slide_id, $error_list, &$error_count, &$word_count, &$total_words, $wpsc_haystack, $wpsc_settings ) {
	if ( '' === (string) $text ) {
		return;
	}

	$word_list = wpscx_clean_all( (string) $text, $wpsc_settings );
	$words     = explode( ' ', $word_list );
	foreach ( $words as $word ) {
		++$word_count;
		++$total_words;
		$word = trim( $word, "\"`\xEF\xBF\xBD\xEF\xBF\xBD" );
		if ( wpscx_check_word( $word, $wpsc_haystack, $wpsc_settings ) ) {
			$hold    = new SplFixedArray( 3 );
			$hold[0] = $word;
			$hold[1] = $slide_label;
			$hold[2] = $slide_id;
			$error_list->setSize( $error_list->getSize() + 1 );
			$error_list[ $error_count ] = $hold;
			++$error_count;
		}
	}
}

/**
 * Recursively collect string leaf values from decoded JSON for spellchecking.
 * Skips URLs, hex colors, simple CSS dimensions, Smart Slider pipe tokens (|*|),
 * HTML target names (_blank), and $variable placeholders.
 *
 * @since 1.0.0
 *
 * @param mixed $value Decoded JSON (typically array from json_decode( ..., true )).
 * @return string Space-separated text suitable for wpscx_clean_all / word splitting.
 */
function wpscx_extract_json_text( $value ) {
	if ( is_array( $value ) ) {
		$parts = array();
		foreach ( $value as $child ) {
			$part = wpscx_extract_json_text( $child );
			if ( '' !== $part ) {
				$parts[] = $part;
			}
		}
		return implode( ' ', $parts );
	}

	if ( ! is_string( $value ) || '' === $value ) {
		return '';
	}

	// Skip absolute / protocol-relative URLs and obvious hostnames.
	if ( preg_match( '#^(https?:)?//#i', $value ) || preg_match( '#^www\.#i', $value ) ) {
		return '';
	}

	// Skip hex color tokens.
	if ( preg_match( '/^#?[0-9a-fA-F]{3,8}$/', $value ) ) {
		return '';
	}

	// Skip numeric CSS dimensions and angles (e.g. 12px, 1.5em, 90deg).
	if ( preg_match( '/^\d+(\.\d+)?(px|em|rem|vh|vw|vmin|vmax|ch|ex|%|pt|pc|in|cm|mm|deg|rad|grad|turn|s|ms|Hz|kHz)?$/i', $value ) ) {
		return '';
	}

	// Smart Slider 3 (and similar) store layer metrics as pipe-delimited tokens, e.g. 0|*|0|*|0|*|px — not human prose.
	if ( false !== strpos( $value, '|*|' ) ) {
		return '';
	}

	// HTML anchor target values often appear as JSON string leaves.
	if ( preg_match( '/^_(blank|self|parent|top)$/i', $value ) ) {
		return '';
	}

	// SS3 variable placeholders as whole-string leaves (e.g. $upload), not currency like $5.
	if ( preg_match( '/^\$[A-Za-z_][A-Za-z0-9_]*$/', $value ) ) {
		return '';
	}

	return $value;
}

/**
 * Whether WPForms Lite or Pro is active.
 *
 * @since 11.8
 *
 * @return bool
 */
function wpscx_is_wpforms_active() {
	return is_plugin_active( 'wpforms-lite/wpforms.php' ) || is_plugin_active( 'wpforms/wpforms.php' );
}

/**
 * WPForms spellcheck page_type labels.
 *
 * @since 11.8
 *
 * @return array
 */
function wpscx_wpforms_page_types() {
	return array(
		'WPForms → Fields & General Settings',
		'WPForms → Settings → Notifications',
		'WPForms → Settings → Confirmations',
	);
}

/**
 * Strip WPForms smart tags from scan text (scan path only).
 *
 * @since 11.8
 *
 * @param string $content Raw field text.
 * @return string
 */
function wpscx_wpforms_strip_smart_tags( $content ) {
	if ( ! is_string( $content ) || '' === $content ) {
		return '';
	}
	return preg_replace( '/\{[^}]+\}/', ' ', $content );
}

/**
 * String keys collected from each WPForms field for spellchecking.
 *
 * @since 11.8
 *
 * @return array
 */
function wpscx_wpforms_field_string_keys() {
	return array(
		'label',
		'description',
		'placeholder',
		'default_value',
		'content',
		'code',
		'name',
		'title',
		'text',
		'first',
		'middle',
		'last',
		'address1',
		'address2',
		'city',
		'state',
		'postal',
		'country',
		'payment_text',
		'captcha',
		'internal_information',
	);
}

/**
 * Append stripped field string to collection parts.
 *
 * @since 11.8
 *
 * @param array  $parts String parts (by ref).
 * @param mixed  $value Raw value.
 */
function wpscx_wpforms_append_field_text( array &$parts, $value ) {
	if ( ! is_string( $value ) || '' === trim( $value ) ) {
		return;
	}
	$stripped = wpscx_wpforms_strip_smart_tags( $value );
	if ( '' !== trim( $stripped ) ) {
		$parts[] = $stripped;
	}
}

/**
 * Collect user-facing strings from one WPForms field.
 *
 * @since 11.8
 *
 * @param array $field Field definition.
 * @param array $parts Collected strings (by ref).
 */
function wpscx_wpforms_collect_field_strings( $field, array &$parts ) {
	if ( ! is_array( $field ) ) {
		return;
	}
	foreach ( wpscx_wpforms_field_string_keys() as $key ) {
		if ( isset( $field[ $key ] ) ) {
			wpscx_wpforms_append_field_text( $parts, $field[ $key ] );
		}
	}
	if ( ! empty( $field['choices'] ) && is_array( $field['choices'] ) ) {
		foreach ( $field['choices'] as $choice ) {
			if ( is_array( $choice ) && isset( $choice['label'] ) ) {
				if ( is_array( $choice['label'] ) && isset( $choice['label']['text'] ) ) {
					wpscx_wpforms_append_field_text( $parts, $choice['label']['text'] );
				} else {
					wpscx_wpforms_append_field_text( $parts, $choice['label'] );
				}
			}
		}
	}
	if ( ! empty( $field['questions'] ) && is_array( $field['questions'] ) ) {
		foreach ( $field['questions'] as $question ) {
			if ( is_array( $question ) && isset( $question['question'] ) ) {
				wpscx_wpforms_append_field_text( $parts, $question['question'] );
			}
		}
	}
}

/**
 * Collect WPForms form text into three scan buckets.
 *
 * @since 11.8
 *
 * @param array|false $form_data Decoded form data.
 * @param string      $post_title Form post title.
 * @return array Keys form, notifications, confirmations.
 */
function wpscx_wpforms_collect_strings( $form_data, $post_title = '' ) {
	$buckets = array(
		'form'          => array(),
		'notifications' => array(),
		'confirmations' => array(),
	);
	if ( ! is_array( $form_data ) ) {
		return array(
			'form'          => '',
			'notifications' => '',
			'confirmations' => '',
		);
	}
	if ( ! empty( $form_data['settings'] ) && is_array( $form_data['settings'] ) ) {
		foreach ( array( 'form_title', 'form_desc', 'submit_text', 'submit_text_processing' ) as $setting_key ) {
			if ( isset( $form_data['settings'][ $setting_key ] ) ) {
				wpscx_wpforms_append_field_text( $buckets['form'], $form_data['settings'][ $setting_key ] );
			}
		}
		if ( ! empty( $form_data['settings']['notifications'] ) && is_array( $form_data['settings']['notifications'] ) ) {
			foreach ( $form_data['settings']['notifications'] as $notification ) {
				if ( ! is_array( $notification ) ) {
					continue;
				}
				foreach ( array( 'notification_name', 'subject', 'message', 'sender_name' ) as $notify_key ) {
					if ( isset( $notification[ $notify_key ] ) ) {
						wpscx_wpforms_append_field_text( $buckets['notifications'], $notification[ $notify_key ] );
					}
				}
			}
		}
		if ( ! empty( $form_data['settings']['confirmations'] ) && is_array( $form_data['settings']['confirmations'] ) ) {
			foreach ( $form_data['settings']['confirmations'] as $confirmation ) {
				if ( is_array( $confirmation ) && isset( $confirmation['message'] ) ) {
					wpscx_wpforms_append_field_text( $buckets['confirmations'], $confirmation['message'] );
				}
			}
		}
	}
	if ( ! empty( $form_data['fields'] ) && is_array( $form_data['fields'] ) ) {
		foreach ( $form_data['fields'] as $field ) {
			wpscx_wpforms_collect_field_strings( $field, $buckets['form'] );
		}
	}
	return array(
		'form'          => implode( ' ', $buckets['form'] ),
		'notifications' => implode( ' ', $buckets['notifications'] ),
		'confirmations' => implode( ' ', $buckets['confirmations'] ),
	);
}

/**
 * Recursively replace a misspelled word within a subtree (fix path only).
 *
 * @since 11.8
 *
 * @param mixed  $subtree Subtree to update (by ref).
 * @param string $old     Old word.
 * @param string $new     New word.
 * @return mixed
 */
function wpscx_wpforms_bucket_word_replace( &$subtree, $old, $new ) {
	if ( is_string( $subtree ) ) {
		return preg_replace( wpscx_regex_pattern( $old ), $new, $subtree );
	}
	if ( ! is_array( $subtree ) ) {
		return $subtree;
	}
	foreach ( $subtree as $key => $value ) {
		if ( is_string( $value ) ) {
			$subtree[ $key ] = preg_replace( wpscx_regex_pattern( $old ), $new, $value );
		} elseif ( is_array( $value ) ) {
			wpscx_wpforms_bucket_word_replace( $subtree[ $key ], $old, $new );
		}
	}
	return $subtree;
}

/**
 * Apply inline/bulk fix to a WPForms form for one page_type bucket.
 *
 * @since 11.8
 *
 * @param int    $form_id   Form post ID.
 * @param string $page_type Spellcheck page_type label.
 * @param string $old_word  Misspelled word.
 * @param string $new_word  Replacement word.
 * @return bool
 */
function wpscx_wpforms_apply_word_fix( $form_id, $page_type, $old_word, $new_word ) {
	if ( ! wpscx_is_wpforms_active() || ! function_exists( 'wpforms_decode' ) || ! function_exists( 'wpforms_encode' ) ) {
		return false;
	}
	$post = get_post( (int) $form_id );
	if ( ! $post || 'wpforms' !== $post->post_type ) {
		return false;
	}
	$form_data = wpforms_decode( $post->post_content );
	if ( ! is_array( $form_data ) ) {
		return false;
	}
	$update_post = array(
		'ID' => (int) $form_id,
	);
	if ( 'WPForms → Fields & General Settings' === $page_type ) {
		$update_post['post_title'] = preg_replace( wpscx_regex_pattern( $old_word ), $new_word, $post->post_title );
		if ( ! empty( $form_data['settings'] ) && is_array( $form_data['settings'] ) ) {
			foreach ( array( 'form_title', 'form_desc', 'submit_text', 'submit_text_processing' ) as $setting_key ) {
				if ( isset( $form_data['settings'][ $setting_key ] ) && is_string( $form_data['settings'][ $setting_key ] ) ) {
					$form_data['settings'][ $setting_key ] = preg_replace( wpscx_regex_pattern( $old_word ), $new_word, $form_data['settings'][ $setting_key ] );
				}
			}
		}
		if ( ! empty( $form_data['fields'] ) && is_array( $form_data['fields'] ) ) {
			wpscx_wpforms_bucket_word_replace( $form_data['fields'], $old_word, $new_word );
		}
	} elseif ( 'WPForms → Settings → Notifications' === $page_type ) {
		if ( ! empty( $form_data['settings']['notifications'] ) && is_array( $form_data['settings']['notifications'] ) ) {
			wpscx_wpforms_bucket_word_replace( $form_data['settings']['notifications'], $old_word, $new_word );
		}
	} elseif ( 'WPForms → Settings → Confirmations' === $page_type ) {
		if ( ! empty( $form_data['settings']['confirmations'] ) && is_array( $form_data['settings']['confirmations'] ) ) {
			wpscx_wpforms_bucket_word_replace( $form_data['settings']['confirmations'], $old_word, $new_word );
		}
	} else {
		return false;
	}
	$update_post['post_content'] = wpforms_encode( $form_data );
	wp_update_post( $update_post );
	return true;
}

/**
 * Build WPForms builder admin URL for a spellcheck page_type.
 *
 * @since 11.8
 *
 * @param string $page_type Spellcheck page_type label.
 * @param int    $form_id   Form post ID.
 * @return string
 */
function wpscx_wpforms_builder_url( $page_type, $form_id ) {
	$base = get_site_url() . '/wp-admin/admin.php?page=wpforms-builder&form_id=' . (int) $form_id;
	if ( 'WPForms → Settings → Notifications' === $page_type ) {
		return $base . '&view=settings&section=notifications';
	}
	if ( 'WPForms → Settings → Confirmations' === $page_type ) {
		return $base . '&view=settings&section=confirmation';
	}
	return $base . '&view=fields';
}

/**
 * Whether SeedProd Lite or Pro is active.
 *
 * @since 11.9
 *
 * @return bool
 */
function wpscx_seedprod_is_active() {
	return is_plugin_active( 'coming-soon/coming-soon.php' ) || is_plugin_active( 'seedprod-coming-soon-pro-5/seedprod-coming-soon-pro-5.php' );
}

/**
 * SeedProd SEO page_type labels keyed by JSON field.
 *
 * @since 11.9
 *
 * @return array
 */
function wpscx_seedprod_page_types() {
	return array(
		'seo_title'       => 'SeedProd SEO Title',
		'seo_description' => 'SeedProd SEO Description',
	);
}

/**
 * Map SeedProd SEO page_type label to JSON key.
 *
 * @since 11.9
 *
 * @param string $page_type Spellcheck page_type label.
 * @return string|null
 */
function wpscx_seedprod_page_type_to_json_key( $page_type ) {
	foreach ( wpscx_seedprod_page_types() as $json_key => $label ) {
		if ( $label === $page_type ) {
			return $json_key;
		}
	}
	return null;
}

/**
 * Build SeedProd builder admin URL for a page.
 *
 * @since 11.9
 *
 * @param int $post_id Post ID.
 * @return string
 */
function wpscx_seedprod_builder_url( $post_id ) {
	$post_id = (int) $post_id;
	$base    = get_site_url() . '/wp-admin/admin.php?page=';
	if ( is_plugin_active( 'seedprod-coming-soon-pro-5/seedprod-coming-soon-pro-5.php' ) ) {
		return $base . 'seedprod_pro_builder&id=' . $post_id . '#/setup/' . $post_id;
	}
	return $base . 'seedprod_lite_builder&id=' . $post_id . '#/setup/' . $post_id;
}

/**
 * Query SeedProd pages with non-empty post_content_filtered JSON.
 *
 * @since 11.9
 *
 * @param int $limit Max rows.
 * @return array
 */
function wpscx_seedprod_get_pages_for_scan( $limit ) {
	global $wpdb;
	$posts_table = $wpdb->posts;
	$postmeta    = $wpdb->postmeta;
	$limit       = intval( $limit );
	// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared -- Table names from $wpdb; LIMIT uses intval(); query passed through prepare().
	$sql = $wpdb->prepare(
		'SELECT p.ID, p.post_title, p.post_status, p.post_type, p.post_content_filtered
		FROM ' . $posts_table . ' p
		WHERE p.post_content_filtered != ""
		AND (
			p.post_type = "seedprod"
			OR p.ID IN (
				SELECT post_id FROM ' . $postmeta . '
				WHERE meta_key IN ("_seedprod_page", "_seedprod_edited_with_seedprod", "_seedprod_page_uuid")
			)
		)
		LIMIT %d',
		$limit
	);
	return $wpdb->get_results( $sql );
	// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared
}

/**
 * Extract one SEO string from SeedProd post_content_filtered JSON.
 *
 * @since 11.9
 *
 * @param string $json       Raw post_content_filtered value.
 * @param string $field_key  seo_title or seo_description.
 * @return string
 */
function wpscx_seedprod_get_seo_text( $json, $field_key ) {
	if ( ! is_string( $json ) || '' === $json ) {
		return '';
	}
	$decoded = json_decode( $json, true );
	if ( ! is_array( $decoded ) || empty( $decoded[ $field_key ] ) || ! is_string( $decoded[ $field_key ] ) ) {
		return '';
	}
	return $decoded[ $field_key ];
}

/**
 * Apply a spellcheck fix to one SeedProd SEO key in post_content_filtered JSON.
 *
 * @since 11.9
 *
 * @param string $json       Raw post_content_filtered value.
 * @param string $field_key  seo_title or seo_description.
 * @param string $old_word   Misspelled word.
 * @param string $new_word   Replacement word.
 * @return string
 */
function wpscx_seedprod_apply_fix_to_json( $json, $field_key, $old_word, $new_word ) {
	$decoded = json_decode( $json, true );
	if ( ! is_array( $decoded ) || ! isset( $decoded[ $field_key ] ) ) {
		return $json;
	}
	$decoded[ $field_key ] = preg_replace( wpscx_regex_pattern( $old_word ), $new_word, $decoded[ $field_key ] );
	return wp_json_encode( $decoded );
}

/**
 * Whether SiteOrigin Panels is active.
 *
 * @since 11.9
 *
 * @return bool
 */
function wpscx_siteorigin_is_active() {
	return is_plugin_active( 'siteorigin-panels/siteorigin-panels.php' );
}

/**
 * SiteOrigin page_type labels keyed by post type.
 *
 * @since 11.9
 *
 * @return array
 */
function wpscx_siteorigin_page_types() {
	return array(
		'page' => 'Site Origin Page',
		'post' => 'Site Origin Post',
	);
}

/**
 * Whether a SiteOrigin widget key should be skipped during walk.
 *
 * @since 11.9
 *
 * @param string $key Widget array key.
 * @return bool
 */
function wpscx_siteorigin_is_skip_key( $key ) {
	if ( 'panels_info' === $key ) {
		return true;
	}
	if ( 'origin_style' === $key || 0 === strpos( $key, 'origin_style_' ) ) {
		return true;
	}
	return false;
}

/**
 * SiteOrigin widget keys that hold human-readable copy for spellcheck extract.
 *
 * @since 11.9
 *
 * @return array<int, string>
 */
function wpscx_siteorigin_copy_keys() {
	return array( 'text', 'title', 'caption', 'content', 'description', 'html', 'label' );
}

/**
 * Whether a widget key holds scannable human copy (extract mode only).
 *
 * @since 11.9
 *
 * @param string|int $key Widget array key.
 * @return bool
 */
function wpscx_siteorigin_is_copy_key( $key ) {
	return in_array( $key, wpscx_siteorigin_copy_keys(), true );
}

/**
 * Recursively collect or replace string values inside SiteOrigin widget data.
 *
 * @since 11.9
 *
 * @param mixed  $data     Widget or nested array.
 * @param string $mode     'extract' or 'replace'.
 * @param string $old_word Word to replace (replace mode only).
 * @param string $new_word Replacement word (replace mode only).
 * @return array|string|null Extract parts array, modified data, or null.
 */
function wpscx_siteorigin_walk_value( $data, $mode = 'extract', $old_word = '', $new_word = '' ) {
	if ( is_array( $data ) ) {
		if ( 'extract' === $mode ) {
			$parts = array();
			foreach ( $data as $key => $value ) {
				if ( wpscx_siteorigin_is_skip_key( $key ) ) {
					continue;
				}
				if ( 'panels_data' === $key && is_array( $value ) ) {
					$nested = wpscx_siteorigin_walk_panels_data( $value, $mode, $old_word, $new_word );
					if ( is_array( $nested ) ) {
						$parts = array_merge( $parts, $nested );
					}
					continue;
				}
				if ( is_array( $value ) ) {
					$walked = wpscx_siteorigin_walk_value( $value, $mode, $old_word, $new_word );
					if ( is_array( $walked ) ) {
						$parts = array_merge( $parts, $walked );
					}
					continue;
				}
				if ( is_string( $value ) && wpscx_siteorigin_is_copy_key( $key ) && '' !== $value ) {
					$parts[] = $value;
				}
			}
			return $parts;
		}

		foreach ( $data as $key => $value ) {
			if ( wpscx_siteorigin_is_skip_key( $key ) ) {
				continue;
			}
			if ( 'panels_data' === $key && is_array( $value ) ) {
				$data[ $key ] = wpscx_siteorigin_walk_panels_data( $value, $mode, $old_word, $new_word );
				continue;
			}
			$data[ $key ] = wpscx_siteorigin_walk_value( $value, $mode, $old_word, $new_word );
		}
		return $data;
	}

	if ( is_string( $data ) ) {
		if ( 'extract' === $mode ) {
			return array();
		}
		return preg_replace( wpscx_regex_pattern( $old_word ), $new_word, $data );
	}

	return 'extract' === $mode ? array() : $data;
}

/**
 * Walk one panels_data array (widgets tree).
 *
 * @since 11.9
 *
 * @param array  $panels_data panels_data structure.
 * @param string $mode        'extract' or 'replace'.
 * @param string $old_word    Word to replace.
 * @param string $new_word    Replacement word.
 * @return array|string|null
 */
function wpscx_siteorigin_walk_panels_data( $panels_data, $mode = 'extract', $old_word = '', $new_word = '' ) {
	if ( ! is_array( $panels_data ) || ! isset( $panels_data['widgets'] ) || ! is_array( $panels_data['widgets'] ) ) {
		return 'extract' === $mode ? array() : $panels_data;
	}

	if ( 'extract' === $mode ) {
		$parts = array();
		foreach ( $panels_data['widgets'] as $widget ) {
			if ( ! is_array( $widget ) ) {
				continue;
			}
			$walked = wpscx_siteorigin_walk_value( $widget, $mode, $old_word, $new_word );
			if ( is_array( $walked ) ) {
				$parts = array_merge( $parts, $walked );
			}
		}
		return $parts;
	}

	for ( $z = 0; $z < count( $panels_data['widgets'] ); $z++ ) {
		if ( ! is_array( $panels_data['widgets'][ $z ] ) ) {
			continue;
		}
		$panels_data['widgets'][ $z ] = wpscx_siteorigin_walk_value( $panels_data['widgets'][ $z ], $mode, $old_word, $new_word );
	}
	return $panels_data;
}

/**
 * Concatenate scannable text from one panels_data array.
 *
 * @since 11.9
 *
 * @param array $panels_data panels_data structure.
 * @return string
 */
function wpscx_siteorigin_extract_widget_text( $panels_data ) {
	$parts = wpscx_siteorigin_walk_panels_data( $panels_data, 'extract' );
	if ( ! is_array( $parts ) ) {
		return '';
	}
	return implode( ' ', array_filter( $parts ) );
}

/**
 * Collect panels_data from postmeta and layout blocks.
 *
 * @since 11.9
 *
 * @param int $post_id Post ID.
 * @return array{meta: array|null, blocks: array}
 */
function wpscx_siteorigin_get_panels_sources( $post_id ) {
	$post_id = (int) $post_id;
	$sources = array(
		'meta'   => null,
		'blocks' => array(),
	);

	$meta = get_post_meta( $post_id, 'panels_data', true );
	if ( ! empty( $meta ) ) {
		$sources['meta'] = is_serialized( $meta ) ? @unserialize( $meta, array( 'allowed_classes' => false ) ) : $meta; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
	}

	$post = get_post( $post_id );
	if ( $post && function_exists( 'has_blocks' ) && has_blocks( $post->post_content ) && function_exists( 'parse_blocks' ) ) {
		$sources['blocks'] = wpscx_siteorigin_collect_blocks_panels_data( parse_blocks( $post->post_content ) );
	}

	return $sources;
}

/**
 * Collect panelsData from parsed blocks (including innerBlocks).
 *
 * @since 11.9
 *
 * @param array $blocks Parsed block list.
 * @return array
 */
function wpscx_siteorigin_collect_blocks_panels_data( $blocks ) {
	$collected = array();
	if ( ! is_array( $blocks ) ) {
		return $collected;
	}
	foreach ( $blocks as $block ) {
		if ( ! is_array( $block ) ) {
			continue;
		}
		if (
			'siteorigin-panels/layout-block' === $block['blockName']
			&& ! empty( $block['attrs']['panelsData'] )
			&& is_array( $block['attrs']['panelsData'] )
		) {
			$collected[] = $block['attrs']['panelsData'];
		}
		if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
			$collected = array_merge( $collected, wpscx_siteorigin_collect_blocks_panels_data( $block['innerBlocks'] ) );
		}
	}
	return $collected;
}

/**
 * Replace words inside layout-block panelsData in parsed blocks.
 *
 * @since 11.9
 *
 * @param array  $blocks   Parsed block list (by ref).
 * @param string $old_word Word to replace.
 * @param string $new_word Replacement word.
 * @return array
 */
function wpscx_siteorigin_replace_in_blocks( $blocks, $old_word, $new_word ) {
	if ( ! is_array( $blocks ) ) {
		return $blocks;
	}
	foreach ( $blocks as $index => $block ) {
		if ( ! is_array( $block ) ) {
			continue;
		}
		if (
			'siteorigin-panels/layout-block' === $block['blockName']
			&& ! empty( $block['attrs']['panelsData'] )
			&& is_array( $block['attrs']['panelsData'] )
		) {
			$blocks[ $index ]['attrs']['panelsData'] = wpscx_siteorigin_walk_panels_data(
				$block['attrs']['panelsData'],
				'replace',
				$old_word,
				$new_word
			);
		}
		if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
			$blocks[ $index ]['innerBlocks'] = wpscx_siteorigin_replace_in_blocks( $block['innerBlocks'], $old_word, $new_word );
		}
	}
	return $blocks;
}

/**
 * Collect SiteOrigin scan text buckets for one post.
 *
 * @since 11.9
 *
 * @param int $post_id Post ID.
 * @return array<string, string> page_type => text to scan.
 */
function wpscx_siteorigin_collect_scan_buckets( $post_id ) {
	if ( ! wpscx_siteorigin_is_active() ) {
		return array();
	}

	$post_id = (int) $post_id;
	$sources = wpscx_siteorigin_get_panels_sources( $post_id );
	$parts   = array();

	if ( ! empty( $sources['meta'] ) && is_array( $sources['meta'] ) ) {
		$text = wpscx_siteorigin_extract_widget_text( $sources['meta'] );
		if ( '' !== $text ) {
			$parts[] = $text;
		}
	}

	foreach ( (array) $sources['blocks'] as $panels_data ) {
		$text = wpscx_siteorigin_extract_widget_text( $panels_data );
		if ( '' !== $text ) {
			$parts[] = $text;
		}
	}

	if ( empty( $parts ) ) {
		return array();
	}

	$labels    = wpscx_siteorigin_page_types();
	$post_type = get_post_type( $post_id );
	if ( ! isset( $labels[ $post_type ] ) ) {
		return array();
	}

	return array( $labels[ $post_type ] => implode( ' ', $parts ) );
}

/**
 * Scan SiteOrigin widget text buckets for one post and append errors.
 *
 * @since 11.9
 *
 * @param int            $post_id           Post ID.
 * @param string         $post_title        Post title for error rows.
 * @param array          $wpsc_haystack     Dictionary haystack.
 * @param array          $wpsc_settings     Plugin settings.
 * @param int            $page_count        Current page/post count in scan.
 * @param int            $total_pages       Free-tier page limit.
 * @param SplFixedArray  $error_list        Error list (by reference).
 * @param int            $error_count       Error count (by reference).
 * @param int            $total_words       Total words scanned (by reference).
 * @param int            $over_limit_count  Over-limit counter (by reference).
 * @param array|null     $so_buckets        Pre-collected buckets, or null to collect.
 * @param bool           $clean_all_strict  True for 2-arg wpscx_clean_all (base); false for Pro.
 * @return void
 */
function wpscx_siteorigin_scan_post_buckets(
	$post_id,
	$post_title,
	$wpsc_haystack,
	$wpsc_settings,
	$page_count,
	$total_pages,
	&$error_list,
	&$error_count,
	&$total_words,
	&$over_limit_count,
	$so_buckets = null,
	$clean_all_strict = true
) {
	if ( ! wpscx_siteorigin_is_active() ) {
		return;
	}

	if ( null === $so_buckets ) {
		$so_buckets = wpscx_siteorigin_collect_scan_buckets( (int) $post_id );
	}

	if ( empty( $so_buckets ) ) {
		return;
	}

	foreach ( $so_buckets as $page_type => $words_list ) {
		if ( $clean_all_strict ) {
			$words_list = wpscx_clean_all( $words_list, $wpsc_settings );
		} else {
			$words_list = wpscx_clean_all( $words_list, $wpsc_settings, false );
		}
		$words = explode( ' ', $words_list );

		foreach ( $words as $word ) {
			++$total_words;
			$word = trim( $word, "'`”“$" );

			if ( wpscx_check_word( $word, $wpsc_haystack, $wpsc_settings ) ) {
				if ( $page_count <= $total_pages ) {
					$hold    = new SplFixedArray( 4 );
					$hold[0] = $word;
					$hold[1] = $post_title;
					$hold[2] = $post_id;
					$hold[3] = $page_type;

					$error_list->setSize( $error_list->getSize() + 1 );
					$error_list[ $error_count ] = $hold;
					++$error_count;
				} else {
					++$over_limit_count;
				}
			}
		}
	}
}

/**
 * Apply a spellcheck fix to SiteOrigin panels_data (meta and/or blocks).
 *
 * @since 11.9
 *
 * @param int    $post_id  Post ID.
 * @param string $old_word Word to replace.
 * @param string $new_word Replacement word.
 * @return void
 */
function wpscx_siteorigin_apply_word_fix( $post_id, $old_word, $new_word ) {
	if ( ! wpscx_siteorigin_is_active() ) {
		return;
	}

	$post_id = (int) $post_id;
	$sources = wpscx_siteorigin_get_panels_sources( $post_id );

	if ( ! empty( $sources['meta'] ) && is_array( $sources['meta'] ) && isset( $sources['meta']['widgets'] ) ) {
		$panels_data = get_post_meta( $post_id, 'panels_data', true );
		$panels_data = is_serialized( $panels_data ) ? @unserialize( $panels_data, array( 'allowed_classes' => false ) ) : $panels_data; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
		if ( is_array( $panels_data ) && isset( $panels_data['widgets'] ) ) {
			$panels_data = wpscx_siteorigin_walk_panels_data( $panels_data, 'replace', $old_word, $new_word );
			update_post_meta( $post_id, 'panels_data', $panels_data );
		}
	}

	if ( ! empty( $sources['blocks'] ) ) {
		$post = get_post( $post_id );
		if ( $post && function_exists( 'parse_blocks' ) && function_exists( 'serialize_blocks' ) ) {
			$blocks = parse_blocks( $post->post_content );
			$blocks = wpscx_siteorigin_replace_in_blocks( $blocks, $old_word, $new_word );
			wp_update_post(
				array(
					'ID'           => $post_id,
					'post_content' => serialize_blocks( $blocks ),
				)
			);
		}
	}
}

/**
 * Collect user-facing copy from Smart Slider 3 slide JSON (layer tree + item.values).
 * Only reads known value keys per item type; ignores layout, fonts, and style payloads.
 *
 * @since 1.0.0
 *
 * @param array|null $decoded json_decode( $slide_json, true ).
 * @return string Space-separated text for spellchecking.
 */
function wpscx_extract_smartslider3_slide_text( $decoded ) {
	if ( ! is_array( $decoded ) ) {
		return '';
	}
	$layers = $decoded;
	if ( isset( $decoded['layers'] ) && is_array( $decoded['layers'] ) ) {
		$layers = $decoded['layers'];
	}
	$parts = array();
	wpscx_ss3_collect_layer_text( $layers, $parts );
	return implode( ' ', array_filter( $parts ) );
}

/**
 * @param mixed $layers Layer list from SS3 slide JSON.
 * @param array $parts  Collected strings (by ref).
 */
function wpscx_ss3_collect_layer_text( $layers, array &$parts ) {
	if ( ! is_array( $layers ) ) {
		return;
	}
	foreach ( $layers as $layer ) {
		if ( ! is_array( $layer ) ) {
			continue;
		}
		if ( ! empty( $layer['layers'] ) && is_array( $layer['layers'] ) ) {
			wpscx_ss3_collect_layer_text( $layer['layers'], $parts );
		}
		// Row layouts nest columns under "cols"; each column has its own "layers" list (SS3 default structure).
		if ( ! empty( $layer['cols'] ) && is_array( $layer['cols'] ) ) {
			wpscx_ss3_collect_layer_text( $layer['cols'], $parts );
		}
		$item = null;
		if ( ! empty( $layer['item'] ) && is_array( $layer['item'] ) ) {
			$item = $layer['item'];
		} elseif ( ! empty( $layer['items'][0] ) && is_array( $layer['items'][0] ) ) {
			$item = $layer['items'][0];
		}
		if ( null !== $item ) {
			wpscx_ss3_append_item_text( $item, $parts );
		}
	}
}

/**
 * @param array $item SS3 layer item (type + values).
 * @param array $parts Collected strings (by ref).
 */
function wpscx_ss3_append_item_text( array $item, array &$parts ) {
	$type = isset( $item['type'] ) ? (string) $item['type'] : '';
	if ( '' === $type || 'missing' === $type ) {
		return;
	}
	$values = isset( $item['values'] ) && is_array( $item['values'] ) ? $item['values'] : array();
	foreach ( wpscx_ss3_item_text_value_keys( $type ) as $key ) {
		if ( empty( $values[ $key ] ) || ! is_string( $values[ $key ] ) ) {
			continue;
		}
		$parts[] = $values[ $key ];
	}
}

/**
 * Value keys under item.values that hold spellable user text (per SS3 item types).
 *
 * @param string $type Item type slug.
 * @return string[] Value keys to read.
 */
function wpscx_ss3_item_text_value_keys( $type ) {
	static $map = array(
		'heading' => array( 'heading', 'title' ),
		'text'    => array( 'content', 'contenttablet', 'contentmobile' ),
		'button'  => array( 'content' ),
		'image'   => array( 'alt', 'title' ),
		'youtube' => array( 'alt', 'playbuttonalt' ),
		'vimeo'   => array( 'alt', 'playbuttonalt' ),
	);
	if ( isset( $map[ $type ] ) ) {
		return $map[ $type ];
	}
	// Pro / third-party layer types: only common copy fields (no style, size, or URL keys).
	return array( 'heading', 'content', 'html', 'caption', 'subtitle', 'label', 'text', 'title', 'before', 'after', 'highlighted' );
}

function wpscx_get_post_edit_url( $post_id ) {
	$edit_link = get_edit_post_link( (int) $post_id, 'raw' );
	if ( $edit_link ) {
		return $edit_link;
	}
	return admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' );
}

/**
 * Check if Yoast SEO plugin is active.
 *
 * @return bool
 * @since 1.0.0
 */
function wpscx_yoast_is_active() {
	return is_plugin_active( 'wordpress-seo/wp-seo.php' );
}

/**
 * Yoast postmeta keys for SEO Descriptions spellcheck scan.
 *
 * @return array<string, string> meta_key => page_type
 * @since 1.0.0
 */
function wpscx_yoast_postmeta_desc_keys() {
	return array(
		'_yoast_wpseo_metadesc'              => 'Yoast SEO Description',
		'_yoast_wpseo_opengraph-description' => 'Yoast SEO Open Graph Description',
		'_yoast_wpseo_twitter-description'   => 'Yoast SEO X Description',
		'_yoast_wpseo_focuskw'               => 'Yoast SEO Focus Keyphrase',
		'_yoast_wpseo_focuskeywords'         => 'Yoast SEO Focus Keyphrases',
		'_yoast_wpseo_keywordsynonyms'       => 'Yoast SEO Keyword Synonyms',
	);
}

/**
 * Yoast postmeta keys for SEO Titles spellcheck scan.
 *
 * @return array<string, string> meta_key => page_type
 * @since 1.0.0
 */
function wpscx_yoast_postmeta_title_keys() {
	return array(
		'_yoast_wpseo_title'           => 'Yoast SEO Title',
		'_yoast_wpseo_opengraph-title' => 'Yoast SEO Open Graph Title',
		'_yoast_wpseo_twitter-title'   => 'Yoast SEO X Title',
		'_yoast_wpseo_bctitle'         => 'Yoast SEO Breadcrumbs Title',
	);
}

/**
 * Yoast taxonomy meta field map for tag/category spellcheck scans.
 *
 * @param string $taxonomy Taxonomy slug (post_tag or category).
 * @return array<string, string> wpseo field key => page_type
 * @since 1.0.0
 */
function wpscx_yoast_taxonomy_field_map( $taxonomy ) {
	$label = ( 'post_tag' === $taxonomy ) ? 'Tag' : 'Category';
	return array(
		'wpseo_title'                 => 'Yoast SEO ' . $label . ' Title',
		'wpseo_desc'                  => 'Yoast SEO ' . $label . ' Description',
		'wpseo_bctitle'               => 'Yoast SEO ' . $label . ' Breadcrumbs Title',
		'wpseo_focuskw'               => 'Yoast SEO ' . $label . ' Focus Keyphrase',
		'wpseo_focuskeywords'         => 'Yoast SEO ' . $label . ' Focus Keyphrases',
		'wpseo_keywordsynonyms'       => 'Yoast SEO ' . $label . ' Keyword Synonyms',
		'wpseo_opengraph-title'       => 'Yoast SEO ' . $label . ' Open Graph Title',
		'wpseo_opengraph-description' => 'Yoast SEO ' . $label . ' Open Graph Description',
		'wpseo_twitter-title'         => 'Yoast SEO ' . $label . ' X Title',
		'wpseo_twitter-description'   => 'Yoast SEO ' . $label . ' X Description',
	);
}

/**
 * Yoast archive option key prefixes for SEO Titles spellcheck scan.
 *
 * @return array<string, string> option key prefix => page_type
 * @since 1.0.0
 */
function wpscx_yoast_archive_field_map() {
	return array(
		'title-ptarchive-'    => 'Yoast SEO Archive Title',
		'metadesc-ptarchive-' => 'Yoast SEO Archive Description',
		'bctitle-ptarchive-'  => 'Yoast SEO Archive Breadcrumbs Title',
	);
}

/**
 * Build OR meta_key SQL fragments for Yoast postmeta queries.
 *
 * @param array<int, string> $keys Full meta_key values.
 * @return string
 * @since 1.0.0
 */
function wpscx_yoast_postmeta_sql_or_clause( $keys ) {
	$parts = array();
	foreach ( $keys as $key ) {
		// Escape the key as a safety measure; keys are fixed plugin values so output is unchanged.
		$parts[] = 'meta_key="' . esc_sql( $key ) . '"';
	}
	return implode( ' OR ', $parts );
}

/**
 * Extract spellcheckable text from Yoast JSON meta fields.
 *
 * @param string $meta_key   Meta or taxonomy field key.
 * @param string $meta_value Raw stored value.
 * @return string
 * @since 1.0.0
 */
function wpscx_yoast_flatten_json_text( $meta_key, $meta_value ) {
	if ( false !== strpos( $meta_key, 'focuskeywords' ) ) {
		$decoded = json_decode( $meta_value, true );
		if ( ! is_array( $decoded ) ) {
			return $meta_value;
		}
		$parts = array();
		foreach ( $decoded as $entry ) {
			if ( isset( $entry['keyword'] ) && '' !== $entry['keyword'] ) {
				$parts[] = $entry['keyword'];
			}
		}
		return implode( ' ', $parts );
	}
	if ( false !== strpos( $meta_key, 'keywordsynonyms' ) ) {
		$decoded = json_decode( $meta_value, true );
		if ( ! is_array( $decoded ) ) {
			return $meta_value;
		}
		return implode( ' ', array_filter( $decoded, 'is_string' ) );
	}
	return $meta_value;
}

/**
 * Remove Yoast SEO replacement variables (e.g. %%sitename%%, %%title%%).
 *
 * @param string $content Raw field text.
 * @return string
 * @since 1.0.0
 */
function wpscx_yoast_strip_variables( $content ) {
	return preg_replace( '/%%[a-z0-9_]+%%?/i', ' ', $content );
}

/**
 * Resolve Yoast postmeta page_type to meta_key.
 *
 * @param string $page_type Spellcheck page_type label.
 * @return string|null
 * @since 1.0.0
 */
function wpscx_yoast_page_type_to_postmeta_key( $page_type ) {
	$merged = array_merge( wpscx_yoast_postmeta_desc_keys(), wpscx_yoast_postmeta_title_keys() );
	foreach ( $merged as $meta_key => $type ) {
		if ( $type === $page_type ) {
			return $meta_key;
		}
	}
	return null;
}

/**
 * Resolve Yoast taxonomy page_type to taxonomy and field key.
 *
 * @param string $page_type Spellcheck page_type label.
 * @return array{taxonomy: string, field_key: string}|null
 * @since 1.0.0
 */
function wpscx_yoast_page_type_to_taxonomy_field( $page_type ) {
	foreach ( array( 'post_tag', 'category' ) as $taxonomy ) {
		$map = wpscx_yoast_taxonomy_field_map( $taxonomy );
		foreach ( $map as $field_key => $type ) {
			if ( $type === $page_type ) {
				return array(
					'taxonomy'  => $taxonomy,
					'field_key' => $field_key,
				);
			}
		}
	}
	return null;
}

/**
 * Resolve Yoast archive page_type to wpseo_titles option key prefix.
 *
 * @param string $page_type Spellcheck page_type label.
 * @return string|null
 * @since 1.0.0
 */
function wpscx_yoast_page_type_to_archive_prefix( $page_type ) {
	foreach ( wpscx_yoast_archive_field_map() as $prefix => $type ) {
		if ( $type === $page_type ) {
			return $prefix;
		}
	}
	return null;
}

/**
 * Apply a spellcheck fix inside Yoast JSON meta fields.
 *
 * @param string $field_key  Meta or taxonomy field key.
 * @param string $meta_value Raw stored value.
 * @param string $old_word   Misspelled word.
 * @param string $new_word   Replacement word.
 * @return string
 * @since 1.0.0
 */
function wpscx_yoast_apply_fix_to_json( $field_key, $meta_value, $old_word, $new_word ) {
	if ( false !== strpos( $field_key, 'focuskeywords' ) ) {
		$decoded = json_decode( $meta_value, true );
		if ( ! is_array( $decoded ) ) {
			return preg_replace( wpscx_regex_pattern( $old_word ), $new_word, html_entity_decode( $meta_value ) );
		}
		foreach ( $decoded as $i => $entry ) {
			if ( isset( $entry['keyword'] ) ) {
				$decoded[ $i ]['keyword'] = preg_replace( wpscx_regex_pattern( $old_word ), $new_word, $entry['keyword'] );
			}
		}
		return wp_json_encode( $decoded );
	}
	if ( false !== strpos( $field_key, 'keywordsynonyms' ) ) {
		$decoded = json_decode( $meta_value, true );
		if ( ! is_array( $decoded ) ) {
			return preg_replace( wpscx_regex_pattern( $old_word ), $new_word, html_entity_decode( $meta_value ) );
		}
		foreach ( $decoded as $i => $val ) {
			if ( is_string( $val ) ) {
				$decoded[ $i ] = preg_replace( wpscx_regex_pattern( $old_word ), $new_word, $val );
			}
		}
		return wp_json_encode( $decoded );
	}
	return preg_replace( wpscx_regex_pattern( $old_word ), $new_word, html_entity_decode( $meta_value ) );
}

/**
 * Resolve post type slug from archive page_name label.
 *
 * @param string $page_name Stored page_name (post type label).
 * @return string|null
 * @since 1.0.0
 */
function wpscx_yoast_archive_post_type_from_label( $page_name ) {
	foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $post_type ) {
		if ( $post_type->labels->name === $page_name ) {
			return $post_type->name;
		}
	}
	return null;
}

/**
 * Check if Rank Math SEO plugin is active.
 *
 * @return bool
 * @since 1.0.0
 */
function wpscx_rank_math_is_active() {
	return is_plugin_active( 'seo-by-rank-math/rank-math.php' );
}

/**
 * Rank Math postmeta keys for SEO Descriptions spellcheck scan.
 *
 * @return array<string, string> meta_key => page_type
 * @since 1.0.0
 */
function wpscx_rank_math_postmeta_desc_keys() {
	return array(
		'rank_math_description'          => 'Rank Math SEO Description',
		'rank_math_focus_keyword'        => 'Rank Math SEO Focus Keyword',
		'rank_math_facebook_description' => 'Rank Math SEO Facebook Description',
		'rank_math_twitter_description'  => 'Rank Math SEO X Description',
	);
}

/**
 * Rank Math postmeta keys for SEO Titles spellcheck scan.
 *
 * @return array<string, string> meta_key => page_type
 * @since 1.0.0
 */
function wpscx_rank_math_postmeta_title_keys() {
	return array(
		'rank_math_title'              => 'Rank Math SEO Title',
		'rank_math_facebook_title'     => 'Rank Math SEO Facebook Title',
		'rank_math_twitter_title'      => 'Rank Math SEO X Title',
		'rank_math_breadcrumb_title'   => 'Rank Math SEO Breadcrumb Title',
	);
}

/**
 * Rank Math termmeta keys for tag/category spellcheck scans.
 *
 * @param string $taxonomy Taxonomy slug.
 * @return array<string, string> meta_key => page_type
 * @since 1.0.0
 */
function wpscx_rank_math_term_keys( $taxonomy ) {
	$label = in_array( $taxonomy, array( 'post_tag', 'product_tag' ), true ) ? 'Tag' : 'Category';
	return array(
		'rank_math_title'                  => 'Rank Math SEO ' . $label . ' Title',
		'rank_math_description'            => 'Rank Math SEO ' . $label . ' Description',
		'rank_math_focus_keyword'          => 'Rank Math SEO ' . $label . ' Focus Keyword',
		'rank_math_facebook_title'         => 'Rank Math SEO ' . $label . ' Facebook Title',
		'rank_math_facebook_description'   => 'Rank Math SEO ' . $label . ' Facebook Description',
		'rank_math_twitter_title'          => 'Rank Math SEO ' . $label . ' X Title',
		'rank_math_twitter_description'    => 'Rank Math SEO ' . $label . ' X Description',
		'rank_math_breadcrumb_title'       => 'Rank Math SEO ' . $label . ' Breadcrumb Title',
	);
}

/**
 * Rank Math usermeta keys for author spellcheck scans.
 *
 * @return array<string, string> meta_key => page_type
 * @since 1.0.0
 */
function wpscx_rank_math_usermeta_keys() {
	return array(
		'rank_math_title'       => 'Rank Math SEO Author Title',
		'rank_math_description' => 'Rank Math SEO Author Description',
	);
}

/**
 * Resolve Rank Math postmeta page_type to meta_key.
 *
 * @param string $page_type Spellcheck page_type label.
 * @return string|null
 * @since 1.0.0
 */
function wpscx_rank_math_page_type_to_postmeta_key( $page_type ) {
	$merged = array_merge( wpscx_rank_math_postmeta_desc_keys(), wpscx_rank_math_postmeta_title_keys() );
	foreach ( $merged as $meta_key => $type ) {
		if ( $type === $page_type ) {
			return $meta_key;
		}
	}
	return null;
}

/**
 * Resolve Rank Math term page_type to termmeta meta_key.
 *
 * @param string $page_type Spellcheck page_type label.
 * @return string|null
 * @since 1.0.0
 */
function wpscx_rank_math_page_type_to_term_meta_key( $page_type ) {
	foreach ( array( 'post_tag', 'category', 'product_tag', 'product_cat' ) as $taxonomy ) {
		foreach ( wpscx_rank_math_term_keys( $taxonomy ) as $meta_key => $type ) {
			if ( $type === $page_type ) {
				return $meta_key;
			}
		}
	}
	return null;
}

/**
 * Resolve Rank Math author page_type to usermeta meta_key.
 *
 * @param string $page_type Spellcheck page_type label.
 * @return string|null
 * @since 1.0.0
 */
function wpscx_rank_math_page_type_to_usermeta_key( $page_type ) {
	foreach ( wpscx_rank_math_usermeta_keys() as $meta_key => $type ) {
		if ( $type === $page_type ) {
			return $meta_key;
		}
	}
	return null;
}

/**
 * Build admin term edit URL for a Rank Math term page_type.
 *
 * @param int $term_id Term ID.
 * @return string
 * @since 1.0.0
 */
function wpscx_rank_math_term_edit_url( $term_id ) {
	$blog     = get_site_url();
	$term     = get_term( (int) $term_id );
	$taxonomy = ( $term && ! is_wp_error( $term ) ) ? $term->taxonomy : 'category';
	$post_type = ( in_array( $taxonomy, array( 'product_cat', 'product_tag' ), true ) ) ? 'product' : 'post';
	return $blog . '/wp-admin/term.php?taxonomy=' . rawurlencode( $taxonomy ) . '&tag_ID=' . (int) $term_id . '&post_type=' . rawurlencode( $post_type );
}

/**
 * Whether All in One SEO Pack is active.
 *
 * @return bool
 * @since 1.0.0
 */
function wpscx_aioseo_is_active() {
	return is_plugin_active( 'all-in-one-seo-pack/all_in_one_seo_pack.php' );
}

/**
 * AIOSEO postmeta keys for SEO Descriptions spellcheck scan.
 *
 * @return array<string, string> meta_key => page_type
 * @since 1.0.0
 */
function wpscx_aioseo_postmeta_desc_keys() {
	return array(
		'_aioseo_description'         => 'All in One SEO Description',
		'_aioseo_og_description'      => 'All in One SEO Facebook Description',
		'_aioseo_twitter_description' => 'All in One SEO X Description',
	);
}

/**
 * AIOSEO postmeta keys for SEO Titles spellcheck scan.
 *
 * @return array<string, string> meta_key => page_type
 * @since 1.0.0
 */
function wpscx_aioseo_postmeta_title_keys() {
	return array(
		'_aioseo_title'         => 'All in One SEO Title',
		'_aioseo_og_title'      => 'All in One SEO Facebook Title',
		'_aioseo_twitter_title' => 'All in One SEO X Title',
	);
}

/**
 * Map AIOSEO postmeta keys to aioseo_posts columns.
 *
 * @return array<string, string> meta_key => column
 * @since 1.0.0
 */
function wpscx_aioseo_postmeta_to_column() {
	return array(
		'_aioseo_title'               => 'title',
		'_aioseo_description'         => 'description',
		'_aioseo_og_title'            => 'og_title',
		'_aioseo_og_description'      => 'og_description',
		'_aioseo_twitter_title'       => 'twitter_title',
		'_aioseo_twitter_description' => 'twitter_description',
	);
}

/**
 * Resolve AIOSEO postmeta page_type to meta_key.
 *
 * @param string $page_type Spellcheck page_type label.
 * @return string|null
 * @since 1.0.0
 */
function wpscx_aioseo_page_type_to_postmeta_key( $page_type ) {
	$merged = array_merge( wpscx_aioseo_postmeta_desc_keys(), wpscx_aioseo_postmeta_title_keys() );
	foreach ( $merged as $meta_key => $type ) {
		if ( $type === $page_type ) {
			return $meta_key;
		}
	}
	return null;
}

/**
 * AIOSEO term page_type labels for a taxonomy.
 *
 * @param string $taxonomy Taxonomy slug.
 * @return array<string, string> column => page_type
 * @since 1.0.0
 */
function wpscx_aioseo_term_page_types( $taxonomy ) {
	$label = in_array( $taxonomy, array( 'post_tag', 'product_tag' ), true ) ? 'Tag' : 'Category';
	return array(
		'title'       => 'All in One SEO ' . $label . ' Title',
		'description' => 'All in One SEO ' . $label . ' Description',
	);
}

/**
 * Resolve AIOSEO term page_type to aioseo_terms column.
 *
 * @param string $page_type Spellcheck page_type label.
 * @return string|null
 * @since 1.0.0
 */
function wpscx_aioseo_page_type_to_term_column( $page_type ) {
	foreach ( array( 'category', 'post_tag', 'product_cat', 'product_tag' ) as $taxonomy ) {
		$types = wpscx_aioseo_term_page_types( $taxonomy );
		foreach ( $types as $column => $type ) {
			if ( $type === $page_type ) {
				return $column;
			}
		}
	}
	return null;
}

/**
 * Whether the aioseo_terms table exists.
 *
 * @return bool
 * @since 1.0.0
 */
function wpscx_aioseo_terms_table_exists() {
	global $wpdb;
	$table = $wpdb->prefix . 'aioseo_terms';
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from $wpdb->prefix.
	return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
}

/**
 * Load aioseo_terms rows indexed by term_id for a taxonomy.
 *
 * @param string $taxonomy Taxonomy slug.
 * @return array<int, object>
 * @since 1.0.0
 */
function wpscx_aioseo_term_rows_for_taxonomy( $taxonomy ) {
	global $wpdb;
	if ( ! wpscx_aioseo_is_active() || ! wpscx_aioseo_terms_table_exists() ) {
		return array();
	}
	$aioseo_terms_table  = $wpdb->prefix . 'aioseo_terms';
	$term_taxonomy_table = $wpdb->prefix . 'term_taxonomy';
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Table names from $wpdb->prefix; taxonomy via prepare().
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT at.term_id, at.title, at.description FROM ' . $aioseo_terms_table . ' at INNER JOIN ' . $term_taxonomy_table . ' tt ON at.term_id = tt.term_id WHERE tt.taxonomy = %s', $taxonomy ) );
	$indexed = array();
	foreach ( (array) $rows as $row ) {
		$indexed[ (int) $row->term_id ] = $row;
	}
	return $indexed;
}

/**
 * Extract focus keyphrase from AIOSEO keyphrases JSON.
 *
 * @param string $json Keyphrases JSON.
 * @return string
 * @since 1.0.0
 */
function wpscx_aioseo_flatten_keyphrases( $json ) {
	$decoded = json_decode( $json, true );
	if ( ! is_array( $decoded ) || empty( $decoded['focus']['keyphrase'] ) ) {
		return '';
	}
	return (string) $decoded['focus']['keyphrase'];
}

/**
 * Extract Product schema text fields from AIOSEO schema JSON.
 *
 * @param string $json Schema JSON.
 * @return array{name: string, description: string, brand: string}
 * @since 1.0.0
 */
function wpscx_aioseo_product_schema_texts( $json ) {
	$out     = array(
		'name'        => '',
		'description' => '',
		'brand'       => '',
	);
	$decoded = json_decode( $json, true );
	if ( ! is_array( $decoded ) || empty( $decoded['graphs'] ) ) {
		return $out;
	}
	foreach ( $decoded['graphs'] as $graph ) {
		if ( empty( $graph['graphName'] ) || 'Product' !== $graph['graphName'] ) {
			continue;
		}
		$p                  = $graph['properties'] ?? array();
		$out['name']        = (string) ( $p['name'] ?? '' );
		$out['description'] = (string) ( $p['description'] ?? '' );
		$out['brand']       = (string) ( $p['brand'] ?? '' );
		break;
	}
	return $out;
}

/**
 * Apply spell fix to AIOSEO keyphrases JSON.
 *
 * @param string $json     Keyphrases JSON.
 * @param string $old_word Old word.
 * @param string $new_word New word.
 * @return string
 * @since 1.0.0
 */
function wpscx_aioseo_apply_fix_to_keyphrases( $json, $old_word, $new_word ) {
	$decoded = json_decode( $json, true );
	if ( ! is_array( $decoded ) || empty( $decoded['focus']['keyphrase'] ) ) {
		return $json;
	}
	$decoded['focus']['keyphrase'] = preg_replace( wpscx_regex_pattern( $old_word ), $new_word, $decoded['focus']['keyphrase'] );
	return wp_json_encode( $decoded );
}

/**
 * Apply spell fix to AIOSEO Product schema JSON property.
 *
 * @param string $json     Schema JSON.
 * @param string $property Product property key (name, description, brand).
 * @param string $old_word Old word.
 * @param string $new_word New word.
 * @return string
 * @since 1.0.0
 */
function wpscx_aioseo_apply_fix_to_product_schema( $json, $property, $old_word, $new_word ) {
	$decoded = json_decode( $json, true );
	if ( ! is_array( $decoded ) || empty( $decoded['graphs'] ) ) {
		return $json;
	}
	foreach ( $decoded['graphs'] as $idx => $graph ) {
		if ( empty( $graph['graphName'] ) || 'Product' !== $graph['graphName'] ) {
			continue;
		}
		if ( ! empty( $graph['properties'][ $property ] ) ) {
			$decoded['graphs'][ $idx ]['properties'][ $property ] = preg_replace(
				wpscx_regex_pattern( $old_word ),
				$new_word,
				$graph['properties'][ $property ]
			);
		}
		break;
	}
	return wp_json_encode( $decoded );
}

/**
 * Build admin term edit URL for an AIOSEO term page_type.
 *
 * @param int $term_id Term ID.
 * @return string
 * @since 1.0.0
 */
function wpscx_aioseo_term_edit_url( $term_id ) {
	$term      = get_term( (int) $term_id );
	$taxonomy  = ( $term && ! is_wp_error( $term ) ) ? $term->taxonomy : 'category';
	$post_type = ( in_array( $taxonomy, array( 'product_cat', 'product_tag' ), true ) ) ? 'product' : 'post';
	return get_site_url() . '/wp-admin/term.php?taxonomy=' . rawurlencode( $taxonomy ) . '&tag_ID=' . (int) $term_id . '&post_type=' . rawurlencode( $post_type );
}

function wpscx_construct_url( $type, $id ) {
	$blog = get_site_url();

	$url = wpscx_get_post_edit_url( $id );

	if ( 'Menu Item' === $type ) {
		$url = $blog . '/wp-admin/nav-menus.php?action=edit&menu=' . $id;
	} elseif ( 'Contact Form 7' === $type ) {
		$url = $blog . '"admin.php?page=wpcf7&post=' . $id . '&action=edit';
	} elseif ( in_array( $type, wpscx_wpforms_page_types(), true ) ) {
		$url = wpscx_wpforms_builder_url( $type, (int) $id );
	} elseif ( null !== wpscx_seedprod_page_type_to_json_key( $type ) ) {
		$url = wpscx_seedprod_builder_url( $id );
	} elseif ( in_array( $type, array_values( wpscx_siteorigin_page_types() ), true ) ) {
		$url = wpscx_get_post_edit_url( $id );
	} elseif ( null !== wpscx_yoast_page_type_to_postmeta_key( $type ) || null !== wpscx_rank_math_page_type_to_postmeta_key( $type ) || null !== wpscx_aioseo_page_type_to_postmeta_key( $type ) || 'Post Title' === $type || 'Page Title' === $type || 'Yoast SEO Description' === $type || 'All in One SEO Description' === $type || 'SEO Description' === $type || 'Yoast SEO Title' === $type || 'All in One SEO Title' === $type || 'SEO Title' === $type || 'Rank Math SEO Description' === $type || 'Rank Math SEO Title' === $type || 'All in One SEO Focus Keyphrase' === $type || 'All in One SEO Product Schema Name' === $type || 'All in One SEO Product Schema Description' === $type || 'All in One SEO Product Brand' === $type || 'Post Slug' === $type || 'Page Slug' === $type ) {
		$url = wpscx_get_post_edit_url( $id );
	} elseif ( 0 === strpos( $type, 'Yoast SEO Tag ' ) ) {
		$url = $blog . '/wp-admin/term.php?taxonomy=post_tag&tag_ID=' . $id . '&post_type=post';
	} elseif ( 0 === strpos( $type, 'Yoast SEO Category ' ) ) {
		$url = $blog . '/wp-admin/term.php?taxonomy=category&tag_ID=' . $id . '&post_type=post';
	} elseif ( 0 === strpos( $type, 'Rank Math SEO Tag ' ) || 0 === strpos( $type, 'Rank Math SEO Category ' ) ) {
		$url = wpscx_rank_math_term_edit_url( (int) $id );
	} elseif ( 0 === strpos( $type, 'All in One SEO Tag ' ) || 0 === strpos( $type, 'All in One SEO Category ' ) ) {
		$url = wpscx_aioseo_term_edit_url( (int) $id );
	} elseif ( 0 === strpos( $type, 'Yoast SEO Archive ' ) ) {
		$url = $blog . '/wp-admin/admin.php?page=wpseo_titles';
	} elseif ( 'Smart Slider Title' === $type || 'Smart Slider Caption' === $type || 'Smart Slider Group' === $type || 'Smart Slider Content' === $type ) {
		$url = wpscx_smartslider3_admin_url( (int) $id, $type );
	} elseif ( 'Meta Slider Group' === $type || 'Meta Slider Slide Title' === $type || 'Meta Slider Caption' === $type || 'Meta Slider Content' === $type || 'Meta Slider Image Title' === $type || 'Meta Slider Image Alt' === $type || 'Meta Slider Link Alt' === $type ) {
		$url = wpscx_metaslider_admin_url( (int) $id, $type );
	} elseif ( 'Media Title' === $type || 'Media Description' === $type || 'Media Caption' === $type || 'Media Alternate Text' === $type ) {
		$url = wpscx_get_post_edit_url( $id );
	} elseif ( 'Tag Title' === $type || 'Tag Description' === $type || 'Tag Slug' === $type ) {
		$url = $blog . '/wp-admin/term.php?taxonomy=post_tag&tag_ID=' . $id . '&post_type=post';
	} elseif ( 'Post Category' === $type || 'Category Description' === $type || 'Category Slug' === $type ) {
		$url = $blog . '/wp-admin/term.php?taxonomy=category&tag_ID=' . $id . '&post_type=post';
	} elseif ( 'Author Nickname' === $type || 'Author First Name' === $type || 'Author Last Name' === $type || 'Author Biography' === $type || 'Author SEO Title' === $type || 'Author SEO Description' === $type || 'Rank Math SEO Author Title' === $type || 'Rank Math SEO Author Description' === $type || 'Yoast Author Pronouns' === $type || 'X' === $type || 'facebook' === $type ) {
		$url = $blog . '/wp-admin/user-edit.php?user_id=' . $id;
	} elseif ( 'Site Name' === $type || 'Site Tagline' === $type ) {
		$url = $blog . '/wp-admin/options-general.php';
	} else {
		$url = wpscx_get_post_edit_url( $id );
	}

	return $url;
}

function wpscx_finalize( $start_time ) {
	global $wpdb;
	$options_table = $wpdb->prefix . 'spellcheck_options';

	$wpdb->update( $options_table, array( 'option_value' => 'false' ), array( 'option_name' => 'scan_in_progress' ) );

	$end_time   = time();
	$total_time = wpscx_time_elapsed( $end_time - $start_time + 6 );
	$wpdb->update( $options_table, array( 'option_value' => $total_time ), array( 'option_name' => 'last_scan_finished' ) );
}

function wpscx_sql_insert( $error_list, $page_type, $table_name = '' ) {
	global $wpdb;
	if ( '' === $table_name ) {
		$table_name = $wpdb->prefix . 'spellcheck_words';
	}
	if ( 'Empty Field' === $page_type ) {
		$table_name = $wpdb->prefix . 'spellcheck_empty';
	}

	if ( 'Multi' === $page_type ) {
		$sql = "INSERT INTO $table_name (word, page_name, page_type, page_id) VALUES ";
		if ( $error_list->getSize() > 0 ) {
			for ( $x = 0; $x < $error_list->getSize(); $x++ ) {
				if ( isset( $error_list[ $x ][0] ) && null !== $error_list[ $x ][0] ) {
					$sql .= "('" . esc_sql( $error_list[ $x ][0] ) . "', '" . esc_sql( $error_list[ $x ][1] ) . "', '" . $error_list[ $x ][3] . "', " . $error_list[ $x ][2] . '), ';
				}
				if ( 0 === $x % 100000 ) {
					$sql = trim( $sql, ', ' );
					if ( "INSERT INTO $table_name (word, page_name, page_type, page_id) VALUES" !== $sql ) {
						// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: constructed from $wpdb->prefix + hardcoded string. User data is sanitized with esc_sql().
						$wpdb->query( $sql );
					}
					$sql = "INSERT INTO $table_name (word, page_name, page_type, page_id) VALUES ";
				}
			}
			$sql = trim( $sql, ', ' );
			if ( "INSERT INTO $table_name (word, page_name, page_type, page_id) VALUES" !== $sql ) {
				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: constructed from $wpdb->prefix + hardcoded string. User data is sanitized with esc_sql().
				$wpdb->query( $sql );
			}
		}
	} elseif ( 'Empty Field' === $page_type ) {
		if ( sizeof( (array) $error_list ) > 0 ) {
			$sql = "INSERT INTO $table_name (word, page_name, page_type, page_id) VALUES ";

			foreach ( $error_list as $error ) {
				if ( '' !== $error['word'] && null !== $error['word'] ) {
					$sql .= "('" . esc_sql( $error['word'] ) . "', '" . esc_sql( $error['page_name'] ) . "', '" . $error['page_type'] . "', " . $error['page_id'] . '), ';
				}
			}
			$sql = trim( $sql, ', ' );
			if ( '' !== $sql ) {
				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: constructed from $wpdb->prefix + hardcoded string. User data is sanitized with esc_sql().
				$wpdb->query( $sql );
			}
		}
	} else {
		$sql = "INSERT INTO $table_name (word, page_name, page_type, page_id) VALUES ";
		if ( $error_list->getSize() > 1 ) {
			for ( $x = 0; $x < ( $error_list->getSize() - 1 ); $x++ ) {
				if ( '' !== $error_list[ $x ][0] && null !== $error_list[ $x ][0] ) {
					$sql .= "('" . esc_sql( $error_list[ $x ][0] ) . "', '" . esc_sql( $error_list[ $x ][1] ) . "', '" . $page_type . "', " . $error_list[ $x ][2] . '), ';
				}
				if ( 0 === $x % 100000 ) {
					$sql = trim( $sql, ', ' );
					if ( "INSERT INTO $table_name (word, page_name, page_type, page_id) VALUES" !== $sql ) {
						// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: constructed from $wpdb->prefix + hardcoded string. User data is sanitized with esc_sql().
						$wpdb->query( $sql );
					}
					$sql = "INSERT INTO $table_name (word, page_name, page_type, page_id) VALUES ";
				}
			}
			$sql = trim( $sql, ', ' );
			if ( "INSERT INTO $table_name (word, page_name, page_type, page_id) VALUES" !== $sql ) {
				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: constructed from $wpdb->prefix + hardcoded string. User data is sanitized with esc_sql().
				$wpdb->query( $sql );
			}
		}
	}
}

function wpgcx_sql_insert( $error_list ) {
	global $wpdb;
	$table_name = $wpdb->prefix . 'spellcheck_grammar';
	$sql        = "INSERT INTO $table_name (page_id, grammar) VALUES ";
	if ( $error_list->getSize() > 1 ) {
		for ( $x = 0; $x < ( $error_list->getSize() - 1 ); $x++ ) {
			if ( '' !== $error_list[ $x ][0] ) {
				$sql .= '(' . esc_sql( $error_list[ $x ][0] ) . ', ' . esc_sql( $error_list[ $x ][1] ) . '), ';
			}
		}
		$sql = trim( $sql, ', ' );
		if ( "INSERT INTO $table_name (page_id, grammar) VALUES" !== $sql ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: constructed from $wpdb->prefix + hardcoded string 'spellcheck_grammar'. User data is sanitized with esc_sql().
			$wpdb->query( $sql );
		}
	}
}

function wpscx_clean_text( $content, $debug = false ) {
	$content = preg_replace( '/\s/u', ' ', $content );
	$content = str_replace( '’', "'", $content );
	$content = str_replace( '`', "'", $content );
	$content = str_replace( '“', ' ', $content );
	$content = str_replace( "'''", "'", $content );
	$content = str_replace( '(', ' ', $content );
	$content = str_replace( '{', ' ', $content );
	$content = str_replace( ')', ' ', $content );
	$content = str_replace( '-', ' ', $content );
	$content = str_replace( '"', ' ', $content );
	$content = str_replace( '/', ' ', $content );
	$content = str_replace( '‘', ' ', $content );
	$content = str_replace( '–', ' ', $content );
	$content = str_replace( '—', ' ', $content );
	$content = str_replace( '•', ' ', $content );
	$content = str_replace( '′', ' ', $content );
	$content = str_replace( '', ' ', $content );
	$content = str_replace( '‐', ' ', $content );
	$content = str_replace( '‑', ' ', $content );
	$content = str_replace( '…', ' ', $content );
	$content = str_replace( '&ZeroWidthSpace;', ' ', $content );
	$content = trim( $content, "'" );
	$content = preg_replace( '/(((?<=\s|^))[0-9|$][0-9.,]+((?=\s|$)|(c|k|b|s|m|st|th|nd|rd|mb|kg|gb|tb|yb|sec|hr|min|am|pm|a.m.|p.m.)(\s|$|,|<|\.)))/ui', '', $content );
	// Spanish characters: áÁéÉíÍñÑóÓúÚüÜ¿¡«»
	// French Characters: ÀàÂâÆæÈèÉéÊêËëÎîÏïÔôŒœÙùÛûÜüŸÿ
	$content = preg_replace( "/([^\s$\"'])*([^0-9a-zA-Z'’`ÀàÂâÆæÈèÉéÊêËëÎîÏïÔôŒœÙùÛûÜüŸÿüáÁéÉíÍñÑóÓúÚüÜ\|¿¡«»€!@$%^&*()\-=_+,.\/;'[\]\\<>?:\"{}\s]|'s)+([^\s$\"'])*/ius", ' ', $content );
	$content = preg_replace( "/([^0-9'’`ÀàÂâÆæÈèÉéÊêËëÎîÏïÔôŒœÙùÛûÜüŸÿüáÁéÉíÍñÑóÓúÚüÜ¿¡«»€a-zA-Z]|'s)+(\s|$|\"|')/ius", ' ', $content );
	$content = preg_replace( "/(\s|^)(\S+[^ 0-9a-zA-Z'’`ÀàÂâÆæÈèÉéÊêËëÎîÏïÔôŒœÙùÛûÜüŸÿüáÁéÉíÍñÑóÓúÚüÜ¿¡«»€!@$%^&*()\-=_+,.\/;'[\]\\<>?:\"{}|]+\S+)(\s|$)/u", ' ', $content );

	$content = str_replace( '§', ' ', $content );
	$content = str_replace( '¢', ' ', $content );
	$content = str_replace( '¨', ' ', $content );
	$content = str_replace( '\\', ' ', $content );
	$content = preg_replace( "/\r?\n|\r/u", ' ', $content );

	return $content;
}

function wpscx_clean_slug( $slug ) {
	return str_replace( '-', ' ', $slug );
}

function wpscx_ignore_caps( $wpsc_settings, $word ) {
	if ( preg_match( '/[a-zA-ZÀÂÆÈÉÊËÎÏÔŒÙÛÜŸÁÉÍÑÓÚÜ]/', $word ) ) {
		return ( strtoupper( $word ) !== $word || 'false' === $wpsc_settings[3]->option_value );
	} else {
		return true;
	}
}

function wpscx_dictionary_init( $dict_file ) {
	global $wpdb;
	$table_name    = $wpdb->prefix . 'spellcheck_words';
	$dict_table    = $wpdb->prefix . 'spellcheck_dictionary';
	$wpsc_haystack = array();

	$wpscx_dict_list = $wpdb->get_results( "SELECT * FROM $dict_table;" );
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: constructed from $wpdb->prefix + hardcoded string 'spellcheck_words'.
	$wpscx_ignore_list = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . esc_sql( $table_name ) . ' WHERE ignore_word=%d', 1 ) );

	foreach ( $dict_file as $value ) {
		$key = strtoupper( trim( stripslashes( (string) $value ), "\r\n\t\0 " ) );
		if ( '' !== $key ) {
			$wpsc_haystack[ $key ] = 1;
		}
	}

	foreach ( $wpscx_dict_list as $value ) {
		$key = strtoupper( trim( stripslashes( (string) $value->word ), "\r\n\t\0 " ) );
		if ( '' !== $key ) {
			$wpsc_haystack[ $key ] = 1;
		}
	}

	foreach ( $wpscx_ignore_list as $value ) {
		$key = strtoupper( trim( stripslashes( (string) $value->word ), "\r\n\t\0 " ) );
		if ( '' !== $key ) {
			$wpsc_haystack[ $key ] = 1;
		}
	}

	return $wpsc_haystack;
}

function wpscx_content_filter( $content ) {
	$divi_check = wp_get_theme();
	if ( 'Divi' === $divi_check->name || 'Divi' === $divi_check->parent_name || 'Bridge' === $divi_check->parent_name || 'Bridge' === $divi_check->name ) {
		global $wp_query;
		// $wp_query->is_singular = true;

		$content = apply_filters( 'the_content', $content );

		return $content;
	} else {
		return $content;
	}
}

function wpscx_divi_check( $content ) {
	$divi_check = wp_get_theme();
	if ( 'Divi' === $divi_check->name || 'Divi' === $divi_check->parent_name || 'Bridge' === $divi_check->parent_name || 'Bridge' === $divi_check->name ) {
		global $wp_query;
		// $wp_query->is_singular = true;

		$content = apply_filters( 'the_content', $content );

		return $content;
	} else {
		return $content;
	}
}

function wpscx_script_cleanup( $content ) {
	$content = (string) ( $content ?? '' );
	$content = preg_replace( '@<style[^>]*?>.*?</style>@siu', ' ', $content );
	$content = preg_replace( '@<script[^>]*?>.*?</script>@siu', ' ', $content );
	$content = preg_replace( '/(\<.*?\>)/', ' ', $content );
	$content = preg_replace( '/<iframe.+<\/iframe>/', ' ', $content );

	return $content;
}

function wpscx_clean_shortcode( $content ) {
	return preg_replace( '/(\[.*?\])/', ' ', $content );
}

function wpscx_html_cleanup( $content ) {
	return html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES, 'utf-8' );
}

function wpscx_email_cleanup( $content ) {
	return preg_replace( '/\S+\@\S+\.\S+/', ' ', $content );
}

function wpscx_website_cleanup( $content ) {
	$content = preg_replace( '/((http|https|ftp)\S+)/', '', $content );
	$content = preg_replace( '/www\.\S+/', '', $content );
	$content = preg_replace( '/\b\S+\.(?:AC|ACADEMY|ACCOUNTANT|ACCOUNTANTS|ACTOR|AE|AERO|AGENCY|AI|AIRFORCE|AM|AMSTERDAM|APARTMENTS|APP|AR|ARCHI|ARMY|ART|ASIA|ASSOCIATES|AT|ATTORNEY|AU|AUCTION|AUDIO|AZ|BABY|BAND|BAR|BARGAINS|BAYERN|BD|BE|BEER|BERLIN|BEST|BET|BG|BID|BIKE|BINGO|BIZ|BLACK|BLACKFRIDAY|BLOG|BLUE|BO|BOND|BOSTON|BOUTIQUE|BR|BUILD|BUILDERS|BUSINESS|BUZZ|BY|BZ|CA|CAB|CAFE|CAM|CAMERA|CAMP|CAPITAL|CARDS|CARE|CAREERS|CASA|CASH|CASINO|CAT|CATERING|CC|CENTER|CF|CH|CHARITY|CHAT|CHEAP|CHRISTMAS|CHURCH|CI|CITY|CL|CLAIMS|CLEANING|CLICK|CLINIC|CLOTHING|CLOUD|CLUB|CM|CN|CO|COACH|CODES|COFFEE|COLLEGE|COM|COMMUNITY|COMPANY|COMPUTER|CONDOS|CONSTRUCTION|CONSULTING|CONTACT|CONTRACTORS|COOKING|COOL|COOP|COUPONS|COURSES|CR|CREDIT|CREDITCARD|CRICKET|CRUISES|CX|CY|CYMRU|CZ|DANCE|DATE|DATING|DE|DEALS|DEGREE|DELIVERY|DEMOCRAT|DENTAL|DENTIST|DESI|DESIGN|DEV|DIAMONDS|DIET|DIGITAL|DIRECT|DIRECTORY|DISCOUNT|DK|DO|DOCTOR|DOG|DOMAINS|DOWNLOAD|DZ|EARTH|EC|ECO|EDU|EDUCATION|EE|EG|EMAIL|ENERGY|ENGINEER|ENGINEERING|ENTERPRISES|EQUIPMENT|ES|ESTATE|ET|EU|EXPERT|FAITH|FI|FM|FR|FUN|GA|GAMES|GDN|GE|GG|GH|GL|GLOBAL|GOV|GQ|GR|GROUP|GT|GURU|HAMBURG|HK|HOST|HR|HU|ICU|ID|IE|IL|IM|IN|INFO|IO|IQ|IR|IS|IT|JO|JOBS|JP|KE|KH|KIWI|KR|KW|KZ|LA|LB|LI|LIFE|LINK|LIVE|LK|LOAN|LOL|LONDON|LT|LTD|LU|LV|LY|MA|MD|ME|MEDIA|MEN|MIL|ML|MM|MN|MO|MOBI|MT|MUSEUM|MX|MY|NAME|NET|NETWORK|NEWS|NG|NINJA|NL|NO|NP|NU|NYC|NZ|OM|ONE|ONLINE|ORG|OVH|PA|PAGE|PARTY|PE|PH|PHOTOGRAPHY|PK|PL|PRESS|PRO|PT|PUB|PW|PY|QA|RACING|REALTOR|REALTY|RED|REN|REVIEW|RO|ROCKS|RS|RU|SA|SALE|SCIENCE|SE|SERVICES|SG|SH|SHOP|SHOW|SI|SITE|SK|SN|SOLUTIONS|SPACE|ST|STORE|STREAM|STUDIO|SU|TEAM|TECH|TECHNOLOGY|TEL|TH|TIPS|TK|TN|TO|TODAY|TOKYO|TOP|TR|TRADE|TRAVEL|TV|TW|TZ|UA|UG|UK|US|UY|UZ|VE|VIP|VN|WANG|WEBCAM|WEBSITE|WIKI|WIN|WORK|WORKS|WORLD|WS|XIN|XXX|XYZ|ZA|ZONE)(?:\S+)?\b/i', ' ', $content );

	return $content;
}

function wpscx_clean_all( $content, $wpsc_settings, $debug = false ) {
	if ( false !== strpos( $content, '%%' ) ) {
		$content = wpscx_yoast_strip_variables( $content );
	}
	$content = wpscx_script_cleanup( $content );
	$content = wpscx_clean_shortcode( $content );
	$content = wpscx_html_cleanup( $content );

	if ( 'true' === $wpsc_settings[23]->option_value ) {
		$content = wpscx_email_cleanup( $content );
	}

	if ( 'true' === $wpsc_settings[24]->option_value ) {
		$content = wpscx_website_cleanup( $content );
	}

	$content = wpscx_clean_text( $content, $debug );

	return $content;
}

function wpgcx_clean_all( $content, $wpsc_settings ) {
	$content = wpscx_script_cleanup( $content );
	$content = wpscx_clean_shortcode( $content );
	$content = wpscx_html_cleanup( $content );

	if ( isset( $wpsc_settings[23]->option_value ) && 'true' === $wpsc_settings[23]->option_value ) {
		$content = wpscx_email_cleanup( $content );
	}

	if ( isset( $wpsc_settings[24]->option_value ) && 'true' === $wpsc_settings[24]->option_value ) {
		$content = wpscx_website_cleanup( $content );
	}

	return $content;
}

function wpbcx_clean_all( $content, $wpsc_settings ) {
	$content = wpscx_script_cleanup( $content );

	if ( isset( $wpsc_settings[23] ) && $wpsc_settings[23] && 'true' === $wpsc_settings[23]->option_value ) {
		$content = wpscx_email_cleanup( $content );
	}

	if ( isset( $wpsc_settings[24] ) && $wpsc_settings[24] && 'true' === $wpsc_settings[24]->option_value ) {
		$content = wpscx_website_cleanup( $content );
	}

	return $content;
}

function wpscx_check_broken_code() {
	global $wpscx_ent_included;
	if ( ! $wpscx_ent_included ) {
		return;
	}
	$clear_results_start = microtime( true );
	$clear_results_q     = wpscx_debug_queries_at_start();
	wphcx_clear_results();
	if ( function_exists( 'wpscx_print_debug' ) ) {
		wpscx_print_debug( 'Clear Results', round( microtime( true ) - $clear_results_start, 5 ), 0, round( memory_get_usage() / 1000, 5 ), 'N/A', $clear_results_q );
	}
	$scanner = new Wpscx_Broken_Code_Scanner_Pro();

	$scanner->wpscx_scan_all();
}
add_action( 'admincheckcode', 'wpscx_check_broken_code', 10, 2 );

function wpscx_check_broken_html() {
	global $wpscx_ent_included;
	if ( ! $wpscx_ent_included ) {
		return;
	}
	$scanner = new Wpscx_Broken_Code_Scanner_Pro();

	$scanner->wpscx_scan_html();
}
add_action( 'admincheckhtml', 'wpscx_check_broken_html', 10, 2 );

function wpscx_check_broken_shortcode() {
	global $wpscx_ent_included;
	if ( ! $wpscx_ent_included ) {
		return;
	}
	$scanner = new Wpscx_Broken_Code_Scanner_Pro();

	$scanner->wpscx_scan_shortcode();
}
add_action( 'admincheckshortcode', 'wpscx_check_broken_shortcode', 10, 2 );

function wpscx_check_pages( $wpsc_haystack = null, $is_running = false ) {
	$scanner = new Wpscx_Spellcheck_Scanner();

	$scanner->check_pages();
}
add_action( 'admincheckpages', 'wpscx_check_pages', 10, 2 );

function wpscx_check_posts( $wpsc_haystack = null, $is_running = false ) {
	$scanner = new Wpscx_Spellcheck_Scanner();

	$scanner->check_posts();
}
add_action( 'admincheckposts', 'wpscx_check_posts', 10, 2 );

function wpscx_check_author_spelling( $wpsc_haystack = null, $is_running = false ) {
	$scanner = new Wpscx_Spellcheck_Scanner();

	$scanner->check_author_spelling();
}

function wpscx_check_site_name( $wpsc_haystack = null, $is_running = false ) {
	$scanner = new Wpscx_Spellcheck_Scanner();

	$scanner->check_site_name();
}

function wpscx_check_site_tagline( $wpsc_haystack = null, $is_running = false ) {
	$scanner = new Wpscx_Spellcheck_Scanner();

	$scanner->check_site_tagline();
}

function wpscx_check_authors( $wpsc_haystack = null, $is_running = false ) {
	$scanner = new Wpscx_Spellcheck_Scanner();

	$scanner->check_authors();
}
add_action( 'admincheckauthors', 'wpscx_check_authors' );

function wpscx_check_cf7( $wpsc_haystack = null, $is_running = false ) {
	$scanner = new Wpscx_Spellcheck_Scanner();

	$scanner->check_cf7( $wpsc_haystack, $is_running );
}
add_action( 'admincheckcf7', 'wpscx_check_cf7' );

function wpscx_check_wpforms( $wpsc_haystack = null, $is_running = false ) {
	$scanner = new Wpscx_Spellcheck_Scanner();

	$scanner->check_wpforms( $wpsc_haystack, $is_running );
}
add_action( 'admincheckwpforms', 'wpscx_check_wpforms' );

function wphcx_clear_results( $clear_type = '' ) {
	global $wpdb;
	$table_name    = $wpdb->prefix . 'spellcheck_html';
	$options_table = $wpdb->prefix . 'spellcheck_options';
	$wpdb->update( $options_table, array( 'option_value' => '0' ), array( 'option_name' => 'html_page_count' ) );
	$wpdb->update( $options_table, array( 'option_value' => '0' ), array( 'option_name' => 'html_post_count' ) );
	$wpdb->update( $options_table, array( 'option_value' => '0' ), array( 'option_name' => 'html_media_count' ) );

	$wpdb->delete( $table_name, array( 'ignore_word' => false ) );
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: constructed from $wpdb->prefix + hardcoded string 'spellcheck_html'. ALTER TABLE is DDL and cannot use prepare(). Table name is escaped with esc_sql().
	$wpdb->get_results( 'ALTER TABLE ' . esc_sql( $table_name ) . ' AUTO_INCREMENT = 1' );
}

function wphcx_clear_scan() {
	global $wpdb;
	$options_table = $wpdb->prefix . 'spellcheck_options';

	$wpdb->update( $options_table, array( 'option_value' => 'false' ), array( 'option_name' => 'html_scan_running' ) );
	wpscx_sync_wpsc_settings_option_value( 'html_scan_running', 'false' );
}

function wpscx_clear_results( $clear_type = '' ) {
	global $wpdb;
	$table_name    = $wpdb->prefix . 'spellcheck_words';
	$options_table = $wpdb->prefix . 'spellcheck_options';
	$wpdb->update( $options_table, array( 'option_value' => '0' ), array( 'option_name' => 'total_word_count' ) );
	$wpdb->update( $options_table, array( 'option_value' => '0' ), array( 'option_name' => 'page_count' ) );
	$wpdb->update( $options_table, array( 'option_value' => '0' ), array( 'option_name' => 'post_count' ) );
	$wpdb->update( $options_table, array( 'option_value' => '0' ), array( 'option_name' => 'media_count' ) );

	$wpdb->delete( $table_name, array( 'ignore_word' => false ) );
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: constructed from $wpdb->prefix + hardcoded string 'spellcheck_words'. ALTER TABLE is DDL and cannot use prepare(). Table name is escaped with esc_sql().
	$wpdb->get_results( 'ALTER TABLE ' . esc_sql( $table_name ) . ' AUTO_INCREMENT = 1' );
	if ( 'full' === $clear_type ) {
		$wpdb->update( $options_table, array( 'option_value' => '0' ), array( 'option_name' => 'pro_word_count' ) );
	}
}

function wpscx_clear_empty_results( $clear_type = '' ) {
	global $wpdb;
	$table_name    = $wpdb->prefix . 'spellcheck_empty';
	$options_table = $wpdb->prefix . 'spellcheck_options';
	$wpdb->update( $options_table, array( 'option_value' => '0' ), array( 'option_name' => 'empty_page_count' ) );
	$wpdb->update( $options_table, array( 'option_value' => '0' ), array( 'option_name' => 'empty_post_count' ) );
	$wpdb->update( $options_table, array( 'option_value' => '0' ), array( 'option_name' => 'empty_media_count' ) );
	$wpdb->update( $options_table, array( 'option_value' => '0' ), array( 'option_name' => 'pro_empty_count' ) );

	$wpdb->delete( $table_name, array( 'ignore_word' => false ) );
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: constructed from $wpdb->prefix + hardcoded string 'spellcheck_empty'. ALTER TABLE is DDL and cannot use prepare(). Table name is escaped with esc_sql().
	$wpdb->get_results( 'ALTER TABLE ' . esc_sql( $table_name ) . ' AUTO_INCREMENT = 1' );

	if ( 'full' === $clear_type ) {
		$wpdb->update( $options_table, array( 'option_value' => '0' ), array( 'option_name' => 'empty_factor' ) );
		$wpdb->update( $options_table, array( 'option_value' => '0' ), array( 'option_name' => 'pro_empty_count' ) );
	}
}



function wpscx_set_scan_in_progress( $rng_seed = 0 ) {
	global $wpdb;
	global $wpscx_ent_included;
	global $wpsc_settings;
	$options_table = $wpdb->prefix . 'spellcheck_options';

	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe: constructed from $wpdb->prefix + hardcoded string 'spellcheck_options'. Query contains no user input.
	$settings = $wpdb->get_results( 'SELECT option_value FROM ' . $options_table );

	$wpdb->update( $options_table, array( 'option_value' => 'true' ), array( 'option_name' => 'entire_scan' ) );

	if ( 'true' === $settings[4]->option_value ) {
		$wpdb->update( $options_table, array( 'option_value' => 'true' ), array( 'option_name' => 'page_sip' ) );
	}
	if ( 'true' === $settings[5]->option_value ) {
		$wpdb->update( $options_table, array( 'option_value' => 'true' ), array( 'option_name' => 'post_sip' ) );
	}
	if ( 'true' === $settings[37]->option_value && ( is_plugin_active( 'contact-form-7/wp-contact-form-7.php' ) || wpscx_is_wpforms_active() ) ) {
		$wpdb->update( $options_table, array( 'option_value' => 'true' ), array( 'option_name' => 'cf7_sip' ) );
	}
	if ( 'true' === $settings[44]->option_value ) {
		$wpdb->update( $options_table, array( 'option_value' => 'true' ), array( 'option_name' => 'author_sip' ) );
	}

	if ( $wpscx_ent_included ) {
		if ( 'true' === $settings[7]->option_value ) {
			$wpdb->update( $options_table, array( 'option_value' => 'true' ), array( 'option_name' => 'menu_sip' ) );
		}
		if ( 'true' === $settings[14]->option_value || 'true' === $settings[38]->option_value || 'true' === $settings[39]->option_value ) {
			$wpdb->update( $options_table, array( 'option_value' => 'true' ), array( 'option_name' => 'tag_title_sip' ) );
		}
		if ( 'true' === $settings[15]->option_value || 'true' === $settings[40]->option_value || 'true' === $settings[41]->option_value ) {
			$wpdb->update( $options_table, array( 'option_value' => 'true' ), array( 'option_name' => 'cat_title_sip' ) );
		}
		if ( 'true' === $settings[16]->option_value ) {
			$wpdb->update( $options_table, array( 'option_value' => 'true' ), array( 'option_name' => 'seo_desc_sip' ) );
		}
		if ( 'true' === $settings[17]->option_value ) {
			$wpdb->update( $options_table, array( 'option_value' => 'true' ), array( 'option_name' => 'seo_title_sip' ) );
		}
		if ( 'true' === $settings[30]->option_value ) {
			$wpdb->update( $options_table, array( 'option_value' => 'true' ), array( 'option_name' => 'slider_sip' ) );
		}
		if ( 'true' === $settings[31]->option_value ) {
			$wpdb->update( $options_table, array( 'option_value' => 'true' ), array( 'option_name' => 'media_sip' ) );
		}
		if ( 'true' === $settings[36]->option_value && is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
			$wpdb->update( $options_table, array( 'option_value' => 'true' ), array( 'option_name' => 'ecommerce_sip' ) );
		}
	}
}

/**
 * Get a value from spellcheck_options by option_name (uses cache when loaded).
 *
 * @since 12.10.8
 *
 * @param string $option_name Option row name.
 * @param string $default     Value if missing.
 * @return string
 */
function wpscx_get_option_value_by_name( $option_name, $default = '' ) {
	global $wpsc_settings;

	wpscx_set_global_vars();
	if ( isset( $wpsc_settings ) && is_iterable( $wpsc_settings ) ) {
		foreach ( $wpsc_settings as $setting ) {
			if ( is_object( $setting ) && isset( $setting->option_name ) && $option_name === $setting->option_name ) {
				return (string) $setting->option_value;
			}
		}
	}

	global $wpdb;
	$table = $wpdb->prefix . 'spellcheck_options';
	$value = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$table} WHERE option_name = %s LIMIT 1", $option_name ) );
	if ( null === $value || false === $value ) {
		return $default;
	}
	return (string) $value;
}

/**
 * Report a newly added custom dictionary word to wpspellcheck.com (fire-and-forget).
 *
 * @since 12.10.12
 *
 * @param string $word   Word added locally.
 * @param string $source Origin: scan, editor, or manual.
 */
function wpsc_report_dictionary_word( $word, $source = 'scan' ) {
	$word = trim( (string) $word );
	if ( '' === $word ) {
		return;
	}

	$word = sanitize_text_field( $word );
	if ( function_exists( 'mb_substr' ) ) {
		$word = mb_substr( $word, 0, 100, 'UTF-8' );
	} else {
		$word = substr( $word, 0, 100 );
	}
	if ( '' === $word ) {
		return;
	}

	$allowed_sources = array( 'scan', 'editor', 'manual' );
	if ( ! in_array( $source, $allowed_sources, true ) ) {
		$source = 'scan';
	}

	$dictionary         = wpscx_get_option_value_by_name( 'language_setting', 'en_US' );
	$allowed_dictionary = array( 'en_CA', 'en_US', 'en_UK' );
	if ( ! in_array( $dictionary, $allowed_dictionary, true ) ) {
		$dictionary = 'en_US';
	}

	global $wpsc_version;
	$plugin_ver = isset( $wpsc_version ) ? (string) $wpsc_version : '';

	wp_remote_post(
		'https://www.wpspellcheck.com/api/dictionary-word.php',
		array(
			'body'               => array(
				'word'         => $word,
				'dictionary'   => $dictionary,
				'submitted_at' => gmdate( 'c' ),
				'site'         => home_url(),
				'plugin_ver'   => $plugin_ver,
				'source'       => $source,
			),
			'blocking'           => false,
			'timeout'            => 3,
			'reject_unsafe_urls' => true,
		)
	);
}

/**
 * Get a value from spellcheck_grammar_options by option_name.
 *
 * @since 12.10.8
 *
 * @param string $option_name Option row name.
 * @param string $default     Value if missing.
 * @return string
 */
function wpscx_get_grammar_option_value_by_name( $option_name, $default = '' ) {
	global $wpdb;
	$table = $wpdb->prefix . 'spellcheck_grammar_options';
	$value = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$table} WHERE option_name = %s LIMIT 1", $option_name ) );
	if ( null === $value || false === $value ) {
		return $default;
	}
	return (string) $value;
}

/**
 * Whether a spellcheck_options flag is set to true.
 *
 * @since 12.10.8
 *
 * @param string $option_name Option row name.
 * @return bool
 */
function wpscx_option_is_true( $option_name ) {
	return 'true' === wpscx_get_option_value_by_name( $option_name );
}

/**
 * Mirror spellcheck_options updates into the cached $wpsc_settings array for the current request.
 *
 * @since 12.4
 *
 * @param string $option_name  Option row name.
 * @param string $option_value New option_value.
 */
function wpscx_sync_wpsc_settings_option_value( $option_name, $option_value ) {
	global $wpsc_settings;

	if ( ! isset( $wpsc_settings ) || ! is_iterable( $wpsc_settings ) ) {
		return;
	}

	foreach ( $wpsc_settings as $setting ) {
		if ( is_object( $setting ) && isset( $setting->option_name ) && $option_name === $setting->option_name ) {
			$setting->option_value = $option_value;
			return;
		}
	}
}

/**
 * Reload spellcheck_options into $wpsc_settings after direct DB updates.
 *
 * @since 12.10.8
 */
function wpscx_refresh_wpsc_settings_cache() {
	global $wpdb;
	global $wpsc_settings;

	$table = $wpdb->prefix . 'spellcheck_options';
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name from prefix only.
	$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id" );
	if ( empty( $rows ) ) {
		return;
	}
	$wpsc_settings = new SplFixedArray( count( $rows ) + 1 );
	for ( $x = 0; $x < count( $rows ); $x++ ) {
		$wpsc_settings[ $x ] = $rows[ $x ];
	}
}

function wpscx_clear_scan() {
	global $wpdb;
	$options_table = $wpdb->prefix . 'spellcheck_options';

	$scan_options = array(
		'entire_scan',
		'page_sip',
		'post_sip',
		'cf7_sip',
		'author_sip',
		'menu_sip',
		'tag_title_sip',
		'cat_title_sip',
		'seo_desc_sip',
		'seo_title_sip',
		'slider_sip',
		'media_sip',
		'tag_desc_sip',
		'tag_slug_sip',
		'cat_desc_sip',
		'cat_slug_sip',
		'ecommerce_sip',
	);

	foreach ( $scan_options as $option_name ) {
		$wpdb->update( $options_table, array( 'option_value' => 'false' ), array( 'option_name' => $option_name ) );
		wpscx_sync_wpsc_settings_option_value( $option_name, 'false' );
	}
}

function wpscx_scan_all( $rng_seed = 0, $log_debug = true ) {
	global $wpsc_settings;

	wpscx_set_global_vars();

	wpscx_scan_site_event( $rng_seed, $log_debug );
	wpscx_scan_site_empty( $rng_seed );
	wpscx_check_broken_code();

	if ( 'true' === $wpsc_settings[0]->option_value ) {
		$emailer = new Wpscx_Email();
		$emailer->email_admin();
	}
}
add_action( 'wpscxscanall', 'wpscx_scan_all' );



function wpscx_scan_site_event( $rng_seed = 0, $log_debug = true ) {
	$start         = round( microtime( true ), 5 );
	$wpscx_debug_q = wpscx_debug_queries_at_start();
	ini_set( 'memory_limit', '512M' ); // Sets the PHP memory limit
	set_time_limit( 600 );
	global $wpdb;
	global $wpscx_ent_included;
	global $wpsc_settings;
	$table_name    = $wpdb->prefix . 'spellcheck_words';
	$options_table = $wpdb->prefix . 'spellcheck_options';
	$page_list     = null;
	$post_list     = null;
	$sql_count     = 0;

	wpscx_set_global_vars();

	if ( 10 === $rng_seed ) {
		wpscx_clear_results();
	}

	$language_setting = wpscx_get_option_value_by_name( 'language_setting', 'en_US' );
	$pws_load         = wpscx_load_pws_dictionary_contents( $language_setting, ! empty( $wpscx_ent_included ) );
	$contents         = $pws_load['contents'];

	$contents  = str_replace( array( "\r\n", "\r" ), "\n", $contents );
	$dict_file = explode( "\n", $contents );

	$wpsc_haystack = wpscx_dictionary_init( $dict_file );

	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is safe; ORDER BY id ensures stable index-based access (matches wpscx_set_global_vars).
	$settings = $wpdb->get_results( 'SELECT option_value FROM ' . $options_table . ' ORDER BY id' );
	++$sql_count;

	if ( $log_debug ) {
		wpscx_print_debug( 'Scan Setup', round( microtime( true ) - $start, 5 ), 0, round( memory_get_usage() / 1000, 5 ), 'N/A', $wpscx_debug_q );
	}

	if ( ! $wpscx_ent_included ) {
		$scanner = new Wpscx_Spellcheck_Scanner();
		$scanner->check_errors( $wpsc_haystack );
	}

	// $start = round(microtime(true),5);
	if ( $wpscx_ent_included ) {
		if ( 'true' === $settings[5]->option_value || 'true' === $settings[13]->option_value || 'true' === $settings[19]->option_value ) {
			wpscx_check_posts_ent( $wpsc_haystack, true );
		}
		if ( 'true' === $settings[4]->option_value || 'true' === $settings[12]->option_value || 'true' === $settings[18]->option_value ) {
			wpscx_check_pages_ent( $wpsc_haystack, true );
		}
		if ( 'true' === $settings[36]->option_value ) {
			wpscx_check_ecommerce_ent( $wpsc_haystack, true );
		}
		if ( 'true' === $settings[7]->option_value ) {
			wpscx_check_menus_ent( $wpsc_haystack, true );
		}
		if ( 'true' === $settings[14]->option_value || 'true' === $settings[38]->option_value || 'true' === $settings[39]->option_value ) {
			wpscx_check_post_tags_ent( $wpsc_haystack, true );
		}
		if ( 'true' === $settings[15]->option_value || 'true' === $settings[41]->option_value || 'true' === $settings[40]->option_value ) {
			wpscx_check_post_categories_ent( $wpsc_haystack, true );
		}
		if ( 'true' === $settings[16]->option_value ) {
			wpscx_check_yoast_ent( $wpsc_haystack, true );
		}
		if ( 'true' === $settings[17]->option_value ) {
			wpscx_check_seo_titles_ent( $wpsc_haystack, true );
		}
		if ( 'true' === $settings[30]->option_value ) {
			wpscx_check_sliders_ent( $wpsc_haystack, true );
		}
		if ( 'true' === $settings[31]->option_value ) {
			wpscx_check_media_ent( $wpsc_haystack, true );
		}
		if ( 'true' === $settings[37]->option_value ) {
			wpscx_check_cf7( $wpsc_haystack, true );
			if ( wpscx_is_wpforms_active() ) {
				wpscx_check_wpforms( $wpsc_haystack, true );
			}
		}
		if ( 'true' === $settings[44]->option_value ) {
			wpscx_check_authors( $wpsc_haystack, true );
		}
		// Read by name: the row number for check_widgets differs between sites.
		if ( wpscx_option_is_true( 'check_widgets' ) ) {
			wpscx_check_widgets( $wpsc_haystack, true );
		}
	} else {
		if ( 'true' === $settings[4]->option_value ) {
			wpscx_check_pages( $wpsc_haystack, true );
		}
		if ( 'true' === $settings[5]->option_value ) {
			wpscx_check_posts( $wpsc_haystack, true );
		}
		if ( 'true' === $settings[44]->option_value ) {
			wpscx_check_authors( $wpsc_haystack, true );
		}
		if ( 'true' === $settings[37]->option_value ) {
			wpscx_check_cf7( $wpsc_haystack, true );
			if ( wpscx_is_wpforms_active() ) {
				wpscx_check_wpforms( $wpsc_haystack, true );
			}
		}
	}

	$end = round( microtime( true ), 5 );
	if ( $log_debug ) {
		wpscx_print_debug( 'Scan Times', round( $end - $start, 5 ), 0, round( memory_get_usage() / 1000, 5 ), 'N/A', $wpscx_debug_q );
	}
}
add_action( 'adminscansite', 'wpscx_scan_site_event' );

function wpscx_time_elapsed( $secs ) {
	if ( $secs > 300000000 ) {
		$secs = 0;
	}
	// $secs += 0;
	$bit = array(
		' year'   => intval( intval( $secs / 31556926 ) % 12 ),
		' week'   => intval( intval( $secs / 604800 ) % 52 ),
		' day'    => intval( intval( $secs / 86400 ) % 7 ),
		' hour'   => intval( intval( $secs / 3600 ) % 24 ),
		' minute' => intval( intval( $secs / 60 ) % 60 ),
		' second' => intval( $secs % 60 ),
	);

	foreach ( $bit as $k => $v ) {
		if ( $v > 1 ) {
			$ret[] = $v . $k . 's';
		}
		if ( 1 === $v ) {
			$ret[] = $v . $k;
		}
	}
	if ( isset( $ret ) ) {
		array_splice( $ret, count( $ret ) - 1, 0, ' ' );
	}
	$ret[] = '';

	return join( ' ', $ret );
}


function wpscx_show_feature_window() {
	/*
	echo "<div class='request-feature-container'>";
	echo "<div class='request-feature-popup' style='display: none;'>";
	echo "<a href='' class='close-popup'>X</a>";
	echo "<h3>We love hearing from you</h3>";
	echo "<p>Please report your problem to make the WP Spell Check plugin better</p>";
	echo "<a href='https://www.wpspellcheck.com/report-a-problem' target='_blank'><button>Report a Problem</button></a>";
	echo "<p>Please note: Support requests will not be handled through this form</p>";
	echo "</div>";
	echo "<div class='request-feature'><a href='' class='request-feature-link'>Report a Problem</a></div>";
	echo"</div>";*/
}


function wphcx_check_scan_progress() {
	return wpscx_option_is_true( 'html_scan_running' );
}

function wpscx_check_scan_progress() {
	$flags = array(
		'page_sip',
		'post_sip',
		'seo_title_sip',
		'seo_desc_sip',
		'media_sip',
		'author_sip',
		'cf7_sip',
		'menu_sip',
		'page_title_sip',
		'post_title_sip',
		'tag_title_sip',
		'tag_desc_sip',
		'tag_slug_sip',
		'cat_title_sip',
		'cat_desc_sip',
		'cat_slug_sip',
		'page_slug_sip',
		'post_slug_sip',
		'slider_sip',
		'ecommerce_sip',
	);
	foreach ( $flags as $flag ) {
		if ( wpscx_option_is_true( $flag ) ) {
			return true;
		}
	}
	return false;
}

function wpscx_check_empty_scan_progress() {
	$flags = array(
		'empty_page_seo_sip',
		'empty_post_seo_sip',
		'empty_media_seo_sip',
		'empty_author_sip',
		'empty_menu_sip',
		'empty_page_title_sip',
		'empty_post_title_sip',
		'empty_tag_desc_sip',
		'empty_cat_desc_sip',
		'empty_ecommerce_sip',
		'empty_media_sip',
		'empty_free_sip',
	);
	foreach ( $flags as $flag ) {
		if ( wpscx_option_is_true( $flag ) ) {
			return true;
		}
	}
	return false;
}

function wpscx_regex_pattern( $to_replace ) {
	$to_replace = preg_quote( $to_replace );
	$to_replace = str_replace( "'", "['|’|‘]", $to_replace );
	$to_replace = str_replace( '"', '["|“|”]', $to_replace );
	// $regex = "/(?![^<]*>)(?<=\s|^|-|>|\"|“|\[)" . $to_replace . "(?=[^0-9'’`ÀàÂâÆæÈèÉéÊêËëÎîÏïÔôŒœÙùÛûÜüŸÿüáÁéÉíÍñÑóÓúÚüÜ¿¡«»€a-zA-Z])/m";
	$regex = "/(?![^<]*>)(?<=\s|^|-|>|\"|“|\[|\(|'|’|”|‘|“|’s|'s|‘s|\)|\^)" . $to_replace . "(?=\s|$|-|<|\.|\"|”\s|\]|,|\*|\)|!|'|\?|>|’|”|‘|“|\(|\^)/um";
	return $regex;
}

/**
 * @since 12.9
 * Bucket key for empty-field rows that should display as one combined entry.
 *
 * @param string $page_type Empty-field page_type from spellcheck_empty.
 * @return string|null Group bucket or null if not grouped.
 */
function wpscx_empty_field_group_bucket( $page_type ) {
	static $map = null;
	if ( null === $map ) {
		$map = array();
		foreach ( array( 'SEO Page Title', 'SEO Page Description' ) as $type ) {
			$map[ $type ] = 'seo_page';
		}
		foreach ( array( 'SEO Post Title', 'SEO Post Description' ) as $type ) {
			$map[ $type ] = 'seo_post';
		}
		foreach ( array(
			'Media Title',
			'Media Description',
			'Media Caption',
			'Media Alternate Text',
			'SEO Media Title',
			'SEO Media Description',
		) as $type ) {
			$map[ $type ] = 'media';
		}
	}
	return isset( $map[ $page_type ] ) ? $map[ $page_type ] : null;
}

/**
 * @since 12.9
 */
function wpscx_empty_field_group_label( $bucket ) {
	switch ( $bucket ) {
		case 'seo_page':
			return 'SEO Page Title & Description';
		case 'seo_post':
			return 'SEO Post Title & Description';
		case 'media':
			return 'Media Empty Fields';
		default:
			return '';
	}
}

/**
 * @since 12.9
 */
function wpscx_empty_seo_prefill_for_post( $post_id ) {
	$post_id = (int) $post_id;
	$title   = '';
	$desc    = '';
	if ( is_plugin_active( 'wordpress-seo/wp-seo.php' ) ) {
		$title = (string) get_post_meta( $post_id, '_yoast_wpseo_title', true );
		$desc  = (string) get_post_meta( $post_id, '_yoast_wpseo_metadesc', true );
	} elseif ( is_plugin_active( 'all-in-one-seo-pack/all_in_one_seo_pack.php' ) ) {
		$title = (string) get_post_meta( $post_id, '_aioseo_title', true );
		$desc  = (string) get_post_meta( $post_id, '_aioseo_description', true );
	} elseif ( is_plugin_active( 'seo-by-rank-math/rank-math.php' ) ) {
		$title = (string) get_post_meta( $post_id, 'rank_math_title', true );
		$desc  = (string) get_post_meta( $post_id, 'rank_math_description', true );
	}
	return array(
		'title'       => $title,
		'description' => $desc,
	);
}

/**
 * @since 12.9
 */
function wpscx_empty_media_prefill_for_post( $post_id ) {
	$post = get_post( (int) $post_id );
	if ( ! $post ) {
		return array();
	}
	$seo = wpscx_empty_seo_prefill_for_post( (int) $post_id );
	return array(
		'Media Title'            => $post->post_title,
		'Media Description'      => $post->post_content,
		'Media Caption'            => $post->post_excerpt,
		'Media Alternate Text'     => (string) get_post_meta( $post->ID, '_wp_attachment_image_alt', true ),
		'SEO Media Title'          => $seo['title'],
		'SEO Media Description'    => $seo['description'],
	);
}

/**
 * @since 12.9
 * Merge empty-field result rows that belong to the same post/media item.
 *
 * @param array $rows List table rows.
 * @return array
 */
function wpscx_group_empty_result_rows( $rows ) {
	$pool       = array();
	$ungrouped  = array();

	foreach ( $rows as $row ) {
		$bucket = wpscx_empty_field_group_bucket( $row['page_type'] );
		if ( null === $bucket ) {
			$ungrouped[] = $row;
			continue;
		}
		$key = $bucket . ':' . (int) $row['page_id'];
		if ( ! isset( $pool[ $key ] ) ) {
			$pool[ $key ] = array();
		}
		$pool[ $key ][] = $row;
	}

	$grouped = array();
	foreach ( $pool as $bucket_key => $members ) {
		$parts      = explode( ':', $bucket_key, 2 );
		$group_key  = $parts[0];
		$page_id    = isset( $parts[1] ) ? (int) $parts[1] : 0;
		usort(
			$members,
			function ( $a, $b ) {
				return strcasecmp( $a['page_type'], $b['page_type'] );
			}
		);
		$primary         = $members[0];
		$member_payload  = array();
		$group_ignore_ids = array();
		foreach ( $members as $member ) {
			$group_ignore_ids[] = (int) $member['id'];
			$member_payload[]   = array(
				'id'        => (int) $member['id'],
				'page_type' => $member['page_type'],
			);
		}
		$prefill = array();
		if ( 'seo_page' === $group_key || 'seo_post' === $group_key ) {
			$prefill = wpscx_empty_seo_prefill_for_post( $page_id );
		} elseif ( 'media' === $group_key ) {
			$prefill = wpscx_empty_media_prefill_for_post( $page_id );
		}
		$grouped[] = array(
			'id'               => $primary['id'],
			'word'             => $primary['word'],
			'page_name'        => $primary['page_name'],
			'page_type'        => wpscx_empty_field_group_label( $group_key ),
			'page_id'          => $primary['page_id'],
			'group_meta'       => array(
				'bucket'  => $group_key,
				'members' => $member_payload,
				'prefill' => $prefill,
			),
			'group_ignore_ids' => $group_ignore_ids,
		);
	}

	return array_merge( $grouped, $ungrouped );
}

/**
 * @since 12.9
 */
function wpscx_empty_ignore_checkbox_html( $item ) {
	$ids = array();
	if ( ! empty( $item['group_ignore_ids'] ) && is_array( $item['group_ignore_ids'] ) ) {
		$ids = array_map( 'intval', $item['group_ignore_ids'] );
	} else {
		$ids = array( (int) $item['id'] );
	}
	$value = implode( '|', $ids );
	return '<input type="checkbox" class="wpsc-ignore-checkbox" name="ignore-word[]" value="' . esc_attr( $value ) . '" /> Ignore';
}
