# Output.UrlAttributeEscaping

`DekodeSecurity.Output.UrlAttributeEscaping` fails when a value printed into a URL attribute is escaped with a function that does not check a URL. `esc_attr()`, `esc_html()` and `wp_kses_post()` keep a value inside the attribute, but let `javascript:alert(1)` through. `WordPress.Security.EscapeOutput` accepts any escaping function, so it does not see this.

| Code            | Level | Reported when                                                                                                                                                                                              |
| --------------- | ----- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `WrongFunction` | error | The value of an `href`, `src`, `action`, `formaction` or `poster` attribute is printed with `esc_attr()`, `esc_html()`, `esc_js()`, `esc_textarea()`, `sanitize_text_field()`, `wp_kses()`, `wp_kses_data()`, `wp_kses_post()` or `wp_strip_all_tags()`. |

```php
<a href="<?php echo \esc_url( $attributes['url'] ); ?>">

$html = '<a href="' . \esc_url( $attributes['url'] ) . '">';
```

Not reported:

- A value after a literal, where the code sets the scheme: `href="#<?php echo \esc_attr( $anchor ); ?>"` and `\esc_attr( '#' . $anchor )`.
- `\esc_attr( \esc_url( $url ) )`.

## Limits

The sniff reads an attribute that is directly followed by the escaping call, in HTML or in a concatenated string. It does not read `sprintf()` formats, values kept in a variable first, or `data-*` attributes.
