<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Sysreport date column renderer
 */
class Enterprise_Support_Block_Adminhtml_Sysreport_Grid_Column_Renderer_Date extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Datetime
{
    /**
     * Append "since" textual value
     */
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        $value = parent::render($row);
        $dateString = $this->_getValue($row);
        if ($dateString) {
            $value .= ' <strong>'
                . Mage::helper('enterprise_support')->getSinceTimeString((string) $dateString)
                . '</strong>';
        }

        return $value;
    }
}
