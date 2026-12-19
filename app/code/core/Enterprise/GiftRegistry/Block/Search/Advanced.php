<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry advanced search block
 */
class Enterprise_GiftRegistry_Block_Search_Advanced extends Enterprise_GiftRegistry_Block_Form_Element
{
    /**
     * @var array<string, array<string, mixed>>|null
     */
    protected ?array $_attributes = null;

    protected mixed $_formData = null;

    public function __construct()
    {
        parent::__construct();
        $this->setFieldIdPrefix('params_');
        $this->setFieldNameContainer('params');
    }

    /**
     * Retrieve by key saved in session form data
     */
    public function getFormData(string $key): mixed
    {
        $this->_formData ??= Mage::getSingleton('customer/session')->getRegistrySearchData();
        if (!is_array($this->_formData) || !isset($this->_formData[$key])) {
            return null;
        }
        $value = $this->_formData[$key];
        return is_array($value) ? $value : $this->escapeHtml((string) $value);
    }

    /**
     * Prepare array of searcheable attributes
     *
     * @return array<string, array<string, mixed>>
     */
    public function getAttributes(): array
    {
        if ($this->_attributes === null) {
            $type = Mage::registry('current_giftregistry_type');
            if (!$type instanceof Enterprise_GiftRegistry_Model_Type) {
                $this->_attributes = [];
                return $this->_attributes;
            }
            $config = Mage::getSingleton('enterprise_giftregistry/attribute_config');
            if (!$config instanceof Enterprise_GiftRegistry_Model_Attribute_Config) {
                $this->_attributes = [];
                return $this->_attributes;
            }
            $staticTypes = $config->getStaticTypesCodes();

            $attributes = [];
            $typeAttributes = $type->getAttributes();
            if (is_array($typeAttributes)) {
                foreach ($typeAttributes as $group) {
                    if (is_array($group)) {
                        $attributes = array_merge($attributes, $group);
                    }
                }
            }

            $isDate = false;
            $isCountry = false;

            foreach ($attributes as $code => $attribute) {
                if (!is_array($attribute)
                    || !in_array($code, $staticTypes, true)
                    || empty($attribute['frontend']['is_searcheable'])
                ) {
                    unset($attributes[$code]);
                    continue;
                }
                switch ($attribute['type'] ?? '') {
                    case 'date':
                        $isDate = (string) $code;
                        break;
                    case 'country':
                        $isCountry = (string) $code;
                        break;
                }
            }

            // Create date range html elements instead of date select element
            if ($isDate && isset($attributes[$isDate]) && is_array($attributes[$isDate])) {
                $fromDate = $isDate . '_from';
                $attributes[$fromDate] = $attributes[$isDate];
                $attributes[$fromDate]['label'] = (string) $attributes[$fromDate]['label']
                    . ' ' . $this->__('From');

                $toDate = $isDate . '_to';
                $attributes[$toDate] = $attributes[$isDate];
                $attributes[$toDate]['label'] = (string) $attributes[$toDate]['label']
                    . ' ' . $this->__('To');

                unset($attributes[$isDate]);
            }

            // Add region updater js object to form
            if ($isCountry && !empty($attributes[$isCountry]['show_region'])) {
                $region = $config->getStaticRegionType();
                if ($region !== null) {
                    $this->setRegionJsVisible(true)
                        ->setElementCountry($isCountry)
                        ->setElementRegion($region)
                        ->setElementRegionText($region . '_text');

                    $regionAttribute = [
                        'label' => $this->__('State/Province'),
                        'code' => $region,
                        'type' => 'region',
                    ];

                    if ($formValue = $this->getFormData($isCountry)) {
                        $regionAttribute['country'] = $formValue;
                    }
                    $attributes[$region] = $regionAttribute;
                }
            }

            $this->_attributes = $attributes;
        }
        return $this->_attributes;
    }

    /**
     * Render gift registry attribute as html element
     */
    public function renderField(string $code): string
    {
        $attributes = $this->getAttributes();
        $element = '';
        $value = $this->getFormData($code);

        if (empty($attributes[$code]) || !is_array($attributes[$code])) {
            return $element;
        }
        $attribute = $attributes[$code];

        switch ($attribute['type'] ?? '') {
            case 'text':
                $element = $this->getInputTextHtml($code, $code, $value);
                break;
            case 'select':
                $options = isset($attribute['options']) && is_array($attribute['options'])
                    ? $this->convertArrayToOptions($attribute['options'], true)
                    : [];
                $element = $this->getSelectHtml($code, $code, $options, $value);
                break;
            case 'date':
                $element = $this->getCalendarDateHtml(
                    $code,
                    $code,
                    $value,
                    isset($attribute['date_format']) ? (string) $attribute['date_format'] : null,
                );
                break;
            case 'region':
                $regionCountry = isset($attribute['country']) ? (string) $attribute['country'] : null;
                $element = $this->getRegionHtmlSelect($code, $code, $value, $regionCountry);
                if ($this->getRegionJsVisible()) {
                    $code = (string) $this->getElementRegionText();
                    $value = $this->getFormData($code);
                    $element .= $this->getInputTextHtml($code, $code, $value, '', 'display:none');
                }
                break;
            case 'country':
                $element = $this->getCountryHtmlSelect($code, $code, $value);
                break;
        }
        return $element;
    }
}
