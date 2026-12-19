<?php

/**
 * CMS Hierarchy menu source model for Chapter/Section options.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Model_Source_Hierarchy_Menu_Chapter
{
    /**
     * @return list<array{label: string, value: string}>
     */
    public function toOptionArray(): array
    {
        $helper = Mage::helper('enterprise_cms');
        return [
            ['label' => $helper->__('No'), 'value' => ''],
            ['label' => $helper->__('Chapter'), 'value' => 'chapter'],
            ['label' => $helper->__('Section'), 'value' => 'section'],
            ['label' => $helper->__('Both'), 'value' => 'both'],
        ];
    }
}
