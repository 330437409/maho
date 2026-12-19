<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Bundle items block
 */
class Enterprise_Rma_Block_Adminhtml_Product_Bundle_Items extends Mage_Core_Block_Template
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();

        $this->setData('items', Mage::registry('current_rma_bundle_item'));
        $request = $this->getRequest();
        $this->setData('parent_id', $request ? (int) $request->getParam('item_id') : 0);
    }
}
