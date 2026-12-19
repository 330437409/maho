<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogPermissions
 */

declare(strict_types=1);

/**
 * Configuration source for customer group multiselect
 */
class Enterprise_CatalogPermissions_Model_Adminhtml_System_Config_Source_Customer_Group extends Maho\DataObject
{
    /**
     * @var list<array{value: mixed, label: mixed}>|null
     */
    protected ?array $_options = null;

    /**
     * @return list<array{value: mixed, label: mixed}>
     */
    public function toOptionArray(): array
    {
        if (!$this->_options) {
            $collection = Mage::getResourceModel('customer/group_collection');
            $this->_options = $collection instanceof Mage_Customer_Model_Resource_Group_Collection
                ? $collection->loadData()->toOptionArray()
                : [];
        }
        return $this->_options;
    }
}
