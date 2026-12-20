<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_WebsiteRestriction
 */

declare(strict_types=1);

/**
 * Website restriction observer: closed site stub and private sales mode
 */
class Enterprise_WebsiteRestriction_Model_Observer
{
    /**
     * Implement website stub or private sales restriction
     */
    #[Maho\Config\Observer('controller_action_predispatch', area: 'frontend', type: 'singleton', id: 'enterprise_websiterestriction_restrict_website')]
    public function restrictWebsite(Maho\Event\Observer $observer): void
    {
        $controller = $observer->getEvent()?->getControllerAction();
        if (!$controller instanceof Mage_Core_Controller_Varien_Action) {
            return;
        }
        if (Mage::app()->getStore()->isAdmin()) {
            return;
        }

        $request = $controller->getRequest();
        $response = $controller->getResponse();
        if (!$request || !$response) {
            return;
        }

        $dispatchResult = new Maho\DataObject([
            'should_proceed' => true,
            'customer_logged_in' => false,
        ]);
        Mage::dispatchEvent('websiterestriction_frontend', [
            'controller' => $controller,
            'result' => $dispatchResult,
        ]);
        if (!$dispatchResult->getData('should_proceed')) {
            return;
        }
        if (!Mage::helper('enterprise_websiterestriction')->getIsRestrictionEnabled()) {
            return;
        }

        switch ((int) Mage::getStoreConfig(Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_MODE)) {
            case Enterprise_WebsiteRestriction_Model_Mode::ALLOW_NONE:
                if ($controller->getFullActionName() !== 'restriction_index_stub') {
                    $request->initForward();
                    $request->setModuleName('restriction')
                        ->setControllerName('index')
                        ->setActionName('stub')
                        ->setRouteName('restriction')
                        ->setDispatched(false);
                    return;
                }
                $httpStatus = (int) Mage::getStoreConfig(
                    Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_HTTP_STATUS,
                );
                if ($httpStatus === Enterprise_WebsiteRestriction_Model_Mode::HTTP_503) {
                    $response->setHttpResponseCode(503);
                }
                break;

            case Enterprise_WebsiteRestriction_Model_Mode::ALLOW_REGISTER:
            case Enterprise_WebsiteRestriction_Model_Mode::ALLOW_LOGIN:
                if (!$dispatchResult->getData('customer_logged_in') && !Mage::helper('customer')->isLoggedIn()) {
                    $redirectUrl = false;
                    $allowedNode = Mage::getConfig()
                        ->getNode(Enterprise_WebsiteRestriction_Helper_Data::XML_NODE_RESTRICTION_ALLOWED_GENERIC);
                    $allowedActionNames = $allowedNode ? array_keys($allowedNode->asArray()) : [];
                    if (Mage::helper('customer')->isRegistrationAllowed()) {
                        $registerNode = Mage::getConfig()
                            ->getNode(Enterprise_WebsiteRestriction_Helper_Data::XML_NODE_RESTRICTION_ALLOWED_REGISTER);
                        if ($registerNode) {
                            foreach (array_keys($registerNode->asArray()) as $fullActionName) {
                                $allowedActionNames[] = $fullActionName;
                            }
                        }
                    }

                    $restrictionRedirectCode = (int) Mage::getStoreConfig(
                        Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_HTTP_REDIRECT,
                    );
                    $fullActionName = $controller->getFullActionName();
                    if ($restrictionRedirectCode === Enterprise_WebsiteRestriction_Model_Mode::HTTP_302_LANDING) {
                        $cmsPageViewAction = 'cms_page_view';
                        $allowedActionNames[] = $cmsPageViewAction;
                        $pageIdentifier = (string) Mage::getStoreConfig(
                            Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_LANDING_PAGE,
                        );
                        if (!in_array($fullActionName, $allowedActionNames, true)
                            || ($fullActionName === $cmsPageViewAction
                                && $request->getAlias('rewrite_request_path') !== $pageIdentifier)
                        ) {
                            $redirectUrl = Mage::getUrl('', ['_direct' => $pageIdentifier]);
                        }
                    } elseif (!in_array($fullActionName, $allowedActionNames, true)) {
                        $redirectUrl = Mage::getUrl('customer/account/login');
                    }

                    if ($redirectUrl) {
                        $response->setRedirect($redirectUrl);
                        $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
                    }
                    if (Mage::getStoreConfigFlag(
                        Mage_Customer_Helper_Data::XML_PATH_CUSTOMER_LOGIN_REDIRECT_TO_DASHBOARD,
                    )) {
                        $afterLoginUrl = Mage::helper('customer')->getDashboardUrl();
                    } else {
                        $afterLoginUrl = Mage::getUrl();
                    }
                    Mage::getSingleton('core/session')->setWebsiteRestrictionAfterLoginUrl($afterLoginUrl);
                } elseif (Mage::getSingleton('core/session')->hasWebsiteRestrictionAfterLoginUrl()) {
                    $response->setRedirect(
                        Mage::getSingleton('core/session')->getWebsiteRestrictionAfterLoginUrl(true),
                    );
                    $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
                }
                break;
        }
    }

    /**
     * Disallow customer registration when restriction mode does not allow it
     */
    #[Maho\Config\Observer('customer_registration_is_allowed', area: 'frontend', type: 'singleton', id: 'enterprise_websiterestriction_restrict_registration')]
    public function restrictCustomersRegistration(Maho\Event\Observer $observer): void
    {
        $result = $observer->getEvent()?->getResult();
        if (!$result instanceof Maho\DataObject) {
            return;
        }
        if (!Mage::app()->getStore()->isAdmin() && $result->getData('is_allowed')) {
            $restrictionMode = (int) Mage::getStoreConfig(
                Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_MODE,
            );
            $result->setData(
                'is_allowed',
                (!Mage::helper('enterprise_websiterestriction')->getIsRestrictionEnabled())
                || ($restrictionMode === Enterprise_WebsiteRestriction_Model_Mode::ALLOW_REGISTER),
            );
        }
    }

    /**
     * Add private sales layout update when in login-only/register mode
     */
    #[Maho\Config\Observer('controller_action_layout_load_before', area: 'frontend', type: 'singleton', id: 'enterprise_websiterestriction_private_sales_layout')]
    public function addPrivateSalesLayoutUpdate(Maho\Event\Observer $observer): void
    {
        $mode = (int) Mage::getStoreConfig(Enterprise_WebsiteRestriction_Helper_Data::XML_PATH_RESTRICTION_MODE);
        if (!in_array($mode, [
            Enterprise_WebsiteRestriction_Model_Mode::ALLOW_REGISTER,
            Enterprise_WebsiteRestriction_Model_Mode::ALLOW_LOGIN,
        ], true)) {
            return;
        }
        $layout = $observer->getEvent()?->getLayout();
        if ($layout instanceof Mage_Core_Model_Layout) {
            $layout->getUpdate()?->addHandle('restriction_privatesales_mode');
        }
    }
}
