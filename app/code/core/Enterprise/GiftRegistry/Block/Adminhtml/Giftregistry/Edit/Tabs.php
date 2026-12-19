<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry type edit tabs
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Giftregistry_Edit_Tabs extends Mage_Adminhtml_Block_Widget_Tabs
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('enterprise_giftregistry_tabs');
        $this->setDestElementId('edit_form');
        $this->setTitle(Mage::helper('enterprise_giftregistry')->__('Gift Registry'));
    }

    #[\Override]
    protected function _beforeToHtml(): static
    {
        $helper = Mage::helper('enterprise_giftregistry');
        $general = $this->getLayout()->createBlock(
            'enterprise_giftregistry/adminhtml_giftregistry_edit_tab_general',
        );
        $this->addTab('general_section', [
            'label' => $helper->__('General Information'),
            'content' => $general instanceof Mage_Core_Block_Abstract ? $general->toHtml() : '',
        ]);

        $registry = $this->getLayout()->createBlock(
            'enterprise_giftregistry/adminhtml_giftregistry_edit_tab_registry',
        );
        $this->addTab('registry_attributes', [
            'label' => $helper->__('Attributes'),
            'content' => $registry instanceof Mage_Core_Block_Abstract ? $registry->toHtml() : '',
        ]);

        return parent::_beforeToHtml();
    }
}
