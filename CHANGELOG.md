# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.2.1] - 28 December 2026
### Fixed
- Keep validating configured CSS class and style parser entries, so entries that are not valid parsers are skipped

## [1.2.0] - 02 December 2026
### Added
- Block argument `inherit_css_classes` to opt in to inheriting the `css_classes` of the ancestor block (set by Loki renderers via `ancestor_block`), with the lowest priority. Use together with `loki/magento2-base` that no longer copies `css_classes` to child blocks

### Fixed
- Security: strip quotes, backticks, angle brackets and control characters from CSS class output and restrict `css_name` and scope to `[a-zA-Z0-9_-]`, preventing HTML attribute breakout via CMS `{{block}}` directives or third-party data
- Security: sanitize CSS style names and values (invalid property names rejected; quotes, braces, backslashes and stray semicolons removed; values with comments or unbalanced parentheses skipped), so custom property values can no longer break the stylesheet
- Security: escape attributes in the example test template with `escapeHtmlAttr()`
- Prevent loading all global CSS classes when a block is missing or has an empty name in layout

## [1.1.3] - 30 October 2026
### Fixed
- Use valid XSD location in default.xml
- Output valid CSS custom properties (no HTML-escaping of quotes inside `<style>`), while sanitizing names and values
- Support `$defaultCss` and `$scope` arguments in `$style()` and skip non-scalar CSS style values
- Prevent `TypeError` when a CSS class value is `null`, a boolean or a number
- Merge multiple CSS class groups for the same scope, instead of the last group dropping the CSS classes of earlier groups
- Add `trim()` its second argument for PHP 8.6 compatibility

## [1.1.2] - 23 July 2026
### Fixed
- Allow for compatibility of Hyva `css_class` flat string property

## [1.1.1] - 21 July 2026
### Fixed
- Add `_force` scope to allow overriding everything
- Finalize new tests for legacy, global, group and force

## [1.1.0] - 16 July 2026
### Added
- Add new CSS class groups

### Fixed
- Add integration tests for current features

## [1.0.5] - 12 January 2026
### Fixed
- Copy generic CI/CD files
- Add escaping
- Add new GitHub Action workflows
- Copy generic CI/CD files
- Update composer keywords
- Update composer keywords
- Update composer keywords
- Update README

## [1.0.4] - 16 September 2025
### Fixed
- Modify example
- Move loki.css-properties block to Loki_CssUtils

## [1.0.3] - 27 August 2025
### Fixed
- Add CI files
- Convert all DOM classes to lowercase

## [1.0.2] - 26 August 2025
### Fixed
- Add link
- Update MODULE.json

## [1.0.1] - 21 August 2025
### Fixed
- Add better description

## [1.0.0] - 20 August 2025
- Initial copy from `Loki_Components` package
- Prepare for release
- Complete code sample
- Adding all files to git via Yireo Command
