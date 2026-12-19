<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Customer RMA grid tab
 */
class Enterprise_Rma_Block_Adminhtml_Customer_Edit_Tab_Rma extends Enterprise_Rma_Block_Adminhtml_Rma_Grid implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('customer_edit_tab_rma');
        $this->setUseAjax(true);
    }

    /**
     * Prepare massaction
     */
    #[\Override]
    protected function _prepareMassaction(): static
    {
        return $this;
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
        $customerId = null;
        $customer = Mage::registry('current_customer');
        if ($customer instanceof Mage_Customer_Model_Customer && $customer->getId()) {
            $customerId = (int) $customer->getId();
        } elseif ($this->getData('customer_id')) {
            $customerId = (int) $this->getData('customer_id');
        }
        if ($customerId) {
            $collection = Mage::getResourceModel('enterprise_rma/rma_grid_collection');
            if ($collection instanceof Enterprise_Rma_Model_Resource_Rma_Grid_Collection) {
                $collection->addFieldToFilter('customer_id', $customerId);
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
        return $this->getUrl('*/rma/rmaCustomer', ['_current' => true]);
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
        $customer = Mage::registry('current_customer');
        return $customer instanceof Mage_Customer_Model_Customer && (bool) $customer->getId();
    }

    #[\Override]
    public function isHidden(): bool
    {
        return false;
    }
}
