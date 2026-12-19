<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Adminhtml Block
 */
class Enterprise_Rma_Block_Adminhtml_Rma extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    /**
     * Initialize RMA management page
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_controller = 'adminhtml_rma';
        $this->_blockGroup = 'enterprise_rma';
        $this->_headerText = Mage::helper('enterprise_rma')->__('Manage RMA');
        $this->_addButtonLabel = Mage::helper('enterprise_rma')->__('New RMA Request');
        parent::_construct();
    }
}
