<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Items Tab in Edit RMA form
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_Items extends Mage_Adminhtml_Block_Widget implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    /**
     * Get Header Text for Order Selection
     */
    public function getHeaderText(): string
    {
        return Mage::helper('enterprise_rma')->__('Items');
    }

    #[\Override]
    public function getTabLabel(): string
    {
        return Mage::helper('enterprise_rma')->__('RMA Items');
    }

    #[\Override]
    public function getTabTitle(): string
    {
        return $this->getTabLabel();
    }

    #[\Override]
    public function canShowTab(): bool
    {
        return true;
    }

    #[\Override]
    public function isHidden(): bool
    {
        return false;
    }
}
