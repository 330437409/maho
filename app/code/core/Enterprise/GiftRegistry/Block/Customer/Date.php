<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * HTML date block
 */
class Enterprise_GiftRegistry_Block_Customer_Date extends Mage_Core_Block_Html_Date
{
    /**
     * Return escaped value
     * Overriding parent method undesired behaviour
     */
    #[\Override]
    public function getEscapedValue(mixed $index = null): string
    {
        return (string) $this->escapeHtml((string) $this->getValue());
    }
}
