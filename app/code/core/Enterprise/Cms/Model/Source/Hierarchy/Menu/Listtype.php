<?php

/**
 * CMS Hierarchy navigation menu source model for list type.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Model_Source_Hierarchy_Menu_Listtype
{
    /**
     * @return array<int|string, string>
     */
    public function toOptionArray(): array
    {
        $helper = Mage::helper('enterprise_cms');
        return [
            '0' => $helper->__('Unordered'),
            '1' => $helper->__('Ordered'),
        ];
    }
}
