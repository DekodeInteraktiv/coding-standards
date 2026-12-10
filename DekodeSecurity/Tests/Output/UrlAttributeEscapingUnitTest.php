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

use DekodeSecurity\Tests\SniffUnitTestCase;

/**
 * Class UrlAttributeEscapingUnitTest
 */
final class UrlAttributeEscapingUnitTest extends SniffUnitTestCase {

	/**
	 * Get the codes of the errors the sniff is expected to report.
	 *
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, string|string[]> The line numbers as keys, the code or codes reported on the line as values.
	 */
	protected function getErrorCodes( string $test_file ): array {
		switch ( $test_file ) {
			case 'UrlAttributeEscapingUnitTest.1.inc':
				return [
					14  => 'WrongFunction', // esc_attr() in an href.
					17  => 'WrongFunction', // esc_html() in a src, with the short echo tag.
					21  => 'WrongFunction', // wp_kses_post() in a form action.
					41  => 'WrongFunction', // esc_attr() in a concatenated string.
					44  => 'WrongFunction', // A double-quoted string.
					47  => 'WrongFunction', // Single quotes around the attribute.
					59  => 'UnencodedQuote', // esc_url_raw() in a concatenated string.
					62  => 'UnencodedQuote', // The sanitize_url() name for esc_url_raw().
					65  => 'UnencodedQuote', // esc_js() around esc_url().
					68  => 'UnencodedQuote', // wp_kses_post() around esc_url_raw().
					81  => 'UnencodedQuote', // esc_url_raw() printed in a template.
					84  => 'WrongFunction', // A namespaced attribute.
					87  => 'WrongFunction', // A literal that is compared.
					90  => 'WrongFunction', // A string that starts with the variable.
					93  => 'WrongFunction', // The src of a script tag.
					96  => 'WrongFunction', // An attribute after a script has ended.
					112 => 'WrongFunction', // Echo with commas.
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
