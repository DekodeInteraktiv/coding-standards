# Output.UrlAttributeEscaping

`DekodeSecurity.Output.UrlAttributeEscaping` fails when a value printed into a URL attribute is escaped with a function that does not make it safe there. `esc_attr()` and `esc_html()` keep a value inside the attribute, but let `javascript:alert(1)` through. `wp_kses_post()` and `sanitize_text_field()` let it through as well, and do not encode quotes. `esc_url_raw()` checks the URL and leaves a single quote as it is, so a value can end a single-quoted attribute and add its own. `WordPress.Security.EscapeOutput` accepts all of them but `sanitize_text_field()`, so it does not see this.

| Code             | Level | Reported when                                                                                                                                                                                                                                             |
| ---------------- | ----- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `WrongFunction`  | error | The value of an `href`, `src`, `action`, `formaction` or `poster` attribute is printed with `esc_attr()`, `esc_html()`, `esc_js()`, `esc_textarea()`, `sanitize_text_field()`, `wp_kses()`, `wp_kses_data()`, `wp_kses_post()` or `wp_strip_all_tags()`. |
| `UnencodedQuote` | error | The value of such an attribute in single quotes is printed with `esc_url_raw()` or `sanitize_url()`, with `esc_js( esc_url() )`, or with `esc_url_raw()` inside a function that does not encode quotes, such as `wp_kses_post( esc_url_raw() )`.                           |

`esc_url_raw()` is for a URL that is saved, sent in a request or used in a redirect. `esc_url()` is for a URL that is printed.

```php
<a href="<?php echo \esc_url( $attributes['url'] ); ?>">

$html = '<a href="' . \esc_url( $attributes['url'] ) . '">';
```

Not reported:

- A value after a literal, where the code sets the scheme: `href="#<?php echo \esc_attr( $anchor ); ?>"`, `\esc_attr( '#' . $anchor )` and `\esc_attr( "#$anchor" )`.
- `esc_url()` inside any of the functions but `esc_js()`, such as `\esc_attr( \esc_url( $url ) )`.
- `esc_url_raw()` inside `esc_attr()`, `esc_html()` or `esc_textarea()`, which encode the quote.
- A Vue or Alpine binding such as `:href` or `x-bind:href`, which holds JavaScript.
- A JavaScript variable with the name of an attribute, inside a `<script>` element or after `var`, `let` or `const`: `var src = '<?php echo \esc_js( $src ); ?>';`.

## Limits

The sniff reads an attribute that is directly followed by the escaping call: in HTML before `<?php echo` or `<?=`, in a concatenated string, or in an `echo` with commas. It does not read `sprintf()` formats, values kept in a variable first, or `data-*` attributes.
