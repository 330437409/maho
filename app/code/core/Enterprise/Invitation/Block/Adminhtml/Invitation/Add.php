<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation add container
 */
class Enterprise_Invitation_Block_Adminhtml_Invitation_Add extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_objectId = 'invitation_id';
        $this->_blockGroup = 'enterprise_invitation';
        $this->_controller = 'adminhtml_invitation';
        $this->_mode = 'add';
        parent::__construct();
    }

    #[\Override]
    protected function _prepareLayout(): static
    {
        $validationMessage = addcslashes(
            Mage::helper('enterprise_invitation')->__('Please enter valid email addresses, separated by new line.'),
            "\\'\n\r",
        );
        $this->_formInitScripts[] = "
        Validation.addAllThese([
            ['validate-emails', '{$validationMessage}', function (v) {
                v = v.strip();
                var emails = v.split(/[\\s]+/g);
                for (var i = 0, l = emails.length; i < l; i++) {
                    if (!Validation.get('validate-email').test(emails[i])) {
                        return false;
                    }
                }
                return true;
            }]
        ]);";
        return parent::_prepareLayout();
    }

    #[\Override]
    public function getHeaderText(): string
    {
        return Mage::helper('enterprise_invitation')->__('New Invitations');
    }
}
