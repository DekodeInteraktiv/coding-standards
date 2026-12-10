<?php
/**
 * Test case file for the DekodeSecurity.Output.UrlAttributeEscaping sniff, without HTML before the first echo.
 *
 * @package DekodeSecurity
 */

// Not reported: the first statement of a file has no attribute before it.
echo esc_attr( $title );
