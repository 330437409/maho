<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Sysreport grid text column renderer
 */
class Enterprise_Support_Block_Adminhtml_Sysreport_View_Tab_Grid_Column_Renderer_Text extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    /**
     * Data helper object
     */
    protected ?Enterprise_Support_Helper_Data $_dataHelper = null;

    /**
     * Html helper object
     */
    protected ?Enterprise_Support_Helper_Html $_htmlHelper = null;

    /**
     * Instantiate helpers
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $dataHelper = Mage::helper('enterprise_support');
        if ($dataHelper instanceof Enterprise_Support_Helper_Data) {
            $this->_dataHelper = $dataHelper;
        }
        $htmlHelper = Mage::helper('enterprise_support/html');
        if ($htmlHelper instanceof Enterprise_Support_Helper_Html) {
            $this->_htmlHelper = $htmlHelper;
        }
    }

    /**
     * Renders grid column
     */
    #[\Override]
    protected function _getValue(Maho\DataObject $row): string
    {
        $rawText = parent::_getValue($row);
        if (!$this->_dataHelper || !$this->_htmlHelper) {
            return (string) $rawText;
        }
        $rawText = (string) $rawText;
        $text = $this->_dataHelper->getReportValueText($rawText);
        return $this->_htmlHelper->getGridCellHtml($text, $rawText);
    }
}
