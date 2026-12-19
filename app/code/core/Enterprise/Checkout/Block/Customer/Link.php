<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Frontend helper block to add links
 */
class Enterprise_Checkout_Block_Customer_Link extends Mage_Core_Block_Template
{
    /**
     * Adding link to dashboard links block
     *
     * @param array<string, mixed> $urlParams
     */
    public function addDashboardLink(
        string $block,
        string $name,
        string $path,
        string $label,
        array $urlParams = [],
    ): static {
        if (Mage::helper('enterprise_checkout')->isSkuApplied()) {
            $blockInstance = $this->getLayout()?->getBlock($block);
            if ($blockInstance instanceof Mage_Customer_Block_Account_Navigation) {
                $blockInstance->addLink($name, $path, $label, $urlParams);
            }
        }
        return $this;
    }
}
