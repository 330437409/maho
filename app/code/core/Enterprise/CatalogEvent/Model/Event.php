<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Event model
 */
class Enterprise_CatalogEvent_Model_Event extends Mage_Core_Model_Abstract
{
    public const int DISPLAY_CATEGORY_PAGE = 1;
    public const int DISPLAY_PRODUCT_PAGE  = 2;

    public const string STATUS_UPCOMING       = 'upcoming';
    public const string STATUS_OPEN           = 'open';
    public const string STATUS_CLOSED         = 'closed';

    public const string CACHE_TAG             = 'catalog_event';

    /**
     * Path to time zone in configuration
     */
    public const string XML_PATH_DEFAULT_TIMEZONE = 'general/locale/timezone';

    public const string IMAGE_PATH = 'enterprise/catalogevent';

    protected ?Mage_Core_Model_Store $_store = null;

    /**
     * Model cache tag for clear cache in after save and after delete
     */
    #[\Override]
    protected string|bool|array $_cacheTag = self::CACHE_TAG;

    /**
     * Is model deleteable
     */
    protected bool $_isDeleteable = true;

    /**
     * Is model readonly
     */
    protected bool $_isReadonly = false;

    /**
     * Initialize model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_catalogevent/event');
    }

    /**
     * Get cache tags associated with object id.
     * Added category id tags support
     *
     * @return list<string>|false
     */
    #[\Override]
    public function getCacheIdTags(): array|false
    {
        $tags = parent::getCacheIdTags();
        if ($this->getData('category_id')) {
            if ($tags === false) {
                $tags = [];
            }
            $tags[] = Mage_Catalog_Model_Category::CACHE_TAG . '_' . $this->getData('category_id');
        }
        return $tags;
    }

    /**
     * Apply event status
     */
    #[\Override]
    protected function _afterLoad(): static
    {
        $this->_initDisplayStateArray();
        parent::_afterLoad();
        $this->getStatus();
        return $this;
    }

    /**
     * Initialize display state as array
     */
    protected function _initDisplayStateArray(): static
    {
        $state = [];
        if ($this->canDisplayCategoryPage()) {
            $state[] = self::DISPLAY_CATEGORY_PAGE;
        }
        if ($this->canDisplayProductPage()) {
            $state[] = self::DISPLAY_PRODUCT_PAGE;
        }
        $this->setData('display_state_array', $state);
        return $this;
    }

    /**
     * Set store id
     */
    public function setStoreId(Mage_Core_Model_Store|int|string|null $storeId = null): static
    {
        $this->_store = Mage::app()->getStore($storeId);
        return $this;
    }

    /**
     * Retrieve store
     */
    public function getStore(): Mage_Core_Model_Store
    {
        if ($this->_store === null) {
            $this->setStoreId();
        }

        return $this->_store ?? Mage::app()->getStore();
    }

    /**
     * Set event image
     */
    public function setImage(Mage_Core_Model_File_Uploader|string|null $value): static
    {
        if ($value instanceof Mage_Core_Model_File_Uploader) {
            $result = $value->save(Mage::getBaseDir('media') . DS . strtr(self::IMAGE_PATH, '/', DS));
            if ($result === false) {
                return $this;
            }
            $uploadedFileName = $value->getUploadedFileName();
            if ($uploadedFileName === '') {
                return $this;
            }
            $value = $uploadedFileName;
        }

        $this->setData('image', $value);
        return $this;
    }

    /**
     * Retrieve image url
     */
    public function getImageUrl(): string|false
    {
        $image = $this->getData('image');
        if (is_string($image) && $image !== '') {
            return rtrim(Mage::getBaseUrl('media'), '/') . '/' . self::IMAGE_PATH . '/' . $image;
        }

        return false;
    }

    /**
     * Retrieve store id
     */
    public function getStoreId(): int
    {
        return (int) $this->getStore()->getId();
    }

    /**
     * Set display state of catalog event
     *
     * @param int|array<int|string, int|string>|null $state
     */
    public function setDisplayState(int|array|null $state): static
    {
        if (is_array($state)) {
            $value = 0;
            foreach ($state as $_state) {
                $value ^= (int) $_state;
            }
            $this->setData('display_state', $value);
        } else {
            $this->setData('display_state', $state);
        }
        return $this;
    }

    /**
     * Check display state for page type
     */
    public function canDisplay(int $state): bool
    {
        return ((int) $this->getData('display_state') & $state) == $state;
    }

    /**
     * Check display state for product view page
     */
    public function canDisplayProductPage(): bool
    {
        return $this->canDisplay(self::DISPLAY_PRODUCT_PAGE);
    }

    /**
     * Check display state for category view page
     */
    public function canDisplayCategoryPage(): bool
    {
        return $this->canDisplay(self::DISPLAY_CATEGORY_PAGE);
    }

    /**
     * Apply event status by date
     */
    public function applyStatusByDates(): static
    {
        $dateStart = $this->getData('date_start');
        $dateEnd = $this->getData('date_end');
        if ($dateStart && $dateEnd) {
            /** @var Enterprise_CatalogEvent_Model_Resource_Event $resource */
            $resource = $this->_getResource();
            $timeStart = $resource->mktime((string) $dateStart);
            $timeEnd = $resource->mktime((string) $dateEnd);
            $timeNow = time();
            if ($timeStart !== false && $timeEnd !== false && $timeStart <= $timeNow && $timeEnd >= $timeNow) {
                $this->setData('status', self::STATUS_OPEN);
            } elseif ($timeEnd !== false && $timeNow > $timeEnd) {
                $this->setData('status', self::STATUS_CLOSED);
            } else {
                $this->setData('status', self::STATUS_UPCOMING);
            }
        }
        return $this;
    }

    /**
     * Retrieve category ids with events
     *
     * @return array<int|string, int|null>
     */
    public function getCategoryIdsWithEvent(Mage_Core_Model_Store|int|string|null $storeId = null): array
    {
        /** @var Enterprise_CatalogEvent_Model_Resource_Event $resource */
        $resource = $this->_getResource();
        return $resource->getCategoryIdsWithEvent($storeId);
    }

    /**
     * Before save. Validation of data, and applying status, if needed.
     */
    #[\Override]
    protected function _beforeSave(): static
    {
        parent::_beforeSave();
        $dateChanged = false;
        $helper = Mage::helper('enterprise_catalogevent');
        $fieldTitles = [
            'date_start' => $helper->__('Start Date'),
            'date_end' => $helper->__('End Date'),
        ];
        foreach (['date_start', 'date_end'] as $dateType) {
            $date = $this->getData($dateType);
            if (empty($date)) {
                Mage::throwException($helper->__('%s is required.', $fieldTitles[$dateType]));
            }
            if ($date != $this->getOrigData($dateType)) {
                $dateChanged = true;
            }
        }
        if ($dateChanged) {
            $this->applyStatusByDates();
        }

        return $this;
    }

    /**
     * Validates data for event
     *
     * @return true|list<string>
     */
    public function validate(): true|array
    {
        $dateStartUnixTime = strtotime((string) $this->getData('date_start'));
        $dateEndUnixTime   = strtotime((string) $this->getData('date_end'));
        if ($dateStartUnixTime !== false && $dateEndUnixTime !== false && $dateEndUnixTime > $dateStartUnixTime) {
            return true;
        }

        return [Mage::helper('enterprise_catalogevent')->__('End date should be greater than start date.')];
    }

    /**
     * Converts given date to internal date format in UTC
     */
    protected function _convertDateTime(string $dateTime, string $format): string
    {
        $timezone = (string) Mage::app()->getStore()->getConfig(self::XML_PATH_DEFAULT_TIMEZONE)
            ?: Mage_Core_Model_Locale::DEFAULT_TIMEZONE;
        $date = DateTimeImmutable::createFromFormat($format, $dateTime, new DateTimeZone($timezone));
        if ($date === false) {
            $date = new DateTimeImmutable($dateTime, new DateTimeZone($timezone));
        }
        return $date->setTimezone(new DateTimeZone(Mage_Core_Model_Locale::DEFAULT_TIMEZONE))
            ->format(Mage_Core_Model_Locale::DATETIME_FORMAT);
    }

    /**
     * Checks if object can be deleted
     */
    public function isDeleteable(): bool
    {
        return $this->_isDeleteable;
    }

    /**
     * Sets flag for object if it can be deleted or not
     */
    public function setIsDeleteable(bool $value): static
    {
        $this->_isDeleteable = $value;
        return $this;
    }

    /**
     * Checks model is read only
     */
    public function isReadonly(): bool
    {
        return $this->_isReadonly;
    }

    /**
     * Set is read only flag
     */
    public function setIsReadonly(bool $value): static
    {
        $this->_isReadonly = $value;
        return $this;
    }

    public function updateStatus(): void
    {
        $originalStatus = $this->getStatus();
        if ($originalStatus === self::STATUS_OPEN || $originalStatus === self::STATUS_UPCOMING) {
            $this->applyStatusByDates();
            if ($this->getStatus() !== $originalStatus) {
                $this->save();
            }
        }
    }

    /**
     * Get status column value.
     * Set status column if it wasn't set
     */
    public function getStatus(): ?string
    {
        if (!$this->hasData('status')) {
            $this->applyStatusByDates();
        }
        $status = $this->getData('status');
        return $status === null ? null : (string) $status;
    }

    /**
     * Converts passed start time value in store's time zone to UTC time zone and sets it to object.
     */
    public function setStoreDateStart(
        string $value,
        Mage_Core_Model_Store|int|string|null $store = null,
    ): static {
        if ($value === '') {
            $this->setData('date_start', '');
            return $this;
        }
        $date = Mage::app()->getLocale()->storeToUtc($store, $value);
        $this->setData('date_start', $date->format(Mage_Core_Model_Locale::DATETIME_FORMAT));
        return $this;
    }

    /**
     * Converts passed end time value in store's time zone to UTC time zone and sets it to object.
     */
    public function setStoreDateEnd(
        string $value,
        Mage_Core_Model_Store|int|string|null $store = null,
    ): static {
        if ($value === '') {
            $this->setData('date_end', '');
            return $this;
        }
        $date = Mage::app()->getLocale()->storeToUtc($store, $value);
        $this->setData('date_end', $date->format(Mage_Core_Model_Locale::DATETIME_FORMAT));
        return $this;
    }

    /**
     * Gets start time from object, converts it from UTC time zone to store's time zone.
     * Result is formatted by internal format and in time zone of current store or passed through parameter.
     */
    public function getStoreDateStart(Mage_Core_Model_Store|int|string|null $store = null): ?string
    {
        $value = $this->getData('date_start');
        if ($value) {
            $date = Mage::app()->getLocale()->utcToStore($store, (string) $value);
            return $date->format(Mage_Core_Model_Locale::DATETIME_FORMAT);
        }

        return $value === null ? null : (string) $value;
    }

    /**
     * Gets end time from object, converts it from UTC time zone to store's time zone.
     * Result is formatted by internal format and in time zone of current store or passed through parameter.
     */
    public function getStoreDateEnd(Mage_Core_Model_Store|int|string|null $store = null): ?string
    {
        $value = $this->getData('date_end');
        if ($value) {
            $date = Mage::app()->getLocale()->utcToStore($store, (string) $value);
            return $date->format(Mage_Core_Model_Locale::DATETIME_FORMAT);
        }

        return $value === null ? null : (string) $value;
    }
}
