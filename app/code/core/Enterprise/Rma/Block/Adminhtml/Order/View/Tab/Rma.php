<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Order RMA grid tab
 */
class Enterprise_Rma_Block_Adminhtml_Order_View_Tab_Rma extends Enterprise_Rma_Block_Adminhtml_Rma_Grid implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('order_rma');
        $this->setUseAjax(true);
    }

    /**
     * Retrieve collection class
     */
    protected function _getCollectionClass(): string
    {
        return 'enterprise_rma/rma_grid_collection';
    }

    /**
     * Configuring and setting collection
     */
    #[\Override]
    protected function _beforePrepareCollection(): static
    {
        $orderId = null;
        $order = $this->getOrder();
        if ($order && $order->getId()) {
            $orderId = (int) $order->getId();
        } elseif ($this->getData('order_id')) {
            $orderId = (int) $this->getData('order_id');
        }
        if ($orderId) {
            $collection = Mage::getResourceModel('enterprise_rma/rma_grid_collection');
            if ($collection instanceof Enterprise_Rma_Model_Resource_Rma_Grid_Collection) {
                $collection->addFieldToFilter('order_id', $orderId);
                $this->setCollection($collection);
            }
        }
        return $this;
    }

    /**
     * Prepare grid columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        parent::_prepareColumns();
        unset($this->_columns['order_increment_id'], $this->_columns['order_date']);
        return $this;
    }

    /**
     * Get Url to action
     */
    #[\Override]
    protected function _getControllerUrl(string $action = ''): string
    {
        return '*/rma/' . $action;
    }

    /**
     * Get Url to action to reload grid
     */
    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/rma/rmaOrder', ['_current' => true]);
    }

    /**
     * Retrieve order model instance
     */
    public function getOrder(): ?Mage_Sales_Model_Order
    {
        $order = Mage::registry('current_order');
        return $order instanceof Mage_Sales_Model_Order ? $order : null;
    }

    #[\Override]
    public function getTabLabel(): string
    {
        return Mage::helper('enterprise_rma')->__('RMA');
    }

    #[\Override]
    public function getTabTitle(): string
    {
        return Mage::helper('enterprise_rma')->__('RMA');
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
