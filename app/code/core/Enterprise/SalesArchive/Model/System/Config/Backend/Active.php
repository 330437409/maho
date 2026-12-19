<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

class Enterprise_SalesArchive_Model_System_Config_Backend_Active extends Mage_Adminhtml_Model_System_Config_Backend_Cache
{
    /**
     * Cache tags to clean
     *
     * @var list<string>
     */
    #[\Override]
    protected array $_cacheTags = [
        Mage_Adminhtml_Block_Page_Menu::CACHE_TAGS,
    ];

    /**
     * Clean cache, value was changed
     */
    #[\Override]
    protected function _afterSave(): static
    {
        parent::_afterSave();
        if ($this->isValueChanged() && !$this->getValue()) {
            $archive = Mage::getModel('enterprise_salesarchive/archive');
            if ($archive instanceof Enterprise_SalesArchive_Model_Archive) {
                $archive->removeOrdersFromArchive();
            }
        }
        return $this;
    }

    /**
     * Get field comment
     */
    public function getCommentText(Mage_Core_Model_Config_Element $element, mixed $currentValue): string
    {
        if ($currentValue) {
            $collection = Mage::getResourceSingleton('enterprise_salesarchive/order_collection');
            if ($collection instanceof Enterprise_SalesArchive_Model_Resource_Order_Collection) {
                $ordersCount = $collection->getSize();
                if ($ordersCount) {
                    return Mage::helper('enterprise_salesarchive')->__(
                        'There are %s orders in archive. All of them will be moved to regular table after archive is disabled.',
                        $ordersCount,
                    );
                }
            }
        }
        return '';
    }
}
