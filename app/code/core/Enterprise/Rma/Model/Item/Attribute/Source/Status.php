<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Item status attribute model
 */
class Enterprise_Rma_Model_Item_Attribute_Source_Status extends Enterprise_Rma_Model_Rma_Source_Status
{
    /**
     * Get available states keys for entities
     *
     * @return list<string>
     */
    #[\Override]
    protected function _getAvailableValues(): array
    {
        return [
            self::STATE_PENDING,
            self::STATE_AUTHORIZED,
            self::STATE_RECEIVED,
            self::STATE_APPROVED,
            self::STATE_REJECTED,
            self::STATE_DENIED,
        ];
    }

    /**
     * Checks is status available
     */
    public function checkStatus(string $status): bool
    {
        return in_array($status, $this->_getAvailableValues(), true);
    }

    /**
     * Checks is status final
     */
    public function isFinalStatus(string $status): bool
    {
        return in_array($status, [self::STATE_APPROVED, self::STATE_REJECTED, self::STATE_DENIED], true);
    }
}
