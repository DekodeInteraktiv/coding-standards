<?php
/**
 * Sniff: UrlAttributeEscaping
 *
 * Requires esc_url() for a value printed into an HTML attribute that holds a
 * URL. Other escaping functions let a javascript: link through, and
 * esc_url_raw() lets the value out of the attribute.
 *
 * @package DekodeSecurity
 */

declare( strict_types = 1 );

namespace DekodeSecurity\Sniffs\Output;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Class UrlAttributeEscapingSniff
 */
final class UrlAttributeEscapingSniff implements Sniff {

	private const WRONG_FUNCTIONS = [
		'esc_attr',
		'esc_html',
		'esc_js',
		'esc_textarea',
		'sanitize_text_field',
		'wp_kses',
		'wp_kses_data',
		'wp_kses_post',
		'wp_strip_all_tags',
	];

	private const RAW_FUNCTIONS = [
		'esc_url_raw',
		'sanitize_url',
	];

	private const QUOTE_ENCODING_FUNCTIONS = [
		'esc_attr',
		'esc_html',
		'esc_textarea',
	];

	/**
	 * Registers the tokens that this sniff wants to listen for.
	 *
	 * @return array<int|string>
	 */
	public function register(): array {
		return [ T_STRING ];
	}

	/**
	 * Processes this sniff, when one of its tokens is encountered.
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $stack_ptr  The position of the current token.
	 */
	public function process( File $phpcs_file, $stack_ptr ): void {
		$tokens    = $phpcs_file->getTokens();
		$function  = \strtolower( $tokens[ $stack_ptr ]['content'] );
		$unencoded = \in_array( $function, self::RAW_FUNCTIONS, true );
		if ( ! $unencoded && ! \in_array( $function, self::WRONG_FUNCTIONS, true ) ) {
			return;
		}

		$opener = $phpcs_file->findNext( Tokens::$emptyTokens, $stack_ptr + 1, null, true );
		if ( false === $opener || T_OPEN_PARENTHESIS !== $tokens[ $opener ]['code'] ) {
			return;
		}

		$argument = $phpcs_file->findNext( \array_merge( Tokens::$emptyTokens, [ T_NS_SEPARATOR ] ), $opener + 1, null, true );
		if ( false === $argument ) {
			return;
		}

		$inner   = \strtolower( $tokens[ $argument ]['content'] );
		$printed = $function . '()';

		if ( ! $unencoded ) {
			if ( T_CONSTANT_ENCAPSED_STRING === $tokens[ $argument ]['code'] ) {
				return;
			}

			$inner_is_raw = \in_array( $inner, self::RAW_FUNCTIONS, true );
			if ( $inner_is_raw || 'esc_url' === $inner ) {
				// esc_js() turns the quote that esc_url() encoded back into a quote. The quote that esc_url_raw() leaves is encoded by few functions.
				$unencoded = $inner_is_raw ? ! \in_array( $function, self::QUOTE_ENCODING_FUNCTIONS, true ) : 'esc_js' === $function;
				if ( ! $unencoded ) {
					return;
				}

				$printed = $function . '( ' . $inner . '() )';
			}
		}

		$prev = $phpcs_file->findPrevious( \array_merge( Tokens::$emptyTokens, [ T_NS_SEPARATOR ] ), $stack_ptr - 1, null, true );
		$html = null;

		if ( T_STRING_CONCAT === $tokens[ $prev ]['code'] ) {
			$string = $phpcs_file->findPrevious( Tokens::$emptyTokens, $prev - 1, null, true );
			if ( \in_array( $tokens[ $string ]['code'], [ T_CONSTANT_ENCAPSED_STRING, T_DOUBLE_QUOTED_STRING ], true ) ) {
				$html = \substr( $tokens[ $string ]['content'], 0, -1 );
			}
		} elseif ( \in_array( $tokens[ $prev ]['code'], [ T_ECHO, T_PRINT, T_OPEN_TAG_WITH_ECHO ], true ) ) {
			$open_tag = T_OPEN_TAG_WITH_ECHO === $tokens[ $prev ]['code'] ? $prev : $phpcs_file->findPrevious( Tokens::$emptyTokens, $prev - 1, null, true );
			if ( $open_tag > 0 && \in_array( $tokens[ $open_tag ]['code'], [ T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO ], true ) && T_INLINE_HTML === $tokens[ $open_tag - 1 ]['code'] ) {
				$html = $tokens[ $open_tag - 1 ]['content'];
			}
		}

		if ( null === $html || ! \preg_match( '/(?:^|[\s"\'<:])(href|src|action|formaction|poster)\s*=\s*\\\\?["\']$/i', $html, $matches ) ) {
			return;
		}

		if ( $unencoded ) {
			$phpcs_file->addError(
				'The %1$s attribute is printed with %2$s, which does not encode a single quote, so the value can end a single-quoted attribute and add its own. Use esc_url() to print a URL.',
				$stack_ptr,
				'UnencodedQuote',
				[ \strtolower( $matches[1] ), $printed ]
			);
			return;
		}

		$phpcs_file->addError(
			'The %1$s attribute holds a URL, and %2$s does not check one: a javascript: link passes it. Use esc_url().',
			$stack_ptr,
			'WrongFunction',
			[ \strtolower( $matches[1] ), $printed ]
		);
	}
}
