<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Admin RMA create items grid block
 */
class Enterprise_Rma_Block_Adminhtml_Rma_New_Tab_Items_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    /**
     * Variable to store store-dependent string values of attributes
     *
     * @var array<int|string, mixed>|null
     */
    protected ?array $_attributeOptionValues = null;

    /**
     * Block constructor
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('rma_items_grid');
        $this->setDefaultSort('entity_id');
        $this->setPagerVisibility(false);
        $this->setFilterVisibility(false);
        $this->_gatherOrderItemsData();
    }

    /**
     * Gather items quantity data from Order item collection
     */
    protected function _gatherOrderItemsData(): void
    {
        $itemsData = [];
        $order = Mage::registry('current_order');
        if ($order instanceof Mage_Sales_Model_Order) {
            foreach ($order->getItemsCollection() as $item) {
                $itemsData[$item->getId()] = [
                    'qty_shipped'  => $item->getQtyShipped(),
                    'qty_returned' => $item->getData('qty_returned'),
                ];
            }
        }
        $this->setOrderItemsData($itemsData);
    }

    /**
     * @return array<int|string, array{qty_shipped: mixed, qty_returned: mixed}>
     */
    public function getOrderItemsData(): array
    {
        $data = $this->getData('order_items_data');
        return is_array($data) ? $data : [];
    }

    /**
     * @param array<int|string, array{qty_shipped: mixed, qty_returned: mixed}> $data
     */
    public function setOrderItemsData(array $data): static
    {
        return $this->setData('order_items_data', $data);
    }

    /**
     * Prepare grid collection object
     */
    #[\Override]
    protected function _prepareCollection(): static
    {
        $collection = Mage::getResourceModel('enterprise_rma/item_collection');
        if ($collection instanceof Enterprise_Rma_Model_Resource_Item_Collection) {
            $collection->addAttributeToSelect('*');
            $collection->addAttributeToFilter('entity_id');
            $this->setCollection($collection);
        }
        return parent::_prepareCollection();
    }

    /**
     * Prepare columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_rma');
        $eavHelper = Mage::helper('enterprise_rma/eav');

        $this->addColumn('product_name', [
            'header'   => $helper->__('Product Name'),
            'width'    => '80px',
            'type'     => 'text',
            'index'    => 'product_name',
            'sortable' => false,
            'escape'   => true,
        ]);

        $this->addColumn('product_sku', [
            'header'   => $helper->__('SKU'),
            'width'    => '80px',
            'type'     => 'text',
            'index'    => 'product_sku',
            'sortable' => false,
            'escape'   => true,
        ]);

        $this->addColumn('qty_ordered', [
            'header'   => $helper->__('Remaining Qty'),
            'width'    => '80px',
            'type'     => 'text',
            'index'    => 'qty_ordered',
            'sortable' => false,
            'renderer' => 'enterprise_rma/adminhtml_rma_edit_tab_items_grid_column_renderer_quantity',
        ]);

        $this->addColumn('qty_requested', [
            'header'   => $helper->__('Requested Qty'),
            'width'    => '80px',
            'index'    => 'qty_requested',
            'type'     => 'input',
            'sortable' => false,
        ]);

        $this->addColumn('reason', [
            'header'   => $helper->__('Reason to Return'),
            'width'    => '80px',
            'type'     => 'select',
            'options'  => ['' => ''] + $eavHelper->getAttributeOptionValues('reason'),
            'index'    => 'reason',
            'sortable' => false,
        ]);

        $this->addColumn('condition', [
            'header'   => $helper->__('Item Condition'),
            'width'    => '80px',
            'type'     => 'select',
            'options'  => ['' => ''] + $eavHelper->getAttributeOptionValues('condition'),
            'index'    => 'condition',
            'sortable' => false,
        ]);

        $this->addColumn('resolution', [
            'header'   => $helper->__('Resolution'),
            'width'    => '80px',
            'index'    => 'resolution',
            'type'     => 'select',
            'options'  => ['' => ''] + $eavHelper->getAttributeOptionValues('resolution'),
            'sortable' => false,
        ]);

        $actionsArray = [
            [
                'caption' => $helper->__('Delete'),
                'url'     => ['base' => '*/*/delete'],
                'field'   => 'id',
                'onclick' => 'alert(\'Delete\');return false;',
            ],
            [
                'caption' => $helper->__('Add Details'),
                'url'     => ['base' => '*/*/edit'],
                'field'   => 'id',
                'onclick' => 'alert(\'Details\');return false;',
            ],
        ];

        $this->addColumn('action', [
            'header'    => $helper->__('Action'),
            'width'     => '100',
            'renderer'  => 'enterprise_rma/adminhtml_rma_edit_tab_items_grid_column_renderer_action',
            'actions'   => $actionsArray,
            'sortable'  => false,
            'is_system' => true,
        ]);

        return parent::_prepareColumns();
    }

    public function getQtyOrdered(Maho\DataObject $row): int|float
    {
        $orderItemsData = $this->getOrderItemsData();
        $orderItemId = $row->getData('order_item_id');
        if (isset($orderItemsData[$orderItemId]['qty_shipped'], $orderItemsData[$orderItemId]['qty_returned'])) {
            return (float) $orderItemsData[$orderItemId]['qty_shipped']
                - (float) $orderItemsData[$orderItemId]['qty_returned'];
        }
        return 0;
    }

    public function getReasonOptionStringValue(Maho\DataObject $row): string
    {
        return $this->_getAttributeOptionStringValue($row->getData('reason'));
    }

    public function getResolutionOptionStringValue(Maho\DataObject $row): string
    {
        return $this->_getAttributeOptionStringValue($row->getData('resolution'));
    }

    public function getConditionOptionStringValue(Maho\DataObject $row): string
    {
        return $this->_getAttributeOptionStringValue($row->getData('condition'));
    }

    public function getStatusOptionStringValue(Maho\DataObject $row): string
    {
        return $row instanceof Enterprise_Rma_Model_Item ? $row->getStatusLabel() : '';
    }

    protected function _getAttributeOptionStringValue(mixed $value): string
    {
        $this->_attributeOptionValues ??= Mage::helper('enterprise_rma/eav')->getAttributeOptionStringValues();
        $key = is_scalar($value) ? (string) $value : '';
        $option = $this->_attributeOptionValues[$key] ?? $key;
        return (string) $this->escapeHtml(is_scalar($option) ? (string) $option : '');
    }

    /**
     * Return row url for js event handlers
     */
    #[\Override]
    public function getRowUrl(Maho\DataObject $item): string
    {
        return '';
    }
}
