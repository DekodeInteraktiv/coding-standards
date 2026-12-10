<?php
/**
 * Test case file for the DekodeSecurity.REST.PermissionCallback sniff, in a namespace.
 *
 * Every register_rest_route() call is one case. The comment above a case
 * names the code the sniff is expected to report; the line numbers in
 * PermissionCallbackUnitTest.php refer to this file. Cases marked as not
 * reported must stay silent.
 *
 * @package DekodeSecurity
 */

namespace Acme\Plugin;

// NoCapabilityCheck: a function in this file, called with its fully qualified name.
\register_rest_route(
	'test/v1',
	'/qualified',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => \Acme\Plugin\login_only(),
	]
);

// NoCapabilityCheck: a function in this file, called relative to the namespace.
\register_rest_route(
	'test/v1',
	'/relative',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => namespace\login_only(),
	]
);

// NoCapabilityCheck: a function in this file, as a string with the namespace.
\register_rest_route(
	'test/v1',
	'/string',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => __NAMESPACE__ . '\\login_only',
	]
);

// Not reported: a function in this file that checks a capability, called with its fully qualified name.
\register_rest_route(
	'test/v1',
	'/qualified-cap',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => \Acme\Plugin\capability_check(),
	]
);

// Not reported: a function in this namespace that is declared in another file.
\register_rest_route(
	'test/v1',
	'/qualified-other-file',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => \Acme\Plugin\can_manage(),
	]
);

// Not reported: a function in another namespace with the same name.
\register_rest_route(
	'test/v1',
	'/other-namespace',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => \Acme\Other\login_only(),
	]
);

function login_only(): bool {
	return \is_user_logged_in();
}

function capability_check(): bool {
	return \current_user_can( 'manage_options' );
}

// Not reported: a string names the global function, which is not the one in this namespace.
\register_rest_route(
	'test/v1',
	'/string-global',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => 'login_only',
	]
);

// Not reported: a function with the same name in another namespace, as a string.
\register_rest_route(
	'test/v1',
	'/string-other-namespace',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => 'Acme\Other\login_only',
	]
);

// Not reported: a function with the same name in another namespace, as a first-class callable.
\register_rest_route(
	'test/v1',
	'/callable-other-namespace',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => \Acme\Other\login_only(...),
	]
);

// NoCapabilityCheck: the global function, not the function in this namespace that checks a capability.
\register_rest_route(
	'test/v1',
	'/global-call',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => \capability_check(),
	]
);

// NoCapabilityCheck: a function in this file, as a fully qualified string.
\register_rest_route(
	'test/v1',
	'/string-qualified',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => '\Acme\Plugin\login_only',
	]
);

// NoCapabilityCheck: a function in this file, as an unqualified first-class callable.
\register_rest_route(
	'test/v1',
	'/callable-unqualified',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => login_only(...),
	]
);
