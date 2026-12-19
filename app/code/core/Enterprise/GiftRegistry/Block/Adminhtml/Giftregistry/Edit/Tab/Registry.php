<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry type attributes tab
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Giftregistry_Edit_Tab_Registry extends Enterprise_GiftRegistry_Block_Adminhtml_Giftregistry_Edit_Attribute_Attribute
{
    public function __construct()
    {
        parent::__construct();
        $this->setFormTitle(Mage::helper('enterprise_giftregistry')->__('Attributes'));
    }
}
