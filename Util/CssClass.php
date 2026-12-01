<?php declare(strict_types=1);

namespace Loki\CssUtils\Util;

use LogicException;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Template;
use Loki\CssUtils\Util\CssClassParser\CssClassParserInterface;
use Magento\Framework\View\LayoutInterface;

class CssClass
{
    private ?Template $block = null;

    /**
     * @param CssClassParserInterface[] $cssClassParsers
     */
    public function __construct(
        private LayoutInterface $layout,
        private readonly array $cssClassParsers = [],
    ) {
    }

    public function setBlock(Template $block): CssClass
    {
        $this->block = $block;

        return $this;
    }

    public function __invoke(string $defaultCss = '', string $scope = 'block'): string
    {
        $cssClasses[$scope]['default'] = $defaultCss;

        $cssClasses = array_merge_recursive(
            $cssClasses,
            $this->getInheritedCssClasses($this->getBlock()),
            $this->getPerBlockCssClasses(),
            $this->getGlobalCssClasses(),
            $this->getCssClassesFromLegacyBlockGroup(),
            $this->getCssClassesFromBlockGroup(),
        );

        $cssClasses[$scope] = $this->parse($cssClasses[$scope], $scope);

        $css = '';
        foreach ($cssClasses[$scope] as $cssClassValue) {
            if (is_array($cssClassValue)) {
                $cssClassValue = array_pop($cssClassValue);
            }

            if (!is_string($cssClassValue)) {
                continue;
            }

            $css .= ' ' . $cssClassValue;
        }

        $cssName = (string)$this->getBlock()->getCssName();
        if ($cssName === '') {
            $nameInLayout = (string)$this->getBlock()->getNameInLayout();
            $cssName = strtolower((string)preg_replace('/([^0-9a-zA-Z]+)/', '-', $nameInLayout));
        }

        $cssName = $this->sanitizeName($cssName);
        $scopeName = $this->sanitizeName($scope);

        $css = 'scope-' . $scopeName . ' ' . trim($css, " \f\n\r\t\v\x00");

        $scopeClass = $scope === 'block' ? $cssName : $cssName . '__' . $scopeName;
        $css = $scopeClass . ' ' . trim($css, " \f\n\r\t\v\x00");

        return $this->sanitizeCssClasses($css);
    }

    private function getBlock(): Template
    {
        if (null === $this->block) {
            throw new LogicException('No block set, call setBlock() before using ' . self::class);
        }

        return $this->block;
    }

    private function sanitizeName(string $name): string
    {
        return (string)preg_replace('/[^0-9a-zA-Z_-]+/', '-', $name);
    }

    private function sanitizeCssClasses(string $css): string
    {
        $tokens = preg_split('/\s+/', $css, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = array_map(
            fn (string $token): string => (string)preg_replace('/["\'`<>\x00-\x1F\x7F]/', '', $token),
            $tokens
        );

        return implode(' ', array_filter($tokens, fn (string $token): bool => $token !== ''));
    }

    private function getPerBlockCssClasses(): array
    {
        return $this->normalizeCssClasses($this->getBlock()->getData('css_classes'));
    }

    /**
     * CSS classes of ancestor blocks are only inherited when a block opts in with `inherit_css_classes`
     */
    private function getInheritedCssClasses(AbstractBlock $block, array $visited = []): array
    {
        if (false === filter_var($block->getData('inherit_css_classes'), FILTER_VALIDATE_BOOLEAN)) {
            return [];
        }

        $ancestorBlock = $block->getData('ancestor_block');
        if (false === $ancestorBlock instanceof AbstractBlock) {
            return [];
        }

        $visited[] = spl_object_id($block);
        if (in_array(spl_object_id($ancestorBlock), $visited, true)) {
            return [];
        }

        return array_replace_recursive(
            $this->getInheritedCssClasses($ancestorBlock, $visited),
            $this->normalizeCssClasses($ancestorBlock->getData('css_classes'))
        );
    }

    private function normalizeCssClasses(mixed $cssClasses): array
    {
        if (is_array($cssClasses)) {
            return $cssClasses;
        }

        if (is_string($cssClasses)) {
            return [
                'block' => [
                    'default' => $cssClasses
                ]
            ];
        }

        return [];
    }

    private function getGlobalCssClasses(): array
    {
        $nameInLayout = (string)$this->getBlock()->getNameInLayout();
        if ($nameInLayout === '') {
            return [];
        }

        $globalBlock = $this->layout->getBlock('loki-components.css_classes');
        if ($globalBlock instanceof AbstractBlock) {
            return (array)$globalBlock->getData($nameInLayout);
        }

        return [];
    }

    private function getCssClassesFromBlockGroup(): array
    {
        $cssClasses = [];

        $blockGroupIds = $this->getCssClassGroups();
        foreach ($blockGroupIds as $blockGroupId) {
            $block = $this->layout->getBlock('loki-components.css_classes.' . $blockGroupId);
            if (false === $block instanceof AbstractBlock) {
                continue;
            }

            foreach ((array) $block->getData() as $key => $value) {
                if (!is_array($value) || empty($value)) {
                    continue;
                }

                $cssClasses = array_merge_recursive($cssClasses, [$key => $value]);
            }
        }

        return $cssClasses;
    }

    /**
     * @deprecated Block `loki-components.defaults.XYZ` will be renamed to `loki-components.css_classes.group.XYZ`
     */
    private function getCssClassesFromLegacyBlockGroup(): array
    {
        $cssClasses = [];

        $blockGroupIds = $this->getCssClassGroups();
        foreach ($blockGroupIds as $blockGroupId) {
            $block = $this->layout->getBlock('loki-components.defaults.' . $blockGroupId);
            if (false === $block instanceof AbstractBlock) {
                continue;
            }

            foreach ((array) $block->getData('css_classes') as $key => $value) {
                if (!is_array($value) || empty($value)) {
                    continue;
                }

                $cssClasses = array_merge_recursive($cssClasses, [$key => $value]);
            }
        }

        return $cssClasses;
    }

    private function getCssClassGroups(): array
    {
        $cssClassGroups = (array)$this->getBlock()->getCssClassGroups();
        $cssClassGroups[] = $this->getTemplateId();
        return $cssClassGroups;
    }

    private function getTemplateId(): string
    {
        $templateId = preg_replace('/^(.*)::/', '', (string)$this->getBlock()->getTemplate());
        $templateId = preg_replace('/\.phtml/', '', $templateId);
        return str_replace('/', '.', $templateId);
    }

    private function parse(array $cssClasses, string $scope): array
    {
        if (array_key_exists('_force', $cssClasses)) {
            $cssClasses = [
                'default' => $cssClasses['_force']
            ];
        }

        foreach ($this->cssClassParsers as $cssClassParser) {
            if (false === $cssClassParser instanceof CssClassParserInterface) {
                continue;
            }

            $cssClasses = $cssClassParser->parse($cssClasses, $scope, $this->getBlock());
        }

        return $cssClasses;
    }
}
