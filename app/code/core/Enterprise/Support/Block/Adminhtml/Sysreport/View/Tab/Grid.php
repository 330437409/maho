<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support sysreport view tab grid
 */
class Enterprise_Support_Block_Adminhtml_Sysreport_View_Tab_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    /**
     * Set defaults
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setFilterVisibility(false);
        $this->setPagerVisibility(false);
    }

    /**
     * Prevent appending grid JS so it will not be loaded (it is not needed)
     */
    #[\Override]
    public function canDisplayContainer(): bool
    {
        return false;
    }

    /**
     * Return row url for js event handlers
     */
    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        return '';
    }

    /**
     * Instantiate and prepare collection
     */
    #[\Override]
    protected function _prepareCollection(): static
    {
        $collection = new Maho\Data\Collection();
        $gridData = $this->getGridData();
        if (!$this->hasGridData() || empty($gridData['header']) || empty($gridData['data'])) {
            $this->setCollection($collection);
            return $this;
        }

        $headers = is_array($gridData['header']) ? array_values($gridData['header']) : [];
        $rows = is_array($gridData['data']) ? $gridData['data'] : [];
        foreach ($rows as $dataValues) {
            if (!is_array($dataValues)) {
                continue;
            }
            $itemObject = new Maho\DataObject();
            foreach ($dataValues as $valueIndex => $value) {
                $header = $headers[$valueIndex] ?? (string) $valueIndex;
                $itemObject->setData($this->_getColumnId((string) $header), $value);
            }
            $collection->addItem($itemObject);
        }
        $this->setCollection($collection);

        parent::_prepareCollection();
        return $this;
    }

    /**
     * Define grid columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        $gridData = $this->getGridData();
        if (!$this->hasGridData() || empty($gridData['header']) || empty($gridData['data'])) {
            return parent::_prepareColumns();
        }

        /** @var Enterprise_Support_Helper_Data $helper */
        $helper = Mage::helper('enterprise_support');

        $headers = is_array($gridData['header']) ? $gridData['header'] : [];
        foreach ($headers as $columnLabel) {
            $this->addColumn(
                $this->_getColumnId((string) $columnLabel),
                [
                    'header' => $helper->getReportColumnLabel((string) $columnLabel),
                    'align' => 'left',
                    'index' => $this->_getColumnId((string) $columnLabel),
                    'sortable' => false,
                    'renderer' => Enterprise_Support_Block_Adminhtml_Sysreport_View_Tab_Grid_Column_Renderer_Text::class,
                    'filter' => false,
                ],
            );
        }

        return parent::_prepareColumns();
    }

    /**
     * Get column id text by column name
     */
    protected function _getColumnId(string $column): string
    {
        $column = (string) preg_replace('/[^\p{L}\p{N}\s]/u', '', $column);
        $column = strtolower(str_replace(' ', '_', $column));
        if ($column === 'id') {
            $column .= 'value';
        }

        return $column;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function setGridData(array $data): static
    {
        return $this->setData('grid_data', $data);
    }

    public function hasGridData(): bool
    {
        return $this->getData('grid_data') !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getGridData(): array
    {
        $data = $this->getData('grid_data');
        return is_array($data) ? $data : [];
    }
}
