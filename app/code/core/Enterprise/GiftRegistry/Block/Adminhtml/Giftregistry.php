<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift Registry Adminhtml Block
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Giftregistry extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    public function __construct()
    {
        $this->_controller = 'adminhtml_giftregistry';
        $this->_blockGroup = 'enterprise_giftregistry';
        $this->_headerText = Mage::helper('enterprise_giftregistry')->__('Manage Gift Registry Types');
        $this->_addButtonLabel = Mage::helper('enterprise_giftregistry')->__('Add Gift Registry Type');
        parent::__construct();
    }
}
