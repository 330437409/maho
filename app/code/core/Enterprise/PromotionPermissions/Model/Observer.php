<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_PromotionPermissions
 */

declare(strict_types=1);

/**
 * Promotion Permissions Observer
 */
class Enterprise_PromotionPermissions_Model_Observer
{
    /**
     * Handle adminhtml_block_html_before event
     */
    #[Maho\Config\Observer('adminhtml_block_html_before', area: 'adminhtml', type: 'singleton', id: 'enterprise_promotionpermissions_adminhtml_block')]
    public function adminhtmlBlockHtmlBefore(Maho\Event\Observer $observer): void
    {
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Core_Block_Abstract) {
            return;
        }

        $canEditCatalogRules = Mage::helper('enterprise_promotionpermissions')->getCanAdminEditCatalogRules();
        $canEditSalesRules = Mage::helper('enterprise_promotionpermissions')->getCanAdminEditSalesRules();

        switch ($block->getNameInLayout()) {
            case 'promo_catalog':
                if (!$canEditCatalogRules && $block instanceof Mage_Adminhtml_Block_Widget_Container) {
                    $block->removeButton('add');
                    $block->removeButton('apply_rules');
                }
                break;
            case 'promo_catalog_edit':
                if (!$canEditCatalogRules && $block instanceof Mage_Adminhtml_Block_Widget_Container) {
                    $block->removeButton('delete');
                    $block->removeButton('save');
                    $block->removeButton('save_and_continue_edit');
                    $block->removeButton('save_apply');
                    $block->removeButton('reset');
                }
                break;
            case 'promo_catalog_edit_tab_main':
            case 'promo_catalog_edit_tab_actions':
            case 'promo_catalog_edit_tab_conditions':
                if (!$canEditCatalogRules && $block instanceof Mage_Adminhtml_Block_Widget_Form) {
                    $block->getForm()?->setReadonly(true, true);
                }
                break;
            case 'promo_quote':
                if (!$canEditSalesRules && $block instanceof Mage_Adminhtml_Block_Widget_Container) {
                    $block->removeButton('add');
                }
                break;
            case 'promo_quote_edit':
                if (!$canEditSalesRules && $block instanceof Mage_Adminhtml_Block_Widget_Container) {
                    $block->removeButton('delete');
                    $block->removeButton('save');
                    $block->removeButton('save_and_continue_edit');
                    $block->removeButton('reset');
                }
                break;
            case 'promo_quote_edit_tab_main':
                if (!$canEditSalesRules && $block instanceof Mage_Adminhtml_Block_Widget_Form) {
                    $block->unsetChild('form_after');
                    $block->getForm()?->setReadonly(true, true);
                }
                break;
            case 'promo_quote_edit_tab_actions':
            case 'promo_quote_edit_tab_conditions':
            case 'promo_quote_edit_tab_labels':
                if (!$canEditSalesRules && $block instanceof Mage_Adminhtml_Block_Widget_Form) {
                    $block->getForm()?->setReadonly(true, true);
                }
                break;
        }
    }

    /**
     * Handle controller_action_predispatch event
     */
    #[Maho\Config\Observer('controller_action_predispatch', area: 'adminhtml', type: 'singleton', id: 'enterprise_promotionpermissions_predispatch')]
    public function controllerActionPredispatch(Maho\Event\Observer $observer): void
    {
        $controllerAction = $observer->getControllerAction();
        if (!$controllerAction instanceof Mage_Core_Controller_Varien_Action) {
            return;
        }

        $request = $controllerAction->getRequest();
        if (!$request) {
            return;
        }

        $controllerActionName = strtolower((string) $request->getActionName());
        $forbiddenActionNames = ['new', 'applyrules', 'save', 'delete', 'run'];
        if (!in_array($controllerActionName, $forbiddenActionNames, true)) {
            return;
        }

        $canEditCatalogRules = Mage::helper('enterprise_promotionpermissions')->getCanAdminEditCatalogRules();
        $canEditSalesRules = Mage::helper('enterprise_promotionpermissions')->getCanAdminEditSalesRules();

        if ((!$canEditSalesRules && $controllerAction instanceof Mage_Adminhtml_Promo_QuoteController)
            || (!$canEditCatalogRules && $controllerAction instanceof Mage_Adminhtml_Promo_CatalogController)
        ) {
            $this->forwardToDenied($request);
        }
    }

    /**
     * Forward current request to the admin denied action
     */
    protected function forwardToDenied(Mage_Core_Controller_Request_Http $request): void
    {
        if ($request->getActionName() === 'denied') {
            return;
        }

        $request->initForward();
        $request->setActionName('denied')->setDispatched(false);
    }
}
