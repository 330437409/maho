<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA items attributes edit page tabs
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Item_Attribute_Edit_Tabs extends Mage_Adminhtml_Block_Widget_Tabs
{
    /**
     * Initialize edit tabs
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('rma_item_attribute_tabs');
        $this->setDestElementId('edit_form');
        $this->setTitle(Mage::helper('enterprise_rma')->__('Attribute Information'));
    }
}
