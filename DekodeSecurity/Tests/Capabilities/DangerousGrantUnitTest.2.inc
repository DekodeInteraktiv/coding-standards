<?php
/**
 * Test case file for the DekodeSecurity.Capabilities.DangerousGrant sniff, in a namespace.
 *
 * @package DekodeSecurity
 */

namespace Acme\Uploads;

// Not reported: a const in a namespace declares Acme\Uploads\ALLOW_UNFILTERED_UPLOADS, which WordPress does not read.
const ALLOW_UNFILTERED_UPLOADS = true;

// UnfilteredUploads: define() declares the global constant, in a namespace too.
\define( 'ALLOW_UNFILTERED_UPLOADS', true );
