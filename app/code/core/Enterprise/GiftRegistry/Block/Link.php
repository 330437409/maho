<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Front end helper block to add links
 */
class Enterprise_GiftRegistry_Block_Link extends Mage_Core_Block_Template
{
    /**
     * Adding link to dashboard links block
     *
     * @param array<string, mixed>|string|null $urlParams
     */
    public function addDashboardLink(
        string $block,
        string $name,
        string $path,
        string $label,
        array|string|null $urlParams = [],
    ): static {
        if (Mage::helper('enterprise_giftregistry')->isEnabled()) {
            $blockInstance = $this->getLayout()?->getBlock($block);
            if ($blockInstance instanceof Mage_Customer_Block_Account_Navigation) {
                $blockInstance->addLink(
                    $name,
                    $path,
                    $label,
                    is_array($urlParams) ? $urlParams : [],
                );
            }
        }
        return $this;
    }
}
