<?php
/**
 * Base class for the DekodeSecurity unit tests.
 *
 * PHP_CodeSniffer's AbstractSniffUnitTest only compares the number of errors
 * and warnings on each line. A test that extends this class lists the codes
 * it expects on each line instead, and fails when a line reports another
 * code, since projects silence findings by their code.
 *
 * @package DekodeSecurity
 */

namespace DekodeSecurity\Tests;

use PHP_CodeSniffer\Files\LocalFile;
use PHP_CodeSniffer\Tests\Standards\AbstractSniffUnitTest;
use PHPUnit\Framework\Attributes\Before;

/**
 * Class SniffUnitTestCase
 */
abstract class SniffUnitTestCase extends AbstractSniffUnitTest {

	/**
	 * Set up the standard and test directories before each test.
	 *
	 * PHP_CodeSniffer marks the parent method with the `@before` annotation,
	 * which PHPUnit 12 and later no longer read, so the attribute is needed.
	 *
	 * @return void
	 */
	#[Before]
	protected function setUpPrerequisites() { // phpcs:ignore Generic.CodeAnalysis.UselessOverridingMethod.Found -- Adds the attribute.
		parent::setUpPrerequisites();
	}

	/**
	 * Get the codes of the errors the sniff is expected to report.
	 *
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, string|string[]> The line numbers as keys, the code or codes reported on the line as values.
	 */
	abstract protected function getErrorCodes( string $test_file ): array;

	/**
	 * Get the codes of the warnings the sniff is expected to report.
	 *
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, string|string[]> The line numbers as keys, the code or codes reported on the line as values.
	 */
	abstract protected function getWarningCodes( string $test_file ): array;

	/**
	 * Get a list of errors the sniff is expected to report.
	 *
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, int> The line numbers as keys, the number of errors per line as values.
	 */
	final protected function getErrorList( $test_file = '' ) {
		return \array_map( 'count', $this->normalise( $this->getErrorCodes( $test_file ) ) );
	}

	/**
	 * Get a list of warnings the sniff is expected to report.
	 *
	 * @param string $test_file The name of the case file.
	 *
	 * @return array<int, int> The line numbers as keys, the number of warnings per line as values.
	 */
	final protected function getWarningList( $test_file = '' ) {
		return \array_map( 'count', $this->normalise( $this->getWarningCodes( $test_file ) ) );
	}

	/**
	 * Generate the failure messages for a processed case file, codes included.
	 *
	 * @param LocalFile $file The processed case file.
	 *
	 * @return string[]
	 */
	public function generateFailureMessages( LocalFile $file ) {
		$test_file = \basename( $file->getFilename() );

		return \array_merge(
			parent::generateFailureMessages( $file ),
			$this->compare_codes( 'error', $file->getErrors(), $this->getErrorCodes( $test_file ), $test_file ),
			$this->compare_codes( 'warning', $file->getWarnings(), $this->getWarningCodes( $test_file ), $test_file )
		);
	}

	/**
	 * Compare the codes reported on each line with the expected codes.
	 *
	 * @param string                          $type      Error or warning.
	 * @param array<int, array<int, array[]>> $found     The reports by line and column, as LocalFile gives them.
	 * @param array<int, string|string[]>     $expected  The expected codes by line.
	 * @param string                          $test_file The name of the case file.
	 *
	 * @return string[] A failure message for every line where the codes differ.
	 */
	private function compare_codes( string $type, array $found, array $expected, string $test_file ): array {
		$found_codes = [];
		foreach ( $found as $line => $columns ) {
			foreach ( $columns as $reports ) {
				foreach ( $reports as $report ) {
					$found_codes[ $line ][] = \substr( \strrchr( $report['source'], '.' ), 1 );
				}
			}
		}

		$expected = $this->normalise( $expected );
		$messages = [];
		foreach ( \array_keys( $found_codes + $expected ) as $line ) {
			$want = $expected[ $line ] ?? [];
			$got  = $found_codes[ $line ] ?? [];
			\sort( $want );
			\sort( $got );

			if ( $want !== $got ) {
				$messages[] = \sprintf(
					'[LINE %d] Expected %s codes [%s] but found [%s] in %s',
					$line,
					$type,
					\implode( ', ', $want ),
					\implode( ', ', $got ),
					$test_file
				);
			}
		}

		return $messages;
	}

	/**
	 * Turn every value of a code list into an array of codes.
	 *
	 * @param array<int, string|string[]> $codes The code or codes by line.
	 *
	 * @return array<int, string[]>
	 */
	private function normalise( array $codes ): array {
		return \array_map( static fn ( $line_codes ) => (array) $line_codes, $codes );
	}
}
