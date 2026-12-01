# Loki_CssUtils

<!-- badges.specs.start -->
<div class="github-specs-badges">

![Magento version](https://img.shields.io/badge/Magento-2.4.6%20%7C%202.4.9-orange)
![PHP version](https://img.shields.io/badge/PHP-8.2%E2%80%938.5-777BB4)
![License](https://img.shields.io/badge/License-OSL--3.0-blue)
![Latest Version](https://img.shields.io/packagist/v/loki/magento2-css-utils)

</div>
<!-- badges.specs.end -->


**This Magento 2 module is part of the core packages for Loki Components, as is being used by the Loki Checkout, Loki Admin Components and Loki Theme for Luma. This stand-alone module allows a Magento 2 template to call `$css()` and `$style()` to generate CSS classes and CSS styles, that are easily overwritten via XML layout and/or PHP parser classes - without template overrides.**

## Installation
Install this package via composer:
```bash
composer require loki/magento2-css-utils
```

Next, enable this module:
```bash
bin/magento module:enable Loki_CssUtils
```

## Basic usage
Add the CSS utility to the PHP-section of your PHTML template:
```phtml
<?php
use Loki\CssUtils\Util\CssClass;

/** @var CssClass $css */
?>
<div class="<?= $css('') ?>">
    <h3 class="<?= $css('', 'heading') ?>">
        Hello World
    </h3>
</div>
```

Next, allow overriding CSS styles via XML layout. For instance, the following makes use of TailwindCSS utility classes:
```xml
<referenceBlock name="example">
    <arguments>
        <argument name="css_classes" xsi:type="array">
            <item name="block" xsi:type="array">
                <item name="default" xsi:type="string">m-4</item>
            </item>
            <item name="heading" xsi:type="array">
                <item name="default" xsi:type="string">text-4xl</item>
            </item>
        </argument>
    </arguments>
</referenceBlock>
```

## Defining CSS classes in the global block
Instead of adding CSS classes per block, you can also move the CSS classes to a global `loki_components.css_classes` block.

```xml
<referenceBlock name="loki-components.css_classes">
    <arguments>
        <argument name="example" xsi:type="array">
            <item name="block" xsi:type="array">
                <item name="default" xsi:type="string">m-4</item>
            </item>
            <item name="heading" xsi:type="array">
                <item name="default" xsi:type="string">text-4xl</item>
            </item>
        </argument>
    </arguments>
</referenceBlock>
```

## Defining CSS classes via CSS class groups
Yet another option is to allow for each block to be using one or more CSS class groups. Each CSS class group (for example `foobar`) corresponds to a block prefixed with `loki-components.css_classes.` (for example `loki-components.css_classes.foobar`).

```xml
<referenceBlock name="example">
    <arguments>
        <argument name="css_class_groups" xsi:type="array">
            <item name="example-group-1" xsi:type="string">example-group-1</item>
            <item name="example-group-2" xsi:type="string">example-group-2</item>
        </argument>
    </arguments>
</referenceBlock>
```

And:

```xml
<block name="loki-components.css_classes.example-group-1">
    <arguments>
        <argument name="block" xsi:type="array">
            <item name="default" xsi:type="string">m-4</item>
        </argument>
    </arguments>
</block>

<block name="loki-components.css_classes.example-group-2">
    <arguments>
        <argument name="heading" xsi:type="array">
            <item name="default" xsi:type="string">text-4xl</item>
        </argument>
    </arguments>
</block>
```

## Inheriting CSS classes from an ancestor block
When a parent template renders a child block or template (for instance via `$childRenderer`, `$blockRenderer` or `$templateRenderer` of the Loki Components), the child block does not inherit the `css_classes` of its parent by default. A child block can opt in to this via the `inherit_css_classes` argument:

```xml
<referenceBlock name="example.child">
    <arguments>
        <argument name="inherit_css_classes" xsi:type="boolean">true</argument>
    </arguments>
</referenceBlock>
```

Or from within the parent template:

```phtml
<?= $templateRenderer->html($block, 'Vendor_Module::child.phtml', ['inherit_css_classes' => true]) ?>
```

Inherited CSS classes have the lowest priority: CSS classes of the child block itself, of the global block and of CSS class groups extend or override them. When the parent block itself also has `inherit_css_classes` enabled, the CSS classes of its own ancestor are inherited as well.

## CSS styles
Similar to `$css()`, a template can call `$style()` to generate an inline `style` attribute. Default styles passed to `$style()` are extended or overridden by the `css_styles` argument. Flat values apply to the `block` scope, nested arrays define styles for a specific scope:

```phtml
<div style="<?= $escaper->escapeHtmlAttr($style('margin:0')) ?>">
    <h3 style="<?= $escaper->escapeHtmlAttr($style('', 'heading')) ?>">Hello World</h3>
</div>
```

```xml
<referenceBlock name="example">
    <arguments>
        <argument name="css_styles" xsi:type="array">
            <item name="margin" xsi:type="string">1rem</item>
            <item name="heading" xsi:type="array">
                <item name="color" xsi:type="string">red</item>
            </item>
        </argument>
    </arguments>
</referenceBlock>
```

## Comparison with Hyva `$block->getCssClasses()` approach
From Hyva 1.4, templates started to include block methods like `getCssClasses()` which resembles the approach of the Loki CSS Utils. Here is a comparison between the two:

The Hyva `getCssClasses()` method simply returns string, which is defined as such in the XML layout. You either use the XML layout to define a specific CSS class, or you use the template-based value. But not both. The Loki `$css()` allows you to both extend and override default values (via the `scope`).

The Hyva `getCssClasses()` method by default just relies upon input from the XML layout. You could write an interceptor or observer to modify the values on the fly, but there is no guidance on how to do this. Yet, the `$css()` uses a construction of CSS Class parsers (implementing `\Loki\CssUtils\Util\CssClassParser\CssClassParserInterface`) which easily allows for more advanced scenarios like sorting classes or merging them (`text-2xl` plus `text-xl` becomes `text-xl`).

The Hyva approach only allows the block itself to be the source of definitions. Loki adds the option for using a global block and block groups, so that multiple blocks (and templates) are targeted at once. And each of those generic blocks again allows for extending and/or overriding existing values.

As we see it, the basics of both Hyva approach and Loki approach are the same. Loki simply took things much further.

## Documentation
See for more usage [https://loki-checkout.com/](https://loki-checkout.com/)

## Current status

<!-- badges.test.start -->
<div class="github-pipeline-badges">

![Static Tests](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_CssUtils/static-tests.yml?label=static-tests)
![Unit Tests](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_CssUtils/unit-tests.yml?label=unit-tests)
![Integration Tests](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_CssUtils/integration-tests.yml?label=integration-tests)
![Playwright](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_CssUtils/playwright.yml?label=playwright)
![DI Compilation](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_CssUtils/compile.yml?label=compile)

</div>
<!-- badges.test.end -->
