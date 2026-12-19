<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Events Adminhtml Block
 */
class Enterprise_CatalogEvent_Block_Adminhtml_Event extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    public function __construct()
    {
        $this->_controller = 'adminhtml_event';
        $this->_blockGroup = 'enterprise_catalogevent';
        $this->_headerText = Mage::helper('enterprise_catalogevent')->__('Manage Catalog Events');
        $this->_addButtonLabel = Mage::helper('enterprise_catalogevent')->__('Add Catalog Event');
        parent::__construct();
    }

    #[\Override]
    public function getHeaderCssClass(): string
    {
        return 'icon-head head-catalogevent';
    }
}
