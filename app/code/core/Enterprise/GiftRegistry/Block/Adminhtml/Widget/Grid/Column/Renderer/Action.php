<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Column renderer for gift registry items grid action column
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Widget_Grid_Column_Renderer_Action extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    /**
     * Render gift registry item action as select html element
     */
    #[\Override]
    protected function _getValue(Maho\DataObject $row): string
    {
        $select = $this->getLayout()->createBlock('core/html_select')
            ->setId((string) $this->getColumn()->getId())
            ->setName('items[' . $row->getItemId() . '][action]')
            ->setOptions($this->getColumn()->getOptions());
        return (string) $select->getHtml();
    }
}
