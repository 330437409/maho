<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Abstract block to render form elements
 */
class Enterprise_GiftRegistry_Block_Form_Element extends Mage_Core_Block_Template
{
    protected ?Mage_Directory_Model_Resource_Country_Collection $_countryCollection = null;

    protected ?Mage_Directory_Model_Resource_Region_Collection $_regionCollection = null;

    /**
     * Load country collection
     */
    protected function _getCountryCollection(): Mage_Directory_Model_Resource_Country_Collection
    {
        if ($this->_countryCollection === null) {
            $country = Mage::getSingleton('directory/country');
            if (!$country instanceof Mage_Directory_Model_Country) {
                throw new Mage_Core_Exception('Country model is unavailable.');
            }
            $collection = $country->getResourceCollection();
            if (!$collection instanceof Mage_Directory_Model_Resource_Country_Collection) {
                throw new Mage_Core_Exception('Country collection is unavailable.');
            }
            $this->_countryCollection = $collection->loadByStore();
        }
        return $this->_countryCollection;
    }

    /**
     * Load region collection by specified country code
     */
    protected function _getRegionCollection(?string $country = null): Mage_Directory_Model_Resource_Region_Collection
    {
        if ($this->_regionCollection === null) {
            $region = Mage::getModel('directory/region');
            if (!$region instanceof Mage_Directory_Model_Region) {
                throw new Mage_Core_Exception('Region model is unavailable.');
            }
            $collection = $region->getResourceCollection();
            if (!$collection instanceof Mage_Directory_Model_Resource_Region_Collection) {
                throw new Mage_Core_Exception('Region collection is unavailable.');
            }
            $this->_regionCollection = $collection->addCountryFilter($country)->load();
        }
        return $this->_regionCollection;
    }

    /**
     * Try to load country options from cache
     *
     * @return list<array<string, mixed>>
     */
    protected function _getCountryOptions(): array
    {
        $options = false;
        $useCache = Mage::app()->useCache('config');
        $cacheId = 'DIRECTORY_COUNTRY_SELECT_STORE_' . Mage::app()->getStore()->getCode();
        if ($useCache) {
            $optionsCache = Mage::app()->loadCache($cacheId);
            if (is_array($optionsCache)) {
                $options = $optionsCache;
            } elseif (is_string($optionsCache) && $optionsCache !== '') {
                // Backward compatibility with serialized values cached by older versions.
                $decoded = unserialize($optionsCache, ['allowed_classes' => false]);
                if (is_array($decoded)) {
                    $options = $decoded;
                }
            }
        }

        if ($options === false) {
            $options = $this->_getCountryCollection()->toOptionArray();
            if ($useCache) {
                Mage::app()->saveCache($options, $cacheId, ['config']);
            }
        }
        return $options;
    }

    /**
     * Get field name
     */
    protected function _getFieldName(string $name): string
    {
        $name = $this->getFieldNamePrefix() . $name;
        $container = $this->getFieldNameContainer();
        if ($container) {
            $name = $container . '[' . $name . ']';
        }
        return $name;
    }

    /**
     * Get field id
     */
    protected function _getFieldId(string $id): string
    {
        return $this->getFieldIdPrefix() . $id;
    }

    /**
     * Get field id prefix
     */
    public function getFieldIdPrefix(): string
    {
        return (string) $this->getData('field_id_prefix');
    }

    /**
     * Get field name prefix
     */
    public function getFieldNamePrefix(): string
    {
        return (string) $this->getData('field_name_prefix');
    }

    /**
     * Get field name container
     */
    public function getFieldNameContainer(): ?string
    {
        $value = $this->getData('field_name_container');
        return $value === null ? null : (string) $value;
    }

    /**
     * Create select html element
     *
     * @param array<int|string, mixed> $options
     */
    public function getSelectHtml(
        string $name,
        string $id,
        array $options = [],
        mixed $value = null,
        string $class = '',
    ): string {
        $select = $this->getLayout()->createBlock('core/html_select');
        if (!$select instanceof Mage_Core_Block_Html_Select) {
            return '';
        }
        $select->setName($this->_getFieldName($name))
            ->setId($this->_getFieldId($id))
            ->setClass('select ' . $class)
            ->setValue($value)
            ->setOptions($options);
        return (string) $select->getHtml();
    }

    /**
     * Create country select html element
     */
    public function getCountryHtmlSelect(string $name, string $id, mixed $value = null, string $class = ''): string
    {
        $options = $this->_getCountryOptions();
        return $this->getSelectHtml($name, $id, $options, $value, $class);
    }

    /**
     * Create region select html element
     */
    public function getRegionHtmlSelect(
        string $name,
        string $id,
        mixed $value = null,
        ?string $country = null,
        string $class = '',
    ): string {
        $options = $this->_getRegionCollection($country)->toOptionArray();
        return $this->getSelectHtml($name, $id, $options, $value, $class);
    }

    /**
     * Create js calendar html
     */
    public function getCalendarDateHtml(
        string $name,
        string $id,
        mixed $value = null,
        ?string $format = null,
        string $class = '',
    ): string {
        $calendar = $this->getLayout()->createBlock('core/html_date');
        if (!$calendar instanceof Mage_Core_Block_Html_Date) {
            return '';
        }
        $calendar->setName($this->_getFieldName($name))
            ->setId($this->_getFieldId($id))
            ->setValue($value !== null ? (string) $value : '')
            ->setClass('datetime-picker input-text' . $class);
        return (string) $calendar->getHtml();
    }

    /**
     * Create input text html element
     */
    public function getInputTextHtml(
        string $name,
        string $id,
        mixed $value = '',
        string $class = '',
        string $style = '',
    ): string {
        $name = $this->_getFieldName($name);
        $id = $this->_getFieldId($id);
        $class = 'input-text ' . $class;
        $escapedValue = $this->escapeHtml((string) $value);

        return '<input class="' . $class . '" type="text" name="' . $this->escapeHtml($name)
            . '" id="' . $this->escapeHtml($id)
            . '" value="' . $escapedValue . '" style="' . $style . '"/>';
    }

    /**
     * Convert array to options array for select html element
     *
     * @return list<array{label: string, value: string}>
     */
    public function convertArrayToOptions(mixed $selectOptions, bool $withEmpty = false): array
    {
        $options = [];
        if ($withEmpty) {
            $options[] = [
                'value' => '',
                'label' => Mage::helper('enterprise_giftregistry')->__('-- Please select --'),
            ];
        }
        if (is_array($selectOptions)) {
            foreach ($selectOptions as $option) {
                if (is_array($option) && isset($option['label'], $option['code'])) {
                    $options[] = [
                        'label' => (string) $option['label'],
                        'value' => (string) $option['code'],
                    ];
                }
            }
        }
        return $options;
    }
}
