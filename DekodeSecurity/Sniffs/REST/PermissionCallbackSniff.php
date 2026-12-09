<?php
/**
 * Sniff: PermissionCallback
 *
 * Requires every endpoint registered with register_rest_route() to have a
 * permission_callback that checks a capability.
 *
 * @package DekodeSecurity
 */

declare( strict_types = 1 );

namespace DekodeSecurity\Sniffs\REST;

use DekodeSecurity\Helpers\AbstractCallbackCapabilitySniff;
use DekodeSecurity\Helpers\ArrayHelper;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\GetTokensAsString;
use PHPCSUtils\Utils\PassedParameters;

/**
 * Class PermissionCallbackSniff
 */
final class PermissionCallbackSniff extends AbstractCallbackCapabilitySniff {

	private const NON_CAPABILITY_FUNCTIONS = [
		'get_current_user_id',
		'is_admin',
		'is_blog_admin',
		'is_network_admin',
		'is_user_admin',
		'is_user_logged_in',
		'is_user_member_of_blog',
		'wp_get_current_user',
	];

	/**
	 * The group name for this group of functions.
	 *
	 * @var string
	 */
	protected $group_name = 'rest_routes';

	/**
	 * Functions this sniff is looking for.
	 *
	 * @var array<string, bool>
	 */
	protected $target_functions = [
		'register_rest_route' => true,
	];

	/**
	 * Process the parameters of a register_rest_route() call.
	 *
	 * @param int    $stack_ptr       The position of the current token in the stack.
	 * @param string $group_name      The name of the group which was matched.
	 * @param string $matched_content The token content (function name) which was matched in lowercase.
	 * @param array  $parameters      Array with information about the parameters.
	 */
	public function process_parameters( $stack_ptr, $group_name, $matched_content, $parameters ): void {
		$args = PassedParameters::getParameterFromStack( $parameters, 3, 'args' );
		if ( false === $args ) {
			foreach ( $parameters as $parameter ) {
				if ( \str_starts_with( $parameter['clean'], '...' ) ) {
					$this->add_undetermined_warning( $stack_ptr );
					break;
				}
			}

			return;
		}

		$items = ArrayHelper::get_items( $this->phpcsFile, $args['start'], $args['end'] );
		if ( false === $items ) {
			$this->add_undetermined_warning( $stack_ptr );
			return;
		}

		// A single endpoint: the arguments are the endpoint itself.
		if ( \array_intersect( [ 'callback', 'methods', 'permission_callback' ], \array_column( $items, 'key' ) ) ) {
			$this->check_endpoint( $items, $stack_ptr, $stack_ptr );
			return;
		}

		// Multiple endpoints: every item without a string key is an endpoint.
		foreach ( $items as $item ) {
			if ( \is_string( $item['key'] ) && ! \is_numeric( $item['key'] ) ) {
				continue;
			}

			$endpoint = false === $item['key'] ? false : ArrayHelper::get_items( $this->phpcsFile, $item['start'], $item['end'] );
			if ( false === $endpoint ) {
				$this->add_undetermined_warning( $item['ptr'] );
				continue;
			}

			$this->check_endpoint( $endpoint, $item['ptr'], $stack_ptr );
		}
	}

	/**
	 * Check a single endpoint definition.
	 *
	 * @param array<int, array{key: string|false|null, ptr: int, start: int, end: int}> $items      The items of the endpoint array.
	 * @param int                                                                       $report_ptr The token to report a missing callback on.
	 * @param int                                                                       $call_ptr   The register_rest_route() token.
	 */
	private function check_endpoint( array $items, int $report_ptr, int $call_ptr ): void {
		$keys = \array_column( $items, 'key' );
		$item = \array_search( 'permission_callback', $keys, true );

		if ( false !== $item ) {
			$this->check_callback( $items[ $item ], $call_ptr );
			return;
		}

		// A computed key or a spread could be the permission callback.
		if ( \in_array( false, $keys, true ) ) {
			$this->add_undetermined_warning( $report_ptr );
			return;
		}

		$this->add_missing_error( $report_ptr );
	}

	/**
	 * Check the value of a permission_callback.
	 *
	 * @param array{key: string|false|null, ptr: int, start: int, end: int} $item     The permission_callback item.
	 * @param int                                                           $call_ptr The register_rest_route() token.
	 */
	private function check_callback( array $item, int $call_ptr ): void {
		$start  = $item['start'];
		$end    = $item['end'];
		$report = $item['ptr'];
		$first  = $this->phpcsFile->findNext( Tokens::$emptyTokens, $start, $end + 1, true );
		if ( false === $first ) {
			return;
		}

		$value = \trim( GetTokensAsString::compact( $this->phpcsFile, $start, $end, true ) );

		if ( \preg_match( '/^(?:null|false|0|\'0?\'|"0?"|\[\s*\]|array\s*\(\s*\))$/i', $value ) ) {
			$this->add_missing_error( $report );
			return;
		}

		if ( \preg_match( '/^(?:[\'"]\\\\*__return_true[\'"]|\\\\?__return_true\s*\(\s*\.\.\.\s*\))$/i', $value ) ) {
			$this->add_public_error( $report );
			return;
		}

		if ( ( \preg_match( '/^[\'"]\\\\*(\w+)[\'"]$/', $value, $matches ) || \preg_match( '/^\\\\?(\w+)\s*\(\s*\.\.\.\s*\)$/', $value, $matches ) )
			&& \in_array( \strtolower( $matches[1] ), self::NON_CAPABILITY_FUNCTIONS, true )
		) {
			$this->add_no_capability_error( $report, \strtolower( $matches[1] ) . '()' );
			return;
		}

		$callback = $this->find_callback( $start, $end, $call_ptr );
		if ( null === $callback['ptr'] ) {
			$this->add_undetermined_warning( $report );
			return;
		}

		if ( false === $callback['ptr'] || self::UNCHECKED !== $this->check_function( $callback['ptr'] ) ) {
			return;
		}

		$function = $callback['ptr'];
		$body     = GetTokensAsString::noEmpties(
			$this->phpcsFile,
			$this->tokens[ $function ]['scope_opener'] + 1,
			$this->tokens[ $function ]['scope_closer'] - 1
		);

		if ( \in_array( \strtolower( $body ), [ 'true', 'returntrue;' ], true ) ) {
			$this->add_public_error( $report );
			return;
		}

		$this->add_no_capability_error( $report, $callback['name'] );
	}

	/**
	 * Report an endpoint without a permission callback.
	 *
	 * @param int $ptr The token to report on.
	 */
	private function add_missing_error( int $ptr ): void {
		$this->phpcsFile->addError(
			'REST endpoint has no permission_callback, or an empty one, which makes it public. Add a callback that checks the capability the endpoint needs with current_user_can().',
			$ptr,
			'Missing'
		);
	}

	/**
	 * Report an endpoint that is open to everyone.
	 *
	 * @param int $ptr The token to report on.
	 */
	private function add_public_error( int $ptr ): void {
		$this->phpcsFile->addError(
			'REST endpoint is public: its permission_callback always returns true. Check the capability the endpoint needs with current_user_can(), or if the endpoint is meant to be public, put "// phpcs:ignore DekodeSecurity.REST.PermissionCallback.Public -- <reason>" on the line above.',
			$ptr,
			'Public'
		);
	}

	/**
	 * Report a permission callback that does not check a capability.
	 *
	 * @param int    $ptr  The token to report on.
	 * @param string $name The name of the callback.
	 */
	private function add_no_capability_error( int $ptr, string $name ): void {
		$this->phpcsFile->addError(
			'The permission_callback %s does not check a capability. Being logged in or sending a valid nonce is not authorisation: check the capability the endpoint needs with current_user_can().',
			$ptr,
			'NoCapabilityCheck',
			[ $name ]
		);
	}

	/**
	 * Report route arguments that can not be read statically.
	 *
	 * @param int $ptr The token to report on.
	 */
	private function add_undetermined_warning( int $ptr ): void {
		$this->phpcsFile->addWarning(
			'Could not determine the permission_callback of this REST route. Write the route arguments as a literal array and name the callback in it, so it can be checked.',
			$ptr,
			'Undetermined'
		);
	}
}
