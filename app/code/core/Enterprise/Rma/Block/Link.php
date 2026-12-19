<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Return Block
 */
class Enterprise_Rma_Block_Link extends Mage_Core_Block_Template
{
    /**
     * Add link to account links block if RMA is allowed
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
        if (Mage::helper('enterprise_rma')->isEnabled()) {
            $blockInstance = $this->getLayout()?->getBlock($block);
            if ($blockInstance && method_exists($blockInstance, 'addLink')) {
                $blockInstance->addLink($name, $path, $label, $urlParams);
            }
        }
        return $this;
    }
}
