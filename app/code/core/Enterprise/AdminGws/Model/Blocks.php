<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Blocks limiter
 */
class Enterprise_AdminGws_Model_Blocks extends Enterprise_AdminGws_Model_Observer_Abstract
{
    private const string CMS_SCOPE_PREFIX_WEBSITE = 'website_';
    private const string CMS_SCOPE_PREFIX_STORE = 'store_';

    /**
     * Add product owner column, remove restricted attribute columns and keep owner data selected.
     */
    #[Maho\Config\Observer(
        'adminhtml_block_widget_grid_prepare_columns_after',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_product_grid_columns',
    )]
    public function prepareProductGridColumns(Maho\Event\Observer $observer): void
    {
        $grid = $observer->getEvent()?->getGrid();
        if (!$grid instanceof Mage_Adminhtml_Block_Widget_Grid) {
            return;
        }

        // Core grids join some product attributes (status, visibility, price, name) even when the
        // corresponding columns are later removed, so expose attributes only while the grid builds.
        $config = Mage::getSingleton('eav/config');
        if ($config instanceof Enterprise_AdminGws_Model_Eav_Config) {
            $config->setCatalogAttributeFilterBypass(true);
        }

        if (!$grid instanceof Mage_Adminhtml_Block_Catalog_Product_Grid) {
            return;
        }
        $restrictedCodes = $this->_role->getRestrictedProductAttributeCodes();
        if ($restrictedCodes !== []) {
            $columnMap = ['custom_name' => 'name'];
            foreach ($grid->getColumns() as $columnId => $column) {
                $attributeCode = $columnMap[$columnId] ?? (string) $columnId;
                if (in_array($attributeCode, $restrictedCodes, true)) {
                    $grid->removeColumn((string) $columnId);
                }
            }
        }

        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data) {
            return;
        }
        $ownerCode = Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE;
        if (!$helper->isProductOwnerAllowed()) {
            if ($grid->getColumn($ownerCode)) {
                $grid->removeColumn($ownerCode);
            }
            return;
        }
        if ($helper->getProductAttributeIdByCode($ownerCode) === null
            || $grid->getColumn($ownerCode)
        ) {
            return;
        }
        $grid->addColumnAfter(
            Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE,
            [
                'header' => Mage::helper('enterprise_admingws')->__('Product Owner'),
                'index' => Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE,
                'type' => 'options',
                'options' => $helper->getAdminUserNames(),
                'sortable' => false,
                'filter_index' => Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE,
            ],
            'status',
        );
    }

    /**
     * Restore normal product attribute filtering after a grid collection has been prepared.
     */
    #[Maho\Config\Observer(
        'adminhtml_block_widget_grid_prepare_collection_after',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_reset_grid_attribute_filter_bypass',
    )]
    public function resetGridAttributeFilterBypass(Maho\Event\Observer $observer): void
    {
        if (!$observer->getEvent()?->getGrid() instanceof Mage_Adminhtml_Block_Widget_Grid) {
            return;
        }
        $config = Mage::getSingleton('eav/config');
        if ($config instanceof Enterprise_AdminGws_Model_Eav_Config) {
            $config->setCatalogAttributeFilterBypass(false);
        }
    }

    /**
     * Remove the product owner field from product forms when the ACL resource is denied.
     */
    #[Maho\Config\Observer(
        'adminhtml_catalog_product_edit_prepare_form',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_product_form_owner_acl',
    )]
    public function removeProductOwnerFormField(Maho\Event\Observer $observer): void
    {
        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data || $helper->isProductOwnerAllowed()) {
            return;
        }
        $form = $observer->getEvent()?->getForm();
        if ($form instanceof Maho\Data\Form) {
            $ownerCode = Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE;
            foreach ($form->getElements() as $element) {
                if (is_callable([$element, 'removeField'])) {
                    $element->removeField($ownerCode);
                }
            }
            $form->removeField($ownerCode);
        }
    }

    /**
     * Apply AdminGws operation-level ACL resources to admin blocks for every role scope.
     */
    #[Maho\Config\Observer(
        'adminhtml_block_html_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_restrict_acl_blocks',
    )]
    public function restrictAclBlocks(Maho\Event\Observer $observer): void
    {
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Core_Block_Abstract) {
            return;
        }
        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data) {
            return;
        }
        if ($block instanceof Mage_Adminhtml_Block_Catalog_Product) {
            if (!$helper->canSaveProducts() || !$helper->hasAllowedProductAttributeSets()) {
                $block->removeButton('add_new');
            }
        } elseif ($block instanceof Mage_Adminhtml_Block_Catalog_Product_Edit) {
            if (!$helper->canSaveProducts()) {
                $block->unsetChild('save_button');
                $block->unsetChild('save_and_edit_button');
                $block->unsetChild('duplicate_button');
            }
            if (!$helper->canDeleteProducts()) {
                $block->unsetChild('delete_button');
            }
        } elseif ($block instanceof Mage_Adminhtml_Block_Catalog_Category_Edit_Form) {
            $category = $block->getCategory();
            if (!$helper->canCreateCategories()
                && $category instanceof Maho\DataObject
                && !$category->getId()
            ) {
                $block->unsetChild('save_button');
                $block->unsetChild('reset_button');
            }
            if (!$helper->canDeleteCategories()) {
                $block->unsetChild('delete_button');
            }
        } elseif ($block instanceof Mage_Adminhtml_Block_Customer) {
            if (!$helper->canSaveCustomers()) {
                $block->removeButton('add');
            }
        } elseif ($block instanceof Mage_Adminhtml_Block_Customer_Edit) {
            if (!$helper->canSaveCustomers()) {
                $block->removeButton('save');
                $block->removeButton('save_and_continue');
            }
            if (!$helper->canDeleteCustomers()) {
                $block->removeButton('delete');
            }
        } elseif ($block instanceof Mage_Adminhtml_Block_Customer_Grid) {
            $massAction = $block->getChild('massaction');
            if ($massAction instanceof Mage_Adminhtml_Block_Widget_Grid_Massaction_Abstract) {
                if (!$helper->canDeleteCustomers()) {
                    $massAction->removeItem(Mage_Adminhtml_Block_Widget_Grid_Massaction_Abstract::DELETE);
                }
                if (!$helper->canSaveCustomers()) {
                    $massAction->removeItem(Mage_Adminhtml_Block_Widget_Grid_Massaction_Abstract::NEWSLETTER_SUBSCRIBE);
                    $massAction->removeItem(Mage_Adminhtml_Block_Widget_Grid_Massaction_Abstract::NEWSLETTER_UNSUBSCRIBE);
                    $massAction->removeItem(Mage_Adminhtml_Block_Widget_Grid_Massaction_Abstract::ASSIGN_GROUP);
                }
            }
        } elseif ($block instanceof Mage_Adminhtml_Block_Widget_Form_Container
            || $block instanceof Mage_Adminhtml_Block_Widget_Container
        ) {
            $this->_removeRestrictedRuleButtons($block, $helper);
        }
    }

    /**
     * Remove save/delete controls from rules whose conditions use attributes the role cannot access.
     */
    private function _removeRestrictedRuleButtons(
        Mage_Core_Block_Abstract $block,
        Enterprise_AdminGws_Helper_Data $helper,
    ): void {
        $request = $block->getRequest();
        if (!$request || !is_callable([$block, 'removeButton'])) {
            return;
        }
        $controllerName = (string) $request->getControllerName();
        $registryKey = match ($controllerName) {
            'promo_catalog' => 'current_promo_catalog_rule',
            'promo_quote' => 'current_promo_quote_rule',
            'reminder' => 'current_reminder_rule',
            'customersegment', 'customersegmentation_index' => 'current_customer_segment',
            default => null,
        };
        if ($registryKey === null) {
            return;
        }
        $model = Mage::registry($registryKey);
        if (!$model instanceof Mage_Rule_Model_Abstract || $helper->isRuleAllowedForRole($model)) {
            return;
        }
        foreach ([
            'save',
            'saveandcontinue',
            'save_and_continue_edit',
            'save_apply',
            'run_now',
            'match_customers',
            'delete',
        ] as $buttonName) {
            $block->removeButton($buttonName);
        }
    }

    /**
     * Check whether category can be moved
     */
    #[Maho\Config\Observer(
        'adminhtml_catalog_category_tree_is_moveable',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_catalog_category_is_moveable',
    )]
    public function catalogCategoryIsMoveable(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) { // because observer is passed through directly
            return;
        }
        $options = $observer->getEvent()?->getOptions();
        if (!$options instanceof Maho\DataObject) {
            return;
        }
        $category = $options->getCategory();
        if (!$category instanceof Maho\DataObject) {
            return;
        }
        if (!$this->_role->hasExclusiveCategoryAccess((string) $category->getData('path'))) {
            $options->setData('is_moveable', false);
        }
    }

    /**
     * Check whether sub category can be added
     */
    #[Maho\Config\Observer(
        'adminhtml_catalog_category_tree_can_add_sub_category',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_catalog_category_can_add_sub',
    )]
    public function catalogCategoryCanBeAdded(Maho\Event\Observer $observer): void
    {
        $category = $observer->getEvent()?->getCategory();
        $options = $observer->getEvent()?->getOptions();
        if (!$category instanceof Maho\DataObject || !$options instanceof Maho\DataObject) {
            return;
        }
        $helper = Mage::helper('enterprise_admingws');
        if ($helper instanceof Enterprise_AdminGws_Helper_Data && !$helper->canCreateCategories()) {
            $options->setData('is_allow', false);
            return;
        }
        if ($this->_role->getIsAll()) {
            $options->setData('is_allow', true);
            return;
        }
        $categoryPath = (string) $category->getData('path');
        $options->setData(
            'is_allow',
            $this->_role->hasExclusiveCategoryAccess($categoryPath),
        );
    }

    /**
     * Check whether root category can be added
     * Note: only user with full access can add root categories
     */
    #[Maho\Config\Observer(
        'adminhtml_catalog_category_tree_can_add_root_category',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_catalog_category_can_add_root',
    )]
    public function catalogRootCategoryCanBeAdded(Maho\Event\Observer $observer): void
    {
        $options = $observer->getEvent()?->getOptions();
        if (!$options instanceof Maho\DataObject) {
            return;
        }
        $helper = Mage::helper('enterprise_admingws');
        if ($helper instanceof Enterprise_AdminGws_Helper_Data && !$helper->canCreateCategories()) {
            $options->setData('is_allow', false);
            return;
        }
        if ($this->_role->getIsAll()) {
            return;
        }

        //if user has website or store restrictions he can't add root category
        $options->setData('is_allow', false);
    }

    /**
     * Restrict customer grid container
     */
    public function widgetCustomerGridContainer(Maho\Event\Observer $observer): void
    {
        $block = $this->getEventBlock($observer);
        if (!$block) {
            return;
        }
        if (!$this->_role->getWebsiteIds()) {
            $block->removeButton('add');
        }
    }

    /**
     * Restrict system stores page container
     */
    public function widgetManageStores(Maho\Event\Observer $observer): void
    {
        $block = $this->getEventBlock($observer);
        if (!$block) {
            return;
        }
        $block->removeButton('add');
        if (!$this->_role->getWebsiteIds()) {
            $block->removeButton('add_group');
            $block->removeButton('add_store');
        }
    }

    /**
     * Restrict product grid container
     */
    public function widgetProductGridContainer(Maho\Event\Observer $observer): void
    {
        $block = $this->getEventBlock($observer);
        if (!$block) {
            return;
        }
        if (!$this->_role->getWebsiteIds()) {
            $block->removeButton('add_new');
        }
    }

    /**
     * Restrict event grid container
     */
    public function widgetCatalogEventGridContainer(Maho\Event\Observer $observer): void
    {
        $block = $this->getEventBlock($observer);
        if (!$block) {
            return;
        }
        if (!$this->_role->getWebsiteIds()) {
            $block->removeButton('add');
        }
    }

    /**
     * Remove product attribute add button
     */
    public function removeCatalogProductAttributeAddButton(Maho\Event\Observer $observer): void
    {
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('add');
        }
    }

    /**
     * Remove product attribute save buttons
     */
    public function removeCatalogProductAttributeButtons(Maho\Event\Observer $observer): void
    {
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('save')
                ->removeButton('save_and_edit_button')
                ->removeButton('delete');
        }
    }

    /**
     * Disable fields in tab "Main" of edit product attribute form
     */
    public function disableCatalogProductAttributeEditTabMainFields(Maho\Event\Observer $observer): void
    {
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Adminhtml_Block_Widget_Form) {
            return;
        }
        $form = $block->getForm();
        if (!$form) {
            return;
        }
        foreach ($form->getElements() as $element) {
            if ($element->getType() === 'fieldset') {
                foreach ($element->getElements() as $field) {
                    $field->setReadonly(true);
                    $field->setDisabled(true);
                }
            }
        }
    }

    /**
     * Disable fields in tab "Manage Label / Options" of edit product attribute form
     */
    public function disableCatalogProductAttributeEditTabOptionsFields(Maho\Event\Observer $observer): void
    {
        $block = $observer->getEvent()?->getBlock();
        $block?->setData('read_only', true);
    }

    /**
     * Remove product attribute create button on product edit page
     */
    #[Maho\Config\Observer(
        'adminhtml_catalog_product_edit_tab_attributes_create_html_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_disallow_create_attribute_button',
    )]
    public function disallowCreateAttributeButtonDisplay(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) { // because observer is passed through directly
            return;
        }

        $block = $observer->getEvent()?->getBlock();
        $block?->setData('can_show', false);
    }

    /**
     * Remove attribute set management buttons on attribute set edit page
     */
    #[Maho\Config\Observer(
        'adminhtml_catalog_product_attribute_set_main_html_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_remove_attribute_set_controls',
    )]
    public function removeAttributeSetControls(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) { // because observer is passed through directly
            return;
        }

        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Core_Block_Abstract) {
            return;
        }

        $block->unsetChild('add_group_button');
        $block->unsetChild('delete_group_button');
        $block->unsetChild('save_button');
        $block->unsetChild('delete_button');
        $block->unsetChild('rename_button');

        $block->setData('is_read_only', true);
    }

    /**
     * Remove attribute set creation button on attribute set listing page
     */
    #[Maho\Config\Observer(
        'adminhtml_catalog_product_attribute_set_toolbar_main_html_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_remove_add_attribute_set_button',
    )]
    public function removeAddNewAttributeSetButton(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) { // because observer is passed through directly
            return;
        }

        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Core_Block_Abstract) {
            $block->unsetChild('addButton');
        }
    }

    /**
     * Remove customer attribute creation button from grid container
     */
    public function removeAddNewCustomerAttributeButton(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) { // because observer is passed through directly
            return;
        }
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('add');
        }
    }

    /**
     * Remove customer attribute deletion button from form container
     */
    public function removeDeleteCustomerAttributeButton(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) { // because observer is passed through directly
            return;
        }
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('delete');
        }
    }

    /**
     * Remove edit buttons on catalog events page and catalog event edit page
     */
    public function widgetCatalogEventCategoryEditButtons(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) { // because observer is passed through directly
            return;
        }
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Adminhtml_Block_Catalog_Category_Edit_Form) {
            return;
        }
        $category = $block->getCategory();
        if ($category && $this->_role->hasExclusiveCategoryAccess((string) $category->getPath())) {
            return;
        }

        $block->removeAdditionalButton('add_event')
            ->removeAdditionalButton('edit_event');
    }

    /**
     * Disables "Display Countdown Ticker On" checkboxes if user have not enough rights
     */
    public function restrictCatalogEventEditForm(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) {
            return;
        }
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Enterprise_CatalogEvent_Block_Adminhtml_Event_Edit_Form) {
            return;
        }
        $event = $block->getEvent();
        if (!$event) {
            return;
        }
        $setDisabled = false;
        if (!$this->_role->getIsWebsiteLevel()) {
            $setDisabled = true;
        } else {
            $categoryId = (int) $event->getData('category_id');
            $categoryResource = Mage::getResourceModel('catalog/category');
            $path = $categoryResource instanceof Mage_Catalog_Model_Resource_Category
                ? (string) $categoryResource->getCategoryPathById($categoryId)
                : '';
            if (!$this->_role->hasExclusiveCategoryAccess($path)) {
                $setDisabled = true;
            }
        }
        if ($setDisabled) {
            $form = $block->getForm();
            $element = $form?->getElement('display_state_array');
            if ($element) {
                $element->setData('disabled', [
                    Enterprise_CatalogEvent_Model_Event::DISPLAY_CATEGORY_PAGE,
                    Enterprise_CatalogEvent_Model_Event::DISPLAY_PRODUCT_PAGE,
                ]);
            }
        }
    }

    /**
     * Set required Subscribers From field in newsletter queue form
     */
    public function setIsRequiredSubscribersFromFieldForNewsletterQueueForm(Maho\Event\Observer $observer): void
    {
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Adminhtml_Block_Widget_Form) {
            return;
        }
        $form = $block->getForm();
        $element = $form?->getElement('stores');
        if ($element) {
            $element->setRequired(true)->addClass('required-entry');
        }
    }

    /**
     * Set websites readonly flag for store-level users on mass update attributes
     */
    public function catalogProductMassUpdateWebsites(Maho\Event\Observer $observer): void
    {
        $block = $observer->getEvent()?->getBlock();
        $block?->setData('websites_readonly', !$this->_role->getIsWebsiteLevel());
    }

    /**
     * Remove 'delete' button for store-level roles on Catalog Product page
     */
    public function catalogProductPrepareMassaction(Maho\Event\Observer $observer): static
    {
        if ($this->_role->getIsStoreLevel()) {
            $block = $observer->getEvent()?->getBlock();
            if ($block instanceof Mage_Adminhtml_Block_Widget_Grid) {
                $massBlock = $block->getMassactionBlock();
                $massBlock->removeItem('delete');
            }
        }

        return $this;
    }

    /**
     * Remove control buttons if user does not have exclusive access to current model
     *
     * @param list<string> $buttons
     */
    private function _removeButtons(Maho\Event\Observer $observer, string $registryKey, array $buttons = []): static
    {
        $model = Mage::registry($registryKey);
        if ($model instanceof Maho\DataObject) {
            $storeIds = $model->getData('store_id');
            if ($model->getId() && !$this->_role->hasExclusiveStoreAccess((array) $storeIds)) {
                $block = $this->getEventBlock($observer);
                if ($block) {
                    foreach ($buttons as $buttonName) {
                        $block->removeButton($buttonName);
                    }
                }
            }
        }
        return $this;
    }

    /**
     * Remove control buttons if user does not have exclusive access to current page
     */
    public function removeCmsPageButtons(Maho\Event\Observer $observer): static
    {
        return $this->_removeButtons($observer, 'cms_page', ['save', 'saveandcontinue', 'delete']);
    }

    /**
     * Remove control buttons if user does not have exclusive access to current block
     */
    public function removeCmsBlockButtons(Maho\Event\Observer $observer): static
    {
        return $this->_removeButtons($observer, 'cms_block', ['save', 'saveandcontinue', 'delete']);
    }

    /**
     * Remove control buttons if user does not have exclusive access to current poll
     */
    public function removePollButtons(Maho\Event\Observer $observer): static
    {
        return $this->_removeButtons($observer, 'poll_data', ['save', 'delete']);
    }

    /**
     * Remove control buttons if user does not have exclusive access to current reward rate
     */
    public function removeRewardRateButtons(Maho\Event\Observer $observer): static
    {
        $model = Mage::registry('current_reward_rate');
        if ($model instanceof Maho\DataObject
            && $model->getId()
            && !in_array($model->getWebsiteId(), $this->_role->getWebsiteIds())
        ) {
            $block = $this->getEventBlock($observer);
            if ($block) {
                foreach (['save', 'delete'] as $buttonName) {
                    $block->removeButton($buttonName);
                }
            }
        }
        return $this;
    }

    /**
     * Remove control buttons if user does not have exclusive access to current tag
     */
    public function removeTagButtons(Maho\Event\Observer $observer): static
    {
        $model = Mage::registry('current_tag');
        if ($model instanceof Mage_Tag_Model_Tag && $model->getId()) {
            $storeIds = array_filter((array) $model->getVisibleInStoreIds(), static fn(mixed $value): bool => (bool) $value);
            if (!$this->_role->hasExclusiveStoreAccess($storeIds)) {
                $block = $this->getEventBlock($observer);
                if ($block) {
                    $block->removeButton('save');
                    $block->removeButton('save_and_edit_button');
                    $block->removeButton('delete');
                }
            }
        }

        return $this;
    }

    /**
     * Remove fetch button if user doesn't have exclusive access to order
     */
    public function removeSalesTransactionControlButtons(Maho\Event\Observer $observer): static
    {
        $model = Mage::registry('current_transaction');
        if ($model instanceof Mage_Sales_Model_Order_Payment_Transaction) {
            $websiteId = $model->getOrderWebsiteId();
            if (!$this->_role->hasWebsiteAccess($websiteId, true)) {
                $block = $this->getEventBlock($observer);
                if ($block) {
                    $block->removeButton('fetch');
                }
            }
        }
        return $this;
    }

    /**
     * Disable fields in edit form if user does not have exclusive access to current tag
     */
    public function disableTagEditFormFields(Maho\Event\Observer $observer): static
    {
        $model = Mage::registry('current_tag');
        if ($model instanceof Mage_Tag_Model_Tag && $model->getId()) {
            $storeIds = array_filter((array) $model->getVisibleInStoreIds(), static fn(mixed $value): bool => (bool) $value);
            if (!$this->_role->hasExclusiveStoreAccess($storeIds)) {
                $block = $observer->getEvent()?->getBlock();
                if ($block instanceof Mage_Adminhtml_Block_Widget_Form) {
                    $fieldset = $block->getForm()?->getElement('base_fieldset');
                    if ($fieldset) {
                        $elements = $fieldset->getElements();
                        foreach (['name', 'status', 'base_popularity'] as $elementId) {
                            $elements->searchById($elementId)?->setReadonly(true, true);
                        }
                    }
                }
            }
        }
        return $this;
    }

    /**
     * Remove buttons from staging grid for all GWS limited users
     */
    public function removeStagingGridButtons(Maho\Event\Observer $observer): static
    {
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('add');
        }

        return $this;
    }

    /**
     * Remove buttons from staging edit form for all GWS limited users
     */
    public function removeStagingEditButtons(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Core_Block_Abstract) {
            $block->unsetChild('merge_button')
                ->unsetChild('save_button')
                ->unsetChild('reset_status_button')
                ->unsetChild('unschedule_button')
                ->unsetChild('create_button');
        }

        return $this;
    }

    /**
     * Remove grid actions in staging grid for all GWS limited users
     */
    public function removeStagingGridActions(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Adminhtml_Block_Widget_Grid) {
            $block->setMassactionIdField('');
            $column = $block->getColumn('action');
            if ($column) {
                $column->setActions([]);
            }
        }

        return $this;
    }

    /**
     * Remove grid actions in backup grid for all GWS limited users
     */
    public function removeStagingBackupGridActions(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Adminhtml_Block_Widget_Grid) {
            $block->setMassactionIdField('');
            $column = $block->getColumn('action');
            if ($column) {
                $column->setActions([]);
            }
        }

        return $this;
    }

    /**
     * Remove buttons from backup edit form for all GWS limited users
     */
    public function removeStagingBackupEditButtons(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Core_Block_Abstract) {
            $block->unsetChild('rollback_button')
                ->unsetChild('delete_button');
        }

        return $this;
    }

    /**
     * Remove buttons from gift wrapping edit form for all GWS limited users
     */
    public function removeGiftWrappingEditButtons(Maho\Event\Observer $observer): static
    {
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('delete');
        }
        return $this;
    }

    /**
     * Remove 'delete' action from Gift Wrapping grid for all GWS limited users
     */
    public function removeGiftWrappingForbiddenMassactions(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Adminhtml_Block_Widget_Grid) {
            $block->getMassactionBlock()->removeItem('delete');
        }
        return $this;
    }

    /**
     * Remove buttons from rating edit form (in Manage Ratings) for all GWS limited users
     */
    public function removeRatingEditButtons(Maho\Event\Observer $observer): static
    {
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('delete');
        }
        return $this;
    }

    /**
     * Remove action column and massaction functionality
     * from grid for users with limited permissions.
     */
    public function removeProcessListButtons(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Adminhtml_Block_Widget_Grid) {
            $block->setMassactionIdField('');
            $column = $block->getColumn('action');
            if ($column) {
                $column->setActions([]);
            }
        }

        return $this;
    }

    /**
     * Remove buttons for save and reindex on process edit page.
     */
    public function removeProcessEditButtons(Maho\Event\Observer $observer): static
    {
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('save')->removeButton('reindex');
        }

        return $this;
    }

    /**
     * Removing not allowed massactions for user with store level permissions.
     */
    public function removeNotAllowedMassactionsForOrders(Maho\Event\Observer $observer): static
    {
        if ($this->_role->getIsWebsiteLevel() || !$this->_role->getLimitOrders()) {
            return $this;
        }
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Adminhtml_Block_Widget_Grid) {
            $block->getMassactionBlock()
                ->removeItem('cancel_order')
                ->removeItem('hold_order')
                ->removeItem('unhold_order');
        }

        return $this;
    }

    /**
     * Removing buttons from revision edit page which can't be used
     * by users with limited permissions
     */
    public function removeRevisionEditButtons(Maho\Event\Observer $observer): void
    {
        $model = Mage::registry('cms_page');
        if ($model instanceof Mage_Cms_Model_Page && $model->getId()) {
            $resource = Mage::getResourceSingleton('cms/page');
            if (!$resource instanceof Mage_Cms_Model_Resource_Page) {
                return;
            }
            $storeIds = $resource->lookupStoreIds((int) $model->getId());
            if (!$this->_role->hasExclusiveStoreAccess($storeIds)) {
                $block = $this->getEventBlock($observer);
                if ($block) {
                    $block->removeButton('publish')->removeButton('save_publish');
                }
            }
        }
    }

    /**
     * Removing publish button from preview screen to disallow
     * publishing for users with limited permissions
     */
    public function removePreviewPublishButton(Maho\Event\Observer $observer): void
    {
        $model = Mage::registry('cms_page');
        if ($model instanceof Mage_Cms_Model_Page && $model->getId()) {
            $resource = Mage::getResourceSingleton('cms/page');
            if (!$resource instanceof Mage_Cms_Model_Resource_Page) {
                return;
            }
            $storeIds = $resource->lookupStoreIds((int) $model->getId());
            if (!$this->_role->hasExclusiveStoreAccess($storeIds)) {
                $block = $this->getEventBlock($observer);
                if ($block) {
                    $block->removeButton('publish');
                }
            }
        }
    }

    /**
     * Remove massactions for limited user
     */
    public function removeTagGridActions(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Adminhtml_Block_Widget_Grid) {
            $block->getMassactionBlock()->removeItem('delete');
        }

        return $this;
    }

    /**
     * Remove control buttons for website-level roles on Manage Gift Card Accounts page
     */
    public function removeGiftCardAccountAddButton(Maho\Event\Observer $observer): void
    {
        if (!$this->_role->hasManageableGiftcardWebsites()) {
            $block = $this->getEventBlock($observer);
            if ($block) {
                $block->removeButton('add');
            }
        }
    }

    /**
     * Remove control buttons for website-level roles on Gift Card Account Edit page
     */
    public function removeGiftCardAccountControlButtons(Maho\Event\Observer $observer): void
    {
        $restricted = !$this->_role->hasManageableGiftcardWebsites();
        if (!$restricted) {
            $model = Mage::registry('current_giftcard');
            if ($model instanceof Maho\DataObject && $model->getId() && is_callable([$model, 'getWebsiteIds'])) {
                $websiteIds = $model->getWebsiteIds();
                if (is_array($websiteIds)
                    && !$this->_role->canManageGiftcardWebsites($websiteIds)
                ) {
                    $restricted = true;
                }
            }
        }
        if ($restricted) {
            $block = $this->getEventBlock($observer);
            if ($block) {
                foreach (['delete', 'save', 'saveandcontinue', 'send', 'send_email', 'print_pdf'] as $buttonName) {
                    $block->removeButton($buttonName);
                }
            }
        }
    }

    /**
     * Hide default store option and limit switcher to the role's allowed stores.
     */
    public function restrictStoreSwitcher(Maho\Event\Observer $observer): void
    {
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Adminhtml_Block_Store_Switcher) {
            return;
        }
        $block->hasDefaultOption(false);
        $allowedStoreIds = array_values(array_filter(
            array_map(intval(...), $this->_role->getStoreIds()),
            static fn(int $storeId): bool => $storeId > 0,
        ));
        if ($allowedStoreIds === []) {
            return;
        }
        $existing = $block->getStoreIds();
        $block->setStoreIds($existing === null
            ? $allowedStoreIds
            : array_values(array_intersect($existing, $allowedStoreIds)));
    }

    /**
     * Remove blog post edit buttons when the role lacks exclusive access to the post stores.
     */
    public function removeBlogPostButtons(Maho\Event\Observer $observer): static
    {
        return $this->_removeBlogButtons($observer, 'blog_post', ['save', 'saveandcontinue', 'delete']);
    }

    /**
     * Remove blog category edit buttons when the role lacks exclusive access to the category stores.
     */
    public function removeBlogCategoryButtons(Maho\Event\Observer $observer): static
    {
        return $this->_removeBlogButtons($observer, 'blog_category', ['save', 'saveandcontinue', 'delete']);
    }

    /**
     * @param list<string> $buttons
     */
    private function _removeBlogButtons(Maho\Event\Observer $observer, string $registryKey, array $buttons): static
    {
        $model = Mage::registry($registryKey);
        if (!$model instanceof Maho\DataObject || !$model->getId() || !is_callable([$model, 'getStores'])) {
            return $this;
        }
        $stores = $model->getStores();
        if (!is_array($stores)) {
            $stores = [];
        }
        if ($this->_role->hasExclusiveStoreAccess(array_map(intval(...), $stores))) {
            return $this;
        }
        $block = $this->getEventBlock($observer);
        if ($block) {
            foreach ($buttons as $buttonName) {
                $block->removeButton($buttonName);
            }
        }
        return $this;
    }

    /**
     * Remove control buttons for limited user on Manage Currency Rates
     */
    public function removeManageCurrencyRatesButtons(Maho\Event\Observer $observer): void
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Core_Block_Abstract) {
            $block->unsetChild('save_button')
                ->unsetChild('import_button')
                ->unsetChild('import_services');
        }
    }

    /**
     * Remove Transactional Emails edit page control buttons for limited user
     */
    public function removeTransactionalEmailsEditButtons(Maho\Event\Observer $observer): void
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Core_Block_Abstract) {
            $block->unsetChild('save_button')
                ->unsetChild('delete_button');
        }
    }

    /**
     * Remove buttons from transactional email template grid for all GWS limited users
     */
    public function removeEmailTemplateGridButtons(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Core_Block_Abstract) {
            $block->unsetChild('add_button');
        }

        return $this;
    }

    /**
     * Remove buttons from TargetRule grid for all GWS limited users
     */
    public function removeTargetRuleGridButtons(Maho\Event\Observer $observer): static
    {
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('add');
        }
        return $this;
    }

    /**
     * Remove buttons from TargetRule Edit/View for all GWS limited users
     */
    public function removeTargetRuleEditButtons(Maho\Event\Observer $observer): static
    {
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('save');
            $block->removeButton('save_and_continue_edit');
            $block->removeButton('delete');
        }
        return $this;
    }

    /**
     * Disable Rule-based Settings for all GWS limited users
     */
    public function readonlyTargetRuleProductAttribute(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block && $block->getData('product') instanceof Mage_Catalog_Model_Product) {
            $product = $block->getData('product');
            $access = $this->_role->hasWebsiteAccess($product->getWebsiteIds(), true);
            if ((!$product->isObjectNew() && !$access) || $product->isReadonly()) {
                $block->setData('is_readonly', true);
            }
        }
        return $this;
    }

    /**
     * Validate permissions for Catalog Permission tab Settings for all GWS limited users
     */
    public function validateCatalogPermissions(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Enterprise_CatalogPermissions_Block_Adminhtml_Catalog_Category_Tab_Permissions) {
            $row = $block->getChild('row');
            if ($this->_role->getIsWebsiteLevel()) {
                $websiteIds = $this->_role->getWebsiteIds();
                $block->setData('addition_config_data', ['limited_website_ids' => $websiteIds]);
            } elseif ($this->_role->getIsStoreLevel()) {
                $category = $block->getCategory();
                $category?->setData('permissions_readonly', true);
                $addButton = $block->getChild('add_button');
                if ($addButton instanceof Mage_Core_Block_Abstract) {
                    $addButton->setData('disabled', true)
                        ->setData('class', $addButton->getData('class') . ' disabled');
                }
                if ($row instanceof Mage_Core_Block_Abstract) {
                    $deleteButton = $row->getChild('delete_button');
                    if ($deleteButton instanceof Mage_Core_Block_Abstract) {
                        $deleteButton->setData('disabled', true)
                            ->setData('class', $deleteButton->getData('class') . ' disabled');
                    }
                }
            }
        }

        return $this;
    }

    /**
     * Remove buttons for widget instance editing if user does not have exclusive access
     */
    public function removeWidgetInstanceButtons(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Widget_Block_Adminhtml_Widget_Instance_Edit) {
            $widgetInstance = $block->getWidgetInstance();
            if ($widgetInstance && $widgetInstance->getId()) {
                $storeIds = $widgetInstance->getStoreIds();
                if (!$this->_role->hasExclusiveStoreAccess((array) $storeIds)) {
                    $block->removeButton('save');
                    $block->removeButton('save_and_edit_button');
                    $block->removeButton('delete');
                }
            }
        }
        return $this;
    }

    /**
     * Remove buttons for banner editing if user does not have exclusive access
     */
    public function validateBannerPermissions(Maho\Event\Observer $observer): static
    {
        $block = $this->getEventBlock($observer);
        $model = Mage::registry('current_banner');
        if ($block && $model instanceof Enterprise_Banner_Model_Banner) {
            if (!$this->_role->hasExclusiveStoreAccess((array) $model->getStoreIds())) {
                $block->removeButton('reset');
                $block->removeButton('delete');
                $block->removeButton('save');
                $block->removeButton('save_and_edit_button');
            }
        }
        return $this;
    }

    /**
     * Validate permissions for Banner Content tab for all GWS limited users
     */
    #[Maho\Config\Observer(
        'adminhtml_banner_edit_tab_content_before_prepare_form',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_disable_banner_store_content',
    )]
    public function disableAllStoreViewsContentFeild(Maho\Event\Observer $observer): static
    {
        $model = $observer->getEvent()?->getModel();
        if (!$this->_role->getIsAll() && $model instanceof Maho\DataObject) {
            $model->setData('can_save_all_store_views_content', false);
        }
        return $this;
    }

    /**
     * Remove Save Hierarchy button if GWS permissions are applicable
     */
    public function removeCmsHierarchyFormButtons(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Core_Block_Abstract) {
            return $this;
        }

        if (!$this->_role->getIsAll()) {
            $request = $block->getRequest();
            $websiteCode = $request?->getParam('website');
            if (!is_string($websiteCode) && !is_int($websiteCode)) {
                $websiteCode = null;
            }
            $website = Mage::app()->getWebsite($websiteCode);
            $websiteId = $website?->getId();
            if (!$this->_role->hasExclusiveAccess($websiteId !== null ? [(int) $websiteId] : [])) {
                $storeCode = $request?->getParam('store');
                if (!is_string($storeCode) && !is_int($storeCode)) {
                    $storeCode = null;
                }
                $store = Mage::app()->getStore($storeCode);
                $storeId = $store->getId();
                if (!$this->_role->hasExclusiveStoreAccess([(int) $storeId])) {
                    if ($block instanceof Mage_Adminhtml_Block_Widget_Container) {
                        $block->removeButton('save');
                        $block->removeButton('delete');
                    }
                }
            }
        }

        return $this;
    }

    /**
     * Validate permissions to scopes for GWS user
     */
    #[Maho\Config\Observer(
        'cms_hierarchy_manage_prepare_form',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_validate_cms_hierarchy_options',
    )]
    public function validateCmsHierarchyFormOptions(Maho\Event\Observer $observer): static
    {
        $cmsHierarchyScopes = $observer->getEvent()?->getScopes();
        if (!$cmsHierarchyScopes instanceof Maho\DataObject) {
            return $this;
        }
        $storeStructure = $cmsHierarchyScopes->getStoreStructure();
        if (!is_array($storeStructure)) {
            $storeStructure = [];
        }
        $excludeScopes = $cmsHierarchyScopes->getExclude();
        if (!is_array($excludeScopes)) {
            $excludeScopes = [];
        }

        foreach ($storeStructure as $website) {
            if (!is_array($website)) {
                continue;
            }
            $websiteValue = $website['value'] ?? '';
            if (isset($website['children']) && is_array($website['children'])) {
                $excludeScopes[] = self::CMS_SCOPE_PREFIX_WEBSITE . $websiteValue;
                foreach ($website['children'] as $store) {
                    if (is_array($store)
                        && isset($store['value'])
                        && !$this->_role->hasExclusiveStoreAccess([$store['value']])
                    ) {
                        $excludeScopes[] = self::CMS_SCOPE_PREFIX_STORE . $store['value'];
                    }
                }
            } elseif ($websiteValue == Mage_Catalog_Model_Abstract::DEFAULT_STORE_ID) {
                if (!$this->_role->hasExclusiveStoreAccess([Mage_Catalog_Model_Abstract::DEFAULT_STORE_ID])) {
                    $excludeScopes[] = self::CMS_SCOPE_PREFIX_STORE
                        . Mage_Catalog_Model_Abstract::DEFAULT_STORE_ID;
                }
            }
        }
        $cmsHierarchyScopes->setData('exclude', $excludeScopes);
        return $this;
    }

    /**
     * Add append restriction flag to hierarchy nodes
     */
    public function prepareCmsHierarchyNodes(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        $nodes = $block?->getData('nodes');
        if (is_array($nodes)) {
            $nodesAssoc = [];
            foreach ($nodes as $node) {
                if (is_array($node) && isset($node['node_id'])) {
                    $nodesAssoc[$node['node_id']] = $node;
                }
            }

            foreach ($nodesAssoc as $nodeId => $node) {
                // define parent page/node
                $parent = $nodesAssoc[$node['parent_node_id']] ?? null;
                $parentDenied = $parent !== null
                    && isset($parent['append_denied'])
                    && $parent['append_denied'] === true;

                // If appending is denied for parent - deny it for child
                if ($parentDenied || empty($node['page_id'])) {
                    $nodesAssoc[$nodeId]['append_denied'] = $parentDenied;
                } else {
                    $assignedToStores = $node['assigned_to_stores'] ?? [];
                    if (!is_array($assignedToStores) && !is_int($assignedToStores) && !is_string($assignedToStores)) {
                        $assignedToStores = [];
                    }
                    $nodesAssoc[$nodeId]['append_denied'] = !$this->_role->hasStoreAccess($assignedToStores);
                }
            }
            $block?->setData('nodes', array_values($nodesAssoc));
        }

        return $this;
    }

    /**
     * Disabled items on rollback tab in staging backup grid for all GWS limited users
     */
    #[Maho\Config\Observer(
        'adminhtml_staging_backup_edit_tab_rollback_after_prepare_columns',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_disable_staging_rollback_items',
    )]
    public function disableStagingBackupRollbackTabItems(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) { // because observer is passed through directly
            return;
        }
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Core_Block_Abstract) {
            return;
        }
        $column = $this->invokeMethod($block, 'getColumn', 'itemCheckbox');
        if ($column instanceof Mage_Adminhtml_Block_Widget_Grid_Column) {
            $rows = $this->invokeMethod($block, 'getAllRows');
            $column->setData('disabled_values', is_array($rows) ? $rows : []);
            $column->setData('disabled', true);
        }
    }

    /**
     * Remove add button for all GWS limited users
     */
    public function removeCustomerGroupAddButton(Maho\Event\Observer $observer): static
    {
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('add');
        }
        return $this;
    }

    /**
     * Remove control buttons for all GWS limited users
     */
    public function removeCustomerGroupControlButtons(Maho\Event\Observer $observer): static
    {
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('save');
            $block->removeButton('delete');
        }
        return $this;
    }

    /**
     * Remove control buttons for all GWS limited users with no exclusive rights
     */
    public function removeCatalogEventControlButtons(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Enterprise_CatalogEvent_Block_Adminhtml_Event_Edit) {
            return $this;
        }
        $event = $block->getEvent();
        $eventCategoryId = $event ? (int) $event->getData('category_id') : 0;
        $categoryResource = Mage::getResourceModel('catalog/category');
        $categoryPath = $categoryResource instanceof Mage_Catalog_Model_Resource_Category
            ? (string) $categoryResource->getCategoryPathById($eventCategoryId)
            : '';
        if (!$this->_role->hasExclusiveCategoryAccess($categoryPath)) {
            $block->removeButton('save');
            $block->removeButton('save_and_continue');
            $block->removeButton('delete');
        }
        return $this;
    }

    /**
     * Remove add button for all GWS limited users
     */
    public function removeTaxRuleAddButton(Maho\Event\Observer $observer): static
    {
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('add');
        }
        return $this;
    }

    /**
     * Remove control buttons for all GWS limited users
     */
    public function removeTaxRuleControlButtons(Maho\Event\Observer $observer): static
    {
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('save')
                ->removeButton('save_and_continue')
                ->removeButton('delete');
        }
        return $this;
    }

    /**
     * Remove add button for all GWS limited users
     */
    public function removeTaxRateAddButton(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Core_Block_Abstract) {
            $block->unsetChild('addButton');
        }
        return $this;
    }

    /**
     * Remove control buttons for all GWS limited users
     */
    public function removeTaxRateControlButtons(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Core_Block_Abstract) {
            $block->unsetChild('saveButton')
                ->unsetChild('deleteButton');
        }
        return $this;
    }

    /**
     * Remove Import possibility for all GWS limited users
     */
    public function removeTaxRateImport(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        $block?->setData('is_readonly', true);
        return $this;
    }

    /**
     * Remove rule entity grid buttons for users who does not have any permissions
     */
    public function removeRuleEntityGridButtons(Maho\Event\Observer $observer): static
    {
        $block = $this->getEventBlock($observer);
        // Remove "Apply Rules" button at catalog rules grid for all GWS limited users
        if ($block) {
            $block->removeButton('apply_rules');
        }

        // Remove "Add" button if role has no allowed website ids
        if (!$this->_role->getWebsiteIds() && $block) {
            $block->removeButton('add');
        }
        return $this;
    }

    /**
     * Remove rule entity edit buttons for users who does not have any permissions or does not have full permissions
     */
    public function removeRuleEntityEditButtons(Maho\Event\Observer $observer): static
    {
        $block = $this->getEventBlock($observer);
        if (!$block) {
            return $this;
        }
        $request = $block->getRequest();
        if (!$request) {
            return $this;
        }

        $controllerName = (string) $request->getControllerName();

        // Determine rule entity object registry key
        $registryKey = match ($controllerName) {
            'promo_catalog' => 'current_promo_catalog_rule',
            'promo_quote' => 'current_promo_quote_rule',
            'reminder' => 'current_reminder_rule',
            'customersegment', 'customersegmentation_index' => 'current_customer_segment',
            default => null,
        };

        if (is_null($registryKey)) {
            return $this;
        }

        $model = Mage::registry($registryKey);
        if ($model instanceof Maho\DataObject) {
            $websiteIds = $model->getWebsiteIds();
            $block->removeButton('save_apply');
            $helper = Mage::helper('enterprise_admingws');
            $restrictedAttributes = $model instanceof Mage_Rule_Model_Abstract
                && $helper instanceof Enterprise_AdminGws_Helper_Data
                && !$helper->isRuleAllowedForRole($model);
            if ($restrictedAttributes
                || ($model->getId() && !$this->_role->hasExclusiveAccess((array) $websiteIds))
            ) {
                foreach ([
                    'save',
                    'saveandcontinue',
                    'save_and_continue_edit',
                    'run_now',
                    'match_customers',
                    'delete',
                ] as $buttonName) {
                    $block->removeButton($buttonName);
                }
            }
        }

        return $this;
    }

    /**
     * Remove button "Add RMA Attribute" for all GWS limited users
     */
    public function removeRmaAddAttributeButton(Maho\Event\Observer $observer): static
    {
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('add');
        }
        return $this;
    }

    /**
     * Remove "Delete Attribute" button for all GWS limited users
     */
    public function removeRmaDeleteAttributeButton(Maho\Event\Observer $observer): static
    {
        $block = $this->getEventBlock($observer);
        if ($block) {
            $block->removeButton('delete');
        }
        return $this;
    }

    /**
     * Disable "Delete Attribute Option" Button for all GWS limited users
     */
    public function disableRmaAttributeDeleteOptionButton(Maho\Event\Observer $observer): static
    {
        $block = $observer->getEvent()?->getBlock();
        if ($block instanceof Mage_Core_Block_Abstract) {
            $deleteButton = $block->getChild('delete_button');
            if ($deleteButton instanceof Mage_Core_Block_Abstract) {
                $deleteButton->setData('disabled', true);
            }
        }

        return $this;
    }

    /**
     * Remove add button for users who does not permissions for any site
     *
     * @deprecated after 1.11.2.0 use $this->removeRuleEntityGridButtons() instead
     */
    public function removeCustomerSegmentAddButton(Maho\Event\Observer $observer): static
    {
        $this->removeRuleEntityGridButtons($observer);
        return $this;
    }

    /**
     * Remove control buttons for store-level roles on Catalog Price Rules page
     *
     * @deprecated after 1.11.2.0 use $this->removeRuleEntityGridButtons() instead
     */
    public function removePromoCatalogButtons(Maho\Event\Observer $observer): static
    {
        $this->removeRuleEntityGridButtons($observer);
        return $this;
    }

    /**
     * Remove control buttons for store-level roles on Shopping Cart Price Rules page
     *
     * @deprecated after 1.11.2.0 use $this->removeRuleEntityGridButtons() instead
     */
    public function removePromoQuoteButtons(Maho\Event\Observer $observer): static
    {
        $this->removeRuleEntityGridButtons($observer);
        return $this;
    }

    /**
     * Remove the Restore action when the role has no exclusive access to the versioned entity
     */
    public function removeContentVersionRestoreAction(Maho\Event\Observer $observer): void
    {
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Maho_ContentVersion_Block_Adminhtml_Version_Grid) {
            return;
        }

        $storeIds = null;
        foreach (['cms_page' => 'cms_page', 'cms_block' => 'cms_block', 'blog_post' => 'blog_post'] as $registryKey => $entityType) {
            $model = Mage::registry($registryKey);
            if ($model instanceof Maho\DataObject && $model->getId()) {
                $helper = Mage::helper('enterprise_admingws');
                if ($helper instanceof Enterprise_AdminGws_Helper_Data) {
                    try {
                        $storeIds = $helper->getContentVersionEntityStoreIds($entityType, (int) $model->getId());
                    } catch (Mage_Core_Controller_Varien_Exception) {
                        return;
                    }
                }
                break;
            }
        }

        if ($storeIds !== null && !$this->_role->hasExclusiveStoreAccess($storeIds)) {
            $block->removeColumn('action');
        }
    }

    private function getEventBlock(Maho\Event\Observer $observer): ?Mage_Adminhtml_Block_Widget_Container
    {
        $block = $observer->getEvent()?->getBlock();
        return $block instanceof Mage_Adminhtml_Block_Widget_Container ? $block : null;
    }
}
