<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA order returns block
 */
class Enterprise_Rma_Block_Return_Returns extends Mage_Core_Block_Template
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        if (Mage::helper('enterprise_rma')->isEnabled()) {
            $this->setTemplate('rma/return/returns.phtml');

            $order = Mage::registry('current_order');
            $returns = Mage::getResourceModel('enterprise_rma/rma_grid_collection');
            if ($returns instanceof Enterprise_Rma_Model_Resource_Rma_Grid_Collection
                && $order instanceof Mage_Sales_Model_Order
            ) {
                $returns->addFieldToSelect('*')
                    ->addFieldToFilter('order_id', (int) $order->getId())
                    ->setOrder('date_requested', 'desc');

                $customerSession = Mage::getSingleton('customer/session');
                if ($customerSession->isLoggedIn()) {
                    $customer = $customerSession->getCustomer();
                    $returns->addFieldToFilter(
                        'customer_id',
                        $customer instanceof Mage_Customer_Model_Customer ? (int) $customer->getId() : 0,
                    );
                }
            }
            $this->setReturns($returns);
        }
    }

    #[\Override]
    protected function _prepareLayout(): static
    {
        parent::_prepareLayout();

        $returns = $this->getReturns();
        if (!$returns instanceof Maho\Data\Collection) {
            return $this;
        }
        $pager = $this->getLayout()?->createBlock('page/html_pager', 'sales.order.history.pager');
        if ($pager instanceof Mage_Page_Block_Html_Pager) {
            $pager->setCollection($returns);
            $this->setChild('pager', $pager);
            $returns->load();
        }
        return $this;
    }

    public function getPagerHtml(): string
    {
        return $this->getChildHtml('pager');
    }

    public function getViewUrl(Maho\DataObject $return): string
    {
        return $this->getUrl('*/*/view', ['entity_id' => $return->getId()]);
    }

    public function getBackUrl(): string
    {
        return $this->getUrl('sales/order/history');
    }

    public function getReorderUrl(Maho\DataObject $order): string
    {
        return $this->getUrl('sales/order/reorder', ['order_id' => $order->getId()]);
    }

    public function getPrintUrl(Maho\DataObject $order): string
    {
        return $this->getUrl('sales/guest/print', ['order_id' => $order->getId()]);
    }
}
