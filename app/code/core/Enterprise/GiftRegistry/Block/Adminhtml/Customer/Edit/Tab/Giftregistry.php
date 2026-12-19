<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Customer edit gift registry tab
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Customer_Edit_Tab_Giftregistry extends Mage_Adminhtml_Block_Template implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('giftregistry');
        $this->setTitle(Mage::helper('enterprise_giftregistry')->__('Gift Registry'));
    }

    #[\Override]
    public function getTabLabel(): string
    {
        return (string) $this->getTitle();
    }

    #[\Override]
    public function getTabTitle(): string
    {
        return (string) $this->getTitle();
    }

    #[\Override]
    public function canShowTab(): bool
    {
        $customer = Mage::registry('current_customer');
        return $customer instanceof Mage_Customer_Model_Customer
            && (bool) $customer->getId()
            && Mage::helper('enterprise_giftregistry')->isEnabled()
            && Mage::getSingleton('admin/session')->isAllowed('customer/enterprise_giftregistry');
    }

    #[\Override]
    public function isHidden(): bool
    {
        return false;
    }

    /**
     * Processor tab ID getter
     */
    public function getAfter(): string
    {
        return 'tags';
    }

    /**
     * Tab class getter
     */
    public function getTabClass(): string
    {
        return 'ajax';
    }

    /**
     * Tab URL getter
     */
    public function getTabUrl(): string
    {
        return $this->getUrl('*/giftregistry_customer/grid', ['_current' => true]);
    }
}
