<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer account Store Credit tab
 */
class Enterprise_CustomerBalance_Block_Adminhtml_Customer_Edit_Tab_Customerbalance extends Mage_Adminhtml_Block_Widget implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    /**
     * Set identifier and title.
     */
    public function __construct()
    {
        parent::__construct();
        $this->setId('customerbalance');
        $this->setTitle(Mage::helper('enterprise_customerbalance')->__('Store Credit'));
    }

    #[\Override]
    public function getTabLabel(): string
    {
        return (string) $this->getData('title');
    }

    #[\Override]
    public function getTabTitle(): string
    {
        return $this->getTabLabel();
    }

    #[\Override]
    public function canShowTab(): bool
    {
        return true;
    }

    #[\Override]
    public function isHidden(): bool
    {
        return !($this->getRequest()?->getParam('id'));
    }

    public function getTabClass(): string
    {
        return 'ajax';
    }

    public function getSkipGenerateContent(): bool
    {
        return true;
    }

    public function getAfter(): string
    {
        return 'tags';
    }

    public function getTabUrl(): string
    {
        return $this->getUrl('*/customerbalance/form', ['_current' => true]);
    }
}
