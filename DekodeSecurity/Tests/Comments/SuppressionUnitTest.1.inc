<?php
/**
 * Test case file for the DekodeSecurity.Comments.Suppression sniff.
 *
 * The comment above a case names the code the sniff is expected to report.
 * A suppression on its own line, and one that names no rule, hides findings
 * on its own line too, so the sniff reports those cases on line 1. Each of
 * them has a case file of its own, SuppressionUnitTest.2.inc and on, so one
 * case can not stand in for another.
 *
 * @package DekodeSecurity
 */

// NoReason: a security rule at the end of a line.
echo $a; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

// Not reported: a security rule with a reason.
echo $b; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_markup().

// Not reported: a security rule on the line above, with a reason.
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The nonce is verified in handle().
$f = $_POST['f'];

// Not reported: a rule that is not a security rule.
// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase
$someValue = 1;

// Not reported: a security rule for a block of lines, with a reason.
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The table name is a constant.
$wpdb->query( "DELETE FROM {$table}" );
// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
