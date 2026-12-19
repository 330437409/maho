<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogPermissions
 */

declare(strict_types=1);

/**
 * Adminhtml permissions row block
 */
class Enterprise_CatalogPermissions_Block_Adminhtml_Catalog_Category_Tab_Permissions_Row extends Mage_Adminhtml_Block_Catalog_Category_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('enterprise/catalogpermissions/catalog/category/tab/permissions/row.phtml');
    }

    #[\Override]
    protected function _prepareLayout(): static
    {
        $layout = $this->getLayout();
        if ($layout !== null) {
            $isReadonly = $this->isReadonly();
            $deleteButton = $layout->createBlock('adminhtml/widget_button');
            if ($deleteButton instanceof Mage_Core_Block_Abstract) {
                $deleteButton->addData([
                    'class' => 'delete' . ($isReadonly ? ' disabled' : ''),
                    'disabled' => $isReadonly,
                    'type' => 'button',
                    'id' => '{{html_id}}_delete_button',
                ]);
                $this->setChild('delete_button', $deleteButton);
            }
        }

        return parent::_prepareLayout();
    }

    /**
     * Check edit by websites
     */
    public function canEditWebsites(): bool
    {
        return !Mage::app()->isSingleStoreMode();
    }

    /**
     * Check is block readonly
     */
    public function isReadonly(): bool
    {
        return (bool) $this->getCategory()?->getPermissionsReadonly();
    }

    public function getDefaultWebsiteId(): int
    {
        return (int) Mage::app()->getStore(true)->getWebsiteId();
    }

    /**
     * Retrieve list of permission grants
     *
     * @return array<string, string>
     */
    public function getGrants(): array
    {
        return [
            'grant_catalog_category_view' => $this->helper('enterprise_catalogpermissions')->__('Browsing Category'),
            'grant_catalog_product_price' => $this->helper('enterprise_catalogpermissions')->__('Display Product Prices'),
            'grant_checkout_items' => $this->helper('enterprise_catalogpermissions')->__('Add to Cart'),
        ];
    }

    /**
     * Retrieve field class name
     */
    public function getFieldClassName(string $fieldId): string
    {
        return strtr($fieldId, '_', '-') . '-value';
    }

    /**
     * Retrieve websites collection
     */
    public function getWebsiteCollection(): Mage_Core_Model_Resource_Website_Collection
    {
        if (!$this->hasData('website_collection')) {
            $website = Mage::getModel('core/website');
            $collection = $website instanceof Mage_Core_Model_Website ? $website->getCollection() : null;
            if (!$collection instanceof Mage_Core_Model_Resource_Website_Collection) {
                Mage::throwException('Unable to load website collection.');
            }
            $this->setData('website_collection', $collection);
        }

        $collection = $this->getData('website_collection');
        if (!$collection instanceof Mage_Core_Model_Resource_Website_Collection) {
            Mage::throwException('Unable to load website collection.');
        }
        return $collection;
    }

    /**
     * Retrieve customer group collection
     */
    public function getCustomerGroupCollection(): Mage_Customer_Model_Resource_Group_Collection
    {
        if (!$this->hasData('customer_group_collection')) {
            $group = Mage::getModel('customer/group');
            $collection = $group instanceof Mage_Customer_Model_Group ? $group->getCollection() : null;
            if (!$collection instanceof Mage_Customer_Model_Resource_Group_Collection) {
                Mage::throwException('Unable to load customer group collection.');
            }
            $this->setData('customer_group_collection', $collection);
        }

        $collection = $this->getData('customer_group_collection');
        if (!$collection instanceof Mage_Customer_Model_Resource_Group_Collection) {
            Mage::throwException('Unable to load customer group collection.');
        }
        return $collection;
    }

    public function getDeleteButtonHtml(): string
    {
        return $this->getChildHtml('delete_button');
    }
}
