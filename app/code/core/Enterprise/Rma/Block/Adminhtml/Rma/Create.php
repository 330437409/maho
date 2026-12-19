<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Admin RMA create
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Create extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_objectId = 'id';
        $this->_controller = 'adminhtml_rma';
        $this->_mode = 'create';
        $this->_blockGroup = 'enterprise_rma';

        parent::__construct();

        $this->setId('enterprise_rma_rma_create');
        $this->removeButton('save');
        $this->removeButton('reset');
    }

    #[\Override]
    public function getHeaderHtml(): string
    {
        $block = $this->getLayout()?->createBlock('enterprise_rma/adminhtml_rma_create_header');
        return $block instanceof Mage_Core_Block_Abstract ? $block->toHtml() : '';
    }
}
