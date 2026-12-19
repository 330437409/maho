<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Customer gift registry edit form block
 */
class Enterprise_GiftRegistry_Block_Customer_Edit extends Enterprise_GiftRegistry_Block_Customer_Edit_Abstract
{
    /**
     * @var array<string, string>
     */
    protected array $_inputTemplates = [];

    #[\Override]
    protected string $_prefix = 'registry';

    /**
     * Return edit form header
     */
    public function getFormHeader(): string
    {
        if ($this->getEntity()->getId()) {
            return Mage::helper('enterprise_giftregistry')->__('Edit Gift Registry');
        }
        return Mage::helper('enterprise_giftregistry')->__('Create Gift Registry');
    }

    /**
     * Getter for post data, stored in session
     */
    public function getFormDataPost(): mixed
    {
        return Mage::getSingleton('customer/session')->getGiftRegistryEntityFormData(true);
    }

    /**
     * Get array of reordered custom registry attributes
     *
     * @return array<string, mixed>
     */
    public function getGroupedRegistryAttributes(): array
    {
        $attributes = $this->getEntity()->getCustomAttributes();
        return empty($attributes['registry']) || !is_array($attributes['registry'])
            ? []
            : $this->_groupAttributes($attributes['registry']);
    }

    /**
     * Get array of reordered custom registrant attributes
     *
     * @return array<string, mixed>
     */
    public function getGroupedRegistrantAttributes(): array
    {
        $attributes = $this->getEntity()->getCustomAttributes();
        return empty($attributes['registrant']) || !is_array($attributes['registrant'])
            ? []
            : $this->_groupAttributes($attributes['registrant']);
    }

    /**
     * Fetches type list array
     *
     * @return list<array{value: mixed, label: mixed}>
     */
    public function getTypeList(): array
    {
        $storeId = (int) Mage::app()->getStore()->getId();
        $type = Mage::getModel('enterprise_giftregistry/type');
        if (!$type instanceof Enterprise_GiftRegistry_Model_Type) {
            return [];
        }
        $collection = $type->getCollection();
        if (!$collection instanceof Enterprise_GiftRegistry_Model_Resource_Type_Collection) {
            return [];
        }
        $collection->addStoreData($storeId)->applyListedFilter()->applySortOrder();
        return $collection->toOptionArray();
    }

    /**
     * Return "create giftregistry" form Add url
     */
    public function getAddActionUrl(): string
    {
        return $this->getUrl('giftregistry/index/edit', ['_secure' => $this->_isSecure()]);
    }

    /**
     * Returns "edit giftregistry" form action Url
     */
    public function getEditPostActionUrl(): string
    {
        return $this->getUrl('*/*/editPost', ['_secure' => $this->_isSecure()]);
    }

    /**
     * Return form back link url
     */
    public function getBackUrl(): string
    {
        return $this->getUrl('giftregistry');
    }

    /**
     * Return "create giftregistry" form AddPost url
     */
    public function getAddPostActionUrl(): string
    {
        return $this->getUrl('giftregistry/index/editPost', ['_secure' => $this->_isSecure()]);
    }

    /**
     * Setup template from template file as $_inputTemplates['type'] for specified type
     */
    public function addInputTypeTemplate(string $type, string $template): static
    {
        $params = ['_relative' => true];
        $area = $this->getArea();
        if ($area) {
            $params['_area'] = $area;
        }
        $templateName = Mage::getDesign()->getTemplateFilename($template, $params);

        $this->_inputTemplates[$type] = is_string($templateName) ? $templateName : $template;
        return $this;
    }

    /**
     * Return preset template by type
     */
    public function getInputTypeTemplate(string $type): string|false
    {
        return $this->_inputTemplates[$type] ?? false;
    }
}
