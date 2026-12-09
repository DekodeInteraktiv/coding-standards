<?php
/**
 * Unit test for the UrlAttributeEscaping sniff.
 *
 * The expected line numbers refer to the UrlAttributeEscapingUnitTest.*.inc
 * case files. The cases without an entry below must not be reported.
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
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, int> The line numbers as keys, the number of errors per line as values.
	 */
	protected function getErrorList( $test_file = '' ) {
		switch ( $test_file ) {
			case 'UrlAttributeEscapingUnitTest.1.inc':
				return [
					14  => 1, // esc_attr() in an href.
					17  => 1, // esc_html() in a src, with the short echo tag.
					21  => 1, // wp_kses_post() in a form action.
					41  => 1, // esc_attr() in a concatenated string.
					44  => 1, // A double-quoted string.
					47  => 1, // Single quotes around the attribute.
					59  => 1, // esc_url_raw() in a concatenated string.
					62  => 1, // The sanitize_url() name for esc_url_raw().
					65  => 1, // esc_js() around esc_url().
					68  => 1, // wp_kses_post() around esc_url_raw().
					81  => 1, // esc_url_raw() printed in a template.
					84  => 1, // A namespaced attribute.
					87  => 1, // A literal that is compared.
					90  => 1, // A string that starts with the variable.
					93  => 1, // The src of a script tag.
					96  => 1, // An attribute after a script has ended.
					112 => 1, // Echo with commas.
				];

			default:
				return [];
		}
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
