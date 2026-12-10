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
			if ( $this->starts_with_literal( $phpcs_file, $argument ) ) {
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

		if ( T_STRING_CONCAT === $tokens[ $prev ]['code'] || $this->is_echo_comma( $phpcs_file, $prev ) ) {
			$string = $phpcs_file->findPrevious( Tokens::$emptyTokens, $prev - 1, null, true );
			if ( \in_array( $tokens[ $string ]['code'], [ T_CONSTANT_ENCAPSED_STRING, T_DOUBLE_QUOTED_STRING ], true ) ) {
				$html = \substr( $tokens[ $string ]['content'], 0, -1 );
			}
		} elseif ( \in_array( $tokens[ $prev ]['code'], [ T_ECHO, T_PRINT, T_OPEN_TAG_WITH_ECHO ], true ) ) {
			$open_tag = T_OPEN_TAG_WITH_ECHO === $tokens[ $prev ]['code'] ? $prev : $phpcs_file->findPrevious( Tokens::$emptyTokens, $prev - 1, null, true );
			if ( $open_tag > 0 && \in_array( $tokens[ $open_tag ]['code'], [ T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO ], true ) && T_INLINE_HTML === $tokens[ $open_tag - 1 ]['code'] ) {
				$html = $this->get_html_before( $phpcs_file, $open_tag );
			}
		}

		// A colon before the name is a Vue or Alpine binding, which holds JavaScript, unless it is xlink:href.
		if ( null === $html
			|| ! \preg_match( '/(?:^|[\s"\'<]|xlink:)(href|src|action|formaction|poster)\s*=\s*\\\\?(["\'])$/i', $html, $matches )
			|| $this->is_script( $html )
		) {
			return;
		}

		if ( $unencoded ) {
			// A double quote is stripped by esc_url_raw() and encoded by esc_js(), so only a single-quoted attribute is open.
			if ( "'" !== $matches[2] ) {
				return;
			}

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

	/**
	 * Check whether an argument starts with literal text, so the code sets the start of the URL.
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $argument   The first token of the argument.
	 */
	private function starts_with_literal( File $phpcs_file, int $argument ): bool {
		$tokens  = $phpcs_file->getTokens();
		$content = $tokens[ $argument ]['content'];
		$literal = T_CONSTANT_ENCAPSED_STRING === $tokens[ $argument ]['code']
			? \strlen( $content ) > 2
			: T_DOUBLE_QUOTED_STRING === $tokens[ $argument ]['code'] && ! \preg_match( '/^"(?:\$|\{\$)/', $content );
		if ( ! $literal ) {
			return false;
		}

		// A literal that is compared, or the condition of a ternary, is not printed.
		$next = $phpcs_file->findNext( Tokens::$emptyTokens, $argument + 1, null, true );

		return \in_array( $tokens[ $next ]['code'], [ T_STRING_CONCAT, T_COMMA, T_CLOSE_PARENTHESIS ], true );
	}

	/**
	 * Check whether a token is a comma between the values of an echo statement.
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $ptr        The position of the token.
	 */
	private function is_echo_comma( File $phpcs_file, int $ptr ): bool {
		$tokens = $phpcs_file->getTokens();
		if ( T_COMMA !== $tokens[ $ptr ]['code'] ) {
			return false;
		}

		$statement = $phpcs_file->findPrevious( [ T_ECHO, T_OPEN_TAG_WITH_ECHO, T_OPEN_TAG, T_SEMICOLON, T_OPEN_CURLY_BRACKET, T_CLOSE_CURLY_BRACKET ], $ptr - 1 );

		return false !== $statement
			&& \in_array( $tokens[ $statement ]['code'], [ T_ECHO, T_OPEN_TAG_WITH_ECHO ], true )
			&& ( $tokens[ $statement ]['nested_parenthesis'] ?? [] ) === ( $tokens[ $ptr ]['nested_parenthesis'] ?? [] );
	}

	/**
	 * Get the HTML before a PHP open tag, back to the last script tag, which tells whether the value is printed into a script.
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $open_tag   The position of the open tag.
	 */
	private function get_html_before( File $phpcs_file, int $open_tag ): string {
		$tokens = $phpcs_file->getTokens();
		$script = $open_tag - 1;
		while ( $script >= 0 && ( T_INLINE_HTML !== $tokens[ $script ]['code'] || ! \preg_match( '/<\/?script\b/i', $tokens[ $script ]['content'] ) ) ) {
			--$script;
		}

		if ( $script < 0 ) {
			return $tokens[ $open_tag - 1 ]['content'];
		}

		$html = '';
		for ( $ptr = $script; $ptr < $open_tag; $ptr++ ) {
			if ( T_INLINE_HTML === $tokens[ $ptr ]['code'] ) {
				$html .= $tokens[ $ptr ]['content'];
			}
		}

		return $html;
	}

	/**
	 * Check whether text ends inside a script, where a name such as src is a JavaScript variable.
	 *
	 * @param string $html The HTML or the string before the printed value.
	 */
	private function is_script( string $html ): bool {
		if ( \preg_match( '/\b(?:var|let|const)\s+[\w$]+\s*=\s*\\\\?["\']$/', $html ) ) {
			return true;
		}

		// The last script tag is an open tag that has ended, so a tag such as <script src=""> is not taken for script.
		return 1 === \preg_match( '/^.*<(\/?)script\b[^>]*(>?)/is', $html, $matches ) && '' === $matches[1] && '>' === $matches[2];
	}
}
