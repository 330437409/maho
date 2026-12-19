<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner Widget Block
 */
class Enterprise_Banner_Block_Widget_Banner extends Mage_Core_Block_Template implements Mage_Widget_Block_Interface
{
    public const string BANNER_WIDGET_DISPLAY_FIXED = 'fixed';
    public const string BANNER_WIDGET_DISPLAY_SALESRULE = 'salesrule';
    public const string BANNER_WIDGET_DISPLAY_CATALOGRULE = 'catalogrule';
    public const string BANNER_WIDGET_RORATE_SERIES = 'series';
    public const string BANNER_WIDGET_RORATE_RANDOM = 'random';
    public const string BANNER_WIDGET_RORATE_SHUFFLE = 'shuffle';
    public const string BANNER_WIDGET_RORATE_NONE = '';

    protected ?Enterprise_Banner_Model_Resource_Banner $_bannerResource = null;

    protected ?Mage_Core_Model_Session $_sessionInstance = null;

    protected int $_currentStoreId = 0;

    /**
     * @var array<string, mixed>
     */
    protected array $_renderedParams = [];

    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $resource = Mage::getResourceSingleton('enterprise_banner/banner');
        if (!$resource instanceof Enterprise_Banner_Model_Resource_Banner) {
            Mage::throwException(Mage::helper('enterprise_banner')->__('Unable to load banner resource.'));
        }
        $this->_bannerResource = $resource;
        $this->_currentStoreId = (int) Mage::app()->getStore()->getId();
        $session = Mage::getSingleton('core/session');
        if ($session instanceof Mage_Core_Model_Session) {
            $this->_sessionInstance = $session;
        }
        Mage::dispatchEvent('block_widget_banner_create_after', ['block' => $this]);
    }

    protected function _getBannerResource(): Enterprise_Banner_Model_Resource_Banner
    {
        if (!$this->_bannerResource instanceof Enterprise_Banner_Model_Resource_Banner) {
            $resource = Mage::getResourceSingleton('enterprise_banner/banner');
            if (!$resource instanceof Enterprise_Banner_Model_Resource_Banner) {
                throw new Mage_Core_Exception(Mage::helper('enterprise_banner')->__('Unable to load banner resource.'));
            }
            $this->_bannerResource = $resource;
        }
        return $this->_bannerResource;
    }

    public function getDisplayMode(): string
    {
        $mode = $this->_getData('display_mode');
        if (!$mode) {
            $mode = self::BANNER_WIDGET_DISPLAY_FIXED;
            $this->setData('display_mode', $mode);
        }
        return (string) $mode;
    }

    /**
     * @return list<int>
     */
    public function getBannerIds(): array
    {
        if ($this->hasData('banner_ids_cache')) {
            $cached = $this->getData('banner_ids_cache');
            return is_array($cached) ? $cached : [];
        }

        $raw = $this->_getData('banner_ids');
        if (!$raw) {
            $bannerIds = [0];
        } elseif (is_string($raw)) {
            $bannerIds = array_values(array_map(
                static fn(string $id): int => (int) trim($id),
                explode(',', $raw),
            ));
        } elseif (is_array($raw)) {
            $bannerIds = array_values(array_map(intval(...), $raw));
        } else {
            $bannerIds = [0];
        }

        $this->setData('banner_ids_cache', $bannerIds);
        if (!$this->hasData('enabled_banner_ids')) {
            $enabled = $this->_getBannerResource()->getExistingBannerIdsBySpecifiedIds($bannerIds);
            $this->setData('enabled_banner_ids', !empty($enabled) ? $enabled : [0]);
        }
        return $bannerIds;
    }

    /**
     * @return list<int>
     */
    public function getEnabledBannerIds(): array
    {
        if (!$this->hasData('enabled_banner_ids')) {
            $this->getBannerIds();
        }
        $ids = $this->getData('enabled_banner_ids');
        return is_array($ids) ? array_values(array_map(intval(...), $ids)) : [];
    }

    public function getRotate(): ?string
    {
        $rotate = $this->_getData('rotate');
        if (!$rotate || !in_array($rotate, [
            self::BANNER_WIDGET_RORATE_RANDOM,
            self::BANNER_WIDGET_RORATE_SERIES,
            self::BANNER_WIDGET_RORATE_SHUFFLE,
        ], true)) {
            $this->setData('rotate');
            return null;
        }
        return (string) $rotate;
    }

    public function getUniqueId(): string
    {
        $uniqueId = $this->_getData('unique_id');
        if (!$uniqueId) {
            $uniqueId = md5(implode('-', $this->getBannerIds()));
            $this->setData('unique_id', $uniqueId);
        }
        return (string) $uniqueId;
    }

    /**
     * @return array<int, string>
     */
    public function getBannersContent(): array
    {
        $appliedRules = [];
        $segmentIds = [];
        $customer = Mage::registry('segment_customer');
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            $customer = Mage::getSingleton('customer/session')->getCustomer();
        }
        $websiteId = (int) Mage::app()->getWebsite()->getId();

        if ($customer instanceof Mage_Customer_Model_Customer && $customer->getId()) {
            $segmentIds = array_values(array_map(
                intval(...),
                Mage::helper('customersegmentation')->getCustomerSegmentIds((int) $customer->getId(), $websiteId),
            ));
        }

        $resource = $this->_getBannerResource();
        $types = $this->_getData('types');
        $resource->filterByTypes(is_string($types) || is_array($types) ? $types : []);

        switch ($this->getDisplayMode()) {
            case self::BANNER_WIDGET_DISPLAY_SALESRULE:
                $checkoutSession = Mage::getSingleton('checkout/session');
                if ($checkoutSession->getQuoteId()) {
                    $quote = $checkoutSession->getQuote();
                    if ($quote instanceof Mage_Sales_Model_Quote) {
                        $appliedRules = array_values(array_filter(
                            array_map(intval(...), explode(',', (string) $quote->getAppliedRuleIds())),
                            static fn(int $id): bool => $id > 0,
                        ));
                    }
                }
                $bannerIds = $resource->getSalesRuleRelatedBannerIds($segmentIds, $appliedRules, false);
                $this->setBannerIds($bannerIds);
                $bannerIds = $this->_filterActive($bannerIds);
                $bannersContent = $this->_getBannersContent($bannerIds, $segmentIds);
                break;

            case self::BANNER_WIDGET_DISPLAY_CATALOGRULE:
                $customerSession = Mage::getSingleton('customer/session');
                $bannerIds = $resource->getCatalogRuleRelatedBannerIds(
                    $websiteId,
                    (int) $customerSession->getCustomerGroupId(),
                    $segmentIds,
                    false,
                );
                $this->setBannerIds($bannerIds);
                $bannerIds = $this->_filterActive($bannerIds);
                $bannersContent = $this->_getBannersContent($bannerIds, $segmentIds);
                break;

            case self::BANNER_WIDGET_DISPLAY_FIXED:
            default:
                $bannersContent = $this->_getBannersContent($this->getEnabledBannerIds(), $segmentIds);
                break;
        }

        // Unset types filter from resource
        $resource->filterByTypes();

        $processor = Mage::helper('cms')->getPageTemplateProcessor();
        foreach ($bannersContent as $bannerId => $content) {
            $bannersContent[$bannerId] = $processor->filter($content);
        }

        return $bannersContent;
    }

    /**
     * @param list<int> $bannerIds
     * @return list<int>
     */
    protected function _filterActive(array $bannerIds): array
    {
        return $this->_getBannerResource()->getExistingBannerIdsBySpecifiedIds($bannerIds);
    }

    /**
     * @param array<int, int|string> $bannerIds
     */
    public function setBannerIds(array $bannerIds): static
    {
        $ids = array_values(array_map(intval(...), $bannerIds));
        $this->setData('banner_ids_cache', $ids);
        $this->setData('banner_ids', $ids);
        $this->unsetData('enabled_banner_ids');
        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getSuggestedParams(): array
    {
        $params = $this->getData('suggested_params');
        if (!is_array($params)) {
            $params = [];
        }

        foreach (['bannersSelected', 'bannersSequence'] as $key) {
            if (!array_key_exists($key, $params)) {
                $params[$key] = null;
            }
        }

        return $params;
    }

    /**
     * @param list<int> $bannerIds
     * @param list<int> $segmentIds
     * @return array<int, string>
     */
    protected function _getBannersContent(array $bannerIds, array $segmentIds = []): array
    {
        $this->_setRenderedParam('bannerIds', $bannerIds)
            ->_setRenderedParam('renderedBannerIds', []);

        $content = [];
        if (!empty($bannerIds)) {
            $bannerResource = $this->_getBannerResource();
            $suggestedParams = $this->getSuggestedParams();
            $suggBannersSelected = $suggestedParams['bannersSelected'];
            $suggBannersSequence = $suggestedParams['bannersSequence'];

            switch ($this->getRotate()) {
                case self::BANNER_WIDGET_RORATE_RANDOM:
                    $bannerId = null;
                    if (is_array($suggBannersSelected) && count($suggBannersSelected) === 1) {
                        $suggBannerId = (int) $suggBannersSelected[0];
                        if (in_array($suggBannerId, $bannerIds, true)) {
                            $bannerId = $suggBannerId;
                        }
                    }
                    if ($bannerId === null) {
                        $randomKey = array_rand($bannerIds);
                        $bannerId = $bannerIds[$randomKey];
                    }

                    $_content = $bannerResource->getStoreContent($bannerId, $this->_currentStoreId, $segmentIds);
                    if ($_content !== '') {
                        $content[$bannerId] = $_content;
                    }
                    $this->_setRenderedParam('renderedBannerIds', [$bannerId]);
                    break;

                case self::BANNER_WIDGET_RORATE_SHUFFLE:
                case self::BANNER_WIDGET_RORATE_SERIES:
                    $isShuffle = $this->getRotate() === self::BANNER_WIDGET_RORATE_SHUFFLE;
                    $bannerId = null;
                    $bannersSequence = null;

                    if (is_array($suggBannersSequence) && !array_diff($suggBannersSequence, $bannerIds)) {
                        $bannersSequence = array_values(array_map(intval(...), $suggBannersSequence));
                    }
                    if ($bannersSequence === null && $this->_sessionInstance) {
                        $sessionSequence = $this->_sessionInstance->getData($this->getUniqueId());
                        if (is_array($sessionSequence)) {
                            $bannersSequence = array_values(array_map(intval(...), $sessionSequence));
                        }
                    }

                    $suggBannerId = null;
                    if (is_array($suggBannersSelected) && count($suggBannersSelected) === 1) {
                        $suggBannerId = (int) $suggBannersSelected[0];
                    }

                    if ($bannersSequence) {
                        $canShowIds = array_values(array_diff($bannerIds, $bannersSequence));
                        if (!empty($canShowIds)) {
                            if ($suggBannerId && in_array($suggBannerId, $canShowIds, true)) {
                                $bannerId = $suggBannerId;
                            } else {
                                $canShowKeys = array_keys($canShowIds);
                                $showKey = $isShuffle ? array_rand($canShowIds) : $canShowKeys[0];
                                $bannerId = (int) $canShowIds[$showKey];
                            }
                            $bannersSequence[] = $bannerId;
                        }
                    }

                    if (!$bannerId) {
                        if ($suggBannerId && in_array($suggBannerId, $bannerIds, true)) {
                            $bannerId = $suggBannerId;
                        } else {
                            $bannerKeys = array_keys($bannerIds);
                            $bannerKey = $isShuffle ? array_rand($bannerIds) : $bannerKeys[0];
                            $bannerId = (int) $bannerIds[$bannerKey];
                        }
                        $bannersSequence = [$bannerId];
                    }

                    if ($this->_sessionInstance) {
                        $this->_sessionInstance->setData($this->getUniqueId(), $bannersSequence);
                    }

                    $_content = $bannerResource->getStoreContent((int) $bannerId, $this->_currentStoreId, $segmentIds);
                    if ($_content !== '') {
                        $content[(int) $bannerId] = $_content;
                    }
                    $this->_setRenderedParam('renderedBannerIds', [(int) $bannerId])
                        ->_setRenderedParam('bannersSequence', $bannersSequence);
                    break;

                default:
                    $content = $bannerResource->getBannersContent($bannerIds, $this->_currentStoreId, $segmentIds);
                    $this->_setRenderedParam('renderedBannerIds', $bannerIds);
                    break;
            }
        }

        $this->_prepareCacheTags();
        return $content;
    }

    protected function _prepareCacheTags(): static
    {
        $banner = Mage::getModel('enterprise_banner/banner');
        if (!$banner instanceof Enterprise_Banner_Model_Banner) {
            return $this;
        }
        foreach ($this->getBannerIds() as $bannerId) {
            $bannerCacheTags = $banner->setId($bannerId)->getCacheIdTags();
            if (is_array($bannerCacheTags)) {
                $this->addCacheTag($bannerCacheTags);
            }
        }
        return $this;
    }

    #[\Override]
    public function getCacheKeyInfo(): array
    {
        $types = $this->_getData('types');
        $items = [
            'name' => $this->getNameInLayout(),
            'types' => is_array($types) ? implode(',', $types) : (string) $types,
            'display_mode' => $this->getDisplayMode(),
            'rotate' => (string) $this->getRotate(),
            'banner_ids' => implode(',', $this->getBannerIds()),
            'unique_id' => $this->getUniqueId(),
        ];

        return parent::getCacheKeyInfo() + $items;
    }

    protected function _clearRenderedParams(): static
    {
        $this->_renderedParams = [];
        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    protected function _getRenderedParams(): array
    {
        return $this->_renderedParams;
    }

    protected function _setRenderedParam(string $key, mixed $value): static
    {
        $this->_renderedParams[$key] = $value;
        return $this;
    }

    #[\Override]
    protected function _toHtml(): string
    {
        $this->_clearRenderedParams();
        return parent::_toHtml();
    }

    /**
     * @return array{html: string, params: array<string, mixed>}
     */
    public function renderAndGetInfo(): array
    {
        return [
            'html' => $this->toHtml(),
            'params' => $this->_getRenderedParams(),
        ];
    }
}
