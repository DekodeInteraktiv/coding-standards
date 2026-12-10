# Dekode Coding Standards

## Installation and usage

```sh
$ composer require --dev dekode/coding-standards
```

### Add lint script to `composer.json`

```json
"scripts": {
  "lint": [
    "./vendor/bin/phpcs ."
  ]
}
```

### Configuration File

Create a `phpcs.xml.dist` file in your project root with the following contents. (Update required PHP version and text_domain accordingly.)

```xml
<?xml version="1.0"?>
<ruleset>
	<file>.</file>
	<arg name="extensions" value="php" />
	<config name="testVersion" value="8.2" />
	<config name="text_domain" value="block-theme,default" />
	<rule ref="Dekode" />
</ruleset>
```

### DekodeNoAlignment ruleset

`DekodeNoAlignment` extends `Dekode` with additional strictness. Use it in place of `Dekode` for projects that want tighter formatting enforcement:

- Adds a custom `DekodeNoAlignment.Formatting.DisallowDoubleSpace` sniff: disallows two or more consecutive spaces on a line (outside indentation) — auto-fixable via `phpcbf`
- Suppresses noisy warnings for value-alignment (`MultipleStatementAlignment`, `DoubleArrowNotAligned`)
- Suppresses `Squiz.Commenting.FunctionComment.SpacingAfterParamType`

```xml
<?xml version="1.0"?>
<ruleset>
	<file>.</file>
	<arg name="extensions" value="php" />
	<config name="testVersion" value="8.2" />
	<config name="text_domain" value="block-theme,default" />
	<rule ref="DekodeNoAlignment" />
</ruleset>
```

### DekodeSecurity ruleset

`DekodeSecurity` holds sniffs that fail a build on security mistakes in custom WordPress code. It is used next to `Dekode` or `DekodeNoAlignment`:

```xml
<?xml version="1.0"?>
<ruleset>
	<file>.</file>
	<arg name="extensions" value="php" />
	<config name="testVersion" value="8.2" />
	<config name="text_domain" value="block-theme,default" />
	<rule ref="Dekode" />
	<rule ref="DekodeSecurity" />
</ruleset>
```

The sniffs report errors, so add the rule in the round in which the project's findings are fixed.

| Sniff                                        | Requires                                                                                             | Documentation                                                              |
| -------------------------------------------- | ---------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------- |
| `DekodeSecurity.ACF.OptionsPageCapability`   | A capability that contributors do not have on every ACF options page.                                | [docs/ACF.OptionsPageCapability.md](docs/ACF.OptionsPageCapability.md)     |
| `DekodeSecurity.Capabilities.DangerousGrant` | A stated reason for granting `unfiltered_html` or `unfiltered_upload`, and for allowing SVG uploads. | [docs/Capabilities.DangerousGrant.md](docs/Capabilities.DangerousGrant.md) |
| `DekodeSecurity.Comments.Suppression`        | A named rule on every `phpcs:ignore` and `phpcs:disable`, and a reason when it is a security rule.   | [docs/Comments.Suppression.md](docs/Comments.Suppression.md)               |
| `DekodeSecurity.Hooks.HandlerCapability`     | A capability check in every `wp_ajax_*` and `admin_post_*` handler.                                  | [docs/Hooks.HandlerCapability.md](docs/Hooks.HandlerCapability.md)         |
| `DekodeSecurity.Output.UrlAttributeEscaping` | `esc_url()` for values printed into `href`, `src` and other URL attributes.                          | [docs/Output.UrlAttributeEscaping.md](docs/Output.UrlAttributeEscaping.md) |
| `DekodeSecurity.REST.PermissionCallback`     | A capability check on every `register_rest_route()` endpoint.                                        | [docs/REST.PermissionCallback.md](docs/REST.PermissionCallback.md)         |

## Development

```sh
$ composer install
$ composer lint
$ composer test
```

To add a sniff to `DekodeSecurity`:

1. Create `DekodeSecurity/Sniffs/<Category>/<Name>Sniff.php` with the class `<Name>Sniff` in the namespace `DekodeSecurity\Sniffs\<Category>`. PHPCS picks the sniff up as `DekodeSecurity.<Category>.<Name>`, with no change to `ruleset.xml`.
2. Report what blocks a merge as an error. A build that runs PHPCS with `-n` does not show warnings.
3. Add the case file `DekodeSecurity/Tests/<Category>/<Name>UnitTest.inc` and the unit test `DekodeSecurity/Tests/<Category>/<Name>UnitTest.php`. The unit test extends `DekodeSecurity\Tests\SniffUnitTestCase` and lists the code it expects on each line, so a changed code fails the test.
4. Add the sniff to the table above and give it a page in `docs/`.
