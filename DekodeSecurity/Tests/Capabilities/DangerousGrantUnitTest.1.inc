<?php
/**
 * Test case file for the DekodeSecurity.Capabilities.DangerousGrant sniff.
 *
 * The comment above a case names the code the sniff is expected to report;
 * the line numbers in DangerousGrantUnitTest.php refer to this file. Cases
 * without an expected code in the comment must not be reported.
 *
 * @package DekodeSecurity
 */

// UnfilteredCapability: granted to a role.
$role->add_cap( 'unfiltered_html' );

// UnfilteredCapability: mapped to another capability.
\add_filter(
	'map_meta_cap',
	function ( $caps, $cap ) {
		return 'unfiltered_html' === $cap ? [ 'edit_posts' ] : $caps;
	},
	10,
	2
);

// UnfilteredCapability: unfiltered uploads given to a user.
$allcaps["unfiltered_upload"] = true;

\add_filter(
	'upload_mimes',
	function ( array $mimes ): array {
		// SvgUpload: added in an upload_mimes filter.
		$mimes['svg'] = 'image/svg+xml';

		// SvgUpload: both extensions in one key.
		$mimes['svg|svgz'] = 'image/svg+xml';

		// SvgUpload: added as an array item.
		return \array_merge( $mimes, [ 'svgz' => 'image/svg+xml' ] );
	}
);

// SvgUpload: added in an arrow function.
\add_filter( 'upload_mimes', fn ( array $mimes ): array => $mimes + [ 'svg' => 'image/svg+xml' ] );

// Not reported: a map of mime types, which allows nothing by itself.
const MIME_TYPES = [
	'png' => 'image/png',
	'svg' => 'image/svg+xml',
];

// Not reported: the capability is checked.
if ( \current_user_can( 'unfiltered_html' ) ) {
	return;
}

// Not reported: the capability is checked on a user.
$user->has_cap( 'unfiltered_html' );

// Not reported: the capability is taken away.
$role->remove_cap( 'unfiltered_html' );

// Not reported: the mime type is compared.
if ( 'image/svg+xml' === $mime ) {
	return;
}

// Not reported: the mime type is set for something else.
$headers['Content-Type'] = 'image/svg+xml';

\add_filter(
	'upload_mimes',
	function ( array $mimes ): array {
		// Not reported: silenced with the full code.
		// phpcs:ignore DekodeSecurity.Capabilities.DangerousGrant.SvgUpload -- Files are sanitised on upload in Uploads\sanitise_svg().
		$mimes['svg'] = 'image/svg+xml';

		return $mimes;
	}
);

// SvgUpload: added in an arrow function that follows another one.
\add_filter( 'upload_mimes', fn ( array $mimes ): array => \array_filter( $mimes, fn ( $mime ) => 'text/plain' !== $mime ) + [ 'svg' => 'image/svg+xml' ] );

class Uploads_Test_Class {

	// SvgUpload: a constant that a function in this file uses.
	private const MIMES = [
		'svg' => 'image/svg+xml',
	];

	// Not reported: a constant that no function in this file uses.
	public const ICONS = [
		'svg' => 'image/svg+xml',
	];

	public function add_mimes( array $mimes ): array {
		return \array_merge( $mimes, self::MIMES );
	}
}

// UnfilteredUploads: every file type is allowed.
\define( 'ALLOW_UNFILTERED_UPLOADS', true );

// Not reported: the constant is switched off.
define( 'ALLOW_UNFILTERED_UPLOADS', false );

// Not reported: the constant is read.
if ( \defined( 'ALLOW_UNFILTERED_UPLOADS' ) ) {
	return;
}

// UnfilteredUploads: a global const declares the constant, as define() does.
const ALLOW_UNFILTERED_UPLOADS = true;

// UnfilteredUploads: the constant is one of several in the declaration.
const UPLOAD_LIMIT = 10, ALLOW_UNFILTERED_UPLOADS = 1;

// Not reported: the constant is false.
const ALLOW_UNFILTERED_UPLOADS = false;

// Not reported: a class constant with the same name.
class Upload_Settings {
	const ALLOW_UNFILTERED_UPLOADS = true;
}
