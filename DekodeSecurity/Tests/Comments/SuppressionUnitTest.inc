<?php
/**
 * Test case file for the DekodeSecurity.Comments.Suppression sniff.
 *
 * The comment above a case names the code the sniff is expected to report.
 * A suppression on its own line, and one that names no rule, hides findings
 * on its own line too, so those cases are reported on line 1.
 *
 * @package DekodeSecurity
 */

// NoReason: a security rule at the end of a line.
echo $a; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

// Not reported: a security rule with a reason.
echo $b; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_markup().

// Blanket, on line 1: no rule at the end of a line.
echo $c; // phpcs:ignore

// Blanket, on line 1: no rule on the line above.
// phpcs:ignore
echo $d;

// NoReason, on line 1: a security rule on the line above.
// phpcs:ignore WordPress.Security.NonceVerification.Missing
$e = $_POST['e'];

// Not reported: a security rule on the line above, with a reason.
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The nonce is verified in handle().
$f = $_POST['f'];

// Not reported: a rule that is not a security rule.
// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase
$someValue = 1;

// NoReason, on line 1: a whole standard, which holds security rules.
// phpcs:ignore WordPress, Generic.Files.LineLength
echo $g;

// NoReason, on line 1: a security rule for a block of lines.
// phpcs:disable WordPress.DB.PreparedSQL
$wpdb->query( "DELETE FROM {$table}" );
// phpcs:enable WordPress.DB.PreparedSQL

// Not reported: a security rule for a block of lines, with a reason.
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The table name is a constant.
$wpdb->query( "DELETE FROM {$table}" );
// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

// Blanket, on line 1: the old annotation for a block of lines.
// @codingStandardsIgnoreStart
echo $h;
// @codingStandardsIgnoreEnd

// Blanket, on line 1: the old annotation for one line.
echo $i; // @codingStandardsIgnoreLine

/**
 * Blanket, on line 1: the old annotation in the text of a docblock. @codingStandardsIgnoreStart
 */
echo $k;
// @codingStandardsIgnoreEnd

/**
 * Blanket, on line 1: the old annotation as a docblock tag.
 *
 * @codingStandardsIgnoreStart
 */
echo $l;
// @codingStandardsIgnoreEnd

// Blanket, on line 1: no rule for the rest of the file.
// phpcs:disable
echo $j;
