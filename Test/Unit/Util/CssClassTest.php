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
