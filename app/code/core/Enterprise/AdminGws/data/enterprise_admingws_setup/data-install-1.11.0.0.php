<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/** @var Mage_Core_Model_Resource_Setup $this */
$installer = $this;
$installer->startSetup();

$eavSetup = new Mage_Catalog_Model_Resource_Setup('catalog_setup');
$ownerCode = Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE;
$eavSetup->addAttribute('catalog_product', $ownerCode, [
    'type' => 'int',
    'label' => 'Product Owner',
    'input' => 'select',
    'source' => 'enterprise_admingws/source_adminuser',
    'required' => false,
    'sort_order' => 10000,
    'group' => 'Product Details',
    'global' => Mage_Catalog_Model_Resource_Eav_Attribute::SCOPE_GLOBAL,
    'visible' => true,
    'user_defined' => true,
    'searchable' => true,
    'filterable' => true,
    'comparable' => false,
    'visible_on_front' => false,
    'used_in_product_listing' => false,
    'used_for_sort_by' => false,
    'unique' => false,
]);
$eavSetup->cleanCache();
$installer->endSetup();
