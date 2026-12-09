<?php
/**
 * Unit test for the DangerousGrant sniff.
 *
 * The expected line numbers refer to DangerousGrantUnitTest.inc. The cases without
 * an entry below must not be reported.
 *
 * @package DekodeSecurity
 */

namespace DekodeSecurity\Tests\Capabilities;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffUnitTest;

/**
 * Class DangerousGrantUnitTest
 */
final class DangerousGrantUnitTest extends AbstractSniffUnitTest {

	/**
	 * Get a list of errors the sniff is expected to report.
	 *
	 * @return array<int, int> The line numbers as keys, the number of errors per line as values.
	 */
	protected function getErrorList() {
		return [
			13  => 1, // Granted to a role.
			19  => 1, // Mapped to another capability.
			26  => 1, // Unfiltered uploads given to a user.
			32  => 1, // Added in an upload_mimes filter.
			35  => 1, // Both extensions in one key.
			38  => 1, // Added as an array item.
			43  => 1, // Added in an arrow function.
			82  => 1, // Added in an arrow function that follows another one.
			88  => 1, // A constant that a function in this file uses.
			102 => 1, // ALLOW_UNFILTERED_UPLOADS is defined.
		];
	}

	/**
	 * Get a list of warnings the sniff is expected to report.
	 *
	 * @return array<int, int> The line numbers as keys, the number of warnings per line as values.
	 */
	protected function getWarningList() {
		return [];
	}
}
