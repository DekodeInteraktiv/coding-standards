<?php
/**
 * Test case file for the DekodeSecurity.REST.PermissionCallback sniff.
 *
 * Every register_rest_route() call is one case. The comment above a case
 * names the code the sniff is expected to report; the line numbers in
 * PermissionCallbackUnitTest.php refer to this file. Cases without an
 * expected code in the comment must not be reported.
 *
 * @package DekodeSecurity
 */

use function Acme\check_capability;

// Missing: a single endpoint without a permission_callback.
\register_rest_route(
	'test/v1',
	'/single',
	[
		'methods'  => \WP_REST_Server::READABLE,
		'callback' => 'get_thing',
	]
);

// Missing: one endpoint of several has no permission_callback.
\register_rest_route(
	'test/v1',
	'/multiple',
	[
		[
			'methods'  => \WP_REST_Server::READABLE,
			'callback' => 'get_thing',
		],
		[
			'methods'             => \WP_REST_Server::EDITABLE,
			'callback'            => 'update_thing',
			'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
		],
	]
);

// Missing: the permission_callback is null.
\register_rest_route(
	'test/v1',
	'/null',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => null,
	]
);

// Missing: arguments passed by name, no permission_callback.
\register_rest_route(
	args: [
		'methods'  => \WP_REST_Server::READABLE,
		'callback' => 'get_thing',
	],
);

// Missing: the permission_callback is false, which WordPress skips.
\register_rest_route(
	'test/v1',
	'/false',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => false,
	]
);

// Missing: the permission_callback is an empty string.
\register_rest_route(
	'test/v1',
	'/empty-string',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => '',
	]
);

// Missing: the permission_callback is zero.
\register_rest_route(
	'test/v1',
	'/zero',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => 0,
	]
);

// Missing: the permission_callback is an empty array.
\register_rest_route(
	'test/v1',
	'/empty-array',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => [],
	]
);

// Missing: the second endpoint of several has no permission_callback.
\register_rest_route(
	'test/v1',
	'/multiple-second',
	[
		[
			'methods'             => \WP_REST_Server::READABLE,
			'callback'            => 'get_thing',
			'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
		],
		[
			'methods'  => \WP_REST_Server::EDITABLE,
			'callback' => 'update_thing',
		],
	]
);

// Public: '__return_true'.
\register_rest_route(
	'test/v1',
	'/return-true',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => '__return_true',
	]
);

// Public: '\__return_true( ... )'.
\register_rest_route(
	'test/v1',
	'/return-true-callable',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => \__return_true(...),
	]
);

// Public: 'fn() => true'.
\register_rest_route(
	'test/v1',
	'/fn-true',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => true,
	]
);

// Public: 'static function () { return true; }'.
\register_rest_route(
	'test/v1',
	'/static-true',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => static function () {
			return true;
		},
	]
);

// Public: a function in this file that only returns true.
\register_rest_route(
	'test/v1',
	'/helper-true',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => 'always_true',
	]
);

// NoCapabilityCheck: 'is_user_logged_in'.
\register_rest_route(
	'test/v1',
	'/logged-in',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => 'is_user_logged_in',
	]
);

// NoCapabilityCheck: 'is_admin', which says where the request runs.
\register_rest_route(
	'test/v1',
	'/is-admin',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => 'is_admin',
	]
);

// NoCapabilityCheck: 'fn() => \is_user_logged_in()'.
\register_rest_route(
	'test/v1',
	'/fn-logged-in',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => \is_user_logged_in(),
	]
);

// NoCapabilityCheck: a function in this file that only verifies a nonce, as a string.
\register_rest_route(
	'test/v1',
	'/nonce',
	[
		'methods'             => \WP_REST_Server::EDITABLE,
		'callback'            => 'update_thing',
		'permission_callback' => 'nonce_only',
	]
);

// NoCapabilityCheck: the same function as a first-class callable.
\register_rest_route(
	'test/v1',
	'/nonce-callable',
	[
		'methods'             => \WP_REST_Server::EDITABLE,
		'callback'            => 'update_thing',
		'permission_callback' => nonce_only(...),
	]
);

// NoCapabilityCheck: a closure that returns a WP_Error.
\register_rest_route(
	'test/v1',
	'/wp-error',
	[
		'methods'             => \WP_REST_Server::EDITABLE,
		'callback'            => 'update_thing',
		'permission_callback' => function () {
			return new \WP_Error( 'rest_forbidden', 'Not allowed.' );
		},
	]
);

// Undetermined: the route arguments come from a function call.
\register_rest_route( 'test/v1', '/dynamic', get_route_args() );

// Undetermined: a spread inside the endpoint array.
\register_rest_route(
	'test/v1',
	'/spread',
	[
		'methods'  => \WP_REST_Server::READABLE,
		'callback' => 'get_thing',
		...$extra,
	]
);

// Undetermined: the arguments are unpacked.
\register_rest_route( ...$route );

// Undetermined: the permission_callback is a variable.
\register_rest_route(
	'test/v1',
	'/variable',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => $permission_callback,
	]
);

// Undetermined: the permission_callback is a ternary.
\register_rest_route(
	'test/v1',
	'/ternary',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => $is_public ? '__return_true' : 'capability_check',
	]
);

// Undetermined: the closure is wrapped in parentheses.
\register_rest_route(
	'test/v1',
	'/parentheses',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => ( fn () => true ),
	]
);

// Not reported: a closure that checks a capability.
\register_rest_route(
	'test/v1',
	'/closure-cap',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn ( \WP_REST_Request $request ) => \current_user_can( 'edit_post', $request['id'] ),
	]
);

// Not reported: a function in this file that checks a capability.
\register_rest_route(
	'test/v1',
	'/helper-cap',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => 'capability_check',
	]
);

// Not reported: '__return_false'.
\register_rest_route(
	'test/v1',
	'/return-false',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => '__return_false',
	]
);

// Not reported: a callback declared in another file.
\register_rest_route(
	'test/v1',
	'/other-file',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => 'capability_check_from_another_file',
	]
);

// Not reported: a callback that calls an imported function.
\register_rest_route(
	'test/v1',
	'/imported',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => check_capability(),
	]
);

// Not reported: a callback that calls a function in another namespace.
\register_rest_route(
	'test/v1',
	'/other-namespace',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => \Acme\Security\check_permission(),
	]
);

// Not reported: the finding is silenced with the full code.
\register_rest_route(
	'test/v1',
	'/ignored',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'handle_webhook',
		// phpcs:ignore DekodeSecurity.REST.PermissionCallback.Public -- Payment webhook, the signature is verified in the callback.
		'permission_callback' => '__return_true',
	]
);

// Not reported: a method of another class, as a callable array.
\register_rest_route(
	'test/v1',
	'/other-class-array',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => [ Other_Class::class, 'can_edit' ],
	]
);

// Not reported: a method of another class, as a string.
\register_rest_route(
	'test/v1',
	'/other-class-string',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => 'Other_Class::can_edit',
	]
);

// Not reported: a method of another object, as a callable array.
\register_rest_route(
	'test/v1',
	'/other-object-array',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => [ $permissions, 'can_edit' ],
	]
);

// Not reported: the capability function is called through call_user_func().
\register_rest_route(
	'test/v1',
	'/call-user-func',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => \call_user_func( 'current_user_can', 'edit_posts' ),
	]
);

// phpcs:set DekodeSecurity.REST.PermissionCallback custom_capability_functions[] can_manage_members
// Not reported: a helper listed in custom_capability_functions.
\register_rest_route(
	'test/v1',
	'/custom-helper',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => can_manage_members(),
	]
);

// phpcs:set DekodeSecurity.REST.PermissionCallback custom_capability_functions[]
// NoCapabilityCheck: the same helper when it is not listed.
\register_rest_route(
	'test/v1',
	'/custom-helper-unlisted',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => can_manage_members(),
	]
);

// Not reported: a missing callback in one of several endpoints, silenced above the endpoint.
\register_rest_route(
	'test/v1',
	'/ignored-endpoint',
	[
		[
			'methods'             => \WP_REST_Server::EDITABLE,
			'callback'            => 'update_thing',
			'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
		],
		// phpcs:ignore DekodeSecurity.REST.PermissionCallback.Missing -- Public list, it holds published content only.
		[
			'methods'  => \WP_REST_Server::READABLE,
			'callback' => 'get_thing',
		],
	]
);

// Not reported: silenced above the key, with the value on the next line.
\register_rest_route(
	'test/v1',
	'/ignored-next-line',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'handle_webhook',
		// phpcs:ignore DekodeSecurity.REST.PermissionCallback.Public -- Payment webhook, the signature is verified in the callback.
		'permission_callback' =>
			'__return_true',
	]
);

// Not reported: a method call and a call without arguments.
$object->register_rest_route(
	'test/v1',
	'/method-call',
	[
		'methods'  => \WP_REST_Server::READABLE,
		'callback' => 'get_thing',
	]
);
register_rest_route();

class Routes_Test_Class {

	public function register_routes(): void {
		// NoCapabilityCheck: '[ $this, "login_only" ]', the method only checks the login.
		\register_rest_route(
			'test/v1',
			'/array-this',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => 'get_thing',
				'permission_callback' => [ $this, 'login_only' ],
			]
		);

		// NoCapabilityCheck: '[ self::class, "login_only" ]', the method only checks the login.
		\register_rest_route(
			'test/v1',
			'/array-self',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => 'get_thing',
				'permission_callback' => [ self::class, 'login_only' ],
			]
		);

		// NoCapabilityCheck: a first-class callable where two methods call each other.
		\register_rest_route(
			'test/v1',
			'/recursive',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => 'get_thing',
				'permission_callback' => $this->recursive_a(...),
			]
		);

		// Not reported: the check is reached through another method of this class.
		\register_rest_route(
			'test/v1',
			'/through-method',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => 'get_thing',
				'permission_callback' => [ $this, 'can_delete' ],
			]
		);

		// Not reported: a method that checks a capability with has_cap().
		\register_rest_route(
			'test/v1',
			'/has-cap',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => 'get_thing',
				'permission_callback' => [ $this, 'can_edit_post' ],
			]
		);

		// Not reported: a key named permission_callback inside the args schema.
		\register_rest_route(
			'test/v1',
			'/args-schema',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => 'get_thing',
				'permission_callback' => fn () => \current_user_can( 'read' ),
				'args'                => [
					'id' => [
						'permission_callback' => '__return_true',
					],
				],
			]
		);

		// Not reported: a method of another object.
		\register_rest_route(
			'test/v1',
			'/other-object',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => 'get_thing',
				'permission_callback' => fn () => $this->permission_service->is_allowed(),
			]
		);

		// Not reported: a method of a property object, as a first-class callable.
		\register_rest_route(
			'test/v1',
			'/other-object-callable',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => 'get_thing',
				'permission_callback' => $this->permission_service->is_allowed( ... ),
			]
		);

		// Not reported: a parent method.
		\register_rest_route(
			'test/v1',
			'/parent',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => 'get_thing',
				'permission_callback' => fn () => parent::check_permission(),
			]
		);
	}

	public function login_only(): bool {
		return \is_user_logged_in();
	}

	public function recursive_a(): bool {
		return $this->recursive_b();
	}

	public function recursive_b(): bool {
		return \is_user_logged_in() && $this->recursive_a();
	}

	public function can_delete(): bool {
		return $this->user_can_delete();
	}

	public function user_can_delete(): bool {
		return \current_user_can( 'delete_posts' );
	}

	public function can_edit_post( \WP_Post $post ): bool {
		$user = \wp_get_current_user();
		return $user->has_cap( 'edit_post', $post->ID );
	}
}

function always_true(): bool {
	return true;
}

function nonce_only(): bool {
	return \wp_verify_nonce( \sanitize_text_field( \wp_unslash( $_REQUEST['_wpnonce'] ?? '' ) ), 'test-nonce' );
}

function capability_check(): bool {
	return \current_user_can( 'manage_options' );
}
// NoCapabilityCheck: 'is_user_logged_in', as a first-class callable.
\register_rest_route(
	'test/v1',
	'/login-callable',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => \is_user_logged_in( ... ),
	]
);

// NoCapabilityCheck: 'get_current_user_id', as a first-class callable without the backslash.
\register_rest_route(
	'test/v1',
	'/user-id-callable',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => get_current_user_id(...),
	]
);

// Undetermined: a spread after the permission_callback can replace it.
\register_rest_route(
	'test/v1',
	'/spread-after',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
		...$overrides,
	]
);

// Public: the second permission_callback replaces the first.
\register_rest_route(
	'test/v1',
	'/duplicate-key',
	[
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
		'permission_callback' => '__return_true',
	]
);

// Not reported: the permission_callback replaces what a spread before it sets.
\register_rest_route(
	'test/v1',
	'/spread-before',
	[
		...$defaults,
		'methods'             => \WP_REST_Server::READABLE,
		'callback'            => 'get_thing',
		'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
	]
);
