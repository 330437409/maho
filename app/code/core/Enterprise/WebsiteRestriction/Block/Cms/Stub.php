<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_WebsiteRestriction
 */

declare(strict_types=1);

/**
 * Stub block that outputs a CMS page used as a closed-site landing page
 */
class Enterprise_WebsiteRestriction_Block_Cms_Stub extends Mage_Cms_Block_Page
{
    #[\Override]
    public function getPage(): ?Mage_Cms_Model_Page
    {
        if (!$this->hasData('page')) {
            $page = Mage::registry('restriction_landing_page');
            if (!$page instanceof Mage_Cms_Model_Page) {
                $identifier = (string) Mage::getStoreConfig(
                    Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_LANDING_PAGE,
                );
                $page = Mage::getModel('cms/page')
                    ->setStoreId(Mage::app()->getStore()->getId())
                    ->load($identifier, 'identifier');
            }
            $this->setData('page', $page);
        }
        $page = $this->getData('page');
        return $page instanceof Mage_Cms_Model_Page ? $page : null;
    }
}
