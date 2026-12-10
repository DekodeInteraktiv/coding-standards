<?php
/**
 * Unit test for the Suppression sniff.
 *
 * The expected line numbers refer to the SuppressionUnitTest.*.inc case files.
 * The cases without an entry below must not be reported.
 *
 * @package DekodeSecurity
 */

namespace DekodeSecurity\Tests\Comments;

use DekodeSecurity\Tests\SniffUnitTestCase;

/**
 * Class SuppressionUnitTest
 */
final class SuppressionUnitTest extends SniffUnitTestCase {

	/**
	 * Get the codes of the errors the sniff is expected to report.
	 *
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, string|string[]> The line numbers as keys, the code or codes reported on the line as values.
	 */
	protected function getErrorCodes( string $test_file ): array {
		switch ( $test_file ) {
			case 'SuppressionUnitTest.1.inc':
				return [
					15 => 'NoReason', // A security rule at the end of a line.
				];

			case 'SuppressionUnitTest.2.inc': // No rule at the end of a line.
			case 'SuppressionUnitTest.3.inc': // No rule on the line above.
			case 'SuppressionUnitTest.7.inc': // The old annotation for a block of lines.
			case 'SuppressionUnitTest.8.inc': // The old annotation for one line.
			case 'SuppressionUnitTest.9.inc': // No rule for the rest of the file.
			case 'SuppressionUnitTest.10.inc': // The old annotation in the text of a docblock.
			case 'SuppressionUnitTest.11.inc': // The old annotation as a docblock tag.
				return [
					1 => 'Blanket',
				];

			case 'SuppressionUnitTest.4.inc': // A security rule on the line above.
			case 'SuppressionUnitTest.5.inc': // A whole standard, which holds security rules.
			case 'SuppressionUnitTest.6.inc': // A security rule for a block of lines.
				return [
					1 => 'NoReason',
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
		return [];
	}
}
