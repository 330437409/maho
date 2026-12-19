<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/** @var Enterprise_Rma_Model_Resource_Setup $this */
$installer = $this;

$installer->installEntities();
$installer->installForms();

$catalogInstaller = Mage::getResourceModel('catalog/setup', 'catalog_setup');
$catalogInstaller->startSetup();

$catalogInstaller->removeAttribute(Mage_Catalog_Model_Product::ENTITY, 'use_config_is_returnable');
$catalogInstaller->removeAttribute(Mage_Catalog_Model_Product::ENTITY, 'is_returnable');

$catalogInstaller->addAttribute(Mage_Catalog_Model_Product::ENTITY, 'is_returnable', [
    'group'             => 'General',
    'type'              => 'int',
    'backend'           => '',
    'frontend'          => '',
    'label'             => 'Enable RMA',
    'input'             => 'select',
    'class'             => '',
    'source'            => 'enterprise_rma/product_source',
    'global'            => Mage_Catalog_Model_Resource_Eav_Attribute::SCOPE_WEBSITE,
    'visible'           => true,
    'required'          => false,
    'user_defined'      => false,
    'default'           => Enterprise_Rma_Model_Product_Source::ATTRIBUTE_ENABLE_RMA_USE_CONFIG,
    'searchable'        => false,
    'filterable'        => false,
    'comparable'        => false,
    'visible_on_front'  => false,
    'unique'            => false,
    'apply_to'          => Mage_Catalog_Model_Product_Type::TYPE_SIMPLE . ','
        . Mage_Catalog_Model_Product_Type::TYPE_CONFIGURABLE . ','
        . Mage_Catalog_Model_Product_Type::TYPE_BUNDLE,
    'is_configurable'   => false,
    'input_renderer'    => 'enterprise_rma/adminhtml_product_renderer',
]);

$catalogInstaller->endSetup();
