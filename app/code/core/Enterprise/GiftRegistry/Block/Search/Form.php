<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry search form
 */
class Enterprise_GiftRegistry_Block_Search_Form extends Mage_Core_Block_Template
{
    protected mixed $_formData = null;

    /**
     * Retrieve form header
     */
    public function getFormHeader(): string
    {
        return Mage::helper('enterprise_giftregistry')->__('Gift Registry Search');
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
     * Return available gift registry types collection
     */
    public function getTypesCollection(): Enterprise_GiftRegistry_Model_Resource_Type_Collection
    {
        $type = Mage::getModel('enterprise_giftregistry/type');
        if (!$type instanceof Enterprise_GiftRegistry_Model_Type) {
            throw new Mage_Core_Exception('Gift registry type model is unavailable.');
        }
        $collection = $type->getCollection();
        if (!$collection instanceof Enterprise_GiftRegistry_Model_Resource_Type_Collection) {
            throw new Mage_Core_Exception('Gift registry type collection is unavailable.');
        }
        return $collection->addStoreData((int) Mage::app()->getStore()->getId());
    }

    /**
     * Select element for choosing registry type
     */
    public function getTypeSelectHtml(): string
    {
        $select = $this->getLayout()->createBlock('core/html_select');
        if (!$select instanceof Mage_Core_Block_Html_Select) {
            return '';
        }
        $select->setData([
            'id' => 'params_type_id',
            'class' => 'select',
        ])
            ->setName('params[type_id]')
            ->setOptions($this->getTypesCollection()->toOptionArray(true));
        return (string) $select->getHtml();
    }

    /**
     * Return search form action url
     */
    public function getActionUrl(): string
    {
        return $this->getUrl('giftregistry/search/results', ['_secure' => $this->_isSecure()]);
    }

    /**
     * Return advanced search url
     */
    public function getAdvancedUrl(): string
    {
        return $this->getUrl('giftregistry/search/advanced');
    }
}
