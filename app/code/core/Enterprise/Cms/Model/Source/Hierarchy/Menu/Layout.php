<?php

/**
 * CMS Hierarchy menu source model for Layouts.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Model_Source_Hierarchy_Menu_Layout
{
    /**
     * @return list<array{label: string, value: string}>
     */
    public function toOptionArray(bool $withDefault = false): array
    {
        $helper = Mage::helper('enterprise_cms');
        $options = [];
        if ($withDefault) {
            $options[] = ['label' => $helper->__('Use default'), 'value' => ''];
        }

        $config = Mage::getSingleton('enterprise_cms/hierarchy_config');
        if ($config instanceof Enterprise_Cms_Model_Hierarchy_Config) {
            foreach ($config->getContextMenuLayouts() as $code => $info) {
                $options[] = [
                    'label' => (string) $info->getData('label'),
                    'value' => (string) $code,
                ];
            }
        }

        return $options;
    }
}
