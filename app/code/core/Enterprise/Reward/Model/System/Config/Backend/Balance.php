<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Backend model for "Reward Points Balance"
 */
class Enterprise_Reward_Model_System_Config_Backend_Balance extends Mage_Core_Model_Config_Data
{
    /**
     * Check if max_points_balance >= than min_points_balance.
     */
    #[\Override]
    protected function _beforeSave(): static
    {
        parent::_beforeSave();
        if (!$this->isValueChanged()) {
            return $this;
        }

        $min = (float) $this->getFieldsetDataValue('min_points_balance');
        $max = (float) $this->getFieldsetDataValue('max_points_balance');
        if ($min < 0) {
            throw new Mage_Core_Exception(
                Mage::helper('enterprise_reward')->__(
                    '"Minimum Reward Points Balance" should be positive number or empty.',
                ),
            );
        }
        if ($max < 0) {
            throw new Mage_Core_Exception(
                Mage::helper('enterprise_reward')->__(
                    '"Cap Reward Points Balance" should be positive number or empty.',
                ),
            );
        }
        if ($max && $min > $max) {
            throw new Mage_Core_Exception(
                Mage::helper('enterprise_reward')->__(
                    '"Minimum Reward Points Balance" should be less or equal to "Cap Reward Points Balance".',
                ),
            );
        }
        return $this;
    }
}
