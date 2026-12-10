<?php
/**
 * Bootstrap file for running the tests.
 *
 * Loads the PHP_CodeSniffer autoloader and test bootstrap, the way the
 * WordPress Coding Standards do it, and maps every unit test class to its
 * standard directory, which PHP_CodeSniffer's AllSniffs test suite would
 * otherwise provide.
 *
 * @package DekodeSecurity
 */

if ( ! defined( 'PHP_CODESNIFFER_IN_TESTS' ) ) {
	define( 'PHP_CODESNIFFER_IN_TESTS', true );
}

$composer_phpcs_path = dirname( __DIR__, 2 ) . '/vendor/squizlabs/php_codesniffer';

if ( false === is_dir( $composer_phpcs_path ) ) {
	echo "Uh oh... can't find PHPCS.\n\nRun `composer install`.\n";

	die( 1 );
}

require_once $composer_phpcs_path . '/autoload.php';
require_once $composer_phpcs_path . '/tests/bootstrap.php';

// The globals PHP_CodeSniffer's AllSniffs test suite would initialize.
$GLOBALS['PHP_CODESNIFFER_SNIFF_CODES']      = $GLOBALS['PHP_CODESNIFFER_SNIFF_CODES'] ?? [];
$GLOBALS['PHP_CODESNIFFER_FIXABLE_CODES']    = $GLOBALS['PHP_CODESNIFFER_FIXABLE_CODES'] ?? [];
$GLOBALS['PHP_CODESNIFFER_SNIFF_CASE_FILES'] = $GLOBALS['PHP_CODESNIFFER_SNIFF_CASE_FILES'] ?? [];

// Allow autoloading of the classes inside the installed standards, the way
// the PHP_CodeSniffer runner does it. The sniff extends classes from other
// standards, which the composer autoloader does not know.
$installed_standards = \PHP_CodeSniffer\Util\Standards::getInstalledStandardDetails();
foreach ( $installed_standards as $details ) {
	\PHP_CodeSniffer\Autoload::addSearchPath( $details['path'], $details['namespace'] );
}

// Map every unit test class to the standard directory and test directory,
// so AbstractSniffUnitTest can find the sniff and the case files.
$standard_dir = dirname( __DIR__ );
$tests_dir    = $standard_dir . '/Tests/';
$prefix       = $standard_dir . '/';

$iterator = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator( $tests_dir, FilesystemIterator::SKIP_DOTS )
);

foreach ( $iterator as $file ) {
	if ( false === $file->isFile() || ! str_ends_with( $file->getFilename(), 'UnitTest.php' ) ) {
		continue;
	}

	// The path relative to the standard directory, without the extension:
	// Tests/REST/PermissionCallbackUnitTest. On Windows the path mixes both separators.
	$relative = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $prefix ), -4 ) );
	$parts    = explode( '/', $relative );
	array_shift( $parts ); // Drop "Tests".

	$class = 'DekodeSecurity\\Tests\\' . implode( '\\', $parts );

	if ( ! isset( $GLOBALS['PHP_CODESNIFFER_STANDARD_DIRS'][ $class ] ) ) {
		$GLOBALS['PHP_CODESNIFFER_STANDARD_DIRS'][ $class ] = $standard_dir;
		$GLOBALS['PHP_CODESNIFFER_TEST_DIRS'][ $class ]     = $tests_dir;
	}
}

unset( $composer_phpcs_path, $installed_standards, $details, $standard_dir, $tests_dir, $prefix, $iterator, $file, $relative, $parts, $class );
