<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA customer returns history block
 */
class Enterprise_Rma_Block_Return_History extends Mage_Core_Block_Template
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('rma/return/history.phtml');

        $returns = Mage::getResourceModel('enterprise_rma/rma_grid_collection');
        if ($returns instanceof Enterprise_Rma_Model_Resource_Rma_Grid_Collection) {
            $customer = Mage::getSingleton('customer/session')->getCustomer();
            $returns->addFieldToSelect('*')
                ->addFieldToFilter('customer_id', $customer instanceof Mage_Customer_Model_Customer ? (int) $customer->getId() : 0)
                ->setOrder('date_requested', 'desc');
        }
        $this->setReturns($returns);
    }

    #[\Override]
    protected function _prepareLayout(): static
    {
        parent::_prepareLayout();

        $returns = $this->getReturns();
        $pager = $this->getLayout()?->createBlock('page/html_pager', 'sales.order.history.pager');
        if ($pager instanceof Mage_Page_Block_Html_Pager && $returns instanceof Maho\Data\Collection) {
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
        return $this->getUrl('customer/account/');
    }
}
