<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift Registry helper
 */
class Enterprise_GiftRegistry_Helper_Data extends Mage_Core_Helper_Abstract
{
    public const string XML_PATH_ENABLED = 'enterprise_giftregistry/general/enabled';
    public const string XML_PATH_SEND_LIMIT = 'enterprise_giftregistry/sharing_email/send_limit';
    public const string XML_PATH_MAX_REGISTRANT = 'enterprise_giftregistry/general/max_registrant';

    public const string ADDRESS_PREFIX = 'gr_address_';

    /**
     * Option for address source selector
     */
    public const string ADDRESS_NEW = 'new';

    /**
     * Option for address source selector
     */
    public const string ADDRESS_NONE = 'none';

    /**
     * Check whether gift registry functionality is enabled
     */
    public function isEnabled(): bool
    {
        return (bool) Mage::getStoreConfig(self::XML_PATH_ENABLED);
    }

    /**
     * Retrieve sharing recipients limit config data
     */
    public function getRecipientsLimit(): int
    {
        return (int) Mage::getStoreConfig(self::XML_PATH_SEND_LIMIT);
    }

    /**
     * Retrieve address prefix
     */
    public function getAddressIdPrefix(): string
    {
        return self::ADDRESS_PREFIX;
    }

    /**
     * Retrieve Max Recipients
     */
    public function getMaxRegistrant(int|string|null $store = null): int
    {
        return (int) Mage::getStoreConfig(self::XML_PATH_MAX_REGISTRANT, $store);
    }

    /**
     * Validate custom attributes values
     *
     * @return true|list<string>
     */
    public function validateCustomAttributes(mixed $customValues, mixed $attributes): true|array
    {
        $errors = [];
        if (!is_array($attributes)) {
            return true;
        }
        $customValues = is_array($customValues) ? $customValues : [];
        foreach ($attributes as $field => $data) {
            if (!is_array($data)) {
                continue;
            }
            if (empty($customValues[$field])) {
                if (!empty($data['frontend']) && is_array($data['frontend'])
                    && !empty($data['frontend']['is_required'])
                ) {
                    $errors[] = $this->__(
                        'Please enter the "%s".',
                        $data['label'] ?? $field,
                    );
                }
            } elseif (($data['type'] ?? null) === 'select' && !empty($data['options']) && is_array($data['options'])) {
                $found = array_any($data['options'], fn($option) => $customValues[$field] == ($option['code'] ?? null));
                if (!$found) {
                    $errors[] = $this->__(
                        'Please enter correct "%s".',
                        $data['label'] ?? $field,
                    );
                }
            }
        }
        if (empty($errors)) {
            return true;
        }
        return $errors;
    }

    /**
     * Return list of gift registries of current customer
     *
     * @return list<Maho\DataObject>
     */
    public function getCurrentCustomerEntityOptions(): array
    {
        $result = [];
        $customerId = (int) Mage::getSingleton('customer/session')->getCustomerId();
        if (!$customerId) {
            return $result;
        }
        /** @var Enterprise_GiftRegistry_Model_Resource_Entity_Collection $entityCollection */
        $entityCollection = Mage::getModel('enterprise_giftregistry/entity')->getCollection();
        $entityCollection->filterByCustomerId($customerId)->filterByIsActive(1);

        if (count($entityCollection)) {
            foreach ($entityCollection as $entity) {
                $result[] = new Maho\DataObject([
                    'value' => $entity->getId(),
                    'title' => $this->escapeHtml((string) $entity->getTitle()),
                ]);
            }
        }
        return $result;
    }

    /**
     * Format custom dates to internal format
     *
     * @param array<string, string|int|false> $fieldDateFormats
     */
    public function filterDatesByFormat(mixed $data, array $fieldDateFormats): mixed
    {
        if (!is_array($data)) {
            return $data;
        }
        foreach ($data as $id => $field) {
            if (empty($field)) {
                continue;
            }
            if (!is_array($field)) {
                if (isset($fieldDateFormats[$id])) {
                    $data[$id] = $this->_filterDate($field, $fieldDateFormats[$id]);
                }
            } else {
                foreach ($field as $id2 => $field2) {
                    if (!empty($field2) && !is_array($field2) && isset($fieldDateFormats[$id2])) {
                        $data[$id][$id2] = $this->_filterDate($field2, $fieldDateFormats[$id2]);
                    }
                }
            }
        }
        return $data;
    }

    /**
     * Convert date from user format to internal database date format
     */
    public function _filterDate(mixed $value, string|int|false $formatIn = false): mixed
    {
        if ($formatIn === false || $value === null || $value === '' || !is_scalar($value)) {
            return $value;
        }
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        if (Mage_Core_Model_Locale::isValidDate($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        $locale = Mage::app()->getLocale();
        try {
            $pattern = $locale->getDateFormat((string) $formatIn);
            $formatter = new IntlDateFormatter(
                $locale->getLocaleCode(),
                IntlDateFormatter::NONE,
                IntlDateFormatter::NONE,
                null,
                null,
                $pattern,
            );
            $position = 0;
            $timestamp = $formatter->parse($value, $position);
            if ($timestamp !== false && $position > 0) {
                return new DateTimeImmutable('@' . $timestamp)
                    ->setTimezone(new DateTimeZone(Mage_Core_Model_Locale::DEFAULT_TIMEZONE))
                    ->format(Mage_Core_Model_Locale::DATE_FORMAT);
            }
        } catch (Exception) {
            // Fall through to generic parsing.
        }

        try {
            return new DateTimeImmutable($value)->format(Mage_Core_Model_Locale::DATE_FORMAT);
        } catch (Exception) {
            return $value;
        }
    }

    /**
     * Return frontend registry link
     */
    public function getRegistryLink(Enterprise_GiftRegistry_Model_Entity $entity): string
    {
        $url = Mage::getModel('core/url');
        if (!$url instanceof Mage_Core_Model_Url) {
            return '';
        }
        return $url->setStore($entity->getStoreId())
            ->getUrl('giftregistry/view/index', ['id' => $entity->getUrlKey()]);
    }

    /**
     * Check if product can be added to gift registry
     */
    public function canAddToGiftRegistry(mixed $item): bool
    {
        if ($item instanceof Mage_Wishlist_Model_Item) {
            $item = $item->getProduct();
        } elseif ($item instanceof Mage_Sales_Model_Quote_Item_Abstract) {
            $item = $item->getProduct();
        }
        if (!$item instanceof Mage_Catalog_Model_Product || $item->getIsVirtual()) {
            return false;
        }
        if ($item->getTypeId() === 'giftcard') {
            return !$item->getTypeInstance(true)->isVirtual($item);
        }
        return true;
    }

    /**
     * Validate attribute code value
     */
    public function validateAttributeCode(string $code): bool
    {
        return strcmp($code, str_replace(['<', '>', '&'], '', $code)) === 0;
    }
}
