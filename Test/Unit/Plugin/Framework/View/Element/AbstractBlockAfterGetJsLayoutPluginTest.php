<?php
/**
 * Copyright © 2026 Studio Raz. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace SR\Base\Test\Unit\Plugin\Framework\View\Element;

use Magento\Framework\View\Element\AbstractBlock;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SR\Base\Model\View\Element\JsLayoutProcessor;
use SR\Base\Plugin\Framework\View\Element\AbstractBlockAfterGetJsLayoutPlugin;
use SR\Base\Utils\ArrayValueByPath;

class AbstractBlockAfterGetJsLayoutPluginTest extends TestCase
{
    /**
     * @param string|array $layout
     * @param string $expected
     */
    #[DataProvider('layoutProvider')]
    public function testReturnsJsonLayout($layout, string $expected): void
    {
        $plugin = new AbstractBlockAfterGetJsLayoutPlugin(new JsLayoutProcessor(new ArrayValueByPath()));

        $this->assertSame($expected, $plugin->afterGetJsLayout($this->createStub(AbstractBlock::class), $layout));
    }

    public static function layoutProvider(): array
    {
        $layout = ['components' => ['example' => ['component' => 'Vendor_Module/js/example']]];

        return [
            'array' => [$layout, json_encode($layout)],
            'json' => [json_encode($layout), json_encode($layout)],
            'empty array' => [[], '[]'],
            'empty json array' => ['[]', '[]'],
            'empty string' => ['', ''],
            'zero string' => ['0', '0'],
        ];
    }

    /**
     * @param bool $asJson
     */
    #[DataProvider('representationProvider')]
    public function testProcessesMoveTo(bool $asJson): void
    {
        $element = ['component' => 'Vendor_Module/js/example', 'moveTo' => 'components/destination'];
        $layout = ['components' => [
            'example' => $element,
            'destination' => ['component' => 'uiComponent'],
        ]];
        $expected = $layout;
        $expected['components']['example']['config']['componentDisabled'] = true;
        $expected['components']['destination']['children']['example'] = $element;
        $plugin = new AbstractBlockAfterGetJsLayoutPlugin(new JsLayoutProcessor(new ArrayValueByPath()));

        $result = $plugin->afterGetJsLayout(
            $this->createStub(AbstractBlock::class),
            $asJson ? json_encode($layout) : $layout
        );

        $this->assertIsString($result);
        $this->assertSame($expected, json_decode($result, true));
    }

    public static function representationProvider(): array
    {
        return ['array' => [false], 'json' => [true]];
    }
}
