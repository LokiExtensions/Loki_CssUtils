<?php declare(strict_types=1);

namespace Loki\CssUtils\Test\Unit\Util;

use LogicException;
use Loki\CssUtils\Util\CssClass;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CssClassTest extends TestCase
{
    public function testWithoutBlockThrowsException(): void
    {
        $this->expectException(LogicException::class);
        (new CssClass($this->getLayout()))('foo');
    }

    public function testBasicOutput(): void
    {
        $cssClass = $this->getCssClass($this->getBlock('example'));
        $this->assertSame('example scope-block foo bar', $cssClass('foo  bar'));
        $this->assertSame('example__heading scope-heading foo', $cssClass('foo', 'heading'));
    }

    #[DataProvider('getBreakoutData')]
    public function testCssClassesCannotBreakOutOfAttribute(array $data, string $defaultCss, string $scope): void
    {
        $cssClass = $this->getCssClass($this->getBlock('example', $data));
        $output = $cssClass($defaultCss, $scope);

        $this->assertDoesNotMatchRegularExpression('/["\'`<>\x00-\x1F\x7F]/', $output);
    }

    public static function getBreakoutData(): array
    {
        $payload = 'x" onmouseover="alert(1)" \'y\' `z` <script>';

        return [
            [[], $payload, 'block'],
            [['css_classes' => $payload], '', 'block'],
            [['css_classes' => ['block' => ['extend' => $payload]]], '', 'block'],
            [['css_classes' => ['block' => ['_force' => $payload]]], '', 'block'],
            [['css_name' => $payload], '', 'block'],
            [[], '', $payload],
            [[], "foo\x00\nbar\tbaz\x7F", 'block'],
        ];
    }

    public function testBreakoutPayloadIsSanitized(): void
    {
        $cssClass = $this->getCssClass($this->getBlock('example', [
            'css_classes' => 'x" onmouseover="alert(1)',
        ]));

        $this->assertSame('example scope-block x onmouseover=alert(1)', $cssClass());
    }

    public function testCssNameIsSanitized(): void
    {
        $cssClass = $this->getCssClass($this->getBlock('example', ['css_name' => 'My Name"><b']));
        $this->assertSame('My-Name-b scope-block foo', $cssClass('foo'));
    }

    public function testScopeIsSanitizedInOutputButUsedForLookup(): void
    {
        $cssClass = $this->getCssClass($this->getBlock('example', [
            'css_classes' => ['item.label' => ['extend' => 'bar']],
        ]));

        $this->assertSame('example__item-label scope-item-label foo bar', $cssClass('foo', 'item.label'));
        $this->assertSame('example__x-y scope-x-y', $cssClass('', 'x"><y'));
    }

    #[DataProvider('getTailwindData')]
    public function testTailwindClassesArePreserved(string $css): void
    {
        $cssClass = $this->getCssClass($this->getBlock('example'));
        $this->assertSame('example scope-block ' . $css, $cssClass($css));
    }

    public static function getTailwindData(): array
    {
        return [
            ['w-[calc(100%-1rem)]'],
            ['hover:bg-blue-500/50'],
            ['data-[state=open]:block'],
            ['[&::-webkit-details-marker]:hidden'],
            ['md:!mt-0 -translate-x-1/2'],
        ];
    }

    public function testEmptyNameInLayoutDoesNotLoadAllGlobalCssClasses(): void
    {
        $globalBlock = $this->createMock(AbstractBlock::class);
        $globalBlock->expects($this->never())->method('getData');

        $layout = $this->createMock(LayoutInterface::class);
        $layout->method('getBlock')->willReturnCallback(
            fn (string $name) => $name === 'loki-components.css_classes' ? $globalBlock : false
        );

        $cssClass = (new CssClass($layout))->setBlock($this->getBlock('', ['css_name' => 'example']));
        $this->assertSame('example scope-block foo', $cssClass('foo'));
    }

    public function testAncestorCssClassesAreNotInheritedByDefault(): void
    {
        $ancestorBlock = $this->getBlock('parent', [
            'css_classes' => ['block' => ['extend' => 'parent1'], 'heading' => ['extend' => 'parent2']],
        ]);
        $cssClass = $this->getCssClass($this->getBlock('child', ['ancestor_block' => $ancestorBlock]));

        $this->assertSame('child scope-block foo', $cssClass('foo'));
        $this->assertSame('child__heading scope-heading foo', $cssClass('foo', 'heading'));
    }

    #[DataProvider('getInheritFlagData')]
    public function testAncestorCssClassesAreInheritedWhenEnabled(mixed $flag, bool $expectInherited): void
    {
        $ancestorBlock = $this->getBlock('parent', [
            'css_classes' => ['heading' => ['extend' => 'parent1']],
        ]);
        $cssClass = $this->getCssClass($this->getBlock('child', [
            'ancestor_block' => $ancestorBlock,
            'inherit_css_classes' => $flag,
        ]));

        $expected = $expectInherited ? 'child__heading scope-heading foo parent1' : 'child__heading scope-heading foo';
        $this->assertSame($expected, $cssClass('foo', 'heading'));
    }

    public static function getInheritFlagData(): array
    {
        return [
            [true, true],
            ['true', true],
            ['1', true],
            [1, true],
            [false, false],
            ['false', false],
            ['0', false],
            [null, false],
        ];
    }

    public function testFlatStringAncestorCssClassesAreInheritedInBlockScope(): void
    {
        $ancestorBlock = $this->getBlock('parent', ['css_classes' => 'parent1 parent2']);
        $cssClass = $this->getCssClass($this->getBlock('child', [
            'ancestor_block' => $ancestorBlock,
            'inherit_css_classes' => true,
        ]));

        $this->assertSame('child scope-block parent1 parent2', $cssClass('foo'));
    }

    public function testOwnCssClassesOverrideInheritedCssClasses(): void
    {
        $ancestorBlock = $this->getBlock('parent', [
            'css_classes' => ['heading' => ['extend1' => 'parent1', 'extend2' => 'parent2']],
        ]);
        $cssClass = $this->getCssClass($this->getBlock('child', [
            'ancestor_block' => $ancestorBlock,
            'inherit_css_classes' => true,
            'css_classes' => ['heading' => ['extend1' => 'child1']],
        ]));

        $this->assertSame('child__heading scope-heading foo child1 parent2', $cssClass('foo', 'heading'));
    }

    public function testInheritanceContinuesOnlyWhileAncestorsOptIn(): void
    {
        $grandParentBlock = $this->getBlock('grandparent', [
            'css_classes' => ['heading' => ['extend1' => 'grandparent1', 'extend2' => 'grandparent2']],
        ]);
        $parentBlock = $this->getBlock('parent', [
            'ancestor_block' => $grandParentBlock,
            'css_classes' => ['heading' => ['extend2' => 'parent2']],
        ]);
        $childData = ['ancestor_block' => $parentBlock, 'inherit_css_classes' => true];

        $cssClass = $this->getCssClass($this->getBlock('child', $childData));
        $this->assertSame('child__heading scope-heading foo parent2', $cssClass('foo', 'heading'));

        $parentBlock->setData('inherit_css_classes', true);
        $cssClass = $this->getCssClass($this->getBlock('child', $childData));
        $this->assertSame('child__heading scope-heading foo grandparent1 parent2', $cssClass('foo', 'heading'));
    }

    public function testCircularAncestorsDoNotLoop(): void
    {
        $blockA = $this->getBlock('a', ['inherit_css_classes' => true, 'css_classes' => ['heading' => ['a' => 'a1']]]);
        $blockB = $this->getBlock('b', ['inherit_css_classes' => true, 'css_classes' => ['heading' => ['b' => 'b1']]]);
        $blockA->setData('ancestor_block', $blockB);
        $blockB->setData('ancestor_block', $blockA);

        $this->assertSame('a__heading scope-heading foo b1 a1', $this->getCssClass($blockA)('foo', 'heading'));
    }

    private function getCssClass(Template $block): CssClass
    {
        return (new CssClass($this->getLayout()))->setBlock($block);
    }

    private function getLayout(): LayoutInterface
    {
        $layout = $this->createMock(LayoutInterface::class);
        $layout->method('getBlock')->willReturn(false);

        return $layout;
    }

    private function getBlock(string $nameInLayout, array $data = []): Template
    {
        return new class($nameInLayout, $data) extends Template {
            public function __construct(string $nameInLayout, array $data)
            {
                $this->_nameInLayout = $nameInLayout;
                $this->_data = $data;
            }
        };
    }
}
