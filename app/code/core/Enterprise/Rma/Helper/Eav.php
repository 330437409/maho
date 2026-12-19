<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA EAV helper
 */
class Enterprise_Rma_Helper_Eav extends Mage_Eav_Helper_Data
{
    /**
     * Complicated array of select-typed attribute values for all stores
     *
     * @var array<int|string, array<string, array<int|string, mixed>>>
     */
    protected array $_attributeOptionValues = [];

    /**
     * Default attribute entity type code
     */
    protected function _getEntityTypeCode(): string
    {
        return 'rma_item';
    }

    /**
     * Return data array of RMA item attribute Input Types
     *
     * @return array<string, array<string, mixed>>
     */
    public function getAttributeInputTypes(?string $inputType = null): array
    {
        $inputTypes = [
            'text' => [
                'label'             => $this->__('Text Field'),
                'manage_options'    => false,
                'validate_types'    => [
                    'min_text_length',
                    'max_text_length',
                ],
                'validate_filters'  => [
                    'alphanumeric',
                    'numeric',
                    'alpha',
                    'url',
                    'email',
                ],
                'filter_types'      => [
                    'striptags',
                    'escapehtml',
                ],
                'backend_type'      => 'varchar',
                'default_value'     => 'text',
            ],
            'textarea' => [
                'label'             => $this->__('Text Area'),
                'manage_options'    => false,
                'validate_types'    => [
                    'min_text_length',
                    'max_text_length',
                ],
                'validate_filters'  => [],
                'filter_types'      => [
                    'striptags',
                    'escapehtml',
                ],
                'backend_type'      => 'text',
                'default_value'     => 'textarea',
            ],
            'select' => [
                'label'             => $this->__('Dropdown'),
                'manage_options'    => true,
                'option_default'    => 'radio',
                'validate_types'    => [],
                'validate_filters'  => [],
                'filter_types'      => [],
                'source_model'      => 'eav/entity_attribute_source_table',
                'backend_type'      => 'int',
                'default_value'     => false,
            ],
            'image' => [
                'label'             => $this->__('Image File'),
                'manage_options'    => false,
                'validate_types'    => [
                    'max_file_size',
                    'max_image_width',
                    'max_image_heght',
                ],
                'validate_filters'  => [],
                'filter_types'      => [],
                'backend_type'      => 'varchar',
                'default_value'     => false,
            ],
        ];

        if ($inputType === null) {
            return $inputTypes;
        }
        return $inputTypes[$inputType] ?? [];
    }

    /**
     * Check validation rules for specified input type and return possible warnings
     *
     * @param array<string, mixed> $validateRules
     * @return list<string>
     */
    public function checkValidateRules(string $frontendInput, array $validateRules): array
    {
        $errors = [];
        switch ($frontendInput) {
            case 'text':
            case 'textarea':
            case 'multiline':
                if (isset($validateRules['min_text_length'], $validateRules['max_text_length'])
                    && (int) $validateRules['min_text_length'] > (int) $validateRules['max_text_length']
                ) {
                    $errors[] = $this->__('Wrong values for minimum and maximum text length validation rules.');
                }
                break;
            case 'date':
                if (isset($validateRules['date_range_min'], $validateRules['date_range_max'])
                    && (int) $validateRules['date_range_min'] > (int) $validateRules['date_range_max']
                ) {
                    $errors[] = $this->__('Wrong values for minimum and maximum date validation rules.');
                }
                break;
            default:
                break;
        }

        return $errors;
    }

    /**
     * Return available EAV entity attribute form as select options
     *
     * @return list<array{label: string, value: string}>
     */
    public function getAttributeFormOptions(): array
    {
        return [
            [
                'label' => $this->__('Default EAV Form'),
                'value' => 'default',
            ],
        ];
    }

    /**
     * Return options array of EAV entity attribute Front-end Input types
     *
     * @return list<array{value: string, label: mixed}>
     */
    public function getFrontendInputOptions(): array
    {
        $options = [];
        foreach ($this->getAttributeInputTypes() as $key => $value) {
            $options[] = [
                'value' => $key,
                'label' => $value['label'],
            ];
        }
        return $options;
    }

    /**
     * Return available attribute validation filters
     *
     * @return array<string, mixed>
     */
    public function getAttributeValidateFilters(): array
    {
        return [
            'alphanumeric' => $this->__('Alphanumeric'),
            'numeric'      => $this->__('Numeric Only'),
            'alpha'        => $this->__('Alpha Only'),
            'url'          => $this->__('URL'),
            'email'        => $this->__('Email'),
            'date'         => $this->__('Date'),
        ];
    }

    /**
     * Return available attribute filter types
     *
     * @return array<string, mixed>
     */
    public function getAttributeFilterTypes(): array
    {
        return [
            'striptags'  => $this->__('Strip HTML Tags'),
            'escapehtml' => $this->__('Escape HTML Entities'),
            'date'       => $this->__('Normalize Date'),
        ];
    }

    /**
     * Get EAV attribute's elements scope
     *
     * @return array<string, string>
     */
    public function getAttributeElementScopes(): array
    {
        return [
            'is_required'            => 'website',
            'is_visible'             => 'website',
            'multiline_count'        => 'website',
            'default_value_text'     => 'website',
            'default_value_yesno'    => 'website',
            'default_value_date'     => 'website',
            'default_value_textarea' => 'website',
            'date_range_min'         => 'website',
            'date_range_max'         => 'website',
        ];
    }

    /**
     * Return default value field name by attribute input type
     */
    public function getAttributeDefaultValueByInput(string $inputType): string|false
    {
        $inputTypes = $this->getAttributeInputTypes();
        $value = $inputTypes[$inputType]['default_value'] ?? false;
        if ($value) {
            return 'default_value_' . $value;
        }
        return false;
    }

    /**
     * Return array of attribute validate rules
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function getAttributeValidateRules(string $inputType, array $data): array
    {
        $inputTypes = $this->getAttributeInputTypes();
        $rules = [];
        if (isset($inputTypes[$inputType])) {
            foreach ($inputTypes[$inputType]['validate_types'] as $validateType) {
                if (!empty($data[$validateType])) {
                    $rules[$validateType] = $data[$validateType];
                }
            }
            // transform date validate rules to timestamp
            if ($inputType === 'date') {
                foreach (['date_range_min', 'date_range_max'] as $dateRangeBorder) {
                    if (isset($rules[$dateRangeBorder])) {
                        $date = new DateTime($rules[$dateRangeBorder]);
                        $rules[$dateRangeBorder] = $date->getTimestamp();
                    }
                }
            }

            if (!empty($inputTypes[$inputType]['validate_filters']) && !empty($data['input_validation'])) {
                if (in_array($data['input_validation'], $inputTypes[$inputType]['validate_filters'])) {
                    $rules['input_validation'] = $data['input_validation'];
                }
            }
        }
        return $rules;
    }

    /**
     * Return default attribute back-end model by input type
     */
    public function getAttributeBackendModelByInputType(string $inputType): ?string
    {
        $inputTypes = $this->getAttributeInputTypes();
        return !empty($inputTypes[$inputType]['backend_model']) ? $inputTypes[$inputType]['backend_model'] : null;
    }

    /**
     * Return default attribute source model by input type
     */
    public function getAttributeSourceModelByInputType(string $inputType): ?string
    {
        $inputTypes = $this->getAttributeInputTypes();
        return !empty($inputTypes[$inputType]['source_model']) ? $inputTypes[$inputType]['source_model'] : null;
    }

    /**
     * Return default attribute backend storage type by input type
     */
    public function getAttributeBackendTypeByInputType(string $inputType): ?string
    {
        $inputTypes = $this->getAttributeInputTypes();
        return !empty($inputTypes[$inputType]['backend_type']) ? $inputTypes[$inputType]['backend_type'] : null;
    }

    /**
     * Return date format
     */
    public function getDateFormat(): string
    {
        return (string) Mage::app()->getLocale()->getDateFormat(Mage_Core_Model_Locale::FORMAT_TYPE_SHORT);
    }

    /**
     * Filter post data
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     * @throws Mage_Core_Exception
     */
    public function filterPostData(array $data): array
    {
        if ($data) {
            if (isset($data['frontend_label']) && is_array($data['frontend_label'])) {
                foreach ($data['frontend_label'] as &$value) {
                    if ($value) {
                        $value = $this->stripTags((string) $value);
                    }
                }
                unset($value);
            }

            if (isset($data['attribute_code'])
                && !Mage::helper('core')->isValidRegex((string) $data['attribute_code'], '/^[a-z_0-9]{1,255}$/D')
            ) {
                Mage::throwException(
                    $this->__(
                        'Attribute code is invalid. Please use only letters (a-z), numbers (0-9) or underscore(_) in this field, first character should be a letter.',
                    ),
                );
            }
        }
        return $data;
    }

    /**
     * Get array of select-typed attribute values depending by store
     *
     * @return array<int|string, mixed>
     */
    public function getAttributeOptionStringValues(int|Mage_Core_Model_Store|null $storeId = null, bool $useDefaultValue = true): array
    {
        $values = $this->_getAttributeOptionValues($storeId, $useDefaultValue);
        $return = [];
        foreach ($values as $tempValue) {
            foreach ($tempValue as $value) {
                $return[$value['option_id']] = $value['value'];
            }
        }
        return $return;
    }

    /**
     * Get array of key=>value pair for passed attribute code depending by store
     *
     * @return array<int|string, string>
     */
    public function getAttributeOptionValues(
        string $attributeCode,
        int|Mage_Core_Model_Store|null $storeId = null,
        bool $useDefaultValue = true,
    ): array {
        $values = $this->_getAttributeOptionValues($storeId, $useDefaultValue);
        $return = [];
        if (isset($values[$attributeCode])) {
            foreach ($values[$attributeCode] as $key => $value) {
                $optionValue = $value['value'] ?? '';
                $return[$key] = is_scalar($optionValue) ? (string) $optionValue : '';
            }
        }
        return $return;
    }

    /**
     * Get complicated array of select-typed attribute values depending by store
     *
     * @return array<int|string, array<string, array<int|string, mixed>>>
     */
    protected function _getAttributeOptionValues(
        int|Mage_Core_Model_Store|null $storeId = null,
        bool $useDefaultValue = true,
    ): array {
        if ($storeId === null) {
            $storeId = (int) Mage::app()->getStore()->getId();
        } elseif ($storeId instanceof Mage_Core_Model_Store) {
            $storeId = (int) $storeId->getId();
        }

        if (!isset($this->_attributeOptionValues[$storeId])) {
            $optionCollection = Mage::getResourceModel('eav/entity_attribute_option_collection');
            $optionCollection->setStoreFilter($storeId, $useDefaultValue);

            $resource = Mage::getSingleton('core/resource');
            $optionCollection->getSelect()
                ->join(
                    ['ea' => $resource->getTableName('eav/attribute')],
                    'main_table.attribute_id = ea.attribute_id',
                    ['attribute_code' => 'ea.attribute_code'],
                )
                ->join(
                    ['eat' => $resource->getTableName('eav/entity_type')],
                    'ea.entity_type_id = eat.entity_type_id',
                    [''],
                )
                ->where('eat.entity_type_code = ?', $this->_getEntityTypeCode());

            $value = [];
            foreach ($optionCollection as $option) {
                $value[$option->getAttributeCode()][$option->getOptionId()] = $option->getData();
            }
            $this->_attributeOptionValues[$storeId] = $value;
        }
        return $this->_attributeOptionValues[$storeId];
    }
}
