<?php
/**
 * Test case file for the DekodeSecurity.Hooks.HandlerCapability sniff, without a handler for visitors.
 *
 * @package DekodeSecurity
 */

// NoCapabilityCheck: the admin-post.php hook for a request without an action.
\add_action( 'admin_post', 'export_things' );

function export_things(): void {
	\check_admin_referer( 'export_things' );
}
