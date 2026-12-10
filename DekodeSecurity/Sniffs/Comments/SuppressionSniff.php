<?php
/**
 * Sniff: Suppression
 *
 * Requires a comment that silences PHP_CodeSniffer to name the rules it
 * silences, and to give a reason when one of them is a security rule.
 *
 * @package DekodeSecurity
 */

declare( strict_types = 1 );

namespace DekodeSecurity\Sniffs\Comments;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Class SuppressionSniff
 */
final class SuppressionSniff implements Sniff {

	private const SECURITY_RULES = [
		'DekodeSecurity',
		'WordPress.DB.PreparedSQL',
		'WordPress.DB.PreparedSQLPlaceholders',
		'WordPress.Security',
	];

	/**
	 * Registers the tokens that this sniff wants to listen for.
	 *
	 * @return array<int|string>
	 */
	public function register(): array {
		return [ T_PHPCS_IGNORE, T_PHPCS_DISABLE, T_COMMENT, T_DOC_COMMENT_TAG, T_DOC_COMMENT_STRING ];
	}

	/**
	 * Processes this sniff, when one of its tokens is encountered.
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $stack_ptr  The position of the current token.
	 */
	public function process( File $phpcs_file, $stack_ptr ): void {
		$tokens  = $phpcs_file->getTokens();
		$content = $tokens[ $stack_ptr ]['content'];

		if ( \in_array( $tokens[ $stack_ptr ]['code'], [ T_COMMENT, T_DOC_COMMENT_TAG, T_DOC_COMMENT_STRING ], true ) ) {
			if ( \preg_match( '/@codingStandardsIgnore(?:Start|Line)\b/', $content, $matches ) ) {
				$this->add_blanket_error( $phpcs_file, $stack_ptr, $matches[0] );
			}

			return;
		}

		if ( ! \preg_match( '/phpcs:(ignore|disable)\b(.*)$/is', $content, $matches ) ) {
			return;
		}

		$name   = 'phpcs:' . \strtolower( $matches[1] );
		$parts  = \explode( ' --', \preg_replace( '#\*/\s*$#', '', $matches[2] ), 2 );
		$rules  = \array_filter( \array_map( 'trim', \explode( ',', $parts[0] ) ) );
		$reason = \trim( $parts[1] ?? '', " \t\n\r-" );

		if ( ! $rules ) {
			$this->add_blanket_error( $phpcs_file, $stack_ptr, $name );
			return;
		}

		if ( '' !== $reason ) {
			return;
		}

		foreach ( $rules as $rule ) {
			if ( $this->is_security_rule( $rule ) ) {
				$this->add_error(
					$phpcs_file,
					$stack_ptr,
					'This %1$s silences the security rule %2$s without a reason. Add the reason after " -- ", so the exception is part of the code review.',
					'NoReason',
					[ $name, $rule ]
				);
				return;
			}
		}
	}

	/**
	 * Check whether a rule is a security rule, or a standard or category that holds one.
	 *
	 * @param string $rule The rule named in the comment.
	 */
	private function is_security_rule( string $rule ): bool {
		foreach ( self::SECURITY_RULES as $security_rule ) {
			if ( $rule === $security_rule || \str_starts_with( $rule, $security_rule . '.' ) || \str_starts_with( $security_rule, $rule . '.' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Report a comment that silences every rule.
	 *
	 * @param File   $phpcs_file The file being scanned.
	 * @param int    $stack_ptr  The position of the comment.
	 * @param string $name      The annotation, such as phpcs:ignore.
	 */
	private function add_blanket_error( File $phpcs_file, int $stack_ptr, string $name ): void {
		$this->add_error(
			$phpcs_file,
			$stack_ptr,
			'This %s names no rule, so it hides every finding on the lines it covers, security findings included. Name the rules it silences, and give the reason after " -- " when one of them is a security rule.',
			'Blanket',
			[ $name ]
		);
	}

	/**
	 * Report an error on a comment, or on the first line of the file when the comment silences its own line.
	 *
	 * @param File                   $phpcs_file The file being scanned.
	 * @param int                    $stack_ptr  The position of the comment.
	 * @param string                 $message   The error message.
	 * @param string                 $code      The error code.
	 * @param array<int, string|int> $data      The replacements for the message.
	 */
	private function add_error( File $phpcs_file, int $stack_ptr, string $message, string $code, array $data ): void {
		if ( $phpcs_file->addError( $message, $stack_ptr, $code, $data ) ) {
			return;
		}

		$phpcs_file->addError( 'Line ' . $phpcs_file->getTokens()[ $stack_ptr ]['line'] . ': ' . $message, 0, $code, $data );
	}
}
