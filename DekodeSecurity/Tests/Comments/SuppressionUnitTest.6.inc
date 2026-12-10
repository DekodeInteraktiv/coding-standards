<?php
// NoReason, on line 1: a security rule for a block of lines.
// phpcs:disable WordPress.DB.PreparedSQL
$wpdb->query( "DELETE FROM {$table}" );
// phpcs:enable WordPress.DB.PreparedSQL
