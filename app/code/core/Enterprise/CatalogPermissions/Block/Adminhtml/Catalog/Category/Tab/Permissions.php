<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogPermissions
 */

declare(strict_types=1);

/**
 * Adminhtml permission tab on category page
 */
class Enterprise_CatalogPermissions_Block_Adminhtml_Catalog_Category_Tab_Permissions extends Mage_Adminhtml_Block_Catalog_Category_Abstract implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('enterprise/catalogpermissions/catalog/category/tab/permissions.phtml');
    }

    /**
     * Prepare layout
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $layout = $this->getLayout();
        if ($layout !== null) {
            $rowBlock = $layout->createBlock(
                'enterprise_catalogpermissions/adminhtml_catalog_category_tab_permissions_row',
            );
            if ($rowBlock instanceof Mage_Core_Block_Abstract) {
                $this->setChild('row', $rowBlock);
            }

            $isReadonly = $this->isReadonly();
            $button = $layout->createBlock('adminhtml/widget_button');
            if ($button instanceof Mage_Core_Block_Abstract) {
                $button->addData([
                    'label' => $this->helper('enterprise_catalogpermissions')->__('New Permission'),
                    'class' => 'add' . ($isReadonly ? ' disabled' : ''),
                    'type' => 'button',
                    'disabled' => $isReadonly,
                ]);
                $this->setChild('add_button', $button);
            }
        }

        return parent::_prepareLayout();
    }

    /**
     * Retrieve block config as JSON
     */
    public function getConfigJson(): string
    {
        $config = [
            'row' => $this->getChildHtml('row'),
            'duplicate_message' => $this->helper('enterprise_catalogpermissions')
                ->__('A permission with the same scope already exists.'),
            'permissions' => [],
        ];

        if ($this->getCategoryId()) {
            foreach ($this->getPermissionCollection() as $permission) {
                $config['permissions']['permission' . $permission->getId()] = $permission->getData();
            }
        }

        $config['single_mode'] = Mage::app()->isSingleStoreMode();
        $config['website_id'] = Mage::app()->getStore(true)->getWebsiteId();
        $config['parent_vals'] = $this->getParentPermissions();

        $config['use_parent_allow'] = Mage::helper('enterprise_catalogpermissions')->__('(Allow)');
        $config['use_parent_deny'] = Mage::helper('enterprise_catalogpermissions')->__('(Deny)');
        $config['use_parent_config'] = '';

        $additionalConfig = $this->getAdditionConfigData();
        if (is_array($additionalConfig)) {
            $config = array_merge($additionalConfig, $config);
        }

        return Mage::helper('core')->jsonEncode($config);
    }

    /**
     * Retrieve permission collection
     */
    public function getPermissionCollection(): Enterprise_CatalogPermissions_Model_Resource_Permission_Collection
    {
        if (!$this->hasData('permission_collection')) {
            $permission = Mage::getModel('enterprise_catalogpermissions/permission');
            if (!$permission instanceof Enterprise_CatalogPermissions_Model_Permission) {
                Mage::throwException('Unable to load catalog permission model.');
            }
            $collection = $permission->getCollection()
                ->addFieldToFilter('category_id', $this->getCategoryId())
                ->setOrder('permission_id', 'asc');
            $this->setData('permission_collection', $collection);
        }

        $collection = $this->getData('permission_collection');
        if (!$collection instanceof Enterprise_CatalogPermissions_Model_Resource_Permission_Collection) {
            Mage::throwException('Unable to load catalog permission collection.');
        }
        return $collection;
    }

    /**
     * Retrieve Use Parent permissions per website and customer group
     *
     * @return array<string, array{category: mixed, product: mixed, checkout: mixed}>
     */
    public function getParentPermissions(): array
    {
        $categoryId = null;
        if ($this->getCategoryId()) {
            $category = $this->getCategory();
            $categoryId = $category?->getParentId();
        } elseif ($this->getRequest()->getParam('parent')) {
            $categoryId = (int) $this->getRequest()->getParam('parent');
        }

        $permissions = [];
        if ($categoryId) {
            $indexModel = Mage::getModel('enterprise_catalogpermissions/permission_index');
            if ($indexModel instanceof Enterprise_CatalogPermissions_Model_Permission_Index) {
                $index = $indexModel->getIndexForCategory((int) $categoryId);
                foreach ($index as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $permissionKey = ($row['website_id'] ?? 'default')
                        . '_'
                        . ($row['customer_group_id'] ?? 'default');
                    $permissions[(string) $permissionKey] = [
                        'category' => $row['grant_catalog_category_view'] ?? null,
                        'product' => $row['grant_catalog_product_price'] ?? null,
                        'checkout' => $row['grant_checkout_items'] ?? null,
                    ];
                }
            }
        }

        $websites = Mage::app()->getWebsites(false);
        $groupCollection = Mage::getModel('customer/group');
        $groups = $groupCollection instanceof Mage_Customer_Model_Group
            ? $groupCollection->getCollection()->getAllIds()
            : [];

        $helper = Mage::helper('enterprise_catalogpermissions');

        $parent = (string) Enterprise_CatalogPermissions_Model_Permission::PERMISSION_PARENT;
        $allow = (string) Enterprise_CatalogPermissions_Model_Permission::PERMISSION_ALLOW;
        $deny = (string) Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY;

        foreach ($groups as $groupId) {
            $groupId = (int) $groupId;
            foreach ($websites as $website) {
                if (!$website instanceof Mage_Core_Model_Website) {
                    continue;
                }
                $websiteId = (int) $website->getId();

                $store = $website->getDefaultStore();
                $category = $helper->isAllowedCategoryView($store, $groupId);
                $product = $helper->isAllowedProductPrice($store, $groupId);
                $checkout = $helper->isAllowedCheckoutItems($store, $groupId);

                $permissionKey = $websiteId . '_' . $groupId;
                if (!isset($permissions[$permissionKey])) {
                    if (isset($permissions[$websiteId . '_default'])) {
                        $permissions[$permissionKey] = $permissions[$websiteId . '_default'];
                    } elseif (isset($permissions['default_' . $groupId])) {
                        $permissions[$permissionKey] = $permissions['default_' . $groupId];
                    } elseif (isset($permissions['default_default'])) {
                        $permissions[$permissionKey] = $permissions['default_default'];
                    } else {
                        $permissions[$permissionKey] = [
                            'category' => $category ? $allow : $deny,
                            'product' => $product ? $allow : $deny,
                            'checkout' => $checkout ? $allow : $deny,
                        ];
                    }
                } else {
                    // validate and rewrite parent values for exists data
                    $data = $permissions[$permissionKey];
                    $permissions[$permissionKey] = [
                        'category' => $data['category'] == $parent ? ($category ? $allow : $deny) : $data['category'],
                        'product' => $data['product'] == $parent ? ($checkout ? $allow : $deny) : $data['product'],
                        'checkout' => $data['checkout'] == $parent ? ($product ? $allow : $deny) : $data['checkout'],
                    ];
                }
            }
        }

        return $permissions;
    }

    /**
     * Retrieve tab label
     */
    #[\Override]
    public function getTabLabel(): string
    {
        return $this->helper('enterprise_catalogpermissions')->__('Category Permissions');
    }

    /**
     * Retrieve tab title
     */
    #[\Override]
    public function getTabTitle(): string
    {
        return $this->helper('enterprise_catalogpermissions')->__('Category Permissions');
    }

    /**
     * Tab visibility
     */
    #[\Override]
    public function canShowTab(): bool
    {
        $canShow = $this->getCanShowTab();
        $canShow ??= Mage::getSingleton('admin/session')->isAllowed('catalog/enterprise_catalogpermissions');
        return (bool) $canShow;
    }

    /**
     * Tab visibility
     */
    #[\Override]
    public function isHidden(): bool
    {
        return false;
    }

    /**
     * Retrieve add button html
     */
    public function getAddButtonHtml(): string
    {
        return $this->getChildHtml('add_button');
    }

    /**
     * Check is block readonly
     */
    public function isReadonly(): bool
    {
        return (bool) $this->getCategory()?->getPermissionsReadonly();
    }
}
