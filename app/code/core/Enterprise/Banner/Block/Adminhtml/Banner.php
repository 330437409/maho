<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner admin grid container
 */
class Enterprise_Banner_Block_Adminhtml_Banner extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    public function __construct()
    {
        $this->_controller = 'adminhtml_banner';
        $this->_blockGroup = 'enterprise_banner';
        $this->_headerText = Mage::helper('enterprise_banner')->__('Manage Banners');
        $this->_addButtonLabel = Mage::helper('enterprise_banner')->__('Add Banner');
        parent::__construct();
    }
}
