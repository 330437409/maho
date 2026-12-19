<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA grid model
 */
class Enterprise_Rma_Model_Grid extends Mage_Core_Model_Abstract
{
    /**
     * Init resource model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_rma/grid');
        parent::_construct();
    }

    /**
     * Get available states keys for items
     *
     * @return list<string>
     */
    protected function _getAvailableStates(): array
    {
        return [
            Enterprise_Rma_Model_Rma_Source_Status::STATE_PENDING,
            Enterprise_Rma_Model_Rma_Source_Status::STATE_AUTHORIZED,
            Enterprise_Rma_Model_Rma_Source_Status::STATE_RECEIVED,
            Enterprise_Rma_Model_Rma_Source_Status::STATE_APPROVED,
            Enterprise_Rma_Model_Rma_Source_Status::STATE_DENIED,
            Enterprise_Rma_Model_Rma_Source_Status::STATE_REJECTED,
            Enterprise_Rma_Model_Rma_Source_Status::STATE_CLOSED,
        ];
    }

    /**
     * Get RMA's status label
     */
    public function getStatusLabel(): string
    {
        $label = $this->getData('status_label');
        if ($label === null) {
            $statusSource = Mage::getModel('enterprise_rma/rma_source_status');
            if ($statusSource instanceof Enterprise_Rma_Model_Rma_Source_Status) {
                $label = $statusSource->getItemLabel((string) $this->getData('status'));
            } else {
                $label = (string) $this->getData('status');
            }
            $this->setData('status_label', $label);
        }
        return (string) $label;
    }
}
