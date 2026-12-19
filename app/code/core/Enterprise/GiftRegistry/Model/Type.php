<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry types processing model
 *
 * @method Enterprise_GiftRegistry_Model_Resource_Type _getResource()
 * @method Enterprise_GiftRegistry_Model_Resource_Type getResource()
 * @method string getCode()
 * @method Enterprise_GiftRegistry_Model_Type setCode(string $value)
 * @method string getMetaXml()
 * @method Enterprise_GiftRegistry_Model_Type setMetaXml(string $value)
 * @method mixed getAttributes()
 */
class Enterprise_GiftRegistry_Model_Type extends Mage_Core_Model_Abstract
{
    protected ?Mage_Core_Model_Store $_store = null;

    /**
     * @var array<int, array<string, mixed>>|null
     */
    protected ?array $_storeData = null;

    /**
     * Initialize model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftregistry/type');
    }

    /**
     * Perform actions before object save.
     */
    #[\Override]
    protected function _beforeSave(): static
    {
        if (!$this->hasData('store_id') && !$this->getStoreId()) {
            $this->_cleanupData();
            $xmlModel = Mage::getModel('enterprise_giftregistry/attribute_processor');
            if ($xmlModel instanceof Enterprise_GiftRegistry_Model_Attribute_Processor) {
                $this->setMetaXml((string) $xmlModel->processData($this));
            }
        }

        return parent::_beforeSave();
    }

    /**
     * Perform actions after object save.
     */
    #[\Override]
    protected function _afterSave(): static
    {
        $parent = parent::_afterSave();
        /** @var Enterprise_GiftRegistry_Model_Resource_Type $resource */
        $resource = $this->_getResource();
        $resource->saveTypeStoreData($this);
        if ($this->getStoreId()) {
            $this->_saveAttributeStoreData();
        }
        return $parent;
    }

    /**
     * Perform actions after object load
     */
    #[\Override]
    protected function _afterLoad(): static
    {
        $parent = parent::_afterLoad();
        $this->assignAttributesStoreData();
        return $parent;
    }

    /**
     * Callback function for sorting attributes by sort_order param
     *
     * @param array<string, mixed> $a
     * @param array<string, mixed> $b
     */
    protected function _sortAttributes(array $a, array $b): int
    {
        $aOrder = $a['sort_order'] ?? 0;
        $bOrder = $b['sort_order'] ?? 0;
        if ($aOrder != $bOrder) {
            return ($aOrder > $bOrder) ? 1 : -1;
        }
        return 0;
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
     * Retrieve store id
     */
    public function getStoreId(): int
    {
        return (int) $this->getStore()->getId();
    }

    /**
     * Save registry type attribute data per store view
     */
    protected function _saveAttributeStoreData(): static
    {
        $groups = $this->getAttributes();
        if (is_array($groups)) {
            /** @var Enterprise_GiftRegistry_Model_Resource_Type $resource */
            $resource = $this->_getResource();
            foreach ($groups as $attributes) {
                if (!is_array($attributes)) {
                    continue;
                }
                foreach ($attributes as $attribute) {
                    if (!is_array($attribute)) {
                        continue;
                    }
                    $resource->saveStoreData($this, $attribute);
                    if (isset($attribute['options']) && is_array($attribute['options'])) {
                        foreach ($attribute['options'] as $option) {
                            if (!is_array($option)) {
                                continue;
                            }
                            $optionCode = (string) $option['code'];
                            $option['code'] = $attribute['code'];
                            $resource->saveStoreData($this, $option, $optionCode);
                        }
                    }
                }
            }
        }
        return $this;
    }

    /**
     * Clear object model from data that should be deleted
     */
    protected function _cleanupData(): static
    {
        $groups = $this->getAttributes();
        if (is_array($groups)) {
            $attributesToSave = [];
            /** @var Enterprise_GiftRegistry_Model_Attribute_Config $config */
            $config = Mage::getSingleton('enterprise_giftregistry/attribute_config');
            /** @var Enterprise_GiftRegistry_Model_Resource_Type $resource */
            $resource = $this->_getResource();
            foreach ($groups as $group => $attributes) {
                if (!is_array($attributes)) {
                    continue;
                }
                foreach ($attributes as $attribute) {
                    if (!is_array($attribute)) {
                        continue;
                    }
                    if (!empty($attribute['is_deleted'])) {
                        $resource->deleteAttributeStoreData((int) $this->getId(), (string) $attribute['code']);
                        if (in_array($attribute['code'], $config->getStaticTypesCodes(), true)) {
                            $resource->deleteAttributeValues(
                                (int) $this->getId(),
                                (string) $attribute['code'],
                                $config->isRegistrantAttribute((string) $attribute['code']),
                            );
                        }
                    } else {
                        if (isset($attribute['options']) && is_array($attribute['options'])) {
                            $optionsToSave = [];
                            foreach ($attribute['options'] as $option) {
                                if (!is_array($option)) {
                                    continue;
                                }
                                if (!empty($option['is_deleted'])) {
                                    $resource->deleteAttributeStoreData(
                                        (int) $this->getId(),
                                        (string) $attribute['code'],
                                        (string) $option['code'],
                                    );
                                } else {
                                    $optionsToSave[] = $option;
                                }
                            }
                            $attribute['options'] = $optionsToSave;
                        }
                        $attributesToSave[$group][] = $attribute;
                    }
                }
            }
            if ($attributesToSave !== []) {
                $this->setAttributes($attributesToSave);
            }
        }
        return $this;
    }

    /**
     * Assign attributes store data
     */
    public function assignAttributesStoreData(): static
    {
        $xmlModel = Mage::getModel('enterprise_giftregistry/attribute_processor');
        $groups = $xmlModel instanceof Enterprise_GiftRegistry_Model_Attribute_Processor
            ? $xmlModel->processXml((string) $this->getMetaXml())
            : [];
        $storeData = [];

        foreach ($groups as $group => $attributes) {
            if (!empty($attributes) && is_array($attributes)) {
                $storeData[$group] = $this->getAttributesStoreData($attributes);
            }
        }
        $this->setAttributes($storeData);
        return $this;
    }

    /**
     * Assign attributes store data
     *
     * @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    public function getAttributesStoreData(array $attributes): array
    {
        foreach ($attributes as $code => $attribute) {
            if (!is_array($attribute)) {
                continue;
            }
            if ($storeLabel = $this->getAttributeStoreData((string) $code)) {
                $attributes[$code]['label'] = $storeLabel;
                $attributes[$code]['default_label'] = $attribute['label'] ?? '';
            }
            if (isset($attribute['options']) && is_array($attribute['options'])) {
                $options = [];
                foreach ($attribute['options'] as $key => $label) {
                    $data = ['code' => $key, 'label' => $label];
                    if ($storeLabel = $this->getAttributeStoreData((string) $code, (string) $key)) {
                        $data['label'] = $storeLabel;
                        $data['default_label'] = $label;
                    }
                    $options[] = $data;
                }
                $attributes[$code]['options'] = $options;
            }
        }
        uasort($attributes, $this->_sortAttributes(...));
        return $attributes;
    }

    /**
     * Retrieve attribute store label
     */
    public function getAttributeStoreData(string $attributeCode, string $optionCode = ''): string
    {
        if ($this->_storeData === null) {
            /** @var Enterprise_GiftRegistry_Model_Resource_Type $resource */
            $resource = $this->_getResource();
            $storeData = $resource->getAttributesStoreData($this);
            $this->_storeData = is_array($storeData) ? $storeData : [];
        }

        foreach ($this->_storeData as $item) {
            if (($item['attribute_code'] ?? null) == $attributeCode
                && ($item['option_code'] ?? null) == $optionCode
            ) {
                return (string) ($item['label'] ?? '');
            }
        }
        return '';
    }

    /**
     * Retrieve attribute by code
     *
     * @return array<string, mixed>|null
     */
    public function getAttributeByCode(string $code): ?array
    {
        if (!$this->getId() || $code === '') {
            return null;
        }
        $groups = $this->getAttributes();
        if (is_array($groups)) {
            foreach ($groups as $group) {
                if (is_array($group) && isset($group[$code]) && is_array($group[$code])) {
                    return $group[$code];
                }
            }
        }
        return null;
    }

    /**
     * Retrieve attribute label by code
     */
    public function getAttributeLabel(string $attributeCode): string
    {
        $attribute = $this->getAttributeByCode($attributeCode);
        if ($attribute && isset($attribute['label'])) {
            return (string) $attribute['label'];
        }
        return '';
    }

    /**
     * Retrieve attribute option label by code
     */
    public function getOptionLabel(string $attributeCode, string $optionCode): string
    {
        $attribute = $this->getAttributeByCode($attributeCode);
        if ($attribute && isset($attribute['options']) && is_array($attribute['options'])) {
            foreach ($attribute['options'] as $option) {
                if (is_array($option) && ($option['code'] ?? null) == $optionCode) {
                    return (string) ($option['label'] ?? '');
                }
            }
        }
        return '';
    }

    /**
     * Retrieve listed static attributes list from type attributes list
     *
     * @return array<string, string>
     */
    public function getListedAttributes(): array
    {
        $listedAttributes = [];
        $groups = $this->getAttributes();
        if (is_array($groups)) {
            /** @var Enterprise_GiftRegistry_Model_Attribute_Config $config */
            $config = Mage::getSingleton('enterprise_giftregistry/attribute_config');
            $staticCodes = $config->getStaticTypesCodes();
            foreach ($groups as $group) {
                if (!is_array($group)) {
                    continue;
                }
                foreach ($group as $code => $attribute) {
                    if (in_array($code, $staticCodes, true)
                        && is_array($attribute)
                        && !empty($attribute['frontend']['is_listed'])
                    ) {
                        $listedAttributes[(string) $code] = (string) ($attribute['label'] ?? '');
                    }
                }
            }
        }
        return $listedAttributes;
    }

    /**
     * Custom handler for giftregistry type save action
     */
    public function postDispatchTypeSave(mixed $config, mixed $eventModel, mixed $processor): mixed
    {
        $typeData = Mage::app()->getRequest()->getParam('type');
        $typeId = is_array($typeData) && isset($typeData['type_id']) ? $typeData['type_id'] : 'New';
        if (is_object($eventModel) && method_exists($eventModel, 'setInfo')) {
            return $eventModel->setInfo($typeId);
        }
        return $eventModel;
    }

    /**
     * Filter and load post data to object
     *
     * @param array<string, mixed> $data
     */
    public function loadPost(array $data): static
    {
        $type = isset($data['type']) && is_array($data['type']) ? $data['type'] : [];
        $this->setCode((string) ($type['code'] ?? ''));

        $attributes = isset($data['attributes']) && is_array($data['attributes']) ? $data['attributes'] : null;
        $this->setAttributes($attributes);

        $this->setLabel(isset($type['label']) ? (string) $type['label'] : null);
        $this->setSortOrder($type['sort_order'] ?? null);
        $this->setIsListed($type['is_listed'] ?? null);

        return $this;
    }
}
