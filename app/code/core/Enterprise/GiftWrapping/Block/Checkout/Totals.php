<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping total block for checkout
 */
class Enterprise_GiftWrapping_Block_Checkout_Totals extends Mage_Checkout_Block_Total_Default
{
    /**
     * Template file path
     */
    #[\Override]
    protected ?string $_template = 'giftwrapping/checkout/totals.phtml';

    /**
     * Return information for showing
     *
     * @return array<string, float>
     */
    public function getValues(): array
    {
        $values = [];
        $total = $this->getTotal();
        $helper = Mage::helper('enterprise_giftwrapping');
        if (!$total || !$helper instanceof Enterprise_GiftWrapping_Helper_Data) {
            return $values;
        }
        $totals = $helper->getTotals($total);
        foreach ($totals as $totalData) {
            $values[$totalData['label']] = $totalData['value'];
        }
        return $values;
    }
}
