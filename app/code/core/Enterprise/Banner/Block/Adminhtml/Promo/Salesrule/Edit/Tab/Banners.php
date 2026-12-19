<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Related banners edit tab for shopping cart price rule edit page
 */
class Enterprise_Banner_Block_Adminhtml_Promo_Salesrule_Edit_Tab_Banners extends Mage_Adminhtml_Block_Text_List implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    #[\Override]
    public function getTabLabel(): string
    {
        return Mage::helper('enterprise_banner')->__('Related Banners');
    }

    #[\Override]
    public function getTabTitle(): string
    {
        return Mage::helper('enterprise_banner')->__('Related Banners');
    }

    #[\Override]
    public function canShowTab(): bool
    {
        return true;
    }

    #[\Override]
    public function isHidden(): bool
    {
        return false;
    }
}
