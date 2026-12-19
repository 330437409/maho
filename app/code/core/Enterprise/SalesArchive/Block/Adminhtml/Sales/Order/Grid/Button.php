<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Add sales archiving to order's grid view massaction
 */
class Enterprise_SalesArchive_Block_Adminhtml_Sales_Order_Grid_Button extends Mage_Adminhtml_Block_Sales_Order_Abstract
{
    #[\Override]
    protected function _prepareLayout(): static
    {
        $collection = Mage::getResourceSingleton('enterprise_salesarchive/order_collection');
        if (!$collection instanceof Enterprise_SalesArchive_Model_Resource_Order_Collection) {
            return $this;
        }
        $ordersCount = $collection->getSize();
        $parent = $this->getLayout()?->getBlock('sales_order.grid.container');
        if ($parent instanceof Mage_Adminhtml_Block_Widget_Container && $ordersCount) {
            $url = $this->getUrl('*/sales_archive/orders');
            $parent->addButton('go_to_archive', [
                'label' => Mage::helper('enterprise_salesarchive')->__('Go to Archive (%s orders)', $ordersCount),
                'onclick' => 'setLocation(\'' . $url . '\')',
                'class' => 'go',
            ]);
        }
        return $this;
    }

    #[\Override]
    protected function _toHtml(): string
    {
        return '';
    }
}
