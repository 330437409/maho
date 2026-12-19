<?php

/**
 * CMS Hierarchy navigation menu source model for display list mode.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Model_Source_Hierarchy_Menu_Listmode
{
    /**
     * @return array<int|string, string>
     */
    public function toOptionArray(): array
    {
        $helper = Mage::helper('enterprise_cms');
        return [
            '' => $helper->__('Default'),
            '1' => $helper->__('Numbers (1, 2, 3, ...)'),
            'a' => $helper->__('Lower Alpha (a, b, c, ...)'),
            'A' => $helper->__('Upper Alpha (A, B, C, ...)'),
            'i' => $helper->__('Lower Roman (i, ii, iii, ...)'),
            'I' => $helper->__('Upper Roman (I, II, III, ...)'),
            'circle' => $helper->__('Circle'),
            'disc' => $helper->__('Disc'),
            'square' => $helper->__('Square'),
        ];
    }
}
