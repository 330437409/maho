<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Archive creditmemos grid block
 */
class Enterprise_SalesArchive_Block_Adminhtml_Sales_Archive_Order_Creditmemo_Grid extends Mage_Adminhtml_Block_Sales_Creditmemo_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setUseAjax(true);
        $this->setId('sales_creditmemo_grid_archive');
    }

    /**
     * Retrieve collection class
     */
    #[\Override]
    protected function _getCollectionClass(): string
    {
        return 'enterprise_salesarchive/order_creditmemo_collection';
    }

    /**
     * Retrieve grid url
     */
    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/creditmemosgrid', ['_current' => true]);
    }

    /**
     * Retrieve grid export types
     *
     * @return list<Maho\DataObject>|false
     */
    #[\Override]
    public function getExportTypes(): array|false
    {
        if (!empty($this->_exportTypes)) {
            $urlHelper = Mage::helper('core/url');
            if (!$urlHelper instanceof Mage_Core_Helper_Url) {
                return false;
            }
            foreach ($this->_exportTypes as $exportType) {
                if (!$exportType instanceof Maho\DataObject) {
                    continue;
                }
                $url = $urlHelper->removeRequestParam((string) $exportType->getData('url'), 'action');
                $exportType->setData('url', $urlHelper->addRequestParam($url, ['action' => 'creditmemo']));
            }
            return $this->_exportTypes;
        }
        return false;
    }
}
