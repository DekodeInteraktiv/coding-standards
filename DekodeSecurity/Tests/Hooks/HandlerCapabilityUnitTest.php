<?php
/**
 * Unit test for the HandlerCapability sniff.
 *
 * The expected line numbers refer to HandlerCapabilityUnitTest.inc. The cases without
 * an entry below must not be reported.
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
	 * @return array<int, int> The line numbers as keys, the number of errors per line as values.
	 */
	protected function getErrorList() {
		return [
			14 => 1, // A closure that only verifies a nonce.
			23 => 1, // A function in this file, as a string.
			26 => 1, // An admin-post.php handler.
			29 => 1, // The action name is built at run time.
			32 => 1, // The action name is interpolated.
			35 => 1, // A handler that only calls code in other files.
			44 => 1, // A handler for visitors.
			50 => 1, // An admin-post.php handler for visitors.
			84 => 1, // A helper that is not listed in custom_capability_functions.
			96 => 1, // A method of this class.
		];
	}

	/**
	 * Get a list of warnings the sniff is expected to report.
	 *
	 * @return array<int, int> The line numbers as keys, the number of warnings per line as values.
	 */
	protected function getWarningList() {
		return [
			53 => 1, // The callback is a variable.
		];
	}
}
