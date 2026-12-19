<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA package PDF model
 */
class Enterprise_Rma_Model_Pdf_Package extends Mage_Sales_Model_Order_Pdf_Abstract
{
    #[\Override]
    protected function _getLayoutHandle(): string
    {
        return 'enterprise_rma_package_pdf';
    }

    #[\Override]
    protected function _getBlockName(): string
    {
        return 'enterprise_rma.pdf.package';
    }

    #[\Override]
    protected function _getBlockClass(): string
    {
        return 'Enterprise_Rma_Block_Order_Pdf_Package';
    }

    /**
     * Retrieve PDF document
     *
     * @param array<Maho\DataObject>|Maho\Data\Collection<Maho\DataObject> $documents
     * @throws Mage_Core_Exception
     */
    #[\Override]
    public function getPdf(array|Maho\Data\Collection $documents = []): string
    {
        if ($documents instanceof Maho\Data\Collection) {
            $documents = $documents->getItems();
        }
        if (count($documents) !== 1) {
            Mage::throwException(Mage::helper('enterprise_rma')->__('Only one RMA shipping label is available for printing'));
        }
        $shipping = reset($documents);
        if (!$shipping instanceof Enterprise_Rma_Model_Shipping) {
            Mage::throwException(Mage::helper('enterprise_rma')->__('Only one RMA shipping label is available for printing'));
        }
        $html = $this->_renderDocumentsHtml([$shipping]);
        return $this->generatePdf($html);
    }
}
