<?php
/**
 * Unit test for the OptionsPageCapability sniff.
 *
 * The expected line numbers refer to OptionsPageCapabilityUnitTest.inc. The cases without
 * an entry below must not be reported.
 *
 * @package DekodeSecurity
 */

namespace DekodeSecurity\Tests\ACF;

use DekodeSecurity\Tests\SniffUnitTestCase;

/**
 * Class OptionsPageCapabilityUnitTest
 */
final class OptionsPageCapabilityUnitTest extends SniffUnitTestCase {

	/**
	 * Get the codes of the errors the sniff is expected to report.
	 *
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, string|string[]> The line numbers as keys, the code or codes reported on the line as values.
	 */
	protected function getErrorCodes( string $test_file ): array {
		return [
			14  => 'Missing', // No settings.
			17  => 'Missing', // Only a page title.
			20  => 'Missing', // Settings without a capability.
			28  => 'Missing', // A sub page without a capability.
			39  => 'LowCapability', // The default capability is written out.
			47  => 'LowCapability', // Every logged-in user.
			97  => 'LowCapability', // A capability that every user has.
			105 => 'LowCapability', // A user level that contributors have.
			124 => 'LowCapability', // The second capability replaces the first.
		];
	}

	/**
	 * Get the codes of the warnings the sniff is expected to report.
	 *
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, string|string[]> The line numbers as keys, the code or codes reported on the line as values.
	 */
	protected function getWarningCodes( string $test_file ): array {
		return [
			52  => 'Undetermined', // The settings are a variable.
			55  => 'Undetermined', // A spread inside the settings.
			111 => 'Undetermined', // A spread after the capability can replace it.
		];
	}
}
