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
class Enterprise_SalesArchive_Block_Adminhtml_Sales_Order_Grid_Massaction extends Mage_Adminhtml_Block_Widget_Grid_Massaction_Abstract
{
    /**
     * Before rendering html operations
     */
    #[\Override]
    protected function _beforeToHtml(): static
    {
        $config = Mage::getSingleton('enterprise_salesarchive/config');
        $isActive = $config instanceof Enterprise_SalesArchive_Model_Config && $config->isArchiveActive();
        if ($isActive && Mage::getSingleton('admin/session')->isAllowed('sales/archive/orders/add')) {
            $this->addItem('add_order_to_archive', [
                'label' => Mage::helper('enterprise_salesarchive')->__('Move to Archive'),
                'url' => $this->getUrl('*/sales_archive/massAdd'),
            ]);
        }
        return parent::_beforeToHtml();
    }
}
