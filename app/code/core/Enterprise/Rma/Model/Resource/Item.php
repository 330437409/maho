<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA item resource model
 */
class Enterprise_Rma_Model_Resource_Item extends Mage_Eav_Model_Entity_Abstract
{
    /**
     * Store firstly set attributes to filter selected attributes when used specific store_id
     *
     * @var array<string, mixed>
     */
    protected array $_attributes = [];

    /**
     * Array of available items types for rma
     *
     * @var list<string>
     */
    protected array $_aviableProductTypes = [
        Mage_Catalog_Model_Product_Type::TYPE_SIMPLE,
        Mage_Catalog_Model_Product_Type::TYPE_CONFIGURABLE,
        Mage_Catalog_Model_Product_Type::TYPE_GROUPED,
        Mage_Catalog_Model_Product_Type::TYPE_BUNDLE,
    ];

    /**
     * Resource initialization
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->setType('rma_item');
        $this->setConnection('rma_item_read', 'rma_item_write');
    }

    /**
     * Redeclare attribute model
     */
    #[\Override]
    protected function _getDefaultAttributeModel(): string
    {
        return 'enterprise_rma/item_attribute';
    }

    /**
     * Returns default Store ID
     */
    public function getDefaultStoreId(): int
    {
        return Mage_Catalog_Model_Abstract::DEFAULT_STORE_ID;
    }

    /**
     * Check whether the attribute is Applicable to the object
     */
    #[\Override]
    protected function _isApplicableAttribute(
        Maho\DataObject $object,
        Mage_Eav_Model_Entity_Attribute_Abstract $attribute,
    ): bool {
        $applyTo = $attribute instanceof Mage_Eav_Model_Entity_Attribute ? $attribute->getApplyTo() : [];
        return empty($applyTo) || in_array($object->getData('type_id'), $applyTo, true);
    }

    /**
     * Check whether attribute instance (attribute, backend, frontend or source) has method and applicable
     */
    #[\Override]
    protected function _isCallableAttributeInstance(
        Mage_Eav_Model_Entity_Attribute_Abstract|Mage_Eav_Model_Entity_Attribute_Backend_Abstract|Mage_Eav_Model_Entity_Attribute_Frontend_Abstract|Mage_Eav_Model_Entity_Attribute_Source_Abstract $instance,
        string $method,
        array $args,
    ): bool {
        if ($instance instanceof Mage_Eav_Model_Entity_Attribute_Backend_Abstract
            && ($method === 'beforeSave' || $method === 'afterSave')
        ) {
            $attribute = $instance->getAttribute();
            $attributeCode = $attribute instanceof Mage_Eav_Model_Entity_Attribute_Abstract
                ? $attribute->getAttributeCode()
                : null;
            if ($attributeCode !== null
                && isset($args[0])
                && $args[0] instanceof Maho\DataObject
                && $args[0]->getData($attributeCode) === false
            ) {
                return false;
            }
        }

        return parent::_isCallableAttributeInstance($instance, $method, $args);
    }

    /**
     * Reset firstly loaded attributes
     */
    #[\Override]
    public function load(
        Mage_Core_Model_Abstract $object,
        int|string|null $entityId,
        ?array $attributes = [],
    ): static {
        $this->_attributes = [];
        return parent::load($object, $entityId, $attributes);
    }

    /**
     * Gets rma authorized items ids and qty by rma id
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function getAuthorizedItems(int|string|null $rmaId): array
    {
        $adapter = $this->_getReadAdapter();
        if (!$adapter) {
            return [];
        }

        $select = $adapter->select()
            ->from($this->getTable('enterprise_rma/item_entity'), [])
            ->where('rma_entity_id = ?', $rmaId)
            ->where('status = ?', Enterprise_Rma_Model_Rma_Source_Status::STATE_AUTHORIZED)
            ->group(['order_item_id', 'product_name'])
            ->columns([
                'order_item_id' => 'order_item_id',
                'qty'           => new Maho\Db\Expr('SUM(qty_authorized)'),
                'product_name'  => new Maho\Db\Expr('MAX(product_name)'),
            ]);

        $return = $adapter->fetchAll($select);
        $itemsArray = [];
        foreach ($return as $item) {
            $itemsArray[$item['order_item_id']] = $item;
        }
        return $itemsArray;
    }

    /**
     * Gets rma items ids by order
     *
     * @return list<int|string>
     */
    public function getItemsIdsByOrder(int|string|null $orderId): array
    {
        $adapter = $this->_getReadAdapter();
        if (!$adapter) {
            return [];
        }

        $subSelect = $adapter->select()
            ->from(['main' => $this->getTable('enterprise_rma/rma')], [])
            ->where('main.order_id = ?', $orderId)
            ->where('main.status NOT IN (?)', [
                Enterprise_Rma_Model_Rma_Source_Status::STATE_CLOSED,
                Enterprise_Rma_Model_Rma_Source_Status::STATE_PROCESSED_CLOSED,
            ]);

        $select = $adapter->select()
            ->from(
                ['item_entity' => $this->getTable('enterprise_rma/item_entity')],
                ['item_entity.order_item_id', 'item_entity.order_item_id'],
            )
            ->exists($subSelect, 'main.entity_id = item_entity.rma_entity_id');

        return array_values($adapter->fetchPairs($select));
    }

    /**
     * Gets order items collection
     */
    public function getOrderItemsCollection(int|string|null $orderId): Mage_Sales_Model_Resource_Order_Item_Collection
    {
        $orderItem = Mage::getModel('sales/order_item');
        if (!$orderItem instanceof Mage_Sales_Model_Order_Item) {
            throw new Mage_Core_Exception('Invalid order item model.');
        }
        $collection = $orderItem->getCollection();
        if (!$collection instanceof Mage_Sales_Model_Resource_Order_Item_Collection) {
            throw new Mage_Core_Exception('Invalid order item collection.');
        }
        return $collection
            ->addExpressionFieldToSelect(
                'available_qty',
                '({{qty_shipped}} - {{qty_returned}})',
                ['qty_shipped' => 'qty_shipped', 'qty_returned' => 'qty_returned'],
            )
            ->addFieldToFilter('order_id', $orderId)
            ->addFieldToFilter('product_type', ['in' => $this->_aviableProductTypes])
            ->addAvailableFilter();
    }

    /**
     * Gets order items collection for admin, filter out items that the admin does not have access to
     */
    public function getOrderItemsCollectionForAdmin(int|string|null $orderId): Mage_Sales_Model_Resource_Order_Item_Collection
    {
        $collection = $this->getOrderItemsCollection($orderId);
        $role = Mage::getSingleton('enterprise_admingws/role');
        foreach ($collection as $item) {
            $productWebsite = Mage::getModel('catalog/product_website');
            if (!$productWebsite instanceof Mage_Catalog_Model_Product_Website) {
                continue;
            }
            $websites = $productWebsite->getWebsites([(int) $item->getProductId()]);
            $websiteId = null;
            if ($websites) {
                $productWebsites = reset($websites);
                $websiteId = is_array($productWebsites) ? reset($productWebsites) : $productWebsites;
            }
            $hasWebsiteAccess = !$role instanceof Enterprise_AdminGws_Model_Role
                || $role->hasWebsiteAccess($websiteId === false ? null : $websiteId);
            if (!$hasWebsiteAccess) {
                $collection->removeItemByKey($item->getId());
            }
        }

        return $collection;
    }

    /**
     * Filter order items collection by product returnability and existing RMAs
     */
    protected function _getOrderItemsFromCollection(
        int|string|null $orderId,
        Mage_Sales_Model_Resource_Order_Item_Collection $orderItemsCollection,
        int|string|bool|null $parentId,
    ): Mage_Sales_Model_Resource_Order_Item_Collection {
        $getItemsIdsByOrder = $this->getItemsIdsByOrder($orderId);

        if (!$orderItemsCollection->count()) {
            return $orderItemsCollection;
        }

        /**
         * contains data that defines possibility of return for an order item
         * array value ['self'] refers to item's own rules
         * array value ['child'] refers to rules defined from item's sub-items
         *
         * @var array<int|string, array{self?: bool, child?: bool}> $parent
         */
        $parent = [];

        $product = Mage::getModel('catalog/product');
        if (!$product instanceof Mage_Catalog_Model_Product) {
            return $orderItemsCollection;
        }

        foreach ($orderItemsCollection as $item) {
            if ($parentId && $item->getId() != $parentId && $item->getParentItemId() != $parentId) {
                $orderItemsCollection->removeItemByKey($item->getId());
                continue;
            }

            $allowed = true;
            if (in_array($item->getId(), $getItemsIdsByOrder)) {
                $allowed = false;
            }

            $product->reset();
            $product->setStoreId($item->getStoreId());
            try {
                $product->load($item->getProductId());
            } catch (Enterprise_AdminGws_Controller_Exception $e) {
                Mage::logException($e);
                $allowed = false;
            }

            if (!Mage::helper('enterprise_rma')->canReturnProduct($product, $item->getStoreId())) {
                $allowed = false;
            }

            if ($item->getParentItemId()) {
                $parent[$item->getParentItemId()]['child'] ??= false;
                if (!$allowed) {
                    $item->setData('is_ordered', 1);
                    $item->setData(
                        'available_qty',
                        (float) $item->getQtyShipped() - (float) $item->getQtyRefunded() - (float) $item->getQtyCanceled(),
                    );
                }
                $parent[$item->getParentItemId()]['child'] = $parent[$item->getParentItemId()]['child'] || $allowed;
                $parent[$item->getItemId()]['self'] = false;
            } else {
                $parent[$item->getItemId()]['self'] = $allowed;
            }
        }

        $bundle = false;
        foreach ($orderItemsCollection as $item) {
            if (isset($parent[$item->getId()]['child'])
                && ($parent[$item->getId()]['child'] === false || ($parent[$item->getId()]['self'] ?? false) == false)
            ) {
                $orderItemsCollection->removeItemByKey($item->getId());
                $bundle = $item->getId();
                continue;
            }

            if ($bundle && $item->getParentItemId() && $bundle == $item->getParentItemId()) {
                $orderItemsCollection->removeItemByKey($item->getId());
            } elseif (isset($parent[$item->getId()]['self']) && $parent[$item->getId()]['self'] === false) {
                if (!($item->getParentItemId() && $bundle != $item->getParentItemId())) {
                    $orderItemsCollection->removeItemByKey($item->getId());
                    continue;
                }
            }

            if ($item->getProductType() == Mage_Catalog_Model_Product_Type::TYPE_BUNDLE
                && !isset($parent[$item->getId()]['child'])
            ) {
                $orderItemsCollection->removeItemByKey($item->getId());
                continue;
            }

            if ($item->getProductType() == Mage_Catalog_Model_Product_Type::TYPE_CONFIGURABLE) {
                $productOptions = $item->getProductOptions();
                if (isset($productOptions['simple_sku'])) {
                    $product->reset();
                    $productId = $product->getIdBySku($productOptions['simple_sku']);
                    if ($productId) {
                        $product->load($productId);
                    }
                    if (!$productId || !Mage::helper('enterprise_rma')->canReturnProduct($product, $item->getStoreId())) {
                        $orderItemsCollection->removeItemByKey($item->getId());
                        continue;
                    }
                }
            }

            $item->setName($this->getProductName($item));
        }

        return $orderItemsCollection;
    }

    /**
     * Gets available order items collection
     */
    public function getOrderItems(
        int|string|null $orderId,
        int|string|bool|null $parentId = false,
    ): Mage_Sales_Model_Resource_Order_Item_Collection {
        $orderItemsCollection = $this->getOrderItemsCollection($orderId);
        return $this->_getOrderItemsFromCollection($orderId, $orderItemsCollection, $parentId);
    }

    /**
     * Gets available order items collection for admin user
     */
    public function getOrderItemsForAdmin(
        int|string|null $orderId,
        int|string|bool|null $parentId = false,
    ): Mage_Sales_Model_Resource_Order_Item_Collection {
        $orderItemsCollection = $this->getOrderItemsCollectionForAdmin($orderId);
        return $this->_getOrderItemsFromCollection($orderId, $orderItemsCollection, $parentId);
    }

    /**
     * Gets Product Name
     */
    public function getProductName(Mage_Sales_Model_Order_Item $item): string
    {
        $name = (string) $item->getName();
        $result = [];
        $options = $item->getProductOptions();
        if ($options) {
            if (isset($options['options']) && is_array($options['options'])) {
                $result = array_merge($result, $options['options']);
            }
            if (isset($options['additional_options']) && is_array($options['additional_options'])) {
                $result = array_merge($result, $options['additional_options']);
            }
            if (isset($options['attributes_info']) && is_array($options['attributes_info'])) {
                $result = array_merge($result, $options['attributes_info']);
            }

            if (!empty($result)) {
                $implode = [];
                foreach ($result as $val) {
                    if (is_array($val)) {
                        $implode[] = (string) ($val['print_value'] ?? $val['value'] ?? '');
                    }
                }
                return $name . ' (' . implode(', ', $implode) . ')';
            }
        }
        return $name;
    }
}
