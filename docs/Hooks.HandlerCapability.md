# Hooks.HandlerCapability

`DekodeSecurity.Hooks.HandlerCapability` fails when a handler for `admin-ajax.php` or `admin-post.php` can be called without a capability check. It reads every `add_action()` and `add_filter()` call on a `wp_ajax_*` or `admin_post_*` hook, and on `admin_post` and `admin_post_nopriv`, which run for a request to `admin-post.php` without an action.

| Code                | Level   | Reported when                                                                                                                                         |
| ------------------- | ------- | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| `NoCapabilityCheck` | error   | The callback is a closure, function or method in the same file, and no capability check is found in it. Every logged-in user can call the handler.     |
| `Public`            | error   | The hook is `wp_ajax_nopriv_*`, `admin_post_nopriv_*` or `admin_post_nopriv`, which runs for visitors who are not logged in.                           |
| `Undetermined`      | warning | The callback can not be read, for example a variable.                                                                                                  |

A handler passes when it calls `current_user_can()`, `user_can()`, `author_can()`, `is_super_admin()` or `WP_User::has_cap()`, directly or through a function or method declared in the same file. A nonce stops forged requests, and does not say who may make the request.

```php
\add_action( 'wp_ajax_project_delete_member', __NAMESPACE__ . '\\delete_member' );

function delete_member(): void {
	\check_ajax_referer( 'project_delete_member' );

	if ( ! \current_user_can( 'delete_users' ) ) {
		\wp_send_json_error( null, 403 );
	}

	// ...
}
```

## Public handlers

A handler that is meant for visitors says so on the line above its `nopriv` registration. The registration of the same action for logged-in users is then not reported, when it registers the same callback. A different callback for logged-in users is still checked.

```php
// phpcs:ignore DekodeSecurity.Hooks.HandlerCapability.Public -- Newsletter sign-up, open to everyone.
\add_action( 'wp_ajax_nopriv_project_sign_up', __NAMESPACE__ . '\\sign_up' );
\add_action( 'wp_ajax_project_sign_up', __NAMESPACE__ . '\\sign_up' );
```

A handler that every logged-in user may call is silenced the same way, with the `NoCapabilityCheck` code and the reason.

## Capability checks in other files

A handler does more than decide on access, so a call to code in another file does not count as a possible check, unlike in `REST.PermissionCallback`. Register the helpers that check a capability in `phpcs.xml.dist`:

```xml
<rule ref="DekodeSecurity.Hooks.HandlerCapability">
	<properties>
		<property name="custom_capability_functions" type="array">
			<element value="can_manage_members" />
		</property>
	</properties>
</rule>
```

## Limits

- A callback that is declared in another file, or that is a method of another class, is not reported.
- `$object->add_action()` and handlers on `admin_init` or `init` are not read.
- The WordPress hooks that start the same way and run inside a request, such as `admin_post_thumbnail_html` and `wp_ajax_crop_image_pre_save`, are not read.
- The sniff looks for a call to a capability function in the handler, not at what the handler does with the answer.
