<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * @deprecated after 1.11.2.0
 * Gift registry view block
 */
class Enterprise_GiftRegistry_Block_View extends Enterprise_GiftRegistry_Block_Customer_Items
{
    /**
     * Return current giftregistry entity
     */
    public function getEntity(): Enterprise_GiftRegistry_Model_Entity
    {
        $entity = Mage::registry('current_entity');
        if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity) {
            throw new Mage_Core_Exception('Gift registry entity is unavailable.');
        }
        return $entity;
    }

    /**
     * Retrieve entity formatted date
     */
    public function getFormattedDate(mixed $date): string
    {
        if ($date) {
            return $this->formatDate($date, Mage_Core_Model_Locale::FORMAT_TYPE_MEDIUM);
        }
        return '';
    }

    /**
     * Retrieve entity country name
     */
    public function getCountryName(mixed $countryCode): string
    {
        if ($countryCode) {
            $country = Mage::getModel('directory/country')->loadByCode((string) $countryCode);
            if ($country instanceof Mage_Directory_Model_Country) {
                return (string) $country->getName();
            }
        }
        return '';
    }

    /**
     * Retrieve comma-separated list of entity registrant roles
     */
    public function getRegistrantRoles(string $attributeCode, Enterprise_GiftRegistry_Model_Type $type): string
    {
        $registrantRoles = $this->getEntity()->getRegistrantRoles();
        if ($registrantRoles) {
            $roles = [];
            foreach ($registrantRoles as $code) {
                if ($label = $type->getOptionLabel($attributeCode, (string) $code)) {
                    $roles[] = $label;
                }
            }
            if (count($roles)) {
                return implode(', ', $roles);
            }
        }
        return '';
    }

    /**
     * Retrieve attributes to display info array
     *
     * @return list<array{title: string, value: string}>
     */
    public function getAttributesToDisplay(): array
    {
        $typeId = $this->getEntity()->getTypeId();
        $type = Mage::getModel('enterprise_giftregistry/type')->load((int) $typeId);
        if (!$type instanceof Enterprise_GiftRegistry_Model_Type) {
            return [];
        }

        $attributes = array_merge(
            [
                'title' => $this->__('Event'),
                'registrants' => $this->__('Recipient'),
            ],
            $type->getListedAttributes(),
            [
                'customer_name' => $this->__('Registry owner'),
                'message' => $this->__('Message'),
            ],
        );

        $result = [];
        foreach ($attributes as $attributeCode => $attributeTitle) {
            switch ($attributeCode) {
                case 'customer_name':
                    $customer = $this->getEntity()->getCustomer();
                    $attributeValue = $customer instanceof Mage_Customer_Model_Customer
                        ? $customer->getName()
                        : '';
                    break;
                case 'event_date':
                    $attributeValue = $this->getFormattedDate($this->getEntity()->getEventDate());
                    break;
                case 'event_country':
                    $attributeValue = $this->getCountryName($this->getEntity()->getEventCountry());
                    break;
                case 'role':
                    $attributeValue = $this->getRegistrantRoles((string) $attributeCode, $type);
                    break;
                default:
                    $attributeValue = $this->getEntity()->getDataUsingMethod((string) $attributeCode);
            }

            if ((string) $attributeValue === '') {
                continue;
            }
            $result[] = [
                'title' => (string) $attributeTitle,
                'value' => (string) $this->escapeHtml((string) $attributeValue),
            ];
        }
        return $result;
    }
}
