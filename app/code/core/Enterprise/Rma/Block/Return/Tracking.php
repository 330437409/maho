<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA tracking block
 */
class Enterprise_Rma_Block_Return_Tracking extends Mage_Core_Block_Template
{
    /**
     * Get whether rma is allowed for PSL
     */
    protected ?bool $_isRmaAvailableForPrintLabel = null;

    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('rma/return/tracking.phtml');
        $rma = Mage::registry('current_rma');
        $this->setRma($rma instanceof Enterprise_Rma_Model_Rma ? $rma : null);
    }

    /**
     * Get collection of tracking numbers of RMA
     *
     * @return Enterprise_Rma_Model_Resource_Shipping_Collection|array<int, never>
     */
    public function getTrackingNumbers(): Enterprise_Rma_Model_Resource_Shipping_Collection|array
    {
        $rma = $this->getRma();
        return $rma instanceof Enterprise_Rma_Model_Rma ? $rma->getTrackingNumbers() : [];
    }

    /**
     * Get url for delete label action
     */
    public function getDeleteLabelUrl(): string
    {
        $rma = $this->getRma();
        return $rma instanceof Enterprise_Rma_Model_Rma
            ? $this->getUrl('*/*/delLabel/', ['entity_id' => $rma->getEntityId()])
            : '';
    }

    /**
     * Get messages on AJAX errors
     */
    public function getErrorMessage(): string
    {
        $session = Mage::getSingleton('core/session');
        $message = $session->getErrorMessage();
        $session->unsErrorMessage();
        return is_scalar($message) ? (string) $message : '';
    }

    /**
     * Get whether rma is allowed for PSL
     */
    public function isPrintShippingLabelAllowed(): bool
    {
        $this->_isRmaAvailableForPrintLabel ??= (bool) (
            $this->getRma() instanceof Enterprise_Rma_Model_Rma
            && $this->getRma()->isAvailableForPrintLabel()
        );
        return $this->_isRmaAvailableForPrintLabel;
    }
}
