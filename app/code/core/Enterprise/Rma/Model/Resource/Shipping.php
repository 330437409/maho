<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA shipping resource model
 */
class Enterprise_Rma_Model_Resource_Shipping extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * Internal constructor
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_rma/rma_shipping_label', 'entity_id');
    }

    /**
     * Delete tracking numbers for current rma shipping label
     */
    public function deleteTrackingNumbers(Enterprise_Rma_Model_Rma|int $rma): int
    {
        if ($rma instanceof Enterprise_Rma_Model_Rma) {
            $rma = (int) $rma->getId();
        }

        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return 0;
        }

        $where = $adapter->quoteInto('rma_entity_id = ? ', $rma);
        $where .= $adapter->quoteInto(
            'AND is_admin = ? ',
            Enterprise_Rma_Model_Shipping::IS_ADMIN_STATUS_ADMIN_LABEL_TRACKING_NUMBER,
        );

        return (int) $adapter->delete($this->getTable('enterprise_rma/rma_shipping_label'), $where);
    }
}
