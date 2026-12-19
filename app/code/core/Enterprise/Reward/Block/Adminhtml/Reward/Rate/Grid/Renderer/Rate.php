<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward rate grid column renderer
 */
class Enterprise_Reward_Block_Adminhtml_Reward_Rate_Grid_Renderer_Rate extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    #[\Override]
    protected function _getValue(Maho\DataObject $row): mixed
    {
        $websiteId = (int) $row->getData('website_id');
        $currencyCode = null;
        if ($websiteId !== 0) {
            $website = Mage::app()->getWebsite($websiteId);
            $currencyCode = $website instanceof Mage_Core_Model_Website
                ? $website->getBaseCurrencyCode()
                : null;
        }
        return Enterprise_Reward_Model_Reward_Rate::getRateText(
            (int) $row->getData('direction'),
            (int) $row->getData('points'),
            (float) $row->getData('currency_amount'),
            $currencyCode,
        );
    }
}
