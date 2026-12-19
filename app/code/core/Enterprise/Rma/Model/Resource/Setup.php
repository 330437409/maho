<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * @phpstan-import-type AttributeDefinition from Mage_Eav_Model_Entity_Setup
 * @phpstan-import-type AttributeRow from Mage_Eav_Model_Entity_Setup
 */
class Enterprise_Rma_Model_Resource_Setup extends Mage_Sales_Model_Resource_Setup
{
    /**
     * Prepare RMA item attribute values to save in additional table
     */
    #[\Override]
    protected function _prepareValues(array $attr): array
    {
        $data = parent::_prepareValues($attr);
        return array_merge($data, [
            'is_visible'      => $this->_getValue($attr, 'visible', 1),
            'is_system'       => $this->_getValue($attr, 'system', 1),
            'input_filter'    => $this->_getValue($attr, 'input_filter'),
            'multiline_count' => $this->_getValue($attr, 'multiline_count', 0),
            'validate_rules'  => $this->_getValue($attr, 'validate_rules'),
            'data_model'      => $this->_getValue($attr, 'data'),
            'sort_order'      => $this->_getValue($attr, 'position', 0),
        ]);
    }

    /**
     * Keep option lists of existing attributes from being duplicated when setup is re-run
     */
    #[\Override]
    public function addAttribute(int|string $entityTypeId, string $code, array $attr): static
    {
        if (!empty($attr['option']) && is_array($attr['option'])) {
            $resolvedEntityTypeId = $this->getEntityTypeId($entityTypeId);
            $attributeId = $this->getAttributeId($resolvedEntityTypeId, $code);
            if ($attributeId) {
                $select = $this->getConnection()->select()
                    ->from($this->getTable('eav/attribute_option'), 'COUNT(*)')
                    ->where('attribute_id = :attribute_id');
                $optionCount = (int) $this->getConnection()->fetchOne($select, ['attribute_id' => $attributeId]);
                if ($optionCount > 0) {
                    unset($attr['option']);
                }
            }
        }

        return parent::addAttribute($entityTypeId, $code, $attr);
    }

    /**
     * Retrieve default RMA item entities
     */
    #[\Override]
    public function getDefaultEntities(): array
    {
        return [
            'rma_item' => [
                'entity_model'                => 'enterprise_rma/item',
                'attribute_model'             => 'enterprise_rma/item_attribute',
                'table'                       => 'enterprise_rma/item_entity',
                'increment_model'             => 'eav/entity_increment_numeric',
                'additional_attribute_table'  => 'enterprise_rma/item_eav_attribute',
                'increment_per_store'         => 1,
                'attributes'                  => [
                    'rma_entity_id' => [
                        'type'       => 'static',
                        'label'      => 'RMA Id',
                        'input'      => 'text',
                        'required'   => true,
                        'visible'    => false,
                        'sort_order' => 10,
                        'position'   => 10,
                    ],
                    'order_item_id' => [
                        'type'       => 'static',
                        'label'      => 'Order Item Id',
                        'input'      => 'text',
                        'required'   => true,
                        'visible'    => false,
                        'sort_order' => 20,
                        'position'   => 20,
                    ],
                    'qty_requested' => [
                        'type'       => 'static',
                        'label'      => 'Qty of requested for RMA items',
                        'input'      => 'text',
                        'required'   => true,
                        'visible'    => false,
                        'sort_order' => 30,
                        'position'   => 30,
                    ],
                    'qty_authorized' => [
                        'type'       => 'static',
                        'label'      => 'Qty of authorized items',
                        'input'      => 'text',
                        'visible'    => false,
                        'sort_order' => 40,
                        'position'   => 40,
                    ],
                    'qty_returned' => [
                        'type'       => 'static',
                        'label'      => 'Qty of returned items',
                        'input'      => 'text',
                        'visible'    => false,
                        'sort_order' => 45,
                        'position'   => 45,
                    ],
                    'product_admin_name' => [
                        'type'       => 'static',
                        'label'      => 'Product Name For Backend',
                        'input'      => 'text',
                        'visible'    => false,
                        'sort_order' => 46,
                        'position'   => 46,
                    ],
                    'product_admin_sku' => [
                        'type'       => 'static',
                        'label'      => 'Product Sku For Backend',
                        'input'      => 'text',
                        'visible'    => false,
                        'sort_order' => 47,
                        'position'   => 47,
                    ],
                    'product_options' => [
                        'type'       => 'static',
                        'label'      => 'Product Options',
                        'input'      => 'text',
                        'visible'    => false,
                        'sort_order' => 48,
                        'position'   => 48,
                    ],
                    'qty_approved' => [
                        'type'       => 'static',
                        'label'      => 'Qty of requested for RMA items',
                        'input'      => 'text',
                        'visible'    => false,
                        'sort_order' => 50,
                        'position'   => 50,
                    ],
                    'status' => [
                        'type'           => 'static',
                        'label'          => 'Status',
                        'input'          => 'select',
                        'source'         => 'enterprise_rma/item_attribute_source_status',
                        'visible'        => false,
                        'sort_order'     => 60,
                        'position'       => 60,
                        'adminhtml_only' => 1,
                    ],
                    'product_name' => [
                        'type'           => 'static',
                        'label'          => 'Product Name',
                        'input'          => 'text',
                        'sort_order'     => 70,
                        'position'       => 70,
                        'visible'        => false,
                        'adminhtml_only' => 1,
                    ],
                    'product_sku' => [
                        'type'           => 'static',
                        'label'          => 'Product SKU',
                        'input'          => 'text',
                        'sort_order'     => 80,
                        'position'       => 80,
                        'visible'        => false,
                        'adminhtml_only' => 1,
                    ],
                    'resolution' => [
                        'type'           => 'int',
                        'label'          => 'Resolution',
                        'input'          => 'select',
                        'sort_order'     => 90,
                        'position'       => 90,
                        'source'         => 'eav/entity_attribute_source_table',
                        'system'         => false,
                        'option'         => ['values' => ['Exchange', 'Refund', 'Store Credit']],
                        'validate_rules' => 'a:0:{}',
                    ],
                    'condition' => [
                        'type'           => 'int',
                        'label'          => 'Item Condition',
                        'input'          => 'select',
                        'sort_order'     => 100,
                        'position'       => 100,
                        'source'         => 'eav/entity_attribute_source_table',
                        'system'         => false,
                        'option'         => ['values' => ['Unopened', 'Opened', 'Damaged']],
                        'validate_rules' => 'a:0:{}',
                    ],
                    'reason' => [
                        'type'           => 'int',
                        'label'          => 'Reason to Return',
                        'input'          => 'select',
                        'sort_order'     => 110,
                        'position'       => 110,
                        'source'         => 'eav/entity_attribute_source_table',
                        'system'         => false,
                        'option'         => ['values' => ['Wrong Color', 'Wrong Size', 'Out of Service']],
                        'validate_rules' => 'a:0:{}',
                    ],
                    'reason_other' => [
                        'type'           => 'varchar',
                        'label'          => 'Other',
                        'input'          => 'text',
                        'validate_rules' => 'a:2:{s:15:"max_text_length";i:255;s:15:"min_text_length";i:1;}',
                        'sort_order'     => 120,
                        'position'       => 120,
                    ],
                    'is_qty_decimal' => [
                        'type'       => 'static',
                        'label'      => 'Is item quantity decimal',
                        'input'      => 'text',
                        'visible'    => false,
                        'sort_order' => 15,
                        'position'   => 15,
                    ],
                ],
            ],
        ];
    }

    /**
     * Add RMA Item Attributes to Forms
     */
    public function installForms(): void
    {
        $connection = $this->getConnection();
        if (!$connection) {
            return;
        }

        $rmaItem = (int) $this->getEntityTypeId('rma_item');

        $attributeIds = [];
        $select = $connection->select()
            ->from(
                ['ea' => $this->getTable('eav/attribute')],
                ['entity_type_id', 'attribute_code', 'attribute_id'],
            )
            ->where('ea.entity_type_id = ?', $rmaItem);
        foreach ($connection->fetchAll($select) as $row) {
            $attributeIds[$row['entity_type_id']][$row['attribute_code']] = $row['attribute_id'];
        }

        $entities = $this->getDefaultEntities();
        foreach ($entities['rma_item']['attributes'] as $attributeCode => $attribute) {
            $attributeId = $attributeIds[$rmaItem][$attributeCode] ?? null;
            if (!$attributeId) {
                continue;
            }
            $attribute['system'] ??= true;
            $attribute['visible'] ??= true;
            if ($attribute['system'] != true || $attribute['visible'] != false) {
                $connection->insertIgnore(
                    $this->getTable('enterprise_rma/item_form_attribute'),
                    [
                        'form_code'    => 'default',
                        'attribute_id' => $attributeId,
                    ],
                );
            }
        }
    }
}
