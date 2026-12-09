<?php
/**
 * Unit test for the Suppression sniff.
 *
 * The expected line numbers refer to SuppressionUnitTest.inc. The cases without
 * an entry below must not be reported.
 *
 * @package DekodeSecurity
 */

namespace DekodeSecurity\Tests\Comments;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffUnitTest;

/**
 * Class SuppressionUnitTest
 */
final class SuppressionUnitTest extends AbstractSniffUnitTest {

	/**
	 * Get a list of errors the sniff is expected to report.
	 *
	 * @return array<int, int> The line numbers as keys, the number of errors per line as values.
	 */
	protected function getErrorList() {
		return [
			1  => 10, // The suppressions that hide findings on their own line.
			13 => 1, // A security rule at the end of a line, without a reason.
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
