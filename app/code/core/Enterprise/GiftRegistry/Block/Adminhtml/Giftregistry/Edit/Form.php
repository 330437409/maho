<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry type edit form block
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Giftregistry_Edit_Form extends Mage_Adminhtml_Block_Widget_Form
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('enterprise_giftregistry_form');
        $this->setTitle(Mage::helper('enterprise_giftregistry')->__('Gift Registry'));
    }

    #[\Override]
    protected function _prepareForm(): static
    {
        $form = new Maho\Data\Form([
            'id' => 'edit_form',
            'action' => $this->getData('action'),
            'method' => 'post',
        ]);
        $form->setUseContainer(true);
        $this->setForm($form);
        return parent::_prepareForm();
    }
}
