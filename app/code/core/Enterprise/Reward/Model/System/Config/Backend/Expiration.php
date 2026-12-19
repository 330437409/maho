<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Backend model for "Reward Points Lifetime"
 */
class Enterprise_Reward_Model_System_Config_Backend_Expiration extends Mage_Core_Model_Config_Data
{
    public const string XML_PATH_EXPIRATION_DAYS = 'enterprise_reward/general/expiration_days';

    /**
     * Update history expiration date to simplify frontend calculations.
     */
    #[\Override]
    protected function _beforeSave(): static
    {
        parent::_beforeSave();
        if (!$this->isValueChanged()) {
            return $this;
        }

        $websiteIds = [];
        $websiteCode = $this->getWebsiteCode();
        if ($websiteCode) {
            $website = Mage::app()->getWebsite($websiteCode);
            if ($website instanceof Mage_Core_Model_Website) {
                $websiteIds = [(int) $website->getId()];
            }
        } else {
            $collection = Mage::getResourceModel('core/config_data_collection');
            $websiteScopeIds = [];
            if ($collection instanceof Mage_Core_Model_Resource_Config_Data_Collection) {
                $collection->addFieldToFilter('path', self::XML_PATH_EXPIRATION_DAYS)
                    ->addFieldToFilter('scope', 'websites');
                foreach ($collection as $item) {
                    $websiteScopeIds[] = (int) $item->getData('scope_id');
                }
            }
            foreach (Mage::app()->getWebsites() as $website) {
                if (!in_array((int) $website->getId(), $websiteScopeIds, true)) {
                    $websiteIds[] = (int) $website->getId();
                }
            }
        }
        if ($websiteIds !== []) {
            $resource = Mage::getResourceModel('enterprise_reward/reward_history');
            if ($resource instanceof Enterprise_Reward_Model_Resource_Reward_History) {
                $resource->updateExpirationDate((int) $this->getValue(), $websiteIds);
            }
        }

        return $this;
    }

    /**
     * The same as _beforeSave, but executed when website config extends default values.
     */
    #[\Override]
    protected function _beforeDelete(): static
    {
        parent::_beforeDelete();
        $websiteCode = $this->getWebsiteCode();
        if ($websiteCode) {
            $default = (string) Mage::getConfig()->getNode('default/' . self::XML_PATH_EXPIRATION_DAYS);
            $website = Mage::app()->getWebsite($websiteCode);
            if ($website instanceof Mage_Core_Model_Website) {
                $resource = Mage::getResourceModel('enterprise_reward/reward_history');
                if ($resource instanceof Enterprise_Reward_Model_Resource_Reward_History) {
                    $resource->updateExpirationDate((int) $default, [(int) $website->getId()]);
                }
            }
        }
        return $this;
    }
}
