<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA PDF model
 */
class Enterprise_Rma_Model_Pdf_Rma extends Mage_Sales_Model_Order_Pdf_Abstract
{
    /**
     * Get layout handle for PDF generation
     */
    #[\Override]
    protected function _getLayoutHandle(): string
    {
        return 'enterprise_rma_pdf';
    }

    /**
     * Get block name in layout
     */
    #[\Override]
    protected function _getBlockName(): string
    {
        return 'enterprise_rma.pdf.rma';
    }

    /**
     * Get block class name for direct instantiation
     */
    #[\Override]
    protected function _getBlockClass(): string
    {
        return 'Enterprise_Rma_Block_Order_Pdf_Rma';
    }

    /**
     * Retrieve PDF document
     *
     * @param array<Maho\DataObject>|Maho\Data\Collection<Maho\DataObject> $rmaArray
     * @throws Mage_Core_Exception
     */
    #[\Override]
    public function getPdf(array|Maho\Data\Collection $rmaArray = []): string
    {
        if ($rmaArray instanceof Maho\Data\Collection) {
            $rmaArray = $rmaArray->getItems();
        }

        if (count($rmaArray) !== 1) {
            Mage::throwException(Mage::helper('enterprise_rma')->__('Only one RMA is available for printing'));
        }
        $rma = reset($rmaArray);
        if (!$rma instanceof Enterprise_Rma_Model_Rma) {
            Mage::throwException(Mage::helper('enterprise_rma')->__('Only one RMA is available for printing'));
        }

        $html = $this->_renderDocumentsHtml([$rma]);
        return $this->generatePdf($html);
    }
}
