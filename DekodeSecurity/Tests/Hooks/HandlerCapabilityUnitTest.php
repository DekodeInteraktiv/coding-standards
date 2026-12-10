<?php
/**
 * Unit test for the HandlerCapability sniff.
 *
 * The expected line numbers refer to the HandlerCapabilityUnitTest.*.inc
 * case files. The cases without an entry below must not be reported.
 *
 * @package DekodeSecurity
 */

namespace DekodeSecurity\Tests\Hooks;

use DekodeSecurity\Tests\SniffUnitTestCase;

/**
 * Class HandlerCapabilityUnitTest
 */
final class HandlerCapabilityUnitTest extends SniffUnitTestCase {

	/**
	 * Get the codes of the errors the sniff is expected to report.
	 *
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, string|string[]> The line numbers as keys, the code or codes reported on the line as values.
	 */
	protected function getErrorCodes( string $test_file ): array {
		switch ( $test_file ) {
			case 'HandlerCapabilityUnitTest.1.inc':
				return [
					14  => 'NoCapabilityCheck', // A closure that only verifies a nonce.
					23  => 'NoCapabilityCheck', // A function in this file, as a string.
					26  => 'NoCapabilityCheck', // An admin-post.php handler.
					29  => 'NoCapabilityCheck', // The action name is built at run time.
					32  => 'NoCapabilityCheck', // The action name is interpolated.
					35  => 'NoCapabilityCheck', // A handler that only calls code in other files.
					44  => 'Public', // A handler for visitors.
					50  => 'Public', // An admin-post.php handler for visitors.
					84  => 'NoCapabilityCheck', // A helper that is not listed in custom_capability_functions.
					96  => 'NoCapabilityCheck', // A method of this class.
					134 => 'NoCapabilityCheck', // A handler registered with add_filter().
					137 => 'Public', // The admin-post.php hook for visitors who send no action.
					143 => 'NoCapabilityCheck', // An action that starts with nopriv.
					156 => 'Public', // The handler for visitors has another callback than the one below.
					159 => 'NoCapabilityCheck', // The callback is not the one registered for visitors.
					163 => 'NoCapabilityCheck', // The hook for visitors is only named in remove_action().
				];

			case 'HandlerCapabilityUnitTest.2.inc':
				return [
					9 => 'NoCapabilityCheck', // The admin-post.php hook for a request without an action.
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
			case 'HandlerCapabilityUnitTest.1.inc':
				return [
					53 => 'Undetermined', // The callback is a variable.
				];

			default:
				return [];
		}
	}
}
