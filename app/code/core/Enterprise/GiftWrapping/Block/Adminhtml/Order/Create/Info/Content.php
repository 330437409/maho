<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping order create info content block
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Order_Create_Info_Content extends Enterprise_GiftWrapping_Block_Adminhtml_Order_Create_Info
{
    #[\Override]
    protected function _toHtml(): string
    {
        return $this->canDisplayGiftWrappingForOrder() ? parent::_toHtml() : '';
    }
}
