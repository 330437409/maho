<?php

/**
 * Visibility option source model for Hierarchy metadata.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Model_Source_Hierarchy_Visibility
{
    /**
     * @return array<int|string, string>
     */
    public function toOptionArray(): array
    {
        $helper = Mage::helper('enterprise_cms');
        return [
            Enterprise_Cms_Helper_Hierarchy::METADATA_VISIBILITY_PARENT => $helper->__('Use Parent'),
            Enterprise_Cms_Helper_Hierarchy::METADATA_VISIBILITY_YES => $helper->__('Yes'),
            Enterprise_Cms_Helper_Hierarchy::METADATA_VISIBILITY_NO => $helper->__('No'),
        ];
    }
}
