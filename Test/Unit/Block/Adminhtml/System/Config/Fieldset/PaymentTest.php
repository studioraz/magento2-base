<?php
/*
 * Copyright © 2026 Studio Raz. All rights reserved.
 * See LICENCE file for license details.
 */
declare(strict_types=1);

namespace SR\Base\Test\Unit\Block\Adminhtml\System\Config\Fieldset;

use Magento\Backend\Block\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Config\Model\Config as BackendConfig;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Helper\Js;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use SR\Base\Block\Adminhtml\System\Config\Fieldset\Payment;

class PaymentTest extends TestCase
{
    /** @var BackendConfig|Stub */
    private $backendConfig;

    private AbstractElement $element;

    private Payment $block;

    protected function setUp(): void
    {
        $this->backendConfig = $this->createStub(BackendConfig::class);

        $urlBuilder = $this->createStub(UrlInterface::class);
        $urlBuilder->method('getUrl')->willReturn('https://admin.example.com/config/state/');

        $context = $this->createStub(Context::class);
        $escape = static fn ($value): string => htmlspecialchars((string)$value, ENT_QUOTES);
        $escaper = $this->createStub(Escaper::class);
        $escaper->method('escapeHtml')->willReturnCallback($escape);
        $escaper->method('escapeHtmlAttr')->willReturnCallback($escape);
        $context->method('getEscaper')->willReturn($escaper);
        $context->method('getUrlBuilder')->willReturn($urlBuilder);

        $secureRenderer = $this->createStub(SecureHtmlRenderer::class);
        $secureRenderer->method('renderEventListenerAsTag')->willReturn('<script>listener</script>');
        $secureRenderer->method('renderTag')->willReturnCallback(
            static fn (string $tag, array $attributes, string $content): string => "<$tag>$content</$tag>"
        );

        $this->block = new Payment(
            $context,
            $this->createStub(Session::class),
            $this->createStub(Js::class),
            $this->backendConfig,
            $secureRenderer
        );

        // Real element (magic getters on data); only the factory-dependent constructor and html id are bypassed.
        $this->element = new class extends AbstractElement {
            public function __construct()
            {
            }

            public function getHtmlId()
            {
                return 'payment_us_srexample';
            }
        };
        $this->element->setData([
            'group' => [
                'fieldset_css' => 'srexample-section',
                'activity_path' => 'payment/srexample/active',
            ],
            'legend' => 'Example Pay <b>',
        ]);
    }

    public function testFrontendClassMarksEnabledMethod(): void
    {
        $this->backendConfig->method('getConfigDataValue')
            ->willReturnMap([['payment/srexample/active', null, null, '1']]);

        $this->assertSame(
            'section-config srexample-section sr-payment-section with-button enabled',
            $this->invoke('_getFrontendClass')
        );
    }

    public function testFrontendClassWithoutEnabledWhenMethodIsOff(): void
    {
        $this->backendConfig->method('getConfigDataValue')->willReturn('0');

        $this->assertSame('section-config srexample-section sr-payment-section with-button', $this->invoke('_getFrontendClass'));
    }

    public function testHeaderHasConfigureButtonNoTitleTextAndDisabledStatus(): void
    {
        $this->backendConfig->method('getConfigDataValue')->willReturn(null);

        $html = $this->invoke('_getHeaderTitleHtml');

        $this->assertStringContainsString('id="payment_us_srexample-head"', $html);
        $this->assertStringNotContainsString('disabled="disabled"', $html);
        $this->assertStringContainsString('<span class="state-closed">Configure</span>', $html);
        $this->assertStringContainsString('<span class="state-opened">Close</span>', $html);
        $this->assertStringContainsString('<script>listener</script>', $html);
        $this->assertStringNotContainsString('<strong>', $html);
        $this->assertStringContainsString('<div class="heading" title="Example Pay &lt;b&gt;">', $html);
        $this->assertStringContainsString(
            '<span class="sr-payment-status sr-payment-status-disabled">Disabled</span>',
            $html
        );
        $this->assertStringNotContainsString('heading-intro', $html);
        $this->assertSame('', $this->invoke('_getHeaderCommentHtml'));
        $this->assertFalse($this->invoke('_isCollapseState'));
    }

    public function testWholeHeaderTogglesTheGroup(): void
    {
        $this->assertStringContainsString(
            '<div class="config-heading" id="payment_us_srexample-heading">',
            $this->invoke('_getHeaderTitleHtml')
        );

        $script = $this->invoke('_getExtraJs');
        $this->assertStringContainsString('})("payment_us_srexample");', $script);
        $this->assertStringContainsString("document.getElementById(id + '-head').click();", $script);
        $this->assertStringContainsString("event.target.closest('button, a')", $script);
        $this->assertStringStartsWith('<script>', $script);
        $this->assertStringContainsString('if (window.srPaymentToggleSolution) {', $script);
    }

    public function testHeaderShowsEnabledStatus(): void
    {
        $this->backendConfig->method('getConfigDataValue')->willReturn('1');

        $this->assertStringContainsString(
            '"><span class="sr-payment-status sr-payment-status-enabled">Enabled</span>',
            $this->invoke('_getHeaderTitleHtml')
        );
    }

    /**
     * @return mixed
     */
    private function invoke(string $method)
    {
        $reflection = new \ReflectionMethod($this->block, $method);
        if (PHP_VERSION_ID < 80100) {
            $reflection->setAccessible(true);
        }

        return $reflection->invoke($this->block, $this->element);
    }
}
