<?php
/**
 * Sniff: HandlerCapability
 *
 * Requires every admin-ajax.php and admin-post.php handler to check a
 * capability, and a stated reason for every handler open to visitors.
 *
 * @package DekodeSecurity
 */

declare( strict_types = 1 );

namespace DekodeSecurity\Sniffs\Hooks;

use DekodeSecurity\Helpers\AbstractCallbackCapabilitySniff;
use PHPCSUtils\Utils\PassedParameters;

/**
 * Class HandlerCapabilitySniff
 */
final class HandlerCapabilitySniff extends AbstractCallbackCapabilitySniff {

	/**
	 * The group name for this group of functions.
	 *
	 * @var string
	 */
	protected $group_name = 'request_handlers';

	/**
	 * Functions this sniff is looking for.
	 *
	 * @var array<string, bool>
	 */
	protected $target_functions = [
		'add_action' => true,
	];

	/**
	 * Process the parameters of an add_action() call.
	 *
	 * @param int    $stack_ptr       The position of the current token in the stack.
	 * @param string $group_name      The name of the group which was matched.
	 * @param string $matched_content The token content (function name) which was matched in lowercase.
	 * @param array  $parameters      Array with information about the parameters.
	 */
	public function process_parameters( $stack_ptr, $group_name, $matched_content, $parameters ): void {
		$hook     = PassedParameters::getParameterFromStack( $parameters, 1, 'hook_name' );
		$callback = PassedParameters::getParameterFromStack( $parameters, 2, 'callback' );
		if ( false === $hook || false === $callback || ! \preg_match( '/^([\'"])((wp_ajax_|admin_post_)(nopriv_)?[^\'"]*)(\1$)?/', $hook['clean'], $matches ) ) {
			return;
		}

		$name = $matches[2] . ( empty( $matches[5] ) ? '*' : '' );

		if ( ! empty( $matches[4] ) ) {
			$this->phpcsFile->addError(
				'The %s handler runs for visitors who are not logged in. If it is meant to be public, put "// phpcs:ignore DekodeSecurity.Hooks.HandlerCapability.Public -- <reason>" on the line above.',
				$stack_ptr,
				'Public',
				[ $name ]
			);
			return;
		}

		if ( ! empty( $matches[5] ) ) {
			$public = $matches[3] . 'nopriv_' . \substr( $matches[2], \strlen( $matches[3] ) );
			if ( false !== $this->phpcsFile->findNext( T_CONSTANT_ENCAPSED_STRING, 0, null, false, "'" . $public . "'" )
				|| false !== $this->phpcsFile->findNext( T_CONSTANT_ENCAPSED_STRING, 0, null, false, '"' . $public . '"' )
			) {
				return;
			}
		}

		$function = $this->find_callback( $callback['start'], $callback['end'], $stack_ptr );
		if ( null === $function['ptr'] ) {
			$this->phpcsFile->addWarning(
				'Could not determine the callback of the %s handler. Name the callback in the add_action() call, so it can be checked.',
				$stack_ptr,
				'Undetermined',
				[ $name ]
			);
			return;
		}

		if ( false === $function['ptr']
			|| ! isset( $this->tokens[ $function['ptr'] ]['scope_opener'] )
			|| self::CHECKED === $this->check_function( $function['ptr'] )
		) {
			return;
		}

		$this->phpcsFile->addError(
			'The %1$s handler %2$s does not check a capability, so every logged-in user can call it. A nonce is not authorisation: check the capability the action needs with current_user_can().',
			$stack_ptr,
			'NoCapabilityCheck',
			[ $name, $function['name'] ]
		);
	}
}
