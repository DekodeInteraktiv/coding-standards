# REST.PermissionCallback

`DekodeSecurity.REST.PermissionCallback` fails when an endpoint registered with `register_rest_route()` can be reached without a capability check.

| Code                | Level   | Reported when                                                                                                                                                                                                    |
| ------------------- | ------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `Missing`           | error   | An endpoint has no `permission_callback`, or one that is empty: `null`, `false`, `''`, `0` or `[]`. WordPress skips an empty callback, so the endpoint is public.                                                |
| `Public`            | error   | The callback is `__return_true`, or a function that only returns `true`.                                                                                                                                         |
| `NoCapabilityCheck` | error   | The callback is `is_user_logged_in`, `is_admin` or a similar WordPress function, or a closure, function or method in the same file that never checks a capability. Being logged in or sending a valid nonce does not authorise a request. |
| `Undetermined`      | warning | The route arguments or the callback can not be read: a variable, a function call, a spread after the `permission_callback`, a ternary.                                                                                                           |

A callback passes when it calls `current_user_can()`, `user_can()`, `author_can()`, `is_super_admin()` or `WP_User::has_cap()`, directly or through a function or method declared in the same file.

```php
\register_rest_route(
	'project/v1',
	'/members/(?P<id>\d+)',
	[
		'methods'             => \WP_REST_Server::EDITABLE,
		'callback'            => __NAMESPACE__ . '\\update_member',
		'permission_callback' => fn ( \WP_REST_Request $request ) => \current_user_can( 'edit_user', $request['id'] ),
	]
);
```

## Public endpoints

A finding is a possible vulnerability, so it is handled as one: add the capability check, or silence it for one line with the full error code and the reason, so the exception is part of the code review. The comment goes on the line above the `permission_callback` key:

```php
// phpcs:ignore DekodeSecurity.REST.PermissionCallback.Public -- Public list, it holds published content only.
'permission_callback' => '__return_true',
```

A callback that authorises the request in another way, such as a webhook that verifies a signature, is reported as `NoCapabilityCheck` and silenced with that code:

```php
// phpcs:ignore DekodeSecurity.REST.PermissionCallback.NoCapabilityCheck -- Payment webhook, the callback verifies the signature.
'permission_callback' => __NAMESPACE__ . '\\verify_signature',
```

## Capability helpers in other files

The sniff reads one file at a time. A callback that is declared in another file, or that calls a method of another class, a parent or a function from another namespace, is not reported, because the check may happen there.

A callback that calls a helper from the same namespace declared in another file is reported, as the helper looks like any WordPress function. Register such helpers in `phpcs.xml.dist`:

```xml
<rule ref="DekodeSecurity.REST.PermissionCallback">
	<properties>
		<property name="custom_capability_functions" type="array">
			<element value="can_manage_members" />
		</property>
	</properties>
</rule>
```

## Route arguments the sniff can not read

`Undetermined` is a warning, and a build that runs PHPCS with `-n` does not show warnings. Until the arguments are written as a literal array, such a route is not checked. A project that wants the build to fail on them turns the warning into an error in `phpcs.xml.dist`:

```xml
<rule ref="DekodeSecurity.REST.PermissionCallback.Undetermined">
	<type>error</type>
</rule>
```

## Limits

The sniff is static and reads PHP in this repository only.

- It does not check that the capability is the right one for the endpoint. `current_user_can( 'read' )` passes, and is no more than a login check.
- It looks for a call to a capability function in the callback, not at what the callback returns. A callback that calls `current_user_can()` and returns `true` anyway passes.
- A method called on another object counts as a possible check, so `wp_get_current_user()->exists()` passes.
- It does not see routes registered by third-party plugins, and it does not judge permission methods inherited from a parent class or a trait.
