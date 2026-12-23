/**
 * Grammar Framework JavaScript
 * Extracted from inline script in grammar_framework.php
 * Handles grammar/spellcheck highlighting UI functionality
 */

(function ($) {
	"use strict";

	// Ensure wpgcGrammarFramework object exists
	if (typeof wpgcGrammarFramework === "undefined") {
		console.error(
			"wpgcGrammarFramework object not found. Make sure script is localized properly.",
		);
		return;
	}

	function wpscx_create_regex(item) {
		if (item.charAt( 0 ).match( /[^a-z]/i )) {
			regex_item = new RegExp( "(?![^<]*>)" + item + "\\b(?!.*&gt;)", "gim" );
		} else {
			regex_item = new RegExp(
				"(?![^<]*>)(?![^&lt;]*&gt;)\\b" + item + "\\b(?!.*&gt;)",
				"gim",
			);
		}

		return regex_item;
	}

	function wpgc_strip_html(html) {
		var tmp       = document.createElement( "DIV" );
		tmp.innerHTML = html;
		return tmp.textContent || tmp.innerText || "";
	}

	/**
	 * Run callback when the classic editor TinyMCE iframe is ready (replaces fixed multi-second delays).
	 *
	 * @param {Function} callback Highlight / listener setup to run once the editor can be updated safely.
	 */
	function wpgc_when_tinymce_ready(callback) {
		var completed = false;
		var attempts  = 0;
		var maxPolls  = 100;

		function runOnce() {
			if (completed) {
				return;
			}
			completed = true;
			window.setTimeout( callback, 0 );
		}

		function isTinymceDomReady() {
			var $iframe = $( "#content_ifr, #excerpt_ifr" ).first();
			if ( ! $iframe.length) {
				return false;
			}
			try {
				return $iframe.contents().find( "#tinymce" ).length > 0;
			} catch (err) {
				return false;
			}
		}

		function poll() {
			if (completed) {
				return;
			}
			if (isTinymceDomReady()) {
				runOnce();
				return;
			}
			attempts++;
			if (attempts < maxPolls) {
				window.setTimeout( poll, 50 );
			} else {
				runOnce();
			}
		}

		if (typeof tinymce !== "undefined") {
			var existing = tinymce.get( "content" );
			if (existing) {
				if (existing.initialized) {
					runOnce();
					return;
				}
				existing.on( "init", runOnce );
			}
			tinymce.on(
				"AddEditor",
				function (e) {
					if (e.editor.id === "content") {
						e.editor.on( "init", runOnce );
					}
				}
			);
		}

		poll();
	}

	function wpgcx_clear_results() {
		var complex_highlight      =
		wpgcGrammarFramework.complexExpressionHighlight || [];
		var contractions_highlight =
		wpgcGrammarFramework.contractionsHighlightArray || [];
		var grammar_highlight      = wpgcGrammarFramework.grammarHighlightArray || [];
		var hidden_highlight       = wpgcGrammarFramework.hiddenVerbHighlight || [];
		var passive_highlight      = wpgcGrammarFramework.passiveVoiceHighlight || [];
		var possessive_highlight   =
		wpgcGrammarFramework.possessiveEndingHighlight || [];
		var redundant_highlight    =
		wpgcGrammarFramework.redundantExpressionHighlight || [];

		complex_highlight.forEach(
			function (item) {
				$( ".wp-editor-area#content" ).html(
					$( ".wp-editor-area#content" )
					.html()
					.replace(
						" &lt;span class='hiddenSpellError wpgc-complex' style='background: #59c033;'&gt;" +
						item +
						"&lt;/span&gt; ",
						" " + item + " ",
					),
				);
				$( "#content_ifr, #excerpt_ifr" )
				.contents()
				.find( "#tinymce" )
				.html(
					$( "#content_ifr, #excerpt_ifr" )
					.contents()
					.find( "#tinymce" )
					.html()
					.replace(
						' <span class="hiddenSpellError wpgc-complex" style="background: #a3c5ff;" data-mce-style="background: #a3c5ff;">' +
						item +
						"</span> ",
						" " + item + " ",
					),
				);
			}
		);

		contractions_highlight.forEach(
			function (item) {
				$( ".wp-editor-area#content" ).html(
					$( ".wp-editor-area#content" )
					.html()
					.replace(
						" &lt;span class='hiddenSpellError wpgc-contraction' style='background: #59c033;'&gt;" +
						item +
						"&lt;/span&gt; ",
						" " + item + " ",
					),
				);
				$( "#content_ifr, #excerpt_ifr" )
				.contents()
				.find( "#tinymce" )
				.html(
					$( "#content_ifr, #excerpt_ifr" )
					.contents()
					.find( "#tinymce" )
					.html()
					.replace(
						' <span class="hiddenSpellError wpgc-contraction" style="background: #59c033;" data-mce-style="background: #59c033;">' +
						item +
						"</span> ",
						" " + item + " ",
					),
				);
			}
		);

		grammar_highlight.forEach(
			function (item) {
				$( ".wp-editor-area#content" ).html(
					$( ".wp-editor-area#content" )
					.html()
					.replace(
						" &lt;span class='hiddenSpellError wpgc-grammar' style='background: #59c033;'&gt;" +
						item +
						"&lt;/span&gt; ",
						" " + item + " ",
					),
				);
				$( "#content_ifr, #excerpt_ifr" )
				.contents()
				.find( "#tinymce" )
				.html(
					$( "#content_ifr, #excerpt_ifr" )
					.contents()
					.find( "#tinymce" )
					.html()
					.replace(
						' <span class="hiddenSpellError wpgc-grammar" style="background: #59c033;" data-mce-style="background: #59c033;">' +
						item +
						"</span> ",
						" " + item + " ",
					),
				);
			}
		);

		hidden_highlight.forEach(
			function (item) {
				$( ".wp-editor-area#content" ).html(
					$( ".wp-editor-area#content" )
					.html()
					.replace(
						" &lt;span class='hiddenSpellError wpgc-hidden' style='background: #59c033;'&gt;" +
						item +
						"&lt;/span&gt; ",
						" " + item + " ",
					),
				);
				$( "#content_ifr, #excerpt_ifr" )
				.contents()
				.find( "#tinymce" )
				.html(
					$( "#content_ifr, #excerpt_ifr" )
					.contents()
					.find( "#tinymce" )
					.html()
					.replace(
						' <span class="hiddenSpellError wpgc-hidden" style="background: #59c033;" data-mce-style="background: #59c033;">' +
						item +
						"</span> ",
						" " + item + " ",
					),
				);
			}
		);

		passive_highlight.forEach(
			function (item) {
				$( ".wp-editor-area#content" ).html(
					$( ".wp-editor-area#content" )
					.html()
					.replace(
						" &lt;span class='hiddenSpellError wpgc-passive' style='background: #59c033;'&gt;" +
						item +
						"&lt;/span&gt; ",
						" " + item + " ",
					),
				);
				$( "#content_ifr, #excerpt_ifr" )
				.contents()
				.find( "#tinymce" )
				.html(
					$( "#content_ifr, #excerpt_ifr" )
					.contents()
					.find( "#tinymce" )
					.html()
					.replace(
						' <span class="hiddenSpellError wpgc-passive" style="background: #59c033;" data-mce-style="background: #59c033;">' +
						item +
						"</span> ",
						" " + item + " ",
					),
				);
			}
		);

		redundant_highlight.forEach(
			function (item) {
				$( ".wp-editor-area#content" ).html(
					$( ".wp-editor-area#content" )
					.html()
					.replace(
						" &lt;span class='hiddenSpellError wpgc-redundant' style='background: #59c033;'&gt;" +
						item +
						"&lt;/span&gt; ",
						" " + item + " ",
					),
				);
				$( "#content_ifr, #excerpt_ifr" )
				.contents()
				.find( "#tinymce" )
				.html(
					$( "#content_ifr, #excerpt_ifr" )
					.contents()
					.find( "#tinymce" )
					.html()
					.replace(
						' <span class="hiddenSpellError wpgc-redundant" style="background: #59c033;" data-mce-style="background: #59c033;">' +
						item +
						"</span> ",
						" " + item + " ",
					),
				);
			}
		);

		possessive_highlight.forEach(
			function (item) {
				$( ".wp-editor-area#content" ).html(
					$( ".wp-editor-area#content" )
					.html()
					.replace(
						" &lt;span class='hiddenSpellError wpgc-redundant' style='background: #59c033;'&gt;" +
						item +
						"&lt;/span&gt; ",
						" " + item + " ",
					),
				);
				$( "#content_ifr, #excerpt_ifr" )
				.contents()
				.find( "#tinymce" )
				.html(
					$( "#content_ifr, #excerpt_ifr" )
					.contents()
					.find( "#tinymce" )
					.html()
					.replace(
						' <span class="hiddenSpellError wpgc-possessive" style="background: #59c033;" data-mce-style="background: #59c033;">' +
						item +
						"</span> ",
						" " + item + " ",
					),
				);
			}
		);
	}

	/**
	 * Remove hiddenSpellError highlight spans from HTML string (raw and entity-encoded).
	 *
	 * @param {string} content Post HTML.
	 * @return {string}
	 */
	function wpgc_strip_highlight_markup_from_string( content ) {
		if ( ! content || typeof content !== "string" ) {
			return content;
		}
		var prev;
		var re = /<span[^>]*\bhiddenSpellError\b[^>]*>([\s\S]*?)<\/span>/gi;
		do {
			prev    = content;
			content = content.replace( re, "$1" );
		} while ( content !== prev );
		var reEnc = /&lt;span[^&]*\bhiddenSpellError\b[^&]*&gt;([\s\S]*?)&lt;\/span&gt;/gi;
		do {
			prev    = content;
			content = content.replace( reEnc, "$1" );
		} while ( content !== prev );
		return content;
	}

	/**
	 * Strip highlight markup from Classic Editor (TinyMCE iframe + textarea).
	 */
	function wpgc_strip_highlight_markup() {
		$( "#content_ifr, #excerpt_ifr" ).each(
			function () {
				var $tinymce = $( this ).contents().find( "#tinymce" );
				var safety   = 0;
				while ( $tinymce.find( ".hiddenSpellError" ).length && safety < 500 ) {
					$tinymce.find( ".hiddenSpellError" ).first().contents().unwrap();
					safety++;
				}
			}
		);
		if ( typeof tinymce !== "undefined" ) {
			[ "content", "excerpt" ].forEach(
				function ( editorId ) {
					var ed = tinymce.get( editorId );
					if ( ed ) {
						ed.save();
					}
				}
			);
		}
		$( "#content, #excerpt" ).each(
			function () {
				var $el = $( this );
				$el.val( wpgc_strip_highlight_markup_from_string( $el.val() ) );
			}
		);
	}

	var allow_save        = "false";
	var current_highlight = "grammar";
	var html_to_add       = "";
	var word_to_edit;
	var word_check;
	var suggest_split;
	var regex_item;
	var editor;

	function wpgc_hide_dialog() {
		$( ".wpgc-dialog" ).css( "display", "none" );
	}

	function wpgc_dismiss_highlight() {
		word_to_edit.css( "background", "inherit" );
		wpgc_hide_dialog();
	}

	function wpgc_decrement_spelling_count() {
		$( ".wpgc-proofread-stats div" ).each(
			function () {
				var $div = $( this );
				if ( $div.text().indexOf( "Spelling Errors:" ) === -1 ) {
					return;
				}
				var html  = $div.html();
				var match = html.match( /Spelling Errors:<\/strong>\s*(\d+)/ );
				if ( match ) {
					var n = parseInt( match[1], 10 );
					if ( ! isNaN( n ) && n > 0 ) {
						$div.html(
							html.replace(
								match[0],
								"Spelling Errors:</strong> " + ( n - 1 )
							)
						);
					}
				}
			}
		);
	}

	function wpgc_editor_spelling_request( ajaxAction, $link ) {
		var postId =
			wpgcGrammarFramework.postId || $( "#post_ID" ).val() || 0;
		var word = $.trim( word_to_edit.text() );

		$link.css( "pointer-events", "none" );
		$.post(
			wpgcGrammarFramework.ajaxUrl,
			{
				action: ajaxAction,
				nonce: wpgcGrammarFramework.editorSpellingNonce,
				post_id: postId,
				word: word,
			}
		)
			.done(
				function ( response ) {
					if ( response && response.success ) {
						word_to_edit.contents().unwrap();
						if (
							response.data &&
							response.data.message
						) {
							$( ".wpsc-editor-message" ).html(
								response.data.message
							);
						}
						wpgc_decrement_spelling_count();
						wpgc_hide_dialog();
					} else {
						var errMsg =
							response &&
							response.data &&
							response.data.message
								? response.data.message
								: "Request failed.";
						$( ".wpsc-editor-message" ).html( errMsg );
						wpgc_hide_dialog();
					}
				}
			)
			.fail(
				function () {
					$( ".wpsc-editor-message" ).html( "Request failed." );
					wpgc_hide_dialog();
				}
			)
			.always(
				function () {
					$link.css( "pointer-events", "" );
				}
			);
	}

	var wpgc_spelling_suggestion_cache = {};

	function wpgc_decode_editor_text( value ) {
		if (value == null) {
			return value;
		}
		value = String( value );
		value = value.replace( "&eacute;", "é" );
		value = value.replace( "&egrave;", "è" );
		value = value.replace( "&ugrave;", "ù" );
		value = value.replace( "&acirc;", "â" );
		value = value.replace( "&ecirc;", "ê" );
		value = value.replace( "&icirc;", "î" );
		value = value.replace( "&ocirc;", "ô" );
		value = value.replace( "&ucirc;", "û" );
		value = value.replace( "&ccedil;", "ç" );
		value = value.replace( "&euml;", "ë" );
		value = value.replace( "&iuml;", "ï" );
		value = value.replace( "&uuml;", "ü" );
		return value;
	}

	function wpgc_append_suggestion_items( suggestion_text ) {
		if (suggestion_text == null || suggestion_text === "") {
			return;
		}
		if (suggestion_text.includes( "," )) {
			suggest_split = suggestion_text.split( "," );
			suggest_split.forEach(
				function (split_word) {
					html_to_add +=
					"<li><a href='#_' class='wpgc-suggestion'>" +
					split_word +
					"</a></li>";
				}
			);
		} else if (suggestion_text.includes( "/" )) {
			suggest_split = suggestion_text.split( "/" );
			suggest_split.forEach(
				function (split_word) {
					html_to_add +=
					"<li><a href='#_' class='wpgc-suggestion'>" +
					split_word +
					"</a></li>";
				}
			);
		} else {
			html_to_add +=
			"<li><a href='#_' class='wpgc-suggestion'>" +
			suggestion_text +
			"</a></li>";
		}
	}

	function wpgc_bind_dialog_actions() {
		$( ".wpgc-dialog-dismiss" ).click(
			function ( ev ) {
				ev.preventDefault();
				wpgc_dismiss_highlight();
			}
		);

		$( ".wpgc-editor-ignore" ).click(
			function ( ev ) {
				ev.preventDefault();
				wpgc_editor_spelling_request(
					"wpgcx_editor_ignore_word",
					$( this )
				);
			}
		);

		$( ".wpgc-editor-dictionary" ).click(
			function ( ev ) {
				ev.preventDefault();
				wpgc_editor_spelling_request(
					"wpgcx_editor_add_dictionary",
					$( this )
				);
			}
		);

		$( ".wpgc-suggestion" ).click(
			function () {
				if ($( this ).html() == "DELETE") {
					word_to_edit.html( "" );
				} else {
					word_to_edit.html( $( this ).html() );
				}
				word_to_edit.css( "background", "inherit" );
				$( ".wpgc-dialog" ).css( "display", "none" );
			}
		);

		$( ".wpgc-dialog a" ).hover(
			function () {
				$( this ).css( "background-color", "grey" );
			},
			function () {
				$( this ).css( "background-color", "lightgrey" );
			},
		);
	}

	function wpgc_show_error_dialog( e, error_class, is_spelling, spelling_suggestion_text, suggestions ) {
		html_to_add =
		"<li class='wpgc-dialog-error-type'>" + error_class + "</li><hr>";

		if (is_spelling) {
			wpgc_append_suggestion_items( spelling_suggestion_text );
			html_to_add +=
			"<hr><li><a href='#_' class='wpgc-editor-ignore'>Ignore</a></li>";
			html_to_add +=
			"<li><a href='#_' class='wpgc-editor-dictionary'>Add to Dictionary</a></li>";
		} else {
			if (suggestions.length > 1) {
				suggestions.forEach(
					function (suggestion) {
						if (word_check == suggestion[0]) {
							wpgc_append_suggestion_items( suggestion[1] );
						}
					}
				);
			}
			html_to_add +=
			"<hr><li><a href='#_' class='wpgc-dialog-dismiss'>Dismiss</a></li>";
		}

		$( ".wpgc-dialog ul" ).html( html_to_add );
		$( ".wpgc-dialog" ).css( "top", e.pageY + 200 );
		$( ".wpgc-dialog" ).css( "left", e.pageX );
		$( ".wpgc-dialog" ).css( "display", "block" );
		wpgc_bind_dialog_actions();
	}

	function wpgc_set_listeners() {
		window.setTimeout(
			function () {
				var iframe      = $( "#content_ifr, #excerpt_ifr" ).contents();
				var suggestions = wpgcGrammarFramework.suggestions || [];

				iframe.find( ".hiddenSpellError" ).click(
					function (e) {
						var $highlight  = $( this );
						var is_spelling = $highlight.hasClass( "wpgc-spelling" );
						word_to_edit    = $highlight;
						word_check      = $highlight.html();
						var error_class = $highlight.attr( "class" );
						error_class     = error_class.split( " " )[1].split( "-" )[1];
						if (error_class == "complex") {
							error_class = "Complex Expression";
						}
						if (error_class == "passive") {
							error_class = "Passive Voice";
						}
						if (error_class == "redundant") {
							error_class = "Redundant Expression";
						}
						if (error_class == "grammar") {
							error_class = "Grammar";
						}
						if (error_class == "hidden") {
							error_class = "Hidden Verb";
						}
						if (error_class == "possessive") {
							error_class = "Possessive Ending";
						}
						if (error_class == "contraction") {
							error_class = "Contraction";
						}

						if ( ! is_spelling) {
							wpgc_show_error_dialog( e, error_class, false, "", suggestions );
							return;
						}

						var cache_key = $.trim( $highlight.text() );
						if ( Object.prototype.hasOwnProperty.call( wpgc_spelling_suggestion_cache, cache_key ) ) {
							wpgc_show_error_dialog(
								e,
								"spelling",
								true,
								wpgc_spelling_suggestion_cache[ cache_key ],
								suggestions
							);
							return;
						}

						var postId =
							wpgcGrammarFramework.postId || $( "#post_ID" ).val() || 0;
						$.post(
							wpgcGrammarFramework.ajaxUrl,
							{
								action: "wpgcx_editor_spelling_suggestions",
								nonce: wpgcGrammarFramework.editorSpellingNonce,
								post_id: postId,
								word: cache_key,
							}
						)
							.done(
								function ( response ) {
									var suggestion_text = "";
									if ( response && response.success && response.data ) {
										suggestion_text = wpgc_decode_editor_text(
											response.data.suggestions || ""
										);
									}
									wpgc_spelling_suggestion_cache[ cache_key ] = suggestion_text;
									wpgc_show_error_dialog(
										e,
										"spelling",
										true,
										suggestion_text,
										suggestions
									);
								}
							)
							.fail(
								function () {
									wpgc_show_error_dialog( e, "spelling", true, "", suggestions );
								}
							);
					}
				);
			},
			250
		);
	}

	var wpgc_grammar_highlight_selectors = [
		".wpgc-complex",
		".wpgc-contraction",
		".wpgc-grammar",
		".wpgc-hidden",
		".wpgc-passive",
		".wpgc-redundant",
		".wpgc-possessive",
	];

	function wpgc_apply_highlight_background( selector, color ) {
		$( ".wp-editor-area#content" ).contents().find( selector ).css( "background", color );
		$( "#content_ifr, #excerpt_ifr" )
			.contents()
			.find( "#tinymce" )
			.contents()
			.find( selector )
			.css( "background", color );
	}

	/**
	 * Set grammar highlight backgrounds once per class (textarea + TinyMCE).
	 *
	 * @param {string|Object} colorOrMap Single color for all classes, or map of selector to color.
	 */
	function wpgc_set_grammar_highlight_colors( colorOrMap ) {
		var pairs;
		if ( typeof colorOrMap === "string" ) {
			pairs = wpgc_grammar_highlight_selectors.map( function ( sel ) {
				return [ sel, colorOrMap ];
			} );
		} else {
			pairs = wpgc_grammar_highlight_selectors.map( function ( sel ) {
				return [ sel, colorOrMap[ sel ] ];
			} );
		}
		pairs.forEach( function ( pair ) {
			wpgc_apply_highlight_background( pair[ 0 ], pair[ 1 ] );
		} );
	}

	function wpgc_set_spelling_highlight_color( color ) {
		wpgc_apply_highlight_background( ".wpgc-spelling", color );
	}

	$( document ).ready(
		function () {
			// Get data from localized script
			var spelling_highlight     = wpgcGrammarFramework.spellingHighlight || [];
			var complex_highlight      = wpgcGrammarFramework.complexHighlight || [];
			var contractions_highlight =
			wpgcGrammarFramework.contractionsHighlight || [];
			var grammar_highlight      = wpgcGrammarFramework.grammarHighlight || [];
			var hidden_highlight       = wpgcGrammarFramework.hiddenHighlight || [];
			var passive_highlight      = wpgcGrammarFramework.passiveHighlight || [];
			var possessive_highlight   = wpgcGrammarFramework.possessiveHighlight || [];
			var redundant_highlight    = wpgcGrammarFramework.redundantHighlight || [];
			var suggestions            = wpgcGrammarFramework.suggestions || [];
			var spellcheck             = wpgcGrammarFramework.spellcheck || false;
			var builder_check          = wpgcGrammarFramework.builderCheck || "";

			$( ".wp-editor-area#content" ).on(
				"change",
				function (event) {
					window.addEventListener(
						"beforeunload",
						function (event) {
							event.returnValue = "Are you sure you want to continue?";
						}
					);
				}
			);

			// Process spelling highlights - replace HTML entities
			for (var x = 0; x < spelling_highlight.length; x++) {
					spelling_highlight[x] = spelling_highlight[x].replace( "&eacute;", "é" );
					spelling_highlight[x] = spelling_highlight[x].replace( "&egrave;", "è" );
					spelling_highlight[x] = spelling_highlight[x].replace( "&ugrave;", "ù" );
					spelling_highlight[x] = spelling_highlight[x].replace( "&acirc;", "â" );
					spelling_highlight[x] = spelling_highlight[x].replace( "&ecirc;", "ê" );
					spelling_highlight[x] = spelling_highlight[x].replace( "&icirc;", "î" );
					spelling_highlight[x] = spelling_highlight[x].replace( "&ocirc;", "ô" );
					spelling_highlight[x] = spelling_highlight[x].replace( "&ucirc;", "û" );
					spelling_highlight[x] = spelling_highlight[x].replace( "&ccedil;", "ç" );
					spelling_highlight[x] = spelling_highlight[x].replace( "&euml;", "ë" );
					spelling_highlight[x] = spelling_highlight[x].replace( "&iuml;", "ï" );
					spelling_highlight[x] = spelling_highlight[x].replace( "&uuml;", "ü" );
					spelling_highlight[x] = spelling_highlight[x].replace( ">", "&gt;" );
					spelling_highlight[x] = spelling_highlight[x].replace( "<", "&lt;" );
			}

			// Process suggestions - replace HTML entities
			for (x = 0; x < suggestions.length; x++) {
				for (var y = 0; y < suggestions[x].length; y++) {
					if (suggestions[x][y] != null) {
						suggestions[x][y] = suggestions[x][y].replace( "&eacute;", "é" );
						suggestions[x][y] = suggestions[x][y].replace( "&egrave;", "è" );
						suggestions[x][y] = suggestions[x][y].replace( "&ugrave;", "ù" );
						suggestions[x][y] = suggestions[x][y].replace( "&acirc;", "â" );
						suggestions[x][y] = suggestions[x][y].replace( "&ecirc;", "ê" );
						suggestions[x][y] = suggestions[x][y].replace( "&icirc;", "î" );
						suggestions[x][y] = suggestions[x][y].replace( "&ocirc;", "ô" );
						suggestions[x][y] = suggestions[x][y].replace( "&ucirc;", "û" );
						suggestions[x][y] = suggestions[x][y].replace( "&ccedil;", "ç" );
						suggestions[x][y] = suggestions[x][y].replace( "&euml;", "ë" );
						suggestions[x][y] = suggestions[x][y].replace( "&iuml;", "ï" );
						suggestions[x][y] = suggestions[x][y].replace( "&uuml;", "ü" );
					}
				}
			}

			if (typeof $( ".wp-editor-area#content" ).html() === "undefined") {
				return;
			}
			var html_check  = new RegExp( "<(?!.*>)", "gim" );
			var html_result = $( ".wp-editor-area#content" ).html().match( html_check );
			if (html_result != null) {
				$( ".wpsc-editor-message" ).html(
					"Invalid HTML detected on page. Please fix the HTML in order to see proofreading highlights",
				);
				return;
			}
			html_check  = new RegExp( "&lt;(?!.*&gt;)", "gim" );
			html_result = $( ".wp-editor-area#content" ).html().match( html_check );
			if (html_result != null) {
				$( ".wpsc-editor-message" ).html(
					"Invalid HTML detected on page. Please fix the HTML in order to see proofreading highlights",
				);
				return;
			}

			if (builder_check != "Divi") {
				if ($( "#wp-content-wrap" ).hasClass( "tmce-active" )) {
					wpgc_when_tinymce_ready(
						function () {
							if (spellcheck == true) {
								current_highlight = "spelling";
										spelling_highlight.forEach(
											function (item) {
												regex_item  = wpscx_create_regex( item );
												var str_rep = item.replace( /\\(.)/gm, "$1" );
												$( ".wp-editor-area#content" ).html(
													$( ".wp-editor-area#content" )
													.html()
													.replace(
														regex_item,
														"<span class='hiddenSpellError wpgc-spelling' style='background: #FFC0C0;'>" +
														str_rep +
														"</span>",
													),
												);
													$( "#content_ifr, #excerpt_ifr" )
													.contents()
													.find( "#tinymce" )
													.html(
														$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html()
														.replace(
															regex_item,
															"<span class='hiddenSpellError wpgc-spelling' style='background: #FFC0C0;'>" +
															str_rep +
															"</span>",
														),
													);
											}
										);

										complex_highlight.forEach(
											function (item) {
												regex_item = wpscx_create_regex( item );
												$( ".wp-editor-area#content" ).html(
													$( ".wp-editor-area#content" )
													.html()
													.replace(
														regex_item,
														"<span class='hiddenSpellError wpgc-complex' style='background: inherit'>" +
														item +
														"</span>",
													),
												);
														$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html(
															$( "#content_ifr, #excerpt_ifr" )
															.contents()
															.find( "#tinymce" )
															.html()
															.replace(
																regex_item,
																"<span class='hiddenSpellError wpgc-complex' style='background: inherit'>" +
																item +
																"</span>",
															),
														);
											}
										);

										contractions_highlight.forEach(
											function (item) {
												regex_item = wpscx_create_regex( item );
												$( ".wp-editor-area#content" ).html(
													$( ".wp-editor-area#content" )
													.html()
													.replace(
														regex_item,
														"<span class='hiddenSpellError wpgc-contraction' style='background: inherit'>" +
														item +
														"</span>",
													),
												);
														$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html(
															$( "#content_ifr, #excerpt_ifr" )
															.contents()
															.find( "#tinymce" )
															.html()
															.replace(
																regex_item,
																"<span class='hiddenSpellError wpgc-contraction' style='background: inherit'>" +
																item +
																"</span>",
															),
														);
											}
										);

										grammar_highlight.forEach(
											function (item) {
												regex_item = wpscx_create_regex( item );
												$( ".wp-editor-area#content" ).html(
													$( ".wp-editor-area#content" )
													.html()
													.replace(
														regex_item,
														"<span class='hiddenSpellError wpgc-grammar' style='background: inherit'>" +
														item +
														"</span>",
													),
												);
														$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html(
															$( "#content_ifr, #excerpt_ifr" )
															.contents()
															.find( "#tinymce" )
															.html()
															.replace(
																regex_item,
																"<span class='hiddenSpellError wpgc-grammar' style='background: inherit'>" +
																item +
																"</span>",
															),
														);
											}
										);

										hidden_highlight.forEach(
											function (item) {
												regex_item = wpscx_create_regex( item );
												$( ".wp-editor-area#content" ).html(
													$( ".wp-editor-area#content" )
													.html()
													.replace(
														regex_item,
														"<span class='hiddenSpellError wpgc-hidden' style='background: inherit'>" +
														item +
														"</span>",
													),
												);
														$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html(
															$( "#content_ifr, #excerpt_ifr" )
															.contents()
															.find( "#tinymce" )
															.html()
															.replace(
																regex_item,
																"<span class='hiddenSpellError wpgc-hidden' style='background: inherit'>" +
																item +
																"</span>",
															),
														);
											}
										);

										passive_highlight.forEach(
											function (item) {
												regex_item = wpscx_create_regex( item );
												$( ".wp-editor-area#content" ).html(
													$( ".wp-editor-area#content" )
													.html()
													.replace(
														regex_item,
														"<span class='hiddenSpellError wpgc-passive' style='background: inherit'>" +
														item +
														"</span>",
													),
												);
														$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html(
															$( "#content_ifr, #excerpt_ifr" )
															.contents()
															.find( "#tinymce" )
															.html()
															.replace(
																regex_item,
																"<span class='hiddenSpellError wpgc-passive' style='background: inherit;'>" +
																item +
																"</span>",
															),
														);
											}
										);

										redundant_highlight.forEach(
											function (item) {
												regex_item = wpscx_create_regex( item );
												$( ".wp-editor-area#content" ).html(
													$( ".wp-editor-area#content" )
													.html()
													.replace(
														regex_item,
														"<span class='hiddenSpellError wpgc-redundant' style='background: inherit'>" +
														item +
														"</span>",
													),
												);
														$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html(
															$( "#content_ifr, #excerpt_ifr" )
															.contents()
															.find( "#tinymce" )
															.html()
															.replace(
																regex_item,
																"<span class='hiddenSpellError wpgc-redundant' style='background: inherit;'>" +
																item +
																"</span>",
															),
														);
											}
										);

										possessive_highlight.forEach(
											function (item) {
												regex_item = wpscx_create_regex( item );
												$( ".wp-editor-area#content" ).html(
													$( ".wp-editor-area#content" )
													.html()
													.replace(
														regex_item,
														"<span class='hiddenSpellError wpgc-possessive' style='background: inherit'>" +
														item +
														"</span>",
													),
												);
														$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html(
															$( "#content_ifr, #excerpt_ifr" )
															.contents()
															.find( "#tinymce" )
															.html()
															.replace(
																regex_item,
																"<span class='hiddenSpellError wpgc-possessive' style='background: inherit;'>" +
																item +
																"</span>",
															),
														);
											}
										);
										wpgc_set_listeners();
							} else {
										complex_highlight.forEach(
											function (item) {
												regex_item = wpscx_create_regex( item );
												$( ".wp-editor-area#content" ).html(
													$( ".wp-editor-area#content" )
													.html()
													.replace(
														regex_item,
														"<span class='hiddenSpellError wpgc-complex' style='background: #a3c5ff;'>" +
														item +
														"</span>",
													),
												);
												$( "#content_ifr, #excerpt_ifr" )
													.contents()
													.find( "#tinymce" )
													.html(
														$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html()
														.replace(
															regex_item,
															"<span class='hiddenSpellError wpgc-complex' style='background: #a3c5ff;'>" +
															item +
															"</span>",
														),
													);
											}
										);

										contractions_highlight.forEach(
											function (item) {
													regex_item = wpscx_create_regex( item );
													$( ".wp-editor-area#content" ).html(
														$( ".wp-editor-area#content" )
														.html()
														.replace(
															regex_item,
															"<span class='hiddenSpellError wpgc-contraction' style='background: #59c033;'>" +
															item +
															"</span>",
														),
													);
													$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html(
															$( "#content_ifr, #excerpt_ifr" )
															.contents()
															.find( "#tinymce" )
															.html()
															.replace(
																regex_item,
																"<span class='hiddenSpellError wpgc-contraction' style='background: #59c033;'>" +
																item +
																"</span>",
															),
														);
											}
										);

										grammar_highlight.forEach(
											function (item) {
													regex_item = wpscx_create_regex( item );
													$( ".wp-editor-area#content" ).html(
														$( ".wp-editor-area#content" )
														.html()
														.replace(
															regex_item,
															"<span class='hiddenSpellError wpgc-grammar' style='background: #59c033;'>" +
															item +
															"</span>",
														),
													);
													$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html(
															$( "#content_ifr, #excerpt_ifr" )
															.contents()
															.find( "#tinymce" )
															.html()
															.replace(
																regex_item,
																"<span class='hiddenSpellError wpgc-grammar' style='background: #59c033;'>" +
																item +
																"</span>",
															),
														);
											}
										);

										hidden_highlight.forEach(
											function (item) {
													regex_item = wpscx_create_regex( item );
													$( ".wp-editor-area#content" ).html(
														$( ".wp-editor-area#content" )
														.html()
														.replace(
															regex_item,
															"<span class='hiddenSpellError wpgc-hidden' style='background: #59c033;'>" +
															item +
															"</span>",
														),
													);
													$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html(
															$( "#content_ifr, #excerpt_ifr" )
															.contents()
															.find( "#tinymce" )
															.html()
															.replace(
																regex_item,
																"<span class='hiddenSpellError wpgc-hidden' style='background: #59c033;'>" +
																item +
																"</span>",
															),
														);
											}
										);

										passive_highlight.forEach(
											function (item) {
													regex_item = wpscx_create_regex( item );
													$( ".wp-editor-area#content" ).html(
														$( ".wp-editor-area#content" )
														.html()
														.replace(
															regex_item,
															"<span class='hiddenSpellError wpgc-passive' style='background: #59c033;'>" +
															item +
															"</span>",
														),
													);
													$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html(
															$( "#content_ifr, #excerpt_ifr" )
															.contents()
															.find( "#tinymce" )
															.html()
															.replace(
																regex_item,
																"<span class='hiddenSpellError wpgc-passive' style='background: #59c033;'>" +
																item +
																"</span>",
															),
														);
											}
										);

										redundant_highlight.forEach(
											function (item) {
													regex_item = wpscx_create_regex( item );
													$( ".wp-editor-area#content" ).html(
														$( ".wp-editor-area#content" )
														.html()
														.replace(
															regex_item,
															"<span class='hiddenSpellError wpgc-redundant' style='background: #59c033;'>" +
															item +
															"</span>",
														),
													);
													$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html(
															$( "#content_ifr, #excerpt_ifr" )
															.contents()
															.find( "#tinymce" )
															.html()
															.replace(
																regex_item,
																"<span class='hiddenSpellError wpgc-redundant' style='background: #59c033;'>" +
																item +
																"</span>",
															),
														);
											}
										);

										possessive_highlight.forEach(
											function (item) {
													regex_item = wpscx_create_regex( item );
													$( ".wp-editor-area#content" ).html(
														$( ".wp-editor-area#content" )
														.html()
														.replace(
															regex_item,
															"<span class='hiddenSpellError wpgc-possessive' style='background: #59c033;'>" +
															item +
															"</span>",
														),
													);
													$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html(
															$( "#content_ifr, #excerpt_ifr" )
															.contents()
															.find( "#tinymce" )
															.html()
															.replace(
																regex_item,
																"<span class='hiddenSpellError wpgc-possessive' style='background: #59c033;'>" +
																item +
																"</span>",
															),
														);
											}
										);

										spelling_highlight.forEach(
											function (item) {
													regex_item  = wpscx_create_regex( item );
													var str_rep = item.replace( /\\(.)/gm, "$1" );
													$( ".wp-editor-area#content" ).html(
														$( ".wp-editor-area#content" )
														.html()
														.replace(
															regex_item,
															"<span class='hiddenSpellError wpgc-spelling' style='background: inherit;'>" +
															str_rep +
															"</span>",
														),
													);
													$( "#content_ifr, #excerpt_ifr" )
														.contents()
														.find( "#tinymce" )
														.html(
															$( "#content_ifr, #excerpt_ifr" )
															.contents()
															.find( "#tinymce" )
															.html()
															.replace(
																regex_item,
																"<span class='hiddenSpellError wpgc-spelling' style='background: inherit;'>" +
																str_rep +
																"</span>",
															),
														);
											}
										);
										wpgc_set_listeners();
							}
						}
					);
				}
			}

			// Button click handlers
			$( ".wpgc-scan-page" ).click(
				function () {
					var scanUrl = wpgcGrammarFramework.scanPageUrl || "";
					if (scanUrl) {
						window.location.href = scanUrl + "&wpgc-scan-page=Spell Check";
					}
				}
			);

			$( ".wpgc-scan-page-grammar" ).click(
				function () {
					var scanUrl = wpgcGrammarFramework.scanPageUrl || "";
					if (scanUrl) {
						window.location.href = scanUrl + "&wpgc-scan-page=Gramme Check";
					}
				}
			);

			$( "#publishing-action .button" ).click(
				function () {
					wpgc_strip_highlight_markup();
				}
			);

			$( "#save-action .button" ).click(
				function () {
					wpgc_strip_highlight_markup();
				}
			);

			$( ".switch-html, #content-html" ).click(
				function () {
					wpgc_strip_highlight_markup();
				}
			);

			$( document ).on(
				"before-autosave",
				function ( e, postData ) {
					if ( postData && typeof postData.content === "string" ) {
						postData.content = wpgc_strip_highlight_markup_from_string( postData.content );
					}
				}
			);

			$( "#content-tmce" ).click(
				function () {
					allow_save = "false";
					wpgc_set_listeners();
				}
			);

			$( ".wpgc-spelling-highlight" ).click(
				function () {
					if (current_highlight == "spelling") {
						wpgc_set_spelling_highlight_color( "inherit" );
						current_highlight = "none";
						allow_save        = true;
					} else {
						if (current_highlight == "grammar") {
							wpgc_set_grammar_highlight_colors( "inherit" );
						}
						wpgc_set_spelling_highlight_color( "#FFC0C0" );
						current_highlight = "spelling";
						allow_save        = "false";
					}
					wpgc_set_listeners();
				}
			);

			$( ".wpgc-grammar-highlight" ).click(
				function () {
					if (current_highlight == "grammar") {
						wpgc_set_grammar_highlight_colors( "inherit" );
						allow_save        = "true";
						current_highlight = "none";
					} else {
						if (current_highlight == "spelling") {
							wpgc_set_spelling_highlight_color( "inherit" );
						}
						wpgc_set_grammar_highlight_colors( {
							".wpgc-complex": "#a3c5ff",
							".wpgc-contraction": "#59c033",
							".wpgc-grammar": "#59c033",
							".wpgc-hidden": "#59c033",
							".wpgc-passive": "#59c033",
							".wpgc-redundant": "#59c033",
							".wpgc-possessive": "#59c033",
						} );
						allow_save        = "false";
						current_highlight = "grammar";
					}
				}
			);

			wpgc_when_tinymce_ready(
				function () {
					var iframe = $( "#content_ifr, #excerpt_ifr" ).contents();

					wpgc_set_listeners();

					iframe.on(
						"change",
						function () {
							wpgc_set_listeners();
						}
					);

					$( ".wpgc-complex-highlight" ).click(
						function () {
							wpgcx_clear_results();
							complex_highlight.forEach(
								function (item) {
									$( ".wp-editor-area#content" ).html(
										$( ".wp-editor-area#content" )
										.html()
										.replace(
											" " + item + " ",
											" &lt;span class='hiddenSpellError wpgc-complex' style='background: #59c033;'&gt;" +
											item +
											"&lt;/span&gt;",
										),
									);
									$( "#content_ifr, #excerpt_ifr" )
									.contents()
									.find( "#tinymce" )
									.html(
										$( "#content_ifr, #excerpt_ifr" )
										.contents()
										.find( "#tinymce" )
										.html()
										.replace(
											" " + item + " ",
											'<span class="hiddenSpellError wpgc-complex" style="background: #a3c5ff;" data-mce-style="background: #a3c5ff;">' +
											item +
											"</span> ",
										),
									);
								}
							);
							wpgc_set_listeners();
						}
					);

					$( ".wpgc-contraction-highlight" ).click(
						function () {
							wpgcx_clear_results();
							contractions_highlight.forEach(
								function (item) {
									$( ".wp-editor-area#content" ).html(
										$( ".wp-editor-area#content" )
										.html()
										.replace(
											" " + item + " ",
											" &lt;span class='hiddenSpellError wpgc-contraction' style='background: #59c033;'&gt;" +
											item +
											"&lt;/span&gt;",
										),
									);
									$( "#content_ifr, #excerpt_ifr" )
									.contents()
									.find( "#tinymce" )
									.html(
										$( "#content_ifr, #excerpt_ifr" )
										.contents()
										.find( "#tinymce" )
										.html()
										.replace(
											" " + item + " ",
											'<span class="hiddenSpellError wpgc-contraction" style="background: #59c033;" data-mce-style="background: #59c033;">' +
											item +
											"</span> ",
										),
									);
								}
							);
							wpgc_set_listeners();
						}
					);

					$( ".wpgc-grammar-highlight" ).click(
						function () {
							wpgcx_clear_results();
							grammar_highlight.forEach(
								function (item) {
									$( ".wp-editor-area#content" ).html(
										$( ".wp-editor-area#content" )
										.html()
										.replace(
											" " + item + " ",
											" &lt;span class='hiddenSpellError wpgc-grammar' style='background: #59c033;'&gt;" +
											item +
											"&lt;/span&gt;",
										),
									);
									$( "#content_ifr, #excerpt_ifr" )
									.contents()
									.find( "#tinymce" )
									.html(
										$( "#content_ifr, #excerpt_ifr" )
										.contents()
										.find( "#tinymce" )
										.html()
										.replace(
											" " + item + " ",
											'<span class="hiddenSpellError wpgc-grammar" style="background: #59c033;" data-mce-style="background: #59c033;">' +
											item +
											"</span> ",
										),
									);
								}
							);
							wpgc_set_listeners();
						}
					);

					$( ".wpgc-hidden-highlight" ).click(
						function () {
							wpgcx_clear_results();
							hidden_highlight.forEach(
								function (item) {
									$( ".wp-editor-area#content" ).html(
										$( ".wp-editor-area#content" )
										.html()
										.replace(
											" " + item + " ",
											" &lt;span class='hiddenSpellError wpgc-hidden' style='background: #59c033;'&gt;" +
											item +
											"&lt;/span&gt; ",
										),
									);
									$( "#content_ifr, #excerpt_ifr" )
									.contents()
									.find( "#tinymce" )
									.html(
										$( "#content_ifr, #excerpt_ifr" )
										.contents()
										.find( "#tinymce" )
										.html()
										.replace(
											" " + item + " ",
											' <span class="hiddenSpellError wpgc-hidden" style="background: #59c033;" data-mce-style="background: #59c033;">' +
											item +
											"</span> ",
										),
									);
								}
							);
							wpgc_set_listeners();
						}
					);

					$( ".wpgc-passive-highlight" ).click(
						function () {
							wpgcx_clear_results();
							passive_highlight.forEach(
								function (item) {
									$( ".wp-editor-area#content" ).html(
										$( ".wp-editor-area#content" )
										.html()
										.replace(
											" " + item + " ",
											" &lt;span class='hiddenSpellError wpgc-passive' style='background: #59c033;'&gt;" +
											item +
											"&lt;/span&gt;",
										),
									);
									$( "#content_ifr, #excerpt_ifr" )
									.contents()
									.find( "#tinymce" )
									.html(
										$( "#content_ifr, #excerpt_ifr" )
										.contents()
										.find( "#tinymce" )
										.html()
										.replace(
											" " + item + " ",
											'<span class="hiddenSpellError wpgc-passive" style="background: #59c033;" data-mce-style="background: #59c033;">' +
											item +
											"</span> ",
										),
									);
								}
							);
							wpgc_set_listeners();
						}
					);

					$( ".wpgc-redundant-highlight" ).click(
						function () {
							wpgcx_clear_results();
							redundant_highlight.forEach(
								function (item) {
									$( ".wp-editor-area#content" ).html(
										$( ".wp-editor-area#content" )
										.html()
										.replace(
											" " + item + " ",
											" &lt;span class='hiddenSpellError wpgc-redundant' style='background: #59c033;'&gt; " +
											item +
											"&lt;/span&gt;",
										),
									);
									$( "#content_ifr, #excerpt_ifr" )
									.contents()
									.find( "#tinymce" )
									.html(
										$( "#content_ifr, #excerpt_ifr" )
										.contents()
										.find( "#tinymce" )
										.html()
										.replace(
											" " + item + " ",
											' <span class="hiddenSpellError wpgc-redundant" style="background: #59c033;" data-mce-style="background: #59c033;">' +
											item +
											"</span> ",
										),
									);
								}
							);
							wpgc_set_listeners();
						}
					);

					$( ".wpgc-possessive-highlight" ).click(
						function () {
							wpgcx_clear_results();
							possessive_highlight.forEach(
								function (item) {
									$( ".wp-editor-area#content" ).html(
										$( ".wp-editor-area#content" )
										.html()
										.replace(
											" " + item + " ",
											" &lt;span class='hiddenSpellError wpgc-redundant' style='background: #59c033;'&gt;" +
											item +
											"&lt;/span&gt;",
										),
									);
									$( "#content_ifr, #excerpt_ifr" )
									.contents()
									.find( "#tinymce" )
									.html(
										$( "#content_ifr, #excerpt_ifr" )
										.contents()
										.find( "#tinymce" )
										.html()
										.replace(
											" " + item + " ",
											'<span class="hiddenSpellError wpgc-possessive" style="background: #59c033;" data-mce-style="background: #59c033;">' +
											item +
											"</span> ",
										),
									);
								}
							);
							wpgc_set_listeners();
						}
					);

					$( "#content_ifr, #excerpt_ifr" )
					.contents()
					.find( "#tinymce" )
					.click(
						function (e) {
							if ( ! $( e.target ).closest( ".hiddenSpellError" ).length) {
								$( ".wpgc-dialog" ).css( "display", "none" );
							}
						}
					);
				}
			);
		}
	);

	$( document ).click(
		function (e) {
			if ( ! $( e.target ).closest( ".wpgc-dialog" ).length) {
				$( ".wpgc-dialog" ).css( "display", "none" );
			}
		}
	);
})( jQuery );
