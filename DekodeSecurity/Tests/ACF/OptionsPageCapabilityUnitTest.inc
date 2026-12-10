<?php
/**
 * Test case file for the DekodeSecurity.ACF.OptionsPageCapability sniff.
 *
 * Every call is one case. The comment above a case names the code the sniff
 * is expected to report; the line numbers in
 * OptionsPageCapabilityUnitTest.php refer to this file. Cases without an
 * expected code in the comment must not be reported.
 *
 * @package DekodeSecurity
 */

// Missing: no settings.
\acf_add_options_page();

// Missing: only a page title.
\acf_add_options_page( 'Site settings' );

// Missing: settings without a capability.
\acf_add_options_page(
	[
		'page_title' => 'Site settings',
		'menu_slug'  => 'site-settings',
	]
);

// Missing: a sub page without a capability.
\acf_add_options_sub_page(
	[
		'page_title'  => 'Footer',
		'parent_slug' => 'site-settings',
	]
);

// LowCapability: the default capability is written out.
\acf_add_options_page(
	[
		'page_title' => 'Site settings',
		'capability' => 'edit_posts',
	]
);

// LowCapability: every logged-in user.
\acf_add_options_sub_page(
	array(
		'page_title' => 'Footer',
		'capability' => "read",
	)
);

// Undetermined: the settings are a variable.
\acf_add_options_page( $settings );

// Undetermined: a spread inside the settings.
\acf_add_options_page(
	[
		'page_title' => 'Site settings',
		...$defaults,
	]
);

// Not reported: a capability that contributors do not have.
\acf_add_options_page(
	[
		'page_title' => 'Site settings',
		'capability' => 'manage_options',
	]
);

// Not reported: the capability is a constant.
\acf_add_options_sub_page(
	[
		'page_title' => 'Footer',
		'capability' => self::CAPABILITY,
	]
);

// Not reported: the settings are passed by name.
\acf_add_options_page(
	page: [
		'page_title' => 'Site settings',
		'capability' => 'edit_theme_options',
	],
);

// Not reported: silenced with the full code.
// phpcs:ignore DekodeSecurity.ACF.OptionsPageCapability.Missing -- Editorial notes, every writer maintains them.
\acf_add_options_page( 'Editorial notes' );

// Not reported: a method call.
$acf->acf_add_options_page();

// LowCapability: a capability that every user has.
\acf_add_options_page(
	[
		'page_title' => 'Site settings',
		'capability' => 'exist',
	]
);

// LowCapability: a user level that contributors have.
\acf_add_options_page(
	[
		'page_title' => 'Site settings',
		'capability' => 'level_1',
	]
);


// Undetermined: a spread after the capability can replace it.
\acf_add_options_page(
	[
		'page_title' => 'Site settings',
		'capability' => 'manage_options',
		...$args,
	]
);

// LowCapability: the second capability replaces the first.
\acf_add_options_page(
	[
		'page_title' => 'Site settings',
		'capability' => 'manage_options',
		'capability' => 'edit_posts',
	]
);

// Not reported: the capability replaces what a spread before it sets.
\acf_add_options_page(
	[
		...$args,
		'page_title' => 'Site settings',
		'capability' => 'manage_options',
	]
);
