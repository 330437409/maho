<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Customer giftregistry registrants block
 */
class Enterprise_GiftRegistry_Block_Customer_Edit_Registrants extends Enterprise_GiftRegistry_Block_Customer_Edit_Abstract
{
    #[\Override]
    protected string $_prefix = 'registrant';

    /**
     * Retrieve Max Recipients
     */
    public function getMaxRegistrant(): int
    {
        return Mage::helper('enterprise_giftregistry')->getMaxRegistrant();
    }

    /**
     * Return array of attributes grouped by group
     *
     * @return array<string, array<string, mixed>>
     */
    public function getGroupedRegistrantAttributes(): array
    {
        return $this->getGroupedAttributes();
    }

    /**
     * Return registrant collection
     */
    public function getRegistrantList(): Enterprise_GiftRegistry_Model_Resource_Person_Collection
    {
        return $this->getEntity()->getRegistrantsCollection();
    }

    /**
     * Reorder attributes array by group
     *
     * @param array<string, mixed> $attributes
     * @return array<string, array<string, mixed>>
     */
    #[\Override]
    protected function _groupAttributes(array $attributes): array
    {
        $grouped = [];
        foreach ($attributes as $field => $fdata) {
            if (is_array($fdata)) {
                $grouped[$field] = $fdata;
                $grouped[$field]['id'] = $this->_getElementId((string) $field);
                $grouped[$field]['name'] = $this->_getElementName((string) $field);
            }
        }
        return $grouped;
    }

    /**
     * Prepare html element name
     */
    #[\Override]
    protected function _getElementName(string $code): string
    {
        $custom = $this->isAttributeStatic($code) ? '' : '[custom]';
        return $this->_prefix . '[_index_]' . $custom . '[' . $code . ']';
    }

    /**
     * Prepare html element id
     */
    #[\Override]
    protected function _getElementId(string $code): string
    {
        $custom = $this->isAttributeStatic($code) ? '' : 'custom:';
        return $this->_prefix . ':' . $custom . $code . '_index_';
    }

    /**
     * Get current registrant info, formatted in php array of JSON data
     *
     * @return list<array<string, mixed>>
     */
    public function getRegistrantPresets(?int $entityId = null): array
    {
        $data = [];
        $registrantCollection = $this->getEntity()->getRegistrantsCollection();
        foreach ($registrantCollection->getItems() as $registrant) {
            if ($registrant instanceof Enterprise_GiftRegistry_Model_Person) {
                $data[] = $registrant->unserialiseCustom()->getData();
            }
        }
        return $data;
    }
}
