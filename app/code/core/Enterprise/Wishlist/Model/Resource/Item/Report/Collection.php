<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist item report collection
 *
 * @extends Mage_Core_Model_Resource_Db_Collection_Abstract<Mage_Wishlist_Model_Item>
 */
class Enterprise_Wishlist_Model_Resource_Item_Report_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    /**
     * Init model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('wishlist/item');
    }

    /**
     * Add customer information to collection items
     */
    protected function _addCustomerInfo(): static
    {
        /** @var Mage_Customer_Model_Resource_Customer $customer */
        $customer = Mage::getResourceSingleton('customer/customer');
        $adapter = $this->getConnection();
        $select = $this->getSelect();
        if (!$adapter || !$select) {
            return $this;
        }

        $fields = [];
        $customerAccount = Mage::getConfig()->getFieldset('customer_account');
        if ($customerAccount instanceof SimpleXMLElement) {
            foreach ($customerAccount as $code => $node) {
                if (method_exists($node, 'is') && $node->is('name')) {
                    $fields[(string) $code] = (string) $code;
                }
            }
        }

        $concatenate = [];
        if (isset($fields['prefix'])) {
            $prefix = $customer->getAttribute('prefix');
            if ($prefix instanceof Mage_Eav_Model_Entity_Attribute_Abstract) {
                $this->_joinCustomerAttibute($prefix);
                $fields['prefix'] = 'at_prefix.value';
                $concatenate[] = $adapter->getCheckSql(
                    '{{prefix}} IS NOT NULL AND {{prefix}} != \'\'',
                    (string) $adapter->getConcatSql(['LTRIM(RTRIM({{prefix}}))', '\' \'']),
                    '\'\'',
                );
            }
        }

        $firstname = $customer->getAttribute('firstname');
        if ($firstname instanceof Mage_Eav_Model_Entity_Attribute_Abstract) {
            $this->_joinCustomerAttibute($firstname);
            $fields['firstname'] = 'at_firstname.value';
        }
        $concatenate[] = 'LTRIM(RTRIM({{firstname}}))';
        $concatenate[] = '\' \'';

        if (isset($fields['middlename'])) {
            $middlename = $customer->getAttribute('middlename');
            if ($middlename instanceof Mage_Eav_Model_Entity_Attribute_Abstract) {
                $fields['middlename'] = 'at_middlename.value';
                $this->_joinCustomerAttibute($middlename);
                $concatenate[] = $adapter->getCheckSql(
                    '{{middlename}} IS NOT NULL AND {{middlename}} != \'\'',
                    (string) $adapter->getConcatSql(['LTRIM(RTRIM({{middlename}}))', '\' \'']),
                    '\'\'',
                );
            }
        }

        $lastname = $customer->getAttribute('lastname');
        if ($lastname instanceof Mage_Eav_Model_Entity_Attribute_Abstract) {
            $this->_joinCustomerAttibute($lastname);
            $fields['lastname'] = 'at_lastname.value';
        }
        $concatenate[] = 'LTRIM(RTRIM({{lastname}}))';

        if (isset($fields['suffix'])) {
            $suffix = $customer->getAttribute('suffix');
            if ($suffix instanceof Mage_Eav_Model_Entity_Attribute_Abstract) {
                $this->_joinCustomerAttibute($suffix);
                $fields['suffix'] = 'at_suffix.value';
                $concatenate[] = $adapter->getCheckSql(
                    '{{suffix}} IS NOT NULL AND {{suffix}} != \'\'',
                    (string) $adapter->getConcatSql(['\' \'', 'LTRIM(RTRIM({{suffix}}))']),
                    '\'\'',
                );
            }
        }

        $nameExpr = (string) $adapter->getConcatSql($concatenate);
        $this->addExpressionFieldToSelect('customer_name', $nameExpr, $fields);

        return $this;
    }

    /**
     * Join customer attribute
     */
    protected function _joinCustomerAttibute(Mage_Eav_Model_Entity_Attribute_Abstract $attribute): void
    {
        $select = $this->getSelect();
        $adapter = $this->getConnection();
        if (!$select || !$adapter) {
            return;
        }

        $tableName = 'at_' . $attribute->getName();
        $joinExpr = [
            $tableName . '.entity_id = wishlist_table.customer_id',
            $adapter->quoteInto($tableName . '.attribute_id = ?', (int) $attribute->getAttributeId()),
        ];
        $select->joinLeft(
            [$tableName => (string) $attribute->getBackend()->getTable()],
            implode(' AND ', $joinExpr),
            [],
        );
    }

    /**
     * Filter collection by store ids
     *
     * @param list<int|string> $storeIds
     */
    public function filterByStoreIds(array $storeIds): static
    {
        $this->addFieldToFilter('main_table.store_id', ['in' => $storeIds]);
        return $this;
    }

    /**
     * Add product information to collection
     */
    protected function _addProductInfo(): static
    {
        $select = $this->getSelect();
        if (!$select) {
            return $this;
        }

        if (Mage::helper('catalog')->isModuleEnabled('Mage_CatalogInventory')) {
            $select->joinLeft(
                ['item_stock' => $this->getTable('cataloginventory/stock_item')],
                'main_table.product_id = item_stock.product_id',
                ['product_qty' => 'qty'],
            );
            $select->columns(['qty_diff' => '(item_stock.qty - main_table.qty)']);
        }

        $this->addFilterToMap('product_qty', 'item_stock.qty');
        $this->addFilterToMap('qty_diff', '(item_stock.qty - main_table.qty)');
        return $this;
    }

    /**
     * Add selected data
     */
    #[\Override]
    protected function _initSelect(): static
    {
        parent::_initSelect();
        $select = $this->getSelect();
        $adapter = $this->getConnection();
        if (!$select || !$adapter) {
            return $this;
        }

        $select->reset(Maho\Db\Select::COLUMNS)
            ->columns(['item_qty' => 'qty', 'added_at', 'description', 'product_id']);

        $defaultWishlistName = Mage::helper('wishlist')->getDefaultWishlistName();
        $wishlistNameExpr = (string) $adapter->getIfNullSql('name', $adapter->quote($defaultWishlistName));
        $select->join(
            ['wishlist_table' => $this->getTable('wishlist/wishlist')],
            'main_table.wishlist_id = wishlist_table.wishlist_id',
            [
                'visibility' => 'visibility',
                'wishlist_name' => $wishlistNameExpr,
            ],
        );

        $this->addFilterToMap('wishlist_name', $wishlistNameExpr)
            ->addFilterToMap('item_qty', 'main_table.qty')
            ->_addCustomerInfo()
            ->_addProductInfo();

        return $this;
    }

    /**
     * Add product info to collection
     */
    #[\Override]
    protected function _afterLoad(): static
    {
        parent::_afterLoad();
        foreach ($this->_items as $item) {
            if (!$item instanceof Mage_Wishlist_Model_Item) {
                continue;
            }
            $product = $item->getProduct();
            $item->setProductName($product->getName());
            $item->setProductPrice($product->getPrice());
            $item->setProductSku($product->getSku());
        }
        return $this;
    }
}
