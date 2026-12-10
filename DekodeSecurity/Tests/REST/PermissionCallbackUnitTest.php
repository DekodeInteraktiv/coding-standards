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

use DekodeSecurity\Tests\SniffUnitTestCase;

/**
 * Class PermissionCallbackUnitTest
 */
final class PermissionCallbackUnitTest extends SniffUnitTestCase {

	/**
	 * Get the codes of the errors the sniff is expected to report.
	 *
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, string|string[]> The line numbers as keys, the code or codes reported on the line as values.
	 */
	protected function getErrorCodes( string $test_file ): array {
		switch ( $test_file ) {
			case 'PermissionCallbackUnitTest.1.inc':
				return [
					16  => 'Missing', // A single endpoint without a permission_callback.
					30  => 'Missing', // One endpoint of several has no permission_callback.
					49  => 'Missing', // The permission_callback is null.
					54  => 'Missing', // Arguments passed by name, no permission_callback.
					68  => 'Missing', // The permission_callback is false.
					79  => 'Missing', // The permission_callback is an empty string.
					90  => 'Missing', // The permission_callback is zero.
					101 => 'Missing', // The permission_callback is an empty array.
					115 => 'Missing', // The second endpoint of several has no permission_callback.
					129 => 'Public', // '__return_true'.
					140 => 'Public', // '\__return_true( ... )'.
					151 => 'Public', // 'fn() => true'.
					162 => 'Public', // 'static function () { return true; }'.
					175 => 'Public', // A function in this file that only returns true.
					186 => 'NoCapabilityCheck', // 'is_user_logged_in'.
					197 => 'NoCapabilityCheck', // 'is_admin'.
					208 => 'NoCapabilityCheck', // 'fn() => \is_user_logged_in()'.
					219 => 'NoCapabilityCheck', // A function in this file that only verifies a nonce, as a string.
					230 => 'NoCapabilityCheck', // The same function as a first-class callable.
					241 => 'NoCapabilityCheck', // A closure that returns a WP_Error.
					439 => 'NoCapabilityCheck', // A helper that is not listed in custom_capability_functions.
					495 => 'NoCapabilityCheck', // '[ $this, "login_only" ]', the method only checks the login.
					506 => 'NoCapabilityCheck', // '[ self::class, "login_only" ]', the method only checks the login.
					517 => 'NoCapabilityCheck', // A first-class callable where two methods call each other.
					637 => 'NoCapabilityCheck', // 'is_user_logged_in' as a first-class callable.
					648 => 'NoCapabilityCheck', // 'get_current_user_id' as a first-class callable.
					672 => 'Public', // The second permission_callback replaces the first.
				];

			case 'PermissionCallbackUnitTest.2.inc':
				return [
					22  => 'NoCapabilityCheck', // A function in this file, called with its fully qualified name.
					33  => 'NoCapabilityCheck', // A function in this file, called relative to the namespace.
					44  => 'NoCapabilityCheck', // A function in this file, as a string with the namespace.
					129 => 'NoCapabilityCheck', // The global function, not the checked function in this namespace.
					140 => 'NoCapabilityCheck', // A function in this file, as a fully qualified string.
					151 => 'NoCapabilityCheck', // A function in this file, as an unqualified first-class callable.
				];

			default:
				return [];
		}
	}

	/**
	 * Get the codes of the warnings the sniff is expected to report.
	 *
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, string|string[]> The line numbers as keys, the code or codes reported on the line as values.
	 */
	protected function getWarningCodes( string $test_file ): array {
		switch ( $test_file ) {
			case 'PermissionCallbackUnitTest.1.inc':
				return [
					248 => 'Undetermined', // The route arguments come from a function call.
					251 => 'Undetermined', // A spread inside the endpoint array.
					262 => 'Undetermined', // The arguments are unpacked.
					271 => 'Undetermined', // The permission_callback is a variable.
					282 => 'Undetermined', // The permission_callback is a ternary.
					293 => 'Undetermined', // The closure is wrapped in parentheses.
					653 => 'Undetermined', // A spread after the permission_callback can replace it.
				];

			default:
				return [];
		}
	}
}
