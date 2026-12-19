<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Grid column widget for rendering action grid cells depending on item status
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_Items_Grid_Column_Renderer_Abstract extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    protected ?Enterprise_Rma_Model_Item_Status $_statusManager = null;

    public function setStatusManager(Enterprise_Rma_Model_Item_Status $statusManager): static
    {
        $this->_statusManager = $statusManager;
        return $this;
    }

    public function getStatusManager(): ?Enterprise_Rma_Model_Item_Status
    {
        return $this->_statusManager;
    }

    /**
     * Renders column depending on row status value, which defines whether cell is editable
     */
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        $statusManager = Mage::getSingleton('enterprise_rma/item_status');
        if (!$statusManager instanceof Enterprise_Rma_Model_Item_Status) {
            return (string) parent::render($row);
        }
        $status = $row->getData('status');
        $statusManager->setStatus(is_scalar($status) ? (string) $status : null);
        $this->setStatusManager($statusManager);

        $column = $this->getColumn();
        $index = (string) ($column ? $column->getIndex() : '');
        if ($statusManager->getAttributeIsEditable($index)) {
            return $this->_getEditableView($row);
        }
        return $this->_getNonEditableView($row);
    }

    /**
     * Render method when attribute is editable
     */
    protected function _getEditableView(Maho\DataObject $row): string
    {
        return (string) parent::render($row);
    }

    /**
     * Render method when attribute is not editable
     */
    protected function _getNonEditableView(Maho\DataObject $row): string
    {
        return (string) parent::render($row);
    }
}
