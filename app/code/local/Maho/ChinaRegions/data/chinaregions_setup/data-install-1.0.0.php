<?php

/**
 * Customer address fields for the China administrative region cascade.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

$installer = new Mage_Eav_Model_Entity_Setup('customer_setup');
$installer->startSetup();

$attributes = [
    'district' => [
        'type' => 'varchar',
        'label' => 'District',
        'input' => 'text',
        'required' => false,
        'sort_order' => 90,
        'is_visible' => 1,
        'is_system' => 0,
        'position' => 90,
    ],
    'town' => [
        'type' => 'varchar',
        'label' => 'Town or Street',
        'input' => 'text',
        'required' => false,
        'sort_order' => 91,
        'is_visible' => 1,
        'is_system' => 0,
        'position' => 91,
    ],
    'cn_region_id' => [
        'type' => 'int',
        'label' => 'China Administrative Region',
        'input' => 'hidden',
        'required' => false,
        'sort_order' => 92,
        'is_visible' => 1,
        'is_system' => 0,
        'position' => 92,
    ],
];

$eavConfig = Mage::getSingleton('eav/config');
foreach ($attributes as $code => $data) {
    $eavConfig->clear();
    $attribute = $eavConfig->getAttribute('customer_address', $code);
    if (!$attribute instanceof Mage_Eav_Model_Entity_Attribute_Abstract || !$attribute->getId()) {
        $installer->addAttribute('customer_address', $code, $data);
        $eavConfig->clear();
        $attribute = $eavConfig->getAttribute('customer_address', $code);
    }

    $attribute->setData('used_in_forms', [
        'adminhtml_customer_address',
        'customer_address_edit',
        'customer_register_address',
    ]);
    $attribute->save();
}

$eavConfig->clear();
$installer->endSetup();
