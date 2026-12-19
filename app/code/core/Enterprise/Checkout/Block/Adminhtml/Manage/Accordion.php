<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Accordion for different product sources for adding to shopping cart
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Accordion extends Mage_Adminhtml_Block_Widget_Accordion
{
    /**
     * Add accordion items based on layout updates
     */
    #[\Override]
    protected function _toHtml(): string
    {
        if (!Mage::getSingleton('admin/session')->isAllowed('sales/enterprise_checkout/update')) {
            return parent::_toHtml();
        }
        foreach ($this->getChild() as $child) {
            if (!$child instanceof Mage_Core_Block_Abstract) {
                continue;
            }
            $data = [
                'title' => (string) $child->getHeaderText(),
                'open' => false,
            ];
            if ($child->hasData('open')) {
                $data['open'] = (bool) $child->getData('open');
            }
            if ($child->hasData('content_url')) {
                $data['content_url'] = (string) $child->getData('content_url');
            } else {
                $data['content'] = $child->toHtml();
            }
            $this->addItem($child->getNameInLayout(), $data);
        }

        return parent::_toHtml();
    }
}
