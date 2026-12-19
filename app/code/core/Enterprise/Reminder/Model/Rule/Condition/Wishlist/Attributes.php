<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Product attribute value condition
 */
class Enterprise_Reminder_Model_Rule_Condition_Wishlist_Attributes extends Mage_Rule_Model_Condition_Product_Abstract implements Enterprise_Reminder_Model_Condition_SubfilterInterface
{
    public function __construct()
    {
        parent::__construct();
        $this->setType('enterprise_reminder/rule_condition_wishlist_attributes');
        $this->setValue(null);
    }

    #[\Override]
    public function getDefaultOperatorInputByType(): array
    {
        $inputTypes = parent::getDefaultOperatorInputByType();
        $inputTypes['numeric'] = ['==', '!=', '>=', '>', '<=', '<'];
        $inputTypes['string'] = ['==', '!=', '{}', '!{}'];
        $inputTypes['category'] = ['{}', '!{}'];
        return $inputTypes;
    }

    #[\Override]
    public function getInputType(): string
    {
        if ($this->getAttribute() === 'type_id' || $this->getAttribute() === 'attribute_set_id') {
            return 'select';
        }
        if ($this->getAttribute() === 'category_ids') {
            return 'category';
        }
        $attribute = $this->getAttributeObject();
        if (!$attribute instanceof Mage_Catalog_Model_Resource_Eav_Attribute) {
            return 'string';
        }
        return match ($attribute->getFrontendInput()) {
            'select', 'multiselect', 'date' => $attribute->getFrontendInput(),
            'boolean' => 'boolean',
            default => 'string',
        };
    }

    #[\Override]
    public function getNewChildSelectOptions(): array
    {
        $attributes = $this->loadAttributeOptions()->getAttributeOption() ?? [];
        $conditions = [];
        foreach ($attributes as $code => $label) {
            $conditions[] = ['value' => $this->getType() . '|' . $code, 'label' => $label];
        }

        return [[
            'value' => $conditions,
            'label' => Mage::helper('enterprise_reminder')->__('Product Attributes'),
        ]];
    }

    #[\Override]
    public function asHtml(): string
    {
        return Mage::helper('enterprise_reminder')->__('Product %s', strtolower(parent::asHtml()));
    }

    public function getResource(): Enterprise_Reminder_Model_Resource_Rule
    {
        $resource = Mage::getResourceSingleton('enterprise_reminder/rule');
        if (!$resource instanceof Enterprise_Reminder_Model_Resource_Rule) {
            throw new Mage_Core_Exception('Reminder rule resource model is unavailable.');
        }
        return $resource;
    }

    #[\Override]
    public function getSubfilterType(): string
    {
        return 'product';
    }

    #[\Override]
    public function getSubfilterSql(
        string $fieldName,
        bool $requireValid,
        int|string|Maho\Db\Expr|null $website,
    ): string {
        $attribute = $this->getAttributeObject();
        if (!$attribute instanceof Mage_Catalog_Model_Resource_Eav_Attribute) {
            return '';
        }

        $resource = $this->getResource();
        $select = $resource->createSelect();
        $select->from(['main' => $attribute->getBackendTable()], ['entity_id']);

        if ($attribute->getAttributeCode() === 'category_ids') {
            $condition = $resource->createConditionSql(
                'cat.category_id',
                $this->getOperatorForValidate(),
                $this->getValueParsed(),
            );
            $categorySelect = $resource->createSelect()
                ->from(['cat' => $resource->getTable('catalog/category_product')], 'product_id')
                ->where($condition);
            $condition = 'main.entity_id IN (' . (string) $categorySelect . ')';
        } elseif ($attribute->isStatic()) {
            $attrCol = $select->getAdapter()->quoteColumnAs(
                'main.' . $attribute->getAttributeCode(),
                null,
            );
            $condition = $resource->createConditionSql(
                $attrCol,
                (string) $this->getOperator(),
                $this->getValue(),
            );
        } else {
            $select->where('main.attribute_id = ?', (int) $attribute->getId());
            $select->join(
                ['store' => $resource->getTable('core/store')],
                'main.store_id = store.store_id',
                [],
            );
            if ($website instanceof Maho\Db\Expr) {
                $select->where('store.website_id IN (0, ' . (string) $website . ')');
            } else {
                $select->where('store.website_id IN (?)', [0, (int) $website]);
            }
            $condition = $resource->createConditionSql(
                'main.value',
                (string) $this->getOperator(),
                $this->getValue(),
            );
        }

        $select->where($condition);
        $inOperator = $requireValid ? 'IN' : 'NOT IN';
        return sprintf('%s %s (%s)', $fieldName, $inOperator, (string) $select);
    }
}
