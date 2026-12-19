<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/** @var Mage_Core_Model_Resource_Setup $this */
$this->startSetup();

$eavSetup = new Mage_Catalog_Model_Resource_Setup('catalog_setup');

$types = Mage_Catalog_Model_Product_Type::getOptionArray();
unset($types['virtual'], $types['downloadable'], $types['grouped']);
$applyTo = implode(',', array_keys($types));

$eavSetup->addAttribute(Mage_Catalog_Model_Product::ENTITY, 'gift_wrapping_available', [
    'group' => 'Gift Options',
    'backend' => 'catalog/product_attribute_backend_boolean',
    'frontend' => '',
    'label' => 'Allow Gift Wrapping',
    'input' => 'select',
    'source' => 'eav/entity_attribute_source_boolean',
    'global' => Mage_Catalog_Model_Resource_Eav_Attribute::SCOPE_STORE,
    'visible' => true,
    'required' => false,
    'user_defined' => false,
    'default' => '',
    'apply_to' => $applyTo,
    'frontend_class' => 'hidden-for-virtual',
    'input_renderer' => 'enterprise_giftwrapping/adminhtml_product_helper_form_config',
    'frontend_input_renderer' => 'enterprise_giftwrapping/adminhtml_product_helper_form_config',
    'visible_on_front' => false,
]);

$eavSetup->addAttribute(Mage_Catalog_Model_Product::ENTITY, 'gift_wrapping_price', [
    'group' => 'Gift Options',
    'type' => 'decimal',
    'backend' => 'catalog/product_attribute_backend_price',
    'frontend' => '',
    'label' => 'Price for Gift Wrapping',
    'input' => 'price',
    'global' => Mage_Catalog_Model_Resource_Eav_Attribute::SCOPE_WEBSITE,
    'visible' => true,
    'required' => false,
    'user_defined' => false,
    'apply_to' => $applyTo,
    'frontend_class' => 'hidden-for-virtual',
    'visible_on_front' => false,
]);

$this->endSetup();
