<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Admin Checkout block for returning dynamically loaded content
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Load extends Mage_Core_Block_Template
{
    /**
     * Returns string text with response of loading some blocks
     */
    #[\Override]
    protected function _toHtml(): string
    {
        $result = [];
        foreach ($this->getSortedChildren() as $name) {
            $block = $this->getChild($name);
            if (!$block instanceof Mage_Core_Block_Abstract) {
                $result[$name] = $this->__('Invalid block: %s.', $name);
            } else {
                $result[$name] = $block->toHtml();
            }
        }
        $resultJson = Mage::helper('core')->jsonEncode($result);
        $request = $this->getRequest();
        $jsVarname = $request?->getParam('as_js_varname');
        if ($jsVarname) {
            return Mage::helper('core/js')->getScript(sprintf('var %s = %s', $jsVarname, $resultJson));
        }
        return $resultJson;
    }
}
