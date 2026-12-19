<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation admin grid container
 */
class Enterprise_Invitation_Block_Adminhtml_Invitation extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    public function __construct()
    {
        $this->_controller = 'adminhtml_invitation';
        $this->_blockGroup = 'enterprise_invitation';
        $this->_headerText = Mage::helper('enterprise_invitation')->__('Manage Invitations');
        $this->_addButtonLabel = Mage::helper('enterprise_invitation')->__('Add Invitations');
        parent::__construct();
    }

    #[\Override]
    public function getHeaderCssClass(): string
    {
        return 'icon-head head-invitation';
    }
}
