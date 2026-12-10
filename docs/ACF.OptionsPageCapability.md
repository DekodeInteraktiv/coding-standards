# ACF.OptionsPageCapability

`DekodeSecurity.ACF.OptionsPageCapability` fails when an ACF options page is open to contributors. Advanced Custom Fields gives an options page the `edit_posts` capability unless another one is set, for sub pages too, so every contributor can change the settings on it.

| Code            | Level   | Reported when                                                                                                         |
| --------------- | ------- | --------------------------------------------------------------------------------------------------------------------- |
| `Missing`       | error   | `acf_add_options_page()` or `acf_add_options_sub_page()` is called without a `capability`.                             |
| `LowCapability` | error   | The `capability` is `edit_posts`, `delete_posts`, `read`, `exist`, `level_0` or `level_1`, which contributors have.    |
| `Undetermined`  | warning | The settings are not a literal array (a variable, a function call), or a spread after the `capability` can replace it. |

```php
\acf_add_options_page(
	[
		'page_title' => \__( 'Site settings', 'project' ),
		'menu_slug'  => 'site-settings',
		'capability' => 'manage_options',
	]
);
```

A page that every writer is meant to edit is silenced with the full code and the reason on the line above the call:

```php
// phpcs:ignore DekodeSecurity.ACF.OptionsPageCapability.Missing -- Editorial notes, every writer maintains them.
\acf_add_options_page( 'Editorial notes' );
```

## Limits

The sniff does not check that the capability is the right one for the settings, and it does not see options pages that are registered in the ACF admin screens or in JSON.
