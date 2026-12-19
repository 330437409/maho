<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA edit JS block
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Js extends Mage_Adminhtml_Block_Template
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $rma = Mage::registry('current_rma');
        $this->setData('rma_id', $rma instanceof Enterprise_Rma_Model_Rma ? $rma->getId() : null);
    }

    protected function _getRmaId(): int|string|null
    {
        $rma = Mage::registry('current_rma');
        return $rma instanceof Enterprise_Rma_Model_Rma ? $rma->getId() : null;
    }

    /**
     * Get url for Details AJAX Action
     */
    public function getLoadAttributesUrl(): string
    {
        return $this->getUrl('*/*/loadAttributes', ['id' => $this->_getRmaId()]);
    }

    /**
     * Get url for Split Line AJAX Action
     */
    public function getLoadSplitLineUrl(): string
    {
        return $this->getUrl('*/*/loadSplitLine', ['id' => $this->_getRmaId()]);
    }

    /**
     * Get url for Shipping Methods Action
     */
    public function getLoadShippingMethodsUrl(): string
    {
        return $this->getUrl('*/*/showShippingMethods', ['id' => $this->_getRmaId()]);
    }

    /**
     * Get url for Psl Action
     */
    public function getLoadPslUrl(): string
    {
        return $this->getUrl('*/*/psl', ['id' => $this->_getRmaId()]);
    }
}
