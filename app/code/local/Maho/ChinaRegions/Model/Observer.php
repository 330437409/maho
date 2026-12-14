<?php

/**
 * Validate the China administrative region fields of an address.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

class Maho_ChinaRegions_Model_Observer
{
    #[Maho\Config\Observer('customer_address_validation_after')]
    public function validateAddress(Maho\Event\Observer $observer): void
    {
        $address = $observer->getAddress();
        if (!$address instanceof Mage_Customer_Model_Address_Abstract) {
            return;
        }

        foreach (Mage::getService('chinaregions/region')->validateAddress($address) as $message) {
            $address->addError($message);
        }
    }
}
