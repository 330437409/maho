<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Customer giftregistry edit abstract block
 */
abstract class Enterprise_GiftRegistry_Block_Customer_Edit_Abstract extends Mage_Directory_Block_Data
{
    /**
     * Registry Entity object
     */
    protected ?Enterprise_GiftRegistry_Model_Entity $_entity = null;

    /**
     * Attribute groups array
     *
     * @var array<string, array<string, mixed>>|null
     */
    protected ?array $_groups = null;

    /**
     * Static types fields holder
     *
     * @var array<string, mixed>
     */
    protected array $_staticTypes = [];

    /**
     * Scope Selector 'registry/registrant'
     */
    protected string $_prefix = '';

    /**
     * Getter, return entity object, instantiated in controller
     */
    public function getEntity(): Enterprise_GiftRegistry_Model_Entity
    {
        if ($this->_entity === null) {
            $entity = Mage::registry('enterprise_giftregistry_entity');
            if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity) {
                throw new Mage_Core_Exception('Gift registry entity is unavailable.');
            }
            $this->_entity = $entity;
        }
        return $this->_entity;
    }

    /**
     * Getter for CustomAttributes Array
     *
     * @return array<string, mixed>|null
     */
    public function getCustomAttributes(): ?array
    {
        return $this->getEntity()->getCustomAttributes();
    }

    /**
     * Check if attribute is required
     *
     * @param array<string, mixed> $data
     */
    public function isAttributeRequired(array $data): bool
    {
        return isset($data['frontend'])
            && is_array($data['frontend'])
            && !empty($data['frontend']['is_required']);
    }

    /**
     * Check if attribute needs region updater js object
     *
     * @param array<string, mixed> $data
     */
    public function useRegionUpdater(array $data): bool
    {
        return ($data['type'] ?? null) === 'country' && !empty($data['show_region']);
    }

    /**
     * Check if attribute is static
     */
    public function isAttributeStatic(string $code): bool
    {
        $config = Mage::getSingleton('enterprise_giftregistry/attribute_config');
        if (!$config instanceof Enterprise_GiftRegistry_Model_Attribute_Config) {
            return false;
        }
        return in_array($code, $config->getStaticTypesCodes(), true);
    }

    /**
     * Return array of attribute groups for using as options
     *
     * @return array<string, array<string, mixed>>
     */
    public function getAttributeGroups(): array
    {
        $config = Mage::getSingleton('enterprise_giftregistry/attribute_config');
        if (!$config instanceof Enterprise_GiftRegistry_Model_Attribute_Config) {
            return [];
        }
        return $config->getAttributeGroups();
    }

    /**
     * Return group label
     */
    public function getGroupLabel(string $groupId): string
    {
        if ($this->_groups === null) {
            $config = Mage::getSingleton('enterprise_giftregistry/attribute_config');
            $this->_groups = $config instanceof Enterprise_GiftRegistry_Model_Attribute_Config
                ? $config->getAttributeGroups()
                : [];
        }
        if (!empty($this->_groups[$groupId]) && is_array($this->_groups[$groupId])
            && !empty($this->_groups[$groupId]['label'])
        ) {
            return (string) $this->_groups[$groupId]['label'];
        }
        return $groupId;
    }

    /**
     * Calendar date html
     */
    public function getCalendarDateHtml(
        string $name,
        string $id,
        mixed $value = '',
        string|false $format = false,
        string $class = '',
    ): string {
        $calendar = $this->getLayout()->createBlock('enterprise_giftregistry/customer_date');
        if (!$calendar instanceof Mage_Core_Block_Html_Date) {
            return '';
        }
        $calendar->setId($id)
            ->setName($name)
            ->setValue($value !== null ? (string) $value : '')
            ->setClass(trim($class . ' product-custom-option datetime-picker input-text'));
        return (string) $calendar->getHtml();
    }

    /**
     * Select element for choosing attribute group
     *
     * @param array<int|string, mixed> $options
     */
    public function getSelectHtml(
        array $options,
        string $name,
        string $id,
        mixed $value = false,
        string $class = '',
    ): string {
        $select = $this->getLayout()->createBlock('core/html_select');
        if (!$select instanceof Mage_Core_Block_Html_Select) {
            return '';
        }
        $select->setData([
            'id' => $id,
            'class' => 'select global-scope ' . $class,
        ])
            ->setName($name)
            ->setValue($value)
            ->setOptions($options);
        return (string) $select->getHtml();
    }

    /**
     * Reorder attributes array by group
     *
     * @param array<string, mixed> $attributes
     * @return array<string, array<string, mixed>>
     */
    protected function _groupAttributes(array $attributes): array
    {
        $grouped = [];
        foreach ($attributes as $field => $fdata) {
            if (!is_array($fdata)) {
                continue;
            }
            $group = (string) ($fdata['group'] ?? '');
            $grouped[$group][$field] = $fdata;
            $grouped[$group][$field]['id'] = $this->_getElementId((string) $field);
            $grouped[$group][$field]['name'] = $this->_getElementName((string) $field);

            if (($fdata['type'] ?? null) === 'country' && !empty($fdata['show_region'])) {
                $regionCode = $field . '_region';
                $regionAttribute = [
                    'label' => $this->__('State/Province'),
                    'group' => $group,
                    'type' => 'region',
                    'id' => $this->_getElementId($regionCode),
                    'name' => $this->_getElementName($regionCode),
                ];
                $grouped[$group][$regionCode] = $regionAttribute;
            }
        }
        return $grouped;
    }

    /**
     * Prepare html element name
     */
    protected function _getElementName(string $code): string
    {
        if (!$this->isAttributeStatic($code)) {
            return $this->_prefix . '[' . $code . ']';
        }
        return $code;
    }

    /**
     * Prepare html element id
     */
    protected function _getElementId(string $code): string
    {
        return $code;
    }

    /**
     * Get current type Id
     */
    public function getTypeId(): ?int
    {
        return $this->getEntity()->getTypeId();
    }

    /**
     * Get current type label
     */
    public function getTypeLabel(): ?string
    {
        return $this->getEntity()->getTypeLabel();
    }

    /**
     * Reorder data in group array for internal use
     *
     * @param array<string, mixed> $selectOptions
     * @return list<array{label: string, value: string}>
     */
    protected function _convertGroupArray(array $selectOptions): array
    {
        $data = [['label' => $this->__('Please Select'), 'value' => '']];
        foreach ($selectOptions as $option) {
            if (is_array($option) && isset($option['label'], $option['code'])) {
                $data[] = ['label' => (string) $option['label'], 'value' => (string) $option['code']];
            }
        }
        return $data;
    }

    /**
     * Render input field of the specific type: text, select, date, region, country
     *
     * @param array<string, mixed> $data
     */
    public function renderField(array $data, string $field, mixed $value = null): string
    {
        if ($field === '') {
            return '';
        }
        $type = (string) ($data['type'] ?? 'text');
        $name = (string) ($data['name'] ?? '');
        $id = (string) ($data['id'] ?? '');
        $value = $this->getEntity()->getFieldValue($id);
        $class = $this->isAttributeRequired($data) ? 'required-entry' : '';

        switch ($type) {
            case 'country':
                $countryCollection = $this->getCountryCollection();
                $options = $countryCollection ? $countryCollection->toOptionArray() : [];
                $element = $this->getSelectHtml(
                    $options,
                    $name,
                    $id,
                    (string) ($value ?? ''),
                    trim('validate-select ' . $class),
                );
                break;

            case 'region':
                $element = $this->getRegionHtmlSelectEmpty(
                    $name,
                    $id,
                    (string) ($value ?? ''),
                    $class,
                );
                $id = $this->_getElementId($id . '_text');
                $name = $this->_getElementName($id);
                $value = $this->getEntity()->getFieldValue($id);
                $element .= $this->_getInputTextHtml($name, $id, $value, $class);
                break;

            case 'date':
                $format = $data['date_format'] ?? false;
                $element = $this->getCalendarDateHtml($name, $id, $value, $format, $class);
                break;

            case 'select':
                $options = $this->_convertGroupArray(
                    isset($data['options']) && is_array($data['options']) ? $data['options'] : [],
                );
                if (empty($value)) {
                    $value = $data['default'] ?? '';
                }
                $element = $this->getSelectHtml($options, $name, $id, $value, $class);
                break;

            default:
                $element = $this->_getInputTextHtml($name, $id, $value, $class);
        }
        return $element;
    }

    /**
     * Render "input text" field
     */
    protected function _getInputTextHtml(
        string $name,
        string $id,
        mixed $value = '',
        string $class = '',
        string $params = '',
    ): string {
        $editBlock = $this->getLayout()->getBlock('giftregistry_edit');
        if (!$editBlock instanceof Enterprise_GiftRegistry_Block_Customer_Edit) {
            return '';
        }
        $template = $editBlock->getInputTypeTemplate('text');
        $this->setInputName($name)
            ->setInputId($id)
            ->setInputValue($value)
            ->setInputClass($class)
            ->setInputParams($params);
        if ($template) {
            $this->setScriptPath(Mage::getBaseDir('design'));
            return (string) $this->fetchView($template);
        }
        return '';
    }

    /**
     * Return region select html element
     */
    public function getRegionHtmlSelectEmpty(
        string $name,
        string $id,
        mixed $value = '',
        string $class = '',
        string $params = '',
        string $default = '',
    ): string {
        $editBlock = $this->getLayout()->getBlock('giftregistry_edit');
        if (!$editBlock instanceof Enterprise_GiftRegistry_Block_Customer_Edit) {
            return '';
        }
        $template = $editBlock->getInputTypeTemplate('region');
        $this->setSelectRegionName($name)
            ->setSelectRegionId($id)
            ->setSelectRegionValue($value)
            ->setSelectRegionClass($class)
            ->setSelectRegionParams($params)
            ->setSelectRegionDefault($default);
        if ($template) {
            $this->setScriptPath(Mage::getBaseDir('design'));
            return (string) $this->fetchView($template);
        }
        return '';
    }

    /**
     * Render block HTML
     */
    #[\Override]
    protected function _toHtml(): string
    {
        $this->setCreateActionUrl($this->getUrl('giftregistry/index/editPost'));
        return parent::_toHtml();
    }

    /**
     * Return "create giftregistry" form url
     */
    public function getAddGiftRegistryUrl(): string
    {
        return $this->getUrl('giftregistry/index/addselect');
    }

    /**
     * Return "create giftregistry" form url
     */
    public function getSaveActionUrl(): string
    {
        return $this->getUrl('giftregistry/index/editPost');
    }

    /**
     * Return array of attributes grouped by group
     *
     * @return array<string, array<string, mixed>>
     */
    public function getGroupedAttributes(): array
    {
        $attributes = $this->getCustomAttributes();
        if (is_array($attributes) && !empty($attributes[$this->_prefix])
            && is_array($attributes[$this->_prefix])
        ) {
            return $this->_groupAttributes($attributes[$this->_prefix]);
        }
        return [];
    }
}
