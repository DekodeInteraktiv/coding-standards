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
$html = "<img src='" . \sanitize_url( $image ) . "'>";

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

<!-- WrongFunction: a namespaced attribute. -->
<use xlink:href="<?php echo esc_attr( $icon ); ?>" />

<!-- WrongFunction: a literal that is compared is not the start of the value. -->
<a href="<?php echo esc_attr( 'external' === $type ? $url : $path ); ?>">Link</a>

<!-- WrongFunction: a string that starts with the variable. -->
<a href="<?php echo esc_attr( "{$url}#top" ); ?>">Link</a>

<!-- WrongFunction: the src of a script tag is an attribute. -->
<script src="<?php echo esc_attr( $script ); ?>"></script>

<!-- WrongFunction: an attribute after a script has ended. -->
<a href="<?php echo esc_attr( $url ); ?>">Link</a>

<!-- Not reported: a string that starts with a literal. -->
<a href="<?php echo esc_attr( "#$anchor" ); ?>">Link</a>

<!-- Not reported: Vue and Alpine bindings, which hold JavaScript. -->
<a :href="<?php echo esc_attr( $expression ); ?>" x-bind:href="<?php echo esc_attr( $expression ); ?>">Link</a>

<!-- Not reported: a JavaScript variable in a script. -->
<script type="text/javascript" data-id="<?php echo esc_attr( $id ); ?>">
	var src = '<?php echo esc_js( $value ); ?>';
	action = "<?php echo esc_js( $value ); ?>";
</script>
<?php

// WrongFunction: echo with commas.
echo '<a href="', esc_attr( $url ), '">';

// Not reported: a comma between the arguments of a function.
$html = sprintf( '<a href="', esc_attr( $url ) );

// Not reported: a JavaScript variable in a string.
$script = 'var src = "' . esc_js( $value ) . '";';

// Not reported: a script in a string.
$script = '<script>action = "' . esc_js( $value ) . '";</script>';

// Not reported: esc_url_raw() strips a double quote, so it can not end a double-quoted attribute.
$html = '<a href="' . esc_url_raw( $url ) . '">';
$html = '<a href="' . wp_kses_post( esc_url_raw( $url ) ) . '">';

// Not reported: esc_js() encodes a double quote.
$html = '<a href="' . esc_js( esc_url( $url ) ) . '">';
?>
<!-- Not reported: esc_url_raw() in a double-quoted attribute in a template. -->
<a href="<?php echo esc_url_raw( $url ); ?>">Link</a>
