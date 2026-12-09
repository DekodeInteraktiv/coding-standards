<?php
/**
 * Sniff: OptionsPageCapability
 *
 * Requires every ACF options page to set a capability that contributors do
 * not have. Without one, ACF opens the page to everyone who can edit posts.
 *
 * @package DekodeSecurity
 */

declare( strict_types = 1 );

namespace DekodeSecurity\Sniffs\ACF;

use DekodeSecurity\Helpers\ArrayHelper;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\GetTokensAsString;
use PHPCSUtils\Utils\PassedParameters;
use PHPCSUtils\Utils\TextStrings;
use WordPressCS\WordPress\AbstractFunctionParameterSniff;

/**
 * Class OptionsPageCapabilitySniff
 */
final class OptionsPageCapabilitySniff extends AbstractFunctionParameterSniff {

	private const LOW_CAPABILITIES = [
		'delete_posts',
		'edit_posts',
		'exist',
		'level_0',
		'level_1',
		'read',
	];

	/**
	 * The group name for this group of functions.
	 *
	 * @var string
	 */
	protected $group_name = 'acf_options_pages';

	/**
	 * Functions this sniff is looking for.
	 *
	 * @var array<string, bool>
	 */
	protected $target_functions = [
		'acf_add_options_page'     => true,
		'acf_add_options_sub_page' => true,
	];

	/**
	 * Process the parameters of a call that adds an options page.
	 *
	 * @param int    $stack_ptr       The position of the current token in the stack.
	 * @param string $group_name      The name of the group which was matched.
	 * @param string $matched_content The token content (function name) which was matched in lowercase.
	 * @param array  $parameters      Array with information about the parameters.
	 */
	public function process_parameters( $stack_ptr, $group_name, $matched_content, $parameters ): void {
		$page = PassedParameters::getParameterFromStack( $parameters, 1, 'page' );
		if ( false === $page ) {
			$this->add_missing_error( $stack_ptr );
			return;
		}

		$items = ArrayHelper::get_items( $this->phpcsFile, $page['start'], $page['end'] );
		if ( false === $items ) {
			$first = $this->phpcsFile->findNext( Tokens::$emptyTokens, $page['start'], $page['end'] + 1, true );
			$last  = $this->phpcsFile->findPrevious( Tokens::$emptyTokens, $page['end'], $page['start'] - 1, true );
			if ( $first === $last && T_CONSTANT_ENCAPSED_STRING === $this->tokens[ $first ]['code'] ) {
				$this->add_missing_error( $stack_ptr );
				return;
			}

			$this->add_undetermined_warning( $stack_ptr );
			return;
		}

		$keys = \array_column( $items, 'key' );
		$item = \array_search( 'capability', $keys, true );
		if ( false === $item ) {
			if ( \in_array( false, $keys, true ) ) {
				$this->add_undetermined_warning( $stack_ptr );
				return;
			}

			$this->add_missing_error( $stack_ptr );
			return;
		}

		$value = \trim( GetTokensAsString::compact( $this->phpcsFile, $items[ $item ]['start'], $items[ $item ]['end'], true ) );
		if ( \preg_match( '/^(?:\'[^\'$]*\'|"[^"$]*")$/', $value ) && \in_array( TextStrings::stripQuotes( $value ), self::LOW_CAPABILITIES, true ) ) {
			$this->phpcsFile->addError(
				'ACF options page is open to everyone with the %s capability, which contributors have. Set "capability" to the capability its settings need, such as manage_options.',
				$items[ $item ]['ptr'],
				'LowCapability',
				[ TextStrings::stripQuotes( $value ) ]
			);
		}
	}

	/**
	 * Process a call that adds an options page without parameters.
	 *
	 * @param int    $stack_ptr       The position of the current token in the stack.
	 * @param string $group_name      The name of the group which was matched.
	 * @param string $matched_content The token content (function name) which was matched in lowercase.
	 */
	public function process_no_parameters( $stack_ptr, $group_name, $matched_content ): void {
		$this->add_missing_error( $stack_ptr );
	}

	/**
	 * Report an options page without a capability.
	 *
	 * @param int $ptr The token to report on.
	 */
	private function add_missing_error( int $ptr ): void {
		$this->phpcsFile->addError(
			'ACF options page has no capability, so everyone who can edit posts can change its settings, contributors included. Set "capability" to the capability the settings need, such as manage_options.',
			$ptr,
			'Missing'
		);
	}

	/**
	 * Report options page settings that can not be read statically.
	 *
	 * @param int $ptr The token to report on.
	 */
	private function add_undetermined_warning( int $ptr ): void {
		$this->phpcsFile->addWarning(
			'Could not determine the capability of this ACF options page. Pass the settings as a literal array, so it can be checked.',
			$ptr,
			'Undetermined'
		);
	}
}
