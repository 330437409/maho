<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Admin Checkout block for showing messages
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Messages extends Mage_Adminhtml_Block_Messages
{
    /**
     * Prepares layout for current block
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $this->addMessages(Mage::getSingleton('adminhtml/session')->getMessages(true));
        return parent::_prepareLayout();
    }
}
