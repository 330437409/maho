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
if ($eavSetup->getAttributeId('catalog_product', $ownerCode)) {
    $eavSetup->updateAttribute('catalog_product', $ownerCode, ['is_visible' => 1]);
}
$eavSetup->cleanCache();
$installer->endSetup();
