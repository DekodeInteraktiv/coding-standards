<?php
/**
 * Test case file for the DekodeSecurity.Hooks.HandlerCapability sniff.
 *
 * Every add_action() and add_filter() call is one case. The comment above a case names the
 * code the sniff is expected to report; the line numbers in
 * HandlerCapabilityUnitTest.php refer to this file. Cases without an
 * expected code in the comment must not be reported.
 *
 * @package DekodeSecurity
 */

// NoCapabilityCheck: a closure that only verifies a nonce.
\add_action(
	'wp_ajax_save_thing',
	function () {
		\check_ajax_referer( 'save_thing' );
		\wp_send_json_success();
	}
);

// NoCapabilityCheck: a function in this file, as a string.
\add_action( 'wp_ajax_delete_thing', 'delete_thing' );

// NoCapabilityCheck: an admin-post.php handler.
\add_action( 'admin_post_export_things', 'delete_thing' );

// NoCapabilityCheck: the action name is built at run time.
\add_action( 'wp_ajax_' . $action, 'delete_thing' );

// NoCapabilityCheck: the action name is interpolated.
\add_action( "wp_ajax_{$action}", 'delete_thing' );

// NoCapabilityCheck: a handler that only calls code in other files.
\add_action(
	'wp_ajax_other_code',
	function () use ( $repository ) {
		Acme\Security\verify_request();
		$repository->delete_all();
	}
);

// Public: a handler for visitors.
\add_action( 'wp_ajax_nopriv_load_more', 'load_more' );

// Not reported: the same handler for logged-in users, which the case above reports.
\add_action( 'wp_ajax_load_more', 'load_more' );

// Public: an admin-post.php handler for visitors.
\add_action( 'admin_post_nopriv_sign_up', 'sign_up' );

// Undetermined: the callback is a variable.
\add_action( 'wp_ajax_variable', $callback );

// Not reported: a closure that checks a capability.
\add_action(
	'wp_ajax_closure_cap',
	static function () {
		if ( ! \current_user_can( 'edit_posts' ) ) {
			\wp_send_json_error( null, 403 );
		}
	}
);

// Not reported: a function in this file that checks a capability.
\add_action( 'wp_ajax_checked_thing', 'checked_thing' );

// Not reported: a callback declared in another file.
\add_action( 'wp_ajax_other_file', 'handler_from_another_file' );

// Not reported: a method of another object.
\add_action( 'wp_ajax_other_object', [ $controller, 'handle' ] );

// Not reported: a handler for visitors, silenced with the full code.
// phpcs:ignore DekodeSecurity.Hooks.HandlerCapability.Public -- Newsletter sign-up, open to everyone.
\add_action( 'wp_ajax_nopriv_newsletter', 'newsletter' );

// phpcs:set DekodeSecurity.Hooks.HandlerCapability custom_capability_functions[] can_manage_things
// Not reported: a helper listed in custom_capability_functions.
\add_action( 'wp_ajax_custom_helper', fn () => can_manage_things() || \wp_die() );

// phpcs:set DekodeSecurity.Hooks.HandlerCapability custom_capability_functions[]
// NoCapabilityCheck: the same helper when it is not listed.
\add_action( 'wp_ajax_custom_helper_unlisted', fn () => can_manage_things() || \wp_die() );

// Not reported: another hook.
\add_action( 'init', 'delete_thing' );

// Not reported: a method call.
$loader->add_action( 'wp_ajax_method_call', 'delete_thing' );

class Handlers_Test_Class {

	public function register(): void {
		// NoCapabilityCheck: a method of this class.
		\add_action( 'wp_ajax_method', [ $this, 'handle' ] );

		// Not reported: the check is reached through another method of this class.
		\add_action( 'wp_ajax_checked_method', [ $this, 'handle_checked' ] );
	}

	public function handle(): void {
		\check_ajax_referer( 'method' );
		\update_option( 'thing', 1 );
	}

	public function handle_checked(): void {
		$this->authorise();
		\update_option( 'thing', 1 );
	}

	private function authorise(): void {
		if ( ! \current_user_can( 'manage_options' ) ) {
			\wp_die();
		}
	}
}

function delete_thing(): void {
	\wp_delete_post( 1 );
}

function load_more(): void {
	\wp_send_json_success();
}

function checked_thing(): void {
	if ( ! \current_user_can( 'delete_posts' ) ) {
		\wp_die();
	}
}

// NoCapabilityCheck: add_filter() registers a handler like add_action() does.
\add_filter( 'wp_ajax_filter_thing', 'delete_thing' );

// Public: the admin-post.php hook for visitors who send no action.
\add_action( 'admin_post_nopriv', 'delete_thing' );

// Not reported: the same hook for logged-in users, which the case above reports.
\add_action( 'admin_post', 'delete_thing' );

// NoCapabilityCheck: an action that starts with nopriv.
\add_action( 'wp_ajax_noprivate_thing', 'delete_thing' );

// Not reported: a WordPress filter that starts like a handler hook.
\add_filter( 'admin_post_thumbnail_html', 'delete_thing' );

// Not reported: admin-ajax.php has no hook for a request without an action.
\add_action( 'wp_ajax', 'delete_thing' );

// Not reported: hooks that only start the same way.
\add_action( 'wp_ajaxify', 'delete_thing' );
\add_action( 'admin_postpone', 'delete_thing' );

// Public: the handler for visitors has another callback than the one below.
\add_action( 'wp_ajax_nopriv_delete_item', 'load_more' );

// NoCapabilityCheck: the callback for logged-in users is not the one registered for visitors.
\add_action( 'wp_ajax_delete_item', 'delete_thing' );

// NoCapabilityCheck: the hook for visitors is only named in remove_action().
\remove_action( 'wp_ajax_nopriv_remove_thing', 'delete_thing' );
\add_action( 'wp_ajax_remove_thing', 'delete_thing' );
