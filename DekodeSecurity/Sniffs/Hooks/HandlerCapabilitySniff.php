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
use PHPCSUtils\Utils\GetTokensAsString;
use PHPCSUtils\Utils\PassedParameters;

/**
 * Class HandlerCapabilitySniff
 */
final class HandlerCapabilitySniff extends AbstractCallbackCapabilitySniff {

	/**
	 * WordPress hooks that start like a handler hook and run inside a request, not for one.
	 */
	private const OTHER_HOOKS = [
		'admin_post_thumbnail_html',
		'admin_post_thumbnail_size',
		'wp_ajax_crop_image_pre_save',
		'wp_ajax_cropped_attachment_id',
		'wp_ajax_cropped_attachment_metadata',
		'wp_ajax_menu_quick_search_args',
	];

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
		'add_filter' => true,
	];

	/**
	 * Process the parameters of an add_action() or add_filter() call.
	 *
	 * @param int    $stack_ptr       The position of the current token in the stack.
	 * @param string $group_name      The name of the group which was matched.
	 * @param string $matched_content The token content (function name) which was matched in lowercase.
	 * @param array  $parameters      Array with information about the parameters.
	 */
	public function process_parameters( $stack_ptr, $group_name, $matched_content, $parameters ): void {
		$hook     = PassedParameters::getParameterFromStack( $parameters, 1, 'hook_name' );
		$callback = PassedParameters::getParameterFromStack( $parameters, 2, 'callback' );
		if ( false === $hook
			|| false === $callback
			|| ! \preg_match( '/^([\'"])((wp_ajax|admin_post)(_nopriv)?(_[^\'"]*)?)([\'"].*)$/s', $hook['clean'], $matches )
		) {
			return;
		}

		// The whole hook name is one string, so the handler for visitors has a name to look for.
		$is_complete = $matches[6] === $matches[1];
		$name        = $matches[2] . ( $is_complete ? '' : '*' );

		// admin-ajax.php has no hook for a request without an action, admin-post.php does.
		if ( \in_array( $name, self::OTHER_HOOKS, true ) || ( 'wp_ajax' === $matches[3] && '' === $matches[5] ) ) {
			return;
		}

		if ( '' !== $matches[4] ) {
			$this->phpcsFile->addError(
				'The %s handler runs for visitors who are not logged in. If it is meant to be public, put "// phpcs:ignore DekodeSecurity.Hooks.HandlerCapability.Public -- <reason>" on the line above.',
				$stack_ptr,
				'Public',
				[ $name ]
			);
			return;
		}

		// The same callback is also registered for visitors, where it is reported as Public.
		if ( $is_complete && $this->is_registered_for_visitors( $matches[3] . '_nopriv' . $matches[5], $callback ) ) {
			return;
		}

		$function = $this->find_callback( $callback['start'], $callback['end'], $stack_ptr );
		if ( null === $function['ptr'] ) {
			$this->phpcsFile->addWarning(
				'Could not determine the callback of the %1$s handler. Name the callback in the %2$s() call, so it can be checked.',
				$stack_ptr,
				'Undetermined',
				[ $name, $matched_content ]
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

	/**
	 * Check whether an add_action() or add_filter() call in this file registers a callback on the hook for visitors.
	 *
	 * @param string $hook     The hook for visitors, such as wp_ajax_nopriv_save.
	 * @param array  $callback The callback parameter of the handler for logged-in users.
	 */
	private function is_registered_for_visitors( string $hook, array $callback ): bool {
		$callback = GetTokensAsString::noEmpties( $this->phpcsFile, $callback['start'], $callback['end'] );

		for ( $ptr = $this->phpcsFile->findNext( T_STRING, 0 ); false !== $ptr; $ptr = $this->phpcsFile->findNext( T_STRING, $ptr + 1 ) ) {
			if ( ! isset( $this->target_functions[ \strtolower( $this->tokens[ $ptr ]['content'] ) ] ) || ! $this->is_targetted_token( $ptr ) ) {
				continue;
			}

			$parameters = PassedParameters::getParameters( $this->phpcsFile, $ptr );
			$other_hook = PassedParameters::getParameterFromStack( $parameters, 1, 'hook_name' );
			$other      = PassedParameters::getParameterFromStack( $parameters, 2, 'callback' );
			if ( false !== $other_hook && false !== $other
				&& \in_array( $other_hook['clean'], [ "'" . $hook . "'", '"' . $hook . '"' ], true )
				&& GetTokensAsString::noEmpties( $this->phpcsFile, $other['start'], $other['end'] ) === $callback
			) {
				return true;
			}
		}

		return false;
	}
}
