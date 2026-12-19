<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_WebsiteRestriction
 */

declare(strict_types=1);

/**
 * Website stub controller
 */
class Enterprise_WebsiteRestriction_IndexController extends Mage_Core_Controller_Front_Action
{
    protected string $_stubPageIdentifier = Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_LANDING_PAGE;
    protected string $_cacheKeyPrefix = 'RESTRICTION_LANDING_PAGE_';

    #[Maho\Config\Route('/restriction/index/stub')]
    public function stubAction(): void
    {
        $response = $this->getResponse();
        if (!$response) {
            return;
        }
        $cacheKey = $this->_cacheKeyPrefix . Mage::app()->getWebsite()->getId();
        $cachedData = Mage::app()->loadCache($cacheKey);
        if (is_string($cachedData) && $cachedData !== '') {
            $response->setBody($cachedData);
            return;
        }

        $pageIdentifier = (string) Mage::getStoreConfig($this->_stubPageIdentifier);
        $page = Mage::getModel('cms/page')
            ->setStoreId(Mage::app()->getStore()->getId())
            ->load($pageIdentifier, 'identifier');
        Mage::register('restriction_landing_page', $page);

        if ($page->getCustomTheme()) {
            $locale = Mage::app()->getLocale();
            if ($locale->isStoreDateInInterval(null, $page->getCustomThemeFrom(), $page->getCustomThemeTo())) {
                [$package, $theme] = explode('/', (string) $page->getCustomTheme());
                Mage::getSingleton('core/design_package')->setPackageName($package)->setTheme($theme);
            }
        }

        $this->loadLayout();
        if ($page->getLayoutUpdateXml()) {
            $this->getLayout()->getUpdate()->addUpdate((string) $page->getLayoutUpdateXml());
        }
        $this->renderLayout();

        $body = $response->getBody();
        if (is_string($body) && $body !== '') {
            Mage::app()->saveCache($body, $cacheKey, [
                Mage_Core_Model_Website::CACHE_TAG,
                Mage_Core_Model_Config::CACHE_TAG,
            ]);
        }
    }
}
