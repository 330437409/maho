<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Frontend helper block to add invitation links
 */
class Enterprise_Invitation_Block_Link extends Mage_Core_Block_Template
{
    /**
     * @param array<string, mixed>|string|null $urlParams
     * @param array<string, string>|string|null $liParams
     * @param array<string, string>|string|null $aParams
     */
    public function addAccountLink(
        string $block,
        string $label,
        string $url = '',
        string $title = '',
        bool|string|null $prepare = false,
        array|string|null $urlParams = [],
        int|string|null $position = null,
        array|string|null $liParams = null,
        array|string|null $aParams = null,
        string $beforeText = '',
        string $afterText = '',
    ): static {
        $config = Mage::getSingleton('enterprise_invitation/config');
        if ($config instanceof Enterprise_Invitation_Model_Config && $config->isEnabledOnFront()) {
            $blockInstance = $this->getLayout()->getBlock($block);
            if ($blockInstance instanceof Mage_Page_Block_Template_Links) {
                $blockInstance->addLink(
                    $label,
                    $url,
                    $title,
                    (bool) $prepare,
                    is_array($urlParams) ? $urlParams : [],
                    $position === null || $position === '' ? null : (int) $position,
                    is_array($liParams) ? $liParams : null,
                    is_array($aParams) ? $aParams : null,
                    $beforeText,
                    $afterText,
                );
            }
        }
        return $this;
    }

    /**
     * @param array<string, mixed>|string|null $urlParams
     */
    public function addDashboardLink(
        string $block,
        string $name,
        string $path,
        string $label,
        array|string|null $urlParams = [],
    ): static {
        $config = Mage::getSingleton('enterprise_invitation/config');
        if ($config instanceof Enterprise_Invitation_Model_Config && $config->isEnabledOnFront()) {
            $blockInstance = $this->getLayout()->getBlock($block);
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
