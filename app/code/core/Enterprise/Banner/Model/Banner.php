<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner model
 */
class Enterprise_Banner_Model_Banner extends Mage_Core_Model_Abstract
{
    public const int STATUS_ENABLED = 1;
    public const int STATUS_DISABLED = 0;

    #[\Override]
    protected string $_eventPrefix = 'enterprise_banner';
    #[\Override]
    protected string $_eventObject = 'banner';

    /**
     * @var array<int, string>
     */
    protected array $_contents = [];

    public function __construct()
    {
        $this->_cacheTag = 'banner';
        parent::__construct();
    }

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_banner/banner');
    }

    /**
     * @return list<int>
     */
    public function getRelatedSalesRule(): array
    {
        if (!$this->getId()) {
            return [];
        }
        $array = $this->getData('related_sales_rule');
        if ($array === null) {
            /** @var Enterprise_Banner_Model_Resource_Banner $resource */
            $resource = $this->getResource();
            $array = array_map(intval(...), $resource->getRelatedSalesRule((int) $this->getId()));
            $this->setData('related_sales_rule', $array);
        }
        return is_array($array) ? $array : [];
    }

    /**
     * @return list<int>
     */
    public function getRelatedCatalogRule(): array
    {
        if (!$this->getId()) {
            return [];
        }
        $array = $this->getData('related_catalog_rule');
        if ($array === null) {
            /** @var Enterprise_Banner_Model_Resource_Banner $resource */
            $resource = $this->getResource();
            $array = array_map(intval(...), $resource->getRelatedCatalogRule((int) $this->getId()));
            $this->setData('related_catalog_rule', $array);
        }
        return is_array($array) ? $array : [];
    }

    public function getStoreContent(Mage_Core_Model_Store|string|int|null $store = null): string|false
    {
        $storeId = (int) Mage::app()->getStore($store)->getId();
        if ($this->hasData('store_contents')) {
            $contents = $this->getData('store_contents');
            if (is_array($contents)) {
                if (isset($contents[$storeId])) {
                    return (string) $contents[$storeId];
                }
                if (!empty($contents[0])) {
                    return (string) $contents[0];
                }
            }
            return false;
        }
        if (!isset($this->_contents[$storeId])) {
            /** @var Enterprise_Banner_Model_Resource_Banner $resource */
            $resource = $this->getResource();
            $this->_contents[$storeId] = (string) $resource->getStoreContent((int) $this->getId(), $storeId);
        }
        return $this->_contents[$storeId];
    }

    /**
     * @return array<int, string>
     */
    public function getStoreContents(): array
    {
        if (!$this->hasData('store_contents')) {
            /** @var Enterprise_Banner_Model_Resource_Banner $resource */
            $resource = $this->getResource();
            $contents = $resource->getStoreContents((int) $this->getId());
            $this->setData('store_contents', $contents);
        }
        $contents = $this->getData('store_contents');
        return is_array($contents) ? $contents : [];
    }

    /**
     * @return list<int>
     */
    public function getRelatedBannersByCatalogRuleId(int $ruleId): array
    {
        if (!$this->hasData('related_catalog_rule_banners')) {
            /** @var Enterprise_Banner_Model_Resource_Banner $resource */
            $resource = $this->getResource();
            $banners = array_map(intval(...), $resource->getRelatedBannersByCatalogRuleId($ruleId));
            $this->setData('related_catalog_rule_banners', $banners);
        }
        $banners = $this->getData('related_catalog_rule_banners');
        return is_array($banners) ? $banners : [];
    }

    /**
     * @return list<int>
     */
    public function getRelatedBannersBySalesRuleId(int $ruleId): array
    {
        if (!$this->hasData('related_sales_rule_banners')) {
            /** @var Enterprise_Banner_Model_Resource_Banner $resource */
            $resource = $this->getResource();
            $banners = array_map(intval(...), $resource->getRelatedBannersBySalesRuleId($ruleId));
            $this->setData('related_sales_rule_banners', $banners);
        }
        $banners = $this->getData('related_sales_rule_banners');
        return is_array($banners) ? $banners : [];
    }

    #[\Override]
    protected function _afterSave(): static
    {
        /** @var Enterprise_Banner_Model_Resource_Banner $resource */
        $resource = $this->getResource();
        if ($this->hasData('store_contents')) {
            $contents = $this->getData('store_contents');
            $notUse = $this->getData('store_contents_not_use');
            $resource->saveStoreContents(
                (int) $this->getId(),
                is_array($contents) ? $contents : [],
                is_array($notUse) ? $notUse : [],
            );
        }
        if ($this->hasData('banner_catalog_rules')) {
            $rules = $this->getData('banner_catalog_rules');
            $resource->saveCatalogRules((int) $this->getId(), is_array($rules) ? $rules : []);
        }
        if ($this->hasData('banner_sales_rules')) {
            $rules = $this->getData('banner_sales_rules');
            $resource->saveSalesRules((int) $this->getId(), is_array($rules) ? $rules : []);
        }
        if ($this->hasData('customer_segment_ids')) {
            $segments = $this->getData('customer_segment_ids');
            $resource->saveCustomerSegments((int) $this->getId(), is_array($segments) ? $segments : []);
        }
        return parent::_afterSave();
    }

    #[\Override]
    protected function _afterDelete(): static
    {
        /** @var Enterprise_Banner_Model_Resource_Banner $resource */
        $resource = $this->getResource();
        $resource->deleteRelatedData((int) $this->getId());
        return parent::_afterDelete();
    }

    #[\Override]
    protected function _beforeSave(): static
    {
        if (trim((string) $this->getData('name')) === '') {
            Mage::throwException(Mage::helper('enterprise_banner')->__('Name must not be empty.'));
        }
        $flag = array_any($this->getStoreContents(), fn($content) => trim((string) $content) !== '');
        if (!$flag) {
            Mage::throwException(
                Mage::helper('enterprise_banner')->__('Please specify default content for at least one store view.'),
            );
        }
        return parent::_beforeSave();
    }

    /**
     * @return list<int>
     */
    public function getStoreIds(): array
    {
        if (!$this->hasData('store_ids')) {
            $this->setData('store_ids', array_keys($this->getStoreContents()));
        }
        $ids = $this->getData('store_ids');
        return is_array($ids) ? $ids : [];
    }

    /**
     * @return list<string>
     */
    public function getTypes(): array
    {
        $types = $this->getData('types');
        if (is_array($types)) {
            return $types;
        }
        if (empty($types)) {
            $types = [];
        } else {
            $types = explode(',', (string) $types);
        }
        $this->setData('types', $types);
        return $types;
    }
}
