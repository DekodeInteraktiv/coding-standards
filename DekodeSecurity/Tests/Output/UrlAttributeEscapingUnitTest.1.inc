<?php
/**
 * Test case file for the DekodeSecurity.Output.UrlAttributeEscaping sniff.
 *
 * The comment above a case names the code the sniff is expected to report;
 * the line numbers in UrlAttributeEscapingUnitTest.php refer to this file.
 * Cases without an expected code in the comment must not be reported.
 *
 * @package DekodeSecurity
 */

?>
<!-- WrongFunction: esc_attr() in an href. -->
<a href="<?php echo esc_attr( $url ); ?>">Link</a>

<!-- WrongFunction: esc_html() in a src, with the short echo tag. -->
<img src="<?= \esc_html( $image ) ?>" alt="">

<!-- WrongFunction: wp_kses_post() in a form action, with the attribute on its own line. -->
<form
	action='<?php echo \wp_kses_post( $action ); ?>'>
</form>

<!-- Not reported: esc_url(). -->
<a href="<?php echo esc_url( $url ); ?>">Link</a>

<!-- Not reported: the value follows a literal prefix. -->
<a href="#<?php echo esc_attr( $anchor ); ?>">Link</a>

<!-- Not reported: the value starts with a literal. -->
<a href="<?php echo esc_attr( '#' . $anchor ); ?>">Link</a>

<!-- Not reported: esc_url() inside. -->
<a href="<?php echo esc_attr( esc_url( $url ) ); ?>">Link</a>

<!-- Not reported: attributes that do not hold a URL. -->
<a class="<?php echo esc_attr( $class ); ?>" data-href="<?php echo esc_attr( $target ); ?>">Link</a>
<?php

// WrongFunction: esc_attr() in a concatenated string.
$html = '<a href="' . esc_attr( $url ) . '">';

// WrongFunction: a double-quoted string.
$html = "<video poster=\"" . \esc_attr( $poster ) . '">';

// WrongFunction: single quotes around the attribute.
echo '<a href=\'' . sanitize_text_field( $url ) . '\'>';

// Not reported: esc_url() in a concatenated string.
$html = '<a href="' . esc_url( $url ) . '">';

// Not reported: another attribute in a concatenated string.
$html = '<a class="' . esc_attr( $class ) . '">';

// Not reported: a method with the same name.
$html = '<a href="' . $escaper->esc_attr( $url ) . '">';

// UnencodedQuote: esc_url_raw() in a concatenated string.
$html = "<a href='" . esc_url_raw( $url ) . "'>";

// UnencodedQuote: sanitize_url(), which is esc_url_raw() under another name.
$html = '<img src="' . \sanitize_url( $image ) . '">';

// UnencodedQuote: esc_js() turns the quote that esc_url() encoded back into a quote.
$html = "<a href='" . esc_js( esc_url( $url ) ) . "'>";

// UnencodedQuote: wp_kses_post() does not encode the quote that esc_url_raw() leaves.
$html = "<a href='" . wp_kses_post( esc_url_raw( $url ) ) . "'>";

// Not reported: esc_attr() encodes the quote that esc_url_raw() leaves.
$html = "<a href='" . esc_attr( esc_url_raw( $url ) ) . "'>";

// Not reported: wp_kses_post() keeps the quote that esc_url() encoded.
$html = "<a href='" . wp_kses_post( esc_url( $url ) ) . "'>";

// Not reported: esc_url_raw() outside an attribute.
\wp_safe_redirect( esc_url_raw( $url ) );
$html = '<p>' . esc_url_raw( $url ) . '</p>';
?>
<!-- UnencodedQuote: esc_url_raw() printed in a template. -->
<a href='<?php echo esc_url_raw( $url ); ?>'>Link</a>
