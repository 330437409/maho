<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Sales archive order view replacer for archive
 */
class Enterprise_SalesArchive_Block_Adminhtml_Sales_Order_View_Replacer extends Mage_Adminhtml_Block_Sales_Order_Abstract
{
    #[\Override]
    protected function _prepareLayout(): static
    {
        $order = $this->getOrder();
        $layout = $this->getLayout();
        if (!$order || !$layout) {
            return $this;
        }

        if ($order->getData('is_archived')) {
            $tabs = $layout->getBlock('sales_order_tabs');
            if ($tabs instanceof Mage_Adminhtml_Block_Widget_Tabs) {
                $tabs->addTab('order_shipments', 'enterprise_salesarchive/adminhtml_sales_order_view_tab_shipments');
                $tabs->addTab('order_invoices', 'enterprise_salesarchive/adminhtml_sales_order_view_tab_invoices');
                $tabs->addTab('order_creditmemos', 'enterprise_salesarchive/adminhtml_sales_order_view_tab_creditmemos');
            }

            $restoreUrl = $this->getUrl(
                '*/sales_archive/remove',
                ['order_id' => $order->getId()],
            );
            if (Mage::getSingleton('admin/session')->isAllowed('sales/archive/orders/remove')) {
                $edit = $layout->getBlock('sales_order_edit');
                if ($edit instanceof Mage_Adminhtml_Block_Widget_Container) {
                    $edit->addButton('restore', [
                        'label' => Mage::helper('enterprise_salesarchive')->__('Move to Order Managment'),
                        'onclick' => 'setLocation(\'' . $restoreUrl . '\')',
                        'class' => 'cancel',
                    ]);
                }
            }
        } elseif ($order->getData('is_moveable') !== false) {
            $config = Mage::getSingleton('enterprise_salesarchive/config');
            $isActive = $config instanceof Enterprise_SalesArchive_Model_Config && $config->isArchiveActive();
            if ($isActive) {
                $archiveUrl = $this->getUrl(
                    '*/sales_archive/add',
                    ['order_id' => $order->getId()],
                );
                if (Mage::getSingleton('admin/session')->isAllowed('sales/archive/orders/add')) {
                    $edit = $layout->getBlock('sales_order_edit');
                    if ($edit instanceof Mage_Adminhtml_Block_Widget_Container) {
                        $edit->addButton('restore', [
                            'label' => Mage::helper('enterprise_salesarchive')->__('Move to Archive'),
                            'onclick' => 'setLocation(\'' . $archiveUrl . '\')',
                        ]);
                    }
                }
            }
        }

        return $this;
    }

    #[\Override]
    protected function _toHtml(): string
    {
        return '';
    }
}
