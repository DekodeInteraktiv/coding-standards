# Capabilities.DangerousGrant

`DekodeSecurity.Capabilities.DangerousGrant` fails when code hands out a capability that switches off WordPress's filtering, allows uploads of every file type, or allows SVG uploads.

| Code                   | Level | Reported when                                                                                                                                                                              |
| ---------------------- | ----- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `UnfilteredCapability` | error | `'unfiltered_html'` or `'unfiltered_upload'` is used anywhere but in a capability check or `remove_cap()`: in `add_cap()`, a role definition, or a `map_meta_cap` or `user_has_cap` filter. |
| `UnfilteredUploads`    | error | `define( 'ALLOW_UNFILTERED_UPLOADS', ... )` sets a value other than `false`.                                                                                                               |
| `SvgUpload`            | error | The `image/svg+xml` mime type is set for the `svg` or `svgz` extension inside a function, the way an `upload_mimes` filter does it, or in a constant that a function in the same file uses. |

With `unfiltered_html` a user can save script in content, and on multisite WordPress keeps it from everyone but super administrators. `ALLOW_UNFILTERED_UPLOADS` gives the `unfiltered_upload` capability its effect: its holders, administrators by default, can upload files of every type, PHP files included. An SVG file can hold script that runs on the site when the file is opened.

A grant that is needed is silenced with the full code and the reason on the line above:

```php
// phpcs:ignore DekodeSecurity.Capabilities.DangerousGrant.SvgUpload -- Files are sanitised on upload in Uploads\sanitise_svg().
$mimes['svg'] = 'image/svg+xml';
```

## Limits

- The sniff reads PHP only. It does not see grants made in `t2.json`, in the ACF settings or in the database.
- Code that takes the capability away by comparing it in a filter is reported as well, and is silenced with the reason.
- A map of mime types in a constant is reported when a function in the same file uses the constant. The sniff does not see a function in another file that uses it.
- It does not check that uploaded SVG files are sanitised.
