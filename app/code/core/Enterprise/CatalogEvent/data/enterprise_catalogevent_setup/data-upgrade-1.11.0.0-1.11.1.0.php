<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/** @var Enterprise_CatalogEvent_Model_Resource_Setup $this */
$installer = $this;
$connection = $installer->getConnection();
if ($connection) {
    $connection->insertIgnore(
        $installer->getTable('admin/permission_block'),
        [
            'block_name' => 'enterprise_catalogevent/event_lister',
            'is_allowed' => 1,
        ],
    );
}
