<?php
/**
 * Unit test for the UrlAttributeEscaping sniff.
 *
 * The expected line numbers refer to UrlAttributeEscapingUnitTest.inc. The cases without
 * an entry below must not be reported.
 *
 * @package DekodeSecurity
 */

namespace DekodeSecurity\Tests\Output;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffUnitTest;

/**
 * Class UrlAttributeEscapingUnitTest
 */
final class UrlAttributeEscapingUnitTest extends AbstractSniffUnitTest {

	/**
	 * Get a list of errors the sniff is expected to report.
	 *
	 * @return array<int, int> The line numbers as keys, the number of errors per line as values.
	 */
	protected function getErrorList() {
		return [
			14 => 1, // esc_attr() in an href.
			17 => 1, // esc_html() in a src, with the short echo tag.
			21 => 1, // wp_kses_post() in a form action.
			41 => 1, // esc_attr() in a concatenated string.
			44 => 1, // A double-quoted string.
			47 => 1, // Single quotes around the attribute.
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
