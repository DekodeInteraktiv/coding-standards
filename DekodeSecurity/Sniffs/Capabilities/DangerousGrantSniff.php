<?php
/**
 * Sniff: DangerousGrant
 *
 * Reports code that hands out the unfiltered_html or unfiltered_upload
 * capability, that defines ALLOW_UNFILTERED_UPLOADS, or that allows SVG
 * uploads.
 *
 * @package DekodeSecurity
 */

declare( strict_types = 1 );

namespace DekodeSecurity\Sniffs\Capabilities;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Conditions;
use PHPCSUtils\Utils\PassedParameters;
use PHPCSUtils\Utils\TextStrings;

/**
 * Class DangerousGrantSniff
 */
final class DangerousGrantSniff implements Sniff {

	private const SAFE_FUNCTIONS = [
		'author_can',
		'current_user_can',
		'current_user_can_for_blog',
		'current_user_can_for_site',
		'has_cap',
		'remove_cap',
		'user_can',
		'user_can_for_site',
	];

	/**
	 * Registers the tokens that this sniff wants to listen for.
	 *
	 * @return array<int|string>
	 */
	public function register(): array {
		return [ T_CONSTANT_ENCAPSED_STRING ];
	}

	/**
	 * Processes this sniff, when one of its tokens is encountered.
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $stack_ptr  The position of the current token.
	 */
	public function process( File $phpcs_file, $stack_ptr ): void {
		$tokens  = $phpcs_file->getTokens();
		$content = \strtolower( TextStrings::stripQuotes( $tokens[ $stack_ptr ]['content'] ) );

		if ( \in_array( $content, [ 'unfiltered_html', 'unfiltered_upload' ], true ) ) {
			if ( ! $this->is_safe_argument( $phpcs_file, $stack_ptr ) ) {
				$phpcs_file->addError(
					'The %s capability is granted or mapped here, which switches off the filtering WordPress applies to what its holders save or upload. Remove it, or state why it is needed with "// phpcs:ignore DekodeSecurity.Capabilities.DangerousGrant.UnfilteredCapability -- <reason>" on the line above.',
					$stack_ptr,
					'UnfilteredCapability',
					[ $content ]
				);
			}

			return;
		}

		if ( 'allow_unfiltered_uploads' === $content ) {
			if ( $this->is_defined_true( $phpcs_file, $stack_ptr ) ) {
				$phpcs_file->addError(
					'ALLOW_UNFILTERED_UPLOADS is defined here, which lets everyone with the unfiltered_upload capability upload files of every type, PHP files included. Remove it, or state why it is needed with "// phpcs:ignore DekodeSecurity.Capabilities.DangerousGrant.UnfilteredUploads -- <reason>" on the line above.',
					$stack_ptr,
					'UnfilteredUploads'
				);
			}

			return;
		}

		if ( 'image/svg+xml' === $content && $this->is_svg_mime_type( $phpcs_file, $stack_ptr ) ) {
			$phpcs_file->addError(
				'SVG uploads are allowed here. An SVG file can hold script that runs on the site: allow them only when the files are sanitised on upload, and state how with "// phpcs:ignore DekodeSecurity.Capabilities.DangerousGrant.SvgUpload -- <reason>" on the line above.',
				$stack_ptr,
				'SvgUpload'
			);
		}
	}

	/**
	 * Check whether a string is an argument of a function that checks or removes a capability.
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $stack_ptr  The position of the string.
	 */
	private function is_safe_argument( File $phpcs_file, int $stack_ptr ): bool {
		$tokens = $phpcs_file->getTokens();
		if ( empty( $tokens[ $stack_ptr ]['nested_parenthesis'] ) ) {
			return false;
		}

		$opener   = \array_key_last( $tokens[ $stack_ptr ]['nested_parenthesis'] );
		$function = $phpcs_file->findPrevious( Tokens::$emptyTokens, $opener - 1, null, true );

		return T_STRING === $tokens[ $function ]['code'] && \in_array( \strtolower( $tokens[ $function ]['content'] ), self::SAFE_FUNCTIONS, true );
	}

	/**
	 * Check whether a string is the name in a define() call that sets a value other than false.
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $stack_ptr  The position of the string.
	 */
	private function is_defined_true( File $phpcs_file, int $stack_ptr ): bool {
		$tokens = $phpcs_file->getTokens();
		if ( 'ALLOW_UNFILTERED_UPLOADS' !== TextStrings::stripQuotes( $tokens[ $stack_ptr ]['content'] ) || empty( $tokens[ $stack_ptr ]['nested_parenthesis'] ) ) {
			return false;
		}

		$opener   = \array_key_last( $tokens[ $stack_ptr ]['nested_parenthesis'] );
		$function = $phpcs_file->findPrevious( Tokens::$emptyTokens, $opener - 1, null, true );
		if ( T_STRING !== $tokens[ $function ]['code'] || 'define' !== \strtolower( $tokens[ $function ]['content'] ) ) {
			return false;
		}

		$name  = PassedParameters::getParameter( $phpcs_file, $function, 1, 'constant_name' );
		$value = PassedParameters::getParameter( $phpcs_file, $function, 2, 'value' );

		return false !== $name
			&& false !== $value
			&& $tokens[ $stack_ptr ]['content'] === $name['clean']
			&& ! \preg_match( '/^(?:\\\\?false|\\\\?null|0|\'0?\'|"0?")$/i', $value['clean'] );
	}

	/**
	 * Check whether the SVG mime type is set for the svg file extension in a function, the way an upload_mimes filter does it, or in a constant such a function uses.
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $stack_ptr  The position of the mime type string.
	 */
	private function is_svg_mime_type( File $phpcs_file, int $stack_ptr ): bool {
		$tokens = $phpcs_file->getTokens();
		$prev   = $phpcs_file->findPrevious( Tokens::$emptyTokens, $stack_ptr - 1, null, true );
		$key    = false;

		if ( T_DOUBLE_ARROW === $tokens[ $prev ]['code'] ) {
			$key = $phpcs_file->findPrevious( Tokens::$emptyTokens, $prev - 1, null, true );
		} elseif ( T_EQUAL === $tokens[ $prev ]['code'] ) {
			$bracket = $phpcs_file->findPrevious( Tokens::$emptyTokens, $prev - 1, null, true );
			if ( T_CLOSE_SQUARE_BRACKET === $tokens[ $bracket ]['code'] ) {
				$key = $phpcs_file->findPrevious( Tokens::$emptyTokens, $bracket - 1, null, true );
			}
		}

		if ( false === $key
			|| T_CONSTANT_ENCAPSED_STRING !== $tokens[ $key ]['code']
			|| ! \preg_match( '/^svgz?(?:\|svgz?)?$/i', TextStrings::stripQuotes( $tokens[ $key ]['content'] ) )
		) {
			return false;
		}

		return $this->is_in_function( $phpcs_file, $stack_ptr ) || $this->is_in_used_constant( $phpcs_file, $stack_ptr );
	}

	/**
	 * Check whether a token is inside a function, a closure or an arrow function.
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $ptr        The position of the token.
	 */
	private function is_in_function( File $phpcs_file, int $ptr ): bool {
		if ( Conditions::hasCondition( $phpcs_file, $ptr, [ T_FUNCTION, T_CLOSURE ] ) ) {
			return true;
		}

		// An arrow function is not a condition of the tokens in it, and the nearest one before the token can be one that has ended.
		$tokens = $phpcs_file->getTokens();
		for ( $arrow = $phpcs_file->findPrevious( T_FN, $ptr - 1 ); false !== $arrow; $arrow = $phpcs_file->findPrevious( T_FN, $arrow - 1 ) ) {
			if ( isset( $tokens[ $arrow ]['scope_closer'] ) && $tokens[ $arrow ]['scope_closer'] >= $ptr ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check whether a token is in the value of a constant that a function in this file uses.
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $ptr        The position of the token.
	 */
	private function is_in_used_constant( File $phpcs_file, int $ptr ): bool {
		$tokens = $phpcs_file->getTokens();
		$const  = $phpcs_file->findPrevious( [ T_CONST, T_SEMICOLON, T_OPEN_CURLY_BRACKET, T_CLOSE_CURLY_BRACKET ], $ptr - 1 );
		if ( false === $const || T_CONST !== $tokens[ $const ]['code'] ) {
			return false;
		}

		$equal = $phpcs_file->findNext( T_EQUAL, $const + 1, $ptr );
		$name  = false === $equal ? false : $phpcs_file->findPrevious( Tokens::$emptyTokens, $equal - 1, $const, true );
		if ( false === $name || T_STRING !== $tokens[ $name ]['code'] ) {
			return false;
		}

		for ( $use = $phpcs_file->findNext( T_STRING, 0, null, false, $tokens[ $name ]['content'] ); false !== $use; $use = $phpcs_file->findNext( T_STRING, $use + 1, null, false, $tokens[ $name ]['content'] ) ) {
			if ( $use !== $name && $this->is_in_function( $phpcs_file, $use ) ) {
				return true;
			}
		}

		return false;
	}
}
