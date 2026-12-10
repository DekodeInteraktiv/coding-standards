# Changelog

## 6.6.1

- Add new [DekodeSecurity ruleset](https://github.com/DekodeInteraktiv/coding-standards/pull/37). `Dekode` and `DekodeNoAlignment` include its sniffs as warnings.
- Require PHP 8.0 or later, PHP_CodeSniffer 3.13.5 or later and PHPCSUtils 1.2.3 or later.

## 6.6.0

- Upgrade to WordPress Coding Standards [3.4.1](https://github.com/WordPress/WordPress-Coding-Standards/releases/tag/3.4.1).

## 6.5.0

- Add new [DekodeNoAlignment ruleset](https://github.com/DekodeInteraktiv/coding-standards/pull/33).

## 6.4.0

- Upgrade to WordPress Coding Standards [3.3.0](https://github.com/WordPress/WordPress-Coding-Standards/releases/tag/3.3.0).

## 6.3.0

- Upgrade to WordPress Coding Standards [3.2.0](https://github.com/WordPress/WordPress-Coding-Standards/releases/tag/3.2.0).

## 6.2.0

- Upgrade to PHPCompatibilityWP [2.1.6](https://github.com/PHPCompatibility/PHPCompatibilityWP/releases/tag/2.1.6).

## 6.1.0

- Upgrade to WordPress Coding Standards [3.1.0](https://github.com/WordPress/WordPress-Coding-Standards/releases/tag/3.1.0).
- Upgrade to PHPCompatibilityWP [2.1.5](https://github.com/PHPCompatibility/PHPCompatibilityWP/releases/tag/2.1.5).

## 6.0.0

- Use [WordPress Coding Standards 3.0.0](https://github.com/WordPress/WordPress-Coding-Standards/releases/tag/3.0.0), [#29](https://github.com/DekodeInteraktiv/coding-standards/pull/29)

## 5.0.0

- Remove inactive Neutron PHP Standard [#26](https://github.com/DekodeInteraktiv/coding-standards/pull/26)
- Keep up with the WPCS develop branch [#27](https://github.com/DekodeInteraktiv/coding-standards/pull/27)

## 4.0.0

- Add support for Composer 2.

## 3.4.0

- Renamed composer package to dekode/coding-standards.

## 3.3.0

- Remove exclusion of content/plugins folder. [PR #15](https://github.com/DekodeInteraktiv/coding-standards/pull/15)

## 3.2.0

- Updated dependencies.

## 3.1.0

- Exclude `Generic.Arrays.DisallowShortArraySyntax` and `WordPress.PHP.DisallowShortTernary.Found` introduced in [WPCS 2.2.0](https://github.com/WordPress/WordPress-Coding-Standards/releases/tag/2.2.0).

## 1.2.0

- Allow `file_get_contents`
- Remove rule: `PEAR.Functions.FunctionCallSignature.CloseBracketLine`
- Remove rule: `PEAR.Functions.FunctionCallSignature.ContentAfterOpenBracket`
- Remove rule: `PEAR.Functions.FunctionCallSignature.MultipleArguments`

## 1.1.0

- Replace `wimg/php-compatibility` with `phpcompatibility/phpcompatibility-wp`. (Cheers @jrfnl! [PR #4](https://github.com/DekodeInteraktiv/coding-standards/pull/4))

## 1.0.0

- WordPress Coding Standards for PHP_CodeSniffer 1.0
- PHP Compatibility Coding Standard for PHP CodeSniffer 8.2
- Neutron PHP Standard 1.5

## 0.3.1

- Allow slash in hook names

## 0.3.0

- Require strict type
- Require type hints
- Removed php7.0 as testVersion. Need to set it in your config

## 0.2.0

- Changed composer type to `phpcodesniffer-standard`.
- Added php7.0 as testVersion.
- Exclude folders you don't want to run PHPCS against

## 0.1.0

- Initial release.
