# Comments.Suppression

`DekodeSecurity.Comments.Suppression` fails when a comment silences PHP_CodeSniffer without saying what it silences, or silences a security rule without a reason. In a sample of 39 sites from the security audits of 2026, close to one in five confirmed findings sat within a few lines of such a comment: the rule had found the problem and was switched off.

| Code       | Level | Reported when                                                                                                                                                                   |
| ---------- | ----- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `Blanket`  | error | `phpcs:ignore` or `phpcs:disable` names no rule, or a comment or docblock holds `@codingStandardsIgnoreStart` or `@codingStandardsIgnoreLine`. Such a comment hides every finding, security findings included. |
| `NoReason` | error | The comment names a security rule and gives no reason after ` -- `.                                                                                                              |

The security rules are everything in `DekodeSecurity` and `WordPress.Security`, plus `WordPress.DB.PreparedSQL` and `WordPress.DB.PreparedSQLPlaceholders`. A comment that names a whole standard or category holding one of them, such as `WordPress`, counts as well. Other rules can be silenced without a reason.

```php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_card_markup().
echo $markup;
```

## Where the finding is reported

A comment on its own line, and a comment that names no rule, hides findings on its own line too. The sniff then reports on the first line of the file, with the line of the comment in the message.

## Limits

- `phpcs:ignoreFile` and `@codingStandardsIgnoreFile` skip the whole file, so they can not be reported.
- A `phpcs:disable` on the first line of a file hides the report as well, when it names no rule or names `DekodeSecurity`. Every line of the file is then silenced for this sniff, so it has no line left to report on.
- The sniff does not judge the reason.
