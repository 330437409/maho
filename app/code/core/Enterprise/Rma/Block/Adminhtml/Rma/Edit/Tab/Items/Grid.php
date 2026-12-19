<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA edit items grid block
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_Items_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    /**
     * Default limit collection
     */
    #[\Override]
    protected int $_defaultLimit = 0;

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
        $this->setId('enterprise_rma_item_edit_grid');
        $this->setDefaultSort('entity_id');
        $this->setPagerVisibility(false);
        $this->setFilterVisibility(false);
        $this->setSortable(false);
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
        $rma = Mage::registry('current_rma');
        if ($rma instanceof Enterprise_Rma_Model_Rma) {
            $collection = $rma->getItemsForDisplay();
            $itemFilter = $this->getData('item_filter');
            if ($itemFilter) {
                $collection->addFilter('entity_id', $itemFilter);
            }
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
        $statusManager = Mage::getSingleton('enterprise_rma/item_status');
        $rma = Mage::registry('current_rma');
        $isClosed = $rma instanceof Enterprise_Rma_Model_Rma && in_array(
            $rma->getData('status'),
            [
                Enterprise_Rma_Model_Rma_Source_Status::STATE_CLOSED,
                Enterprise_Rma_Model_Rma_Source_Status::STATE_PROCESSED_CLOSED,
            ],
            true,
        );
        if ($isClosed && $statusManager instanceof Enterprise_Rma_Model_Item_Status) {
            $statusManager->setOrderIsClosed();
        }

        $this->addColumn('product_admin_name', [
            'header' => $helper->__('Product Name'),
            'width'  => '80px',
            'type'   => 'text',
            'index'  => 'product_admin_name',
            'escape' => true,
        ]);

        $this->addColumn('product_admin_sku', [
            'header' => $helper->__('SKU'),
            'width'  => '80px',
            'type'   => 'text',
            'index'  => 'product_admin_sku',
        ]);

        $this->addColumn('qty_ordered', [
            'header'   => $helper->__('Remaining Qty'),
            'width'    => '80px',
            'renderer' => 'enterprise_rma/adminhtml_rma_edit_tab_items_grid_column_renderer_quantity',
            'index'    => 'qty_ordered',
        ]);

        foreach (['qty_requested' => 'Requested Qty', 'qty_authorized' => 'Authorized Qty', 'qty_returned' => 'Returned Qty', 'qty_approved' => 'Approved Qty'] as $index => $label) {
            $this->addColumn($index, [
                'header'         => $helper->__($label),
                'width'          => '80px',
                'index'          => $index,
                'renderer'       => 'enterprise_rma/adminhtml_rma_edit_tab_items_grid_column_renderer_textinput',
                'validate_class' => 'validate-greater-than-zero',
            ]);
        }

        $eavHelper = Mage::helper('enterprise_rma/eav');
        $this->addColumn('reason', [
            'header'   => $helper->__('Reason to Return'),
            'width'    => '80px',
            'renderer' => 'enterprise_rma/adminhtml_rma_edit_tab_items_grid_column_renderer_reasonselect',
            'options'  => $eavHelper->getAttributeOptionValues('reason'),
            'index'    => 'reason',
        ]);

        $this->addColumn('condition', [
            'header'   => $helper->__('Item Condition'),
            'width'    => '80px',
            'renderer' => 'enterprise_rma/adminhtml_rma_edit_tab_items_grid_column_renderer_textselect',
            'options'  => $eavHelper->getAttributeOptionValues('condition'),
            'index'    => 'condition',
        ]);

        $this->addColumn('resolution', [
            'header'   => $helper->__('Resolution'),
            'width'    => '80px',
            'index'    => 'resolution',
            'renderer' => 'enterprise_rma/adminhtml_rma_edit_tab_items_grid_column_renderer_textselect',
            'options'  => $eavHelper->getAttributeOptionValues('resolution'),
        ]);

        $this->addColumn('status', [
            'header'   => $helper->__('Status'),
            'width'    => '80px',
            'index'    => 'status',
            'renderer' => 'enterprise_rma/adminhtml_rma_edit_tab_items_grid_column_renderer_status',
        ]);

        $actionsArray = [[
            'caption' => $helper->__('Details'),
            'class'   => 'item_details',
        ]];
        if (!$isClosed) {
            $actionsArray[] = [
                'caption'         => $helper->__('Split'),
                'class'           => 'item_split_line',
                'status_depended' => '1',
            ];
        }

        $this->addColumn('action', [
            'header'    => $helper->__('Action'),
            'width'     => '100',
            'renderer'  => 'enterprise_rma/adminhtml_rma_edit_tab_items_grid_column_renderer_action',
            'actions'   => $actionsArray,
            'is_system' => true,
        ]);

        return parent::_prepareColumns();
    }

    /**
     * Get available for return item quantity
     */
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

    /**
     * Get string value of option-type attribute by its unique int value
     */
    protected function _getAttributeOptionStringValue(mixed $value): string
    {
        $this->_attributeOptionValues ??= Mage::helper('enterprise_rma/eav')->getAttributeOptionStringValues();
        $key = is_scalar($value) ? (string) $value : '';
        if (isset($this->_attributeOptionValues[$key])) {
            $option = $this->_attributeOptionValues[$key];
            return (string) $this->escapeHtml(is_scalar($option) ? (string) $option : '');
        }
        return (string) $this->escapeHtml($key);
    }

    /**
     * Sets all available fields in editable state
     */
    public function setAllFieldsEditable(): static
    {
        $statusManager = Mage::getSingleton('enterprise_rma/item_status');
        if ($statusManager instanceof Enterprise_Rma_Model_Item_Status) {
            $statusManager->setAllEditable();
        }
        return $this;
    }
}
