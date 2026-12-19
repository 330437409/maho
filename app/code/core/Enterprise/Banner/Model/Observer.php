<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner observer model
 */
class Enterprise_Banner_Model_Observer
{
    #[Maho\Config\Observer('adminhtml_controller_catalogrule_prepare_save', area: 'adminhtml', type: 'singleton', id: 'enterprise_banner_prepare_catalogrule')]
    public function prepareCatalogRuleSave(Maho\Event\Observer $observer): void
    {
        $request = $observer->getEvent()?->getRequest();
        if ($request instanceof Mage_Core_Controller_Request_Http) {
            $related = $request->getPost('related_banners');
            if (is_string($related)) {
                $request->setPost('related_banners', Mage::helper('adminhtml/js')->decodeGridSerializedInput($related));
            }
        }
    }

    #[Maho\Config\Observer('adminhtml_controller_salesrule_prepare_save', area: 'adminhtml', type: 'singleton', id: 'enterprise_banner_prepare_salesrule')]
    public function prepareSalesRuleSave(Maho\Event\Observer $observer): void
    {
        $request = $observer->getEvent()?->getRequest();
        if ($request instanceof Mage_Core_Controller_Request_Http) {
            $related = $request->getPost('related_banners');
            if (is_string($related)) {
                $request->setPost('related_banners', Mage::helper('adminhtml/js')->decodeGridSerializedInput($related));
            }
        }
    }

    #[Maho\Config\Observer('catalogrule_rule_save_after', area: 'adminhtml', type: 'singleton', id: 'enterprise_banner_bind_catalogrule')]
    public function bindRelatedBannersToCatalogRule(Maho\Event\Observer $observer): void
    {
        $rule = $observer->getEvent()?->getRule();
        if (!$rule instanceof Maho\DataObject) {
            return;
        }
        $banners = $rule->getData('related_banners');
        if (!is_array($banners)) {
            $banners = [];
        }
        /** @var Enterprise_Banner_Model_Resource_Banner $resource */
        $resource = Mage::getResourceModel('enterprise_banner/banner');
        $resource->bindBannersToCatalogRule((int) $rule->getData('rule_id'), $banners);
    }

    #[Maho\Config\Observer('salesrule_rule_save_after', area: 'adminhtml', type: 'singleton', id: 'enterprise_banner_bind_salesrule')]
    public function bindRelatedBannersToSalesRule(Maho\Event\Observer $observer): void
    {
        $rule = $observer->getEvent()?->getRule();
        if (!$rule instanceof Maho\DataObject) {
            return;
        }
        $banners = $rule->getData('related_banners');
        if (!is_array($banners)) {
            $banners = [];
        }
        /** @var Enterprise_Banner_Model_Resource_Banner $resource */
        $resource = Mage::getResourceModel('enterprise_banner/banner');
        $resource->bindBannersToSalesRule((int) $rule->getData('rule_id'), $banners);
    }
}
