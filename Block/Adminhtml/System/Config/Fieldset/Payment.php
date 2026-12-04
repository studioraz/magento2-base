<?php
/*
 * Copyright © 2026 Studio Raz. All rights reserved.
 * See LICENCE file for license details.
 */
declare(strict_types=1);

namespace SR\Base\Block\Adminhtml\System\Config\Fieldset;

use Magento\Backend\Block\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Config\Block\System\Config\Form\Fieldset;
use Magento\Config\Model\Config as BackendConfig;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\View\Helper\Js;
use Magento\Framework\View\Helper\SecureHtmlRenderer;

/**
 * Payment method group header shared by Studio Raz payment modules, in the style of the PayPal solutions in
 * Stores > Configuration > Sales > Payment Methods: logo, Enabled/Disabled badge for the scope being edited
 * and a Configure/Close button; a click anywhere on the header toggles the group.
 *
 * Usage, in the payment module's etc/adminhtml/system.xml group:
 *   <frontend_model>SR\Base\Block\Adminhtml\System\Config\Fieldset\Payment</frontend_model>
 *   <fieldset_css>{code}-section</fieldset_css>
 *   <attribute type="activity_path">payment/{code}/active</attribute>
 * and the logo in the module's own admin CSS:
 *   .{code}-section .config-heading .heading { background-image: ...; background-size: ...; padding-left: ...; }
 *
 * Shared styles: view/adminhtml/web/css/payment-header.css (.sr-payment-section);
 * the "enabled" check mark comes from the backend theme (.section-config.with-button.enabled).
 */
class Payment extends Fieldset
{
    private BackendConfig $backendConfig;

    private SecureHtmlRenderer $htmlRenderer;

    public function __construct(
        Context $context,
        Session $authSession,
        Js $jsHelper,
        BackendConfig $backendConfig,
        SecureHtmlRenderer $secureRenderer,
        array $data = []
    ) {
        $this->backendConfig = $backendConfig;
        $this->htmlRenderer = $secureRenderer;
        parent::__construct($context, $authSession, $jsHelper, $data, $secureRenderer);
    }

    /**
     * @param AbstractElement $element
     * @return string
     */
    protected function _getFrontendClass($element)
    {
        return parent::_getFrontendClass($element)
            . ' sr-payment-section with-button'
            . ($this->isPaymentEnabled($element) ? ' enabled' : '');
    }

    /**
     * Whether any of the group's activity_path config values is on (in the scope being edited).
     */
    public function isPaymentEnabled(AbstractElement $element): bool
    {
        $groupConfig = $element->getGroup();
        $activityPaths = (array)($groupConfig['activity_path'] ?? []);

        foreach ($activityPaths as $activityPath) {
            if ((bool)(string)$this->backendConfig->getConfigDataValue($activityPath)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param AbstractElement $element
     * @return string
     */
    protected function _getHeaderTitleHtml($element)
    {
        $htmlId = $this->escapeHtmlAttr($element->getHtmlId());

        // The button stays clickable when the method is disabled: the "Enabled" field lives inside the group.
        $html = '<div class="config-heading" id="' . $htmlId . '-heading">';
        $html .= '<div class="button-container">'
            . '<button type="button" class="button action-configure" id="' . $htmlId . '-head">'
            . '<span class="state-closed">' . $this->escapeHtml(__('Configure')) . '</span>'
            . '<span class="state-opened">' . $this->escapeHtml(__('Close')) . '</span>'
            . '</button>';
        $html .= /* @noEscape */ $this->htmlRenderer->renderEventListenerAsTag(
            'onclick',
            'srPaymentToggleSolution.call(this, ' . json_encode((string)$element->getHtmlId()) . ', '
            . json_encode($this->getUrl('adminhtml/*/state')) . ');event.preventDefault();',
            'button#' . $htmlId . '-head'
        );
        $html .= '</div>';

        $isEnabled = $this->isPaymentEnabled($element);
        $statusText = $isEnabled ? __('Enabled') : __('Disabled');

        // No title text: the logo (CSS background) names the method; the legend is kept as a tooltip.
        $html .= '<div class="heading" title="' . $this->escapeHtmlAttr($element->getLegend()) . '">';
        $html .= '<span class="sr-payment-status ' . ($isEnabled ? 'sr-payment-status-enabled' : 'sr-payment-status-disabled')
            . '">' . $this->escapeHtml($statusText) . '</span>';
        if ($element->getComment()) {
            // Comment comes from system.xml (trusted, may contain markup), as in the core fieldset renderer.
            $html .= '<span class="heading-intro">' . $element->getComment() . '</span>';
        }
        $html .= '</div></div>';

        return $html;
    }

    /**
     * The comment is rendered in the header (@see _getHeaderTitleHtml).
     *
     * @param AbstractElement $element
     * @return string
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    protected function _getHeaderCommentHtml($element)
    {
        return '';
    }

    /**
     * @param AbstractElement $element
     * @return bool
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    protected function _isCollapseState($element)
    {
        return false;
    }

    /**
     * Toggles the group and closes any other open "with-button" payment solution (PayPal behaves the same).
     * A click anywhere on the header (not only on the Configure button) toggles the group.
     * The toggle function is shared by every group using this renderer, so it is defined only once.
     *
     * @param AbstractElement $element
     * @return string
     */
    protected function _getExtraJs($element)
    {
        $script = <<<'JS'
require(['prototype'], function () {
    if (window.srPaymentToggleSolution) {
        return;
    }
    window.srPaymentToggleSolution = function (id, url) {
        var doScroll = false;
        Fieldset.toggleCollapse(id, url);
        if ($(this).hasClassName('open')) {
            $$('.with-button button.button').each(function (anotherButton) {
                if (anotherButton !== this && $(anotherButton).hasClassName('open')) {
                    $(anotherButton).click();
                    doScroll = true;
                }
            }.bind(this));
        }
        if (doScroll) {
            var pos = Element.cumulativeOffset($(this));
            window.scrollTo(pos[0], pos[1] - 45);
        }
    };
});
JS;
        $htmlId = json_encode((string)$element->getHtmlId());
        $script .= <<<JS

(function (id) {
    var heading = document.getElementById(id + '-heading');
    if (!heading) {
        return;
    }
    heading.addEventListener('click', function (event) {
        // the button and links handle their own clicks
        if (event.target.closest('button, a')) {
            return;
        }
        document.getElementById(id + '-head').click();
    });
})({$htmlId});
JS;

        // CSP: rendered through SecureHtmlRenderer (nonce) instead of Js::getScript()
        return $this->htmlRenderer->renderTag('script', ['type' => 'text/javascript'], $script, false);
    }
}
