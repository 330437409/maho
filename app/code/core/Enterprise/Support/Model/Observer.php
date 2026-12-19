<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support backup observer
 */
class Enterprise_Support_Model_Observer
{
    /**
     * Update Status for Backup and each item
     */
    #[Maho\Config\Observer(
        'enterprise_support_backups_controller_index_action',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_support_update_status',
    )]
    public function updateStatus(Maho\Event\Observer $observer): void
    {
        $collection = Mage::getResourceModel('enterprise_support/backup_collection');
        if (!$collection instanceof Enterprise_Support_Model_Resource_Backup_Collection) {
            return;
        }
        $collection->addFieldToFilter(
            'status',
            ['neq' => Enterprise_Support_Model_Backup::STATUS_COMPLETE],
        );

        foreach ($collection as $backup) {
            if (!$backup instanceof Enterprise_Support_Model_Backup) {
                continue;
            }
            $items = $backup->getItems();
            foreach ($items as $item) {
                $item->updateStatus();
            }
            $backup->updateStatus();
        }
    }
}
