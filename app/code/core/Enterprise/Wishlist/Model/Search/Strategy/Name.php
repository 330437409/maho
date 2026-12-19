<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist search by name and last name strategy
 */
class Enterprise_Wishlist_Model_Search_Strategy_Name implements Enterprise_Wishlist_Model_Search_Strategy_Interface
{
    protected string $_firstname = '';
    protected string $_lastname = '';

    /**
     * @param array<string, mixed> $params
     */
    #[Override]
    public function setSearchParams(array $params): void
    {
        $firstname = $params['firstname'] ?? null;
        if (!is_string($firstname) || strlen($firstname) < 2) {
            throw new InvalidArgumentException(
                Mage::helper('enterprise_wishlist')->__('Please enter at least 2 letters of the first name.'),
            );
        }
        $this->_firstname = $firstname;

        $lastname = $params['lastname'] ?? null;
        if (!is_string($lastname) || strlen($lastname) < 2) {
            throw new InvalidArgumentException(
                Mage::helper('enterprise_wishlist')->__('Please enter at least 2 letters of the last name.'),
            );
        }
        $this->_lastname = $lastname;
    }

    /**
     * Filter wishlist collection
     */
    #[Override]
    public function filterCollection(
        Mage_Wishlist_Model_Resource_Wishlist_Collection $collection,
    ): Mage_Wishlist_Model_Resource_Wishlist_Collection {
        /** @var Mage_Customer_Model_Resource_Customer_Collection $customers */
        $customers = Mage::getModel('customer/customer')->getCollection()
            ->addAttributeToFilter([
                ['attribute' => 'firstname', 'like' => '%' . $this->_firstname . '%'],
            ])
            ->addAttributeToFilter([
                ['attribute' => 'lastname', 'like' => '%' . $this->_lastname . '%'],
            ]);

        $customerIds = array_map(intval(...), $customers->getAllIds());
        $collection->filterByCustomerIds($customerIds);
        /** @var Mage_Wishlist_Model_Wishlist $wishlist */
        foreach ($collection as $wishlist) {
            $customer = $customers->getItemById((int) $wishlist->getCustomerId());
            if ($customer instanceof Mage_Customer_Model_Customer) {
                $wishlist->setCustomer($customer);
            }
        }
        return $collection;
    }
}
