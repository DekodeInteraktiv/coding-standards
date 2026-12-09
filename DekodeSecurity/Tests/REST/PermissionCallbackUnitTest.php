<?php
/**
 * Unit test for the PermissionCallback sniff.
 *
 * The expected line numbers refer to the PermissionCallbackUnitTest.*.inc
 * case files, where every register_rest_route() call is one case. The cases
 * without an entry below must not be reported.
 *
 * @package DekodeSecurity
 */

namespace DekodeSecurity\Tests\REST;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffUnitTest;

/**
 * Class PermissionCallbackUnitTest
 */
final class PermissionCallbackUnitTest extends AbstractSniffUnitTest {

	/**
	 * Get a list of errors the sniff is expected to report.
	 *
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, int> The line numbers as keys, the number of errors per line as values.
	 */
	protected function getErrorList( $test_file = '' ) {
		switch ( $test_file ) {
			case 'PermissionCallbackUnitTest.1.inc':
				return [
					16  => 1, // A single endpoint without a permission_callback.
					30  => 1, // One endpoint of several has no permission_callback.
					49  => 1, // The permission_callback is null.
					54  => 1, // Arguments passed by name, no permission_callback.
					68  => 1, // The permission_callback is false.
					79  => 1, // The permission_callback is an empty string.
					90  => 1, // The permission_callback is zero.
					101 => 1, // The permission_callback is an empty array.
					115 => 1, // The second endpoint of several has no permission_callback.
					129 => 1, // '__return_true'.
					140 => 1, // '\__return_true( ... )'.
					151 => 1, // 'fn() => true'.
					162 => 1, // 'static function () { return true; }'.
					175 => 1, // A function in this file that only returns true.
					186 => 1, // 'is_user_logged_in'.
					197 => 1, // 'is_admin'.
					208 => 1, // 'fn() => \is_user_logged_in()'.
					219 => 1, // A function in this file that only verifies a nonce, as a string.
					230 => 1, // The same function as a first-class callable.
					241 => 1, // A closure that returns a WP_Error.
					439 => 1, // A helper that is not listed in custom_capability_functions.
					495 => 1, // '[ $this, "login_only" ]', the method only checks the login.
					506 => 1, // '[ self::class, "login_only" ]', the method only checks the login.
					517 => 1, // A first-class callable where two methods call each other.
					637 => 1, // 'is_user_logged_in' as a first-class callable.
					648 => 1, // 'get_current_user_id' as a first-class callable.
				];

			case 'PermissionCallbackUnitTest.2.inc':
				return [
					22 => 1, // A function in this file, called with its fully qualified name.
					33 => 1, // A function in this file, called relative to the namespace.
					44 => 1, // A function in this file, as a string with the namespace.
				];

			default:
				return [];
		}
	}

	/**
	 * Get a list of warnings the sniff is expected to report.
	 *
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, int> The line numbers as keys, the number of warnings per line as values.
	 */
	protected function getWarningList( $test_file = '' ) {
		switch ( $test_file ) {
			case 'PermissionCallbackUnitTest.1.inc':
				return [
					248 => 1, // The route arguments come from a function call.
					251 => 1, // A spread inside the endpoint array.
					262 => 1, // The arguments are unpacked.
					271 => 1, // The permission_callback is a variable.
					282 => 1, // The permission_callback is a ternary.
					293 => 1, // The closure is wrapped in parentheses.
				];

			default:
				return [];
		}
	}
}
