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

use PHP_CodeSniffer\Tests\Standards\AbstractSniffUnitTest;

/**
 * Class HandlerCapabilityUnitTest
 */
final class HandlerCapabilityUnitTest extends AbstractSniffUnitTest {

	/**
	 * Get a list of errors the sniff is expected to report.
	 *
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, int> The line numbers as keys, the number of errors per line as values.
	 */
	protected function getErrorList( $test_file = '' ) {
		switch ( $test_file ) {
			case 'HandlerCapabilityUnitTest.1.inc':
				return [
					14  => 1, // A closure that only verifies a nonce.
					23  => 1, // A function in this file, as a string.
					26  => 1, // An admin-post.php handler.
					29  => 1, // The action name is built at run time.
					32  => 1, // The action name is interpolated.
					35  => 1, // A handler that only calls code in other files.
					44  => 1, // A handler for visitors.
					50  => 1, // An admin-post.php handler for visitors.
					84  => 1, // A helper that is not listed in custom_capability_functions.
					96  => 1, // A method of this class.
					134 => 1, // A handler registered with add_filter().
					137 => 1, // The admin-post.php hook for visitors who send no action.
					143 => 1, // An action that starts with nopriv.
				];

			case 'HandlerCapabilityUnitTest.2.inc':
				return [
					9 => 1, // The admin-post.php hook for a request without an action.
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
			case 'HandlerCapabilityUnitTest.1.inc':
				return [
					53 => 1, // The callback is a variable.
				];

			default:
				return [];
		}
	}
}
