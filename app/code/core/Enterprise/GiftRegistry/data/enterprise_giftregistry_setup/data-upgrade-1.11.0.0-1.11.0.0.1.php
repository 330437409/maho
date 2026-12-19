<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/** @var Enterprise_GiftRegistry_Model_Resource_Setup $this */
$installer = $this;

$defaultTypes = [
    '1' => 'Birthday',
    '2' => 'Baby Registry',
    '3' => 'Wedding',
];

foreach ($defaultTypes as $typeId => $label) {
    $installer->getConnection()->update(
        $this->getTable('enterprise_giftregistry/info'),
        ['store_id' => Mage_Core_Model_App::ADMIN_STORE_ID],
        [
            'type_id = ?' => $typeId,
            'store_id = ?' => Mage_Core_Model_App::DISTRO_STORE_ID,
            'label = ?' => $label,
        ],
    );
}
