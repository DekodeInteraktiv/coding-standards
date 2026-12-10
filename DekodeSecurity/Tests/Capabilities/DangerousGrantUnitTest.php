<?php
/**
 * Unit test for the DangerousGrant sniff.
 *
 * The expected line numbers refer to the DangerousGrantUnitTest.*.inc case files.
 * The cases without an entry below must not be reported.
 *
 * @package DekodeSecurity
 */

namespace DekodeSecurity\Tests\Capabilities;

use DekodeSecurity\Tests\SniffUnitTestCase;

/**
 * Class DangerousGrantUnitTest
 */
final class DangerousGrantUnitTest extends SniffUnitTestCase {

	/**
	 * Get the codes of the errors the sniff is expected to report.
	 *
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, string|string[]> The line numbers as keys, the code or codes reported on the line as values.
	 */
	protected function getErrorCodes( string $test_file ): array {
		switch ( $test_file ) {
			case 'DangerousGrantUnitTest.1.inc':
				return [
					13  => 'UnfilteredCapability', // Granted to a role.
					19  => 'UnfilteredCapability', // Mapped to another capability.
					26  => 'UnfilteredCapability', // Unfiltered uploads given to a user.
					32  => 'SvgUpload', // Added in an upload_mimes filter.
					35  => 'SvgUpload', // Both extensions in one key.
					38  => 'SvgUpload', // Added as an array item.
					43  => 'SvgUpload', // Added in an arrow function.
					82  => 'SvgUpload', // Added in an arrow function that follows another one.
					88  => 'SvgUpload', // A constant that a function in this file uses.
					102 => 'UnfilteredUploads', // ALLOW_UNFILTERED_UPLOADS is defined.
					113 => 'UnfilteredUploads', // A global const.
					116 => 'UnfilteredUploads', // One of several constants in a const declaration.
				];

			case 'DangerousGrantUnitTest.2.inc':
				return [
					14 => 'UnfilteredUploads', // define() in a namespace.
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
