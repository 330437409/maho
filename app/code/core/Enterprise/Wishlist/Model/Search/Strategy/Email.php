<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist search by email strategy
 */
class Enterprise_Wishlist_Model_Search_Strategy_Email implements Enterprise_Wishlist_Model_Search_Strategy_Interface
{
    protected string $_email = '';

    /**
     * @param array<string, mixed> $params
     */
    #[Override]
    public function setSearchParams(array $params): void
    {
        $email = $params['email'] ?? null;
        if (!is_string($email) || $email === '' || !Mage::helper('core')->isValidEmail($email)) {
            throw new InvalidArgumentException(
                Mage::helper('enterprise_wishlist')->__('Please input a valid email address.'),
            );
        }
        $this->_email = $email;
    }

    /**
     * Filter given wishlist collection
     */
    #[Override]
    public function filterCollection(
        Mage_Wishlist_Model_Resource_Wishlist_Collection $collection,
    ): Mage_Wishlist_Model_Resource_Wishlist_Collection {
        /** @var Mage_Customer_Model_Customer $customer */
        $customer = Mage::getModel('customer/customer')
            ->setWebsiteId((int) Mage::app()->getStore()->getWebsiteId())
            ->loadByEmail($this->_email);

        $collection->filterByCustomer($customer);
        /** @var Mage_Wishlist_Model_Wishlist $item */
        foreach ($collection as $item) {
            $item->setCustomer($customer);
        }
        return $collection;
    }
}
