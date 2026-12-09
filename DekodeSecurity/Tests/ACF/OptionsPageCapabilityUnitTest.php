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

use PHP_CodeSniffer\Tests\Standards\AbstractSniffUnitTest;

/**
 * Class OptionsPageCapabilityUnitTest
 */
final class OptionsPageCapabilityUnitTest extends AbstractSniffUnitTest {

	/**
	 * Get a list of errors the sniff is expected to report.
	 *
	 * @return array<int, int> The line numbers as keys, the number of errors per line as values.
	 */
	protected function getErrorList() {
		return [
			14  => 1, // No settings.
			17  => 1, // Only a page title.
			20  => 1, // Settings without a capability.
			28  => 1, // A sub page without a capability.
			39  => 1, // The default capability is written out.
			47  => 1, // Every logged-in user.
			97  => 1, // A capability that every user has.
			105 => 1, // A user level that contributors have.
		];
	}

	/**
	 * Get a list of warnings the sniff is expected to report.
	 *
	 * @return array<int, int> The line numbers as keys, the number of warnings per line as values.
	 */
	protected function getWarningList() {
		return [
			52 => 1, // The settings are a variable.
			55 => 1, // A spread inside the settings.
		];
	}
}
