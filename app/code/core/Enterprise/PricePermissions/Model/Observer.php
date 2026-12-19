<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_PricePermissions
 */

declare(strict_types=1);

/**
 * Price Permissions Observer
 */
class Enterprise_PricePermissions_Model_Observer
{
    private bool $_canEditProductPrice = true;
    private bool $_canReadProductPrice = true;
    private bool $_canEditProductStatus = true;
    private string $_defaultProductPriceString = '';

    /**
     * Reload permission flags for the current admin user
     */
    #[Maho\Config\Observer('controller_action_predispatch', area: 'adminhtml', type: 'singleton', id: 'enterprise_pricepermissions_predispatch')]
    public function adminControllerPredispatch(Maho\Event\Observer $observer): void
    {
        $session = Mage::getSingleton('admin/session');
        if ($session->isLoggedIn()) {
            $helper = Mage::helper('enterprise_pricepermissions');
            $this->_canEditProductPrice = $helper->getCanAdminEditProductPrice();
            $this->_canReadProductPrice = $helper->getCanAdminReadProductPrice();
            $this->_canEditProductStatus = $helper->getCanAdminEditProductStatus();
            $this->_defaultProductPriceString = $helper->getDefaultProductPriceString();
        }
    }

    /**
     * Handle core_block_abstract_to_html_before event
     */
    #[Maho\Config\Observer('core_block_abstract_to_html_before', area: 'adminhtml', type: 'singleton', id: 'enterprise_pricepermissions_abstract_block')]
    public function coreBlockAbstractToHtmlBefore(Maho\Event\Observer $observer): void
    {
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Bundle_Block_Adminhtml_Catalog_Product_Edit_Tab_Attributes) {
            return;
        }

        if (!$this->_canEditProductPrice) {
            $block->setData('can_edit_price', false);
        }
    }

    /**
     * Handle adminhtml_block_html_before event
     */
    #[Maho\Config\Observer('adminhtml_block_html_before', area: 'adminhtml', type: 'singleton', id: 'enterprise_pricepermissions_adminhtml_block')]
    public function adminhtmlBlockHtmlBefore(Maho\Event\Observer $observer): void
    {
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Core_Block_Abstract) {
            return;
        }

        $blockNameInLayout = (string) $block->getNameInLayout();

        if ($block instanceof Mage_Adminhtml_Block_Catalog_Product_Grid) {
            if (!$this->_canEditProductStatus) {
                $block->getMassactionBlock()->removeItem('status');
            }
            if (!$this->_canReadProductPrice) {
                $this->_removeColumnFromGrid($block, 'price');
            }
        }

        switch ($blockNameInLayout) {
            case 'catalog.product.edit.tab.related':
            case 'catalog.product.edit.tab.upsell':
            case 'catalog.product.edit.tab.crosssell':
            case 'category.product.grid':
            case 'admin.product.edit.tab.super.config.grid':
            case 'adminhtml.catalog.product.edit.tab.bundle.option.search.grid':
            case 'catalog.product.edit.tab.super.group':
                if (!$this->_canReadProductPrice && $block instanceof Mage_Adminhtml_Block_Widget_Grid) {
                    $this->_removeColumnFromGrid($block, 'price');
                }
                break;

            case 'admin.customer.view.cart':
                if (!$this->_canReadProductPrice && $block instanceof Mage_Adminhtml_Block_Widget_Grid) {
                    $this->_removeColumnFromGrid($block, 'price');
                    $this->_removeColumnFromGrid($block, 'total');
                }
                break;

            case 'admin.product.options':
                if ($block instanceof Mage_Adminhtml_Block_Catalog_Product_Edit_Tab_Options) {
                    $optionsBox = $block->getChild('options_box');
                    if ($optionsBox instanceof Mage_Core_Block_Abstract) {
                        if (!$this->_canEditProductPrice) {
                            $optionsBox->setData('can_edit_price', false);
                        }
                        if (!$this->_canReadProductPrice) {
                            $optionsBox->setData('can_read_price', false);
                        }
                    }
                }
                break;

            case 'catalog.product.edit.tab.downloadable.links':
                if ($block instanceof Mage_Downloadable_Block_Adminhtml_Catalog_Product_Edit_Tab_Downloadable_Links) {
                    if (!$this->_canEditProductPrice) {
                        $block->setCanEditPrice(false);
                    }
                    if (!$this->_canReadProductPrice) {
                        $block->setCanReadPrice(false);
                    }
                }
                break;

            case 'product_tabs':
                if ($block instanceof Mage_Adminhtml_Block_Catalog_Product_Edit_Tabs) {
                    if (!$this->_canEditProductPrice) {
                        $block->setTabData('configurable', 'can_edit_price', false);
                    }
                    if (!$this->_canReadProductPrice) {
                        $block->setTabData('configurable', 'can_read_price', false);
                    }
                }
                break;

            case 'adminhtml.catalog.product.bundle.edit.tab.attributes.price':
                if ($block instanceof Mage_Bundle_Block_Adminhtml_Catalog_Product_Edit_Tab_Attributes_Extend) {
                    if (!$this->_canEditProductPrice) {
                        $block->setCanEditPrice(false);
                        $block->setData('default_product_price', $this->_defaultProductPriceString);
                    }
                    if (!$this->_canReadProductPrice) {
                        $block->setCanReadPrice(false);
                    }
                }
                break;

            case 'adminhtml.catalog.product.edit.tab.bundle.option':
                if ($block instanceof Mage_Bundle_Block_Adminhtml_Catalog_Product_Edit_Tab_Bundle_Option) {
                    $selectionTemplate = $block->getChild('selection_template');
                    if (!$this->_canReadProductPrice) {
                        $block->setCanReadPrice(false);
                        if ($selectionTemplate instanceof Mage_Bundle_Block_Adminhtml_Catalog_Product_Edit_Tab_Bundle_Option_Selection) {
                            $selectionTemplate->setCanReadPrice(false);
                        }
                    }
                    if (!$this->_canEditProductPrice) {
                        $block->setCanEditPrice(false);
                        if ($selectionTemplate instanceof Mage_Bundle_Block_Adminhtml_Catalog_Product_Edit_Tab_Bundle_Option_Selection) {
                            $selectionTemplate->setCanEditPrice(false);
                        }
                    }
                }
                break;

            case 'adminhtml.catalog.product.edit.tab.attributes':
                if ($block instanceof Mage_Adminhtml_Block_Catalog_Product_Edit_Tab_Attributes) {
                    $this->_hidePriceElements($block);
                }
                break;

            case 'catalog.product.edit.tab.super.config.simple':
                if ($block instanceof Mage_Adminhtml_Block_Widget && !$this->_canEditProductStatus) {
                    $form = $block->getData('form');
                    if ($form instanceof \Maho\Data\Form) {
                        $statusElement = $form->getElement('simple_product_status');
                        if ($statusElement !== null) {
                            $statusElement->setValue(Mage_Catalog_Model_Product_Status::STATUS_DISABLED);
                            $statusElement->setReadonly(true, true);
                        }
                    }
                }
                break;
        }

        if (str_starts_with($blockNameInLayout, 'customer_cart_')
            && !$this->_canReadProductPrice
            && $block instanceof Mage_Adminhtml_Block_Widget_Grid
        ) {
            $parentBlock = $block->getParentBlock();
            if ($parentBlock !== null && $parentBlock->getNameInLayout() === 'admin.customer.carts') {
                $this->_removeColumnFromGrid($block, 'price');
                $this->_removeColumnFromGrid($block, 'total');
            }
        }
    }

    /**
     * Handle catalog_product_load_after event
     */
    #[Maho\Config\Observer('catalog_product_load_after', area: 'adminhtml', type: 'singleton', id: 'enterprise_pricepermissions_product_load')]
    public function catalogProductLoadAfter(Maho\Event\Observer $observer): void
    {
        $product = $observer->getEvent()?->getDataObject();
        if (!$product instanceof Mage_Catalog_Model_Product) {
            return;
        }

        if (!$this->_canEditProductPrice) {
            foreach ([
                'price', 'special_price', 'tier_price', 'group_price', 'special_from_date', 'special_to_date',
                'cost', 'price_type', 'open_amount_max', 'open_amount_min', 'allow_open_amount',
                'giftcard_amounts', 'giftcard_type', 'giftcard_min_amount', 'giftcard_max_amount',
                'msrp_enabled', 'msrp_display_actual_price_type', 'msrp',
            ] as $attributeCode) {
                $product->lockAttribute($attributeCode);
            }
        }
        if (!$this->_canEditProductStatus) {
            $product->lockAttribute('status');
        }
    }

    /**
     * Handle adminhtml_catalog_product_edit_prepare_form event
     */
    #[Maho\Config\Observer('adminhtml_catalog_product_edit_prepare_form', area: 'adminhtml', type: 'singleton', id: 'enterprise_pricepermissions_edit_prepare_form')]
    public function adminhtmlCatalogProductEditPrepareForm(Maho\Event\Observer $observer): void
    {
        $product = Mage::registry('product');
        if (!$product instanceof Mage_Catalog_Model_Product || !$product->isObjectNew()) {
            return;
        }

        $form = $observer->getEvent()?->getForm();
        if (!$form instanceof \Maho\Data\Form) {
            return;
        }

        if (!$this->_canEditProductStatus) {
            $statusElement = $form->getElement('status');
            if ($statusElement !== null) {
                $statusElement->setValue(Mage_Catalog_Model_Product_Status::STATUS_DISABLED);
                $statusElement->setReadonly(true, true);
            }
        }
    }

    /**
     * Handle catalog_product_prepare_save event
     */
    #[Maho\Config\Observer('catalog_product_prepare_save', area: 'adminhtml', type: 'singleton', id: 'enterprise_pricepermissions_prepare_save')]
    public function catalogProductPrepareSave(Maho\Event\Observer $observer): void
    {
        $product = $observer->getEvent()?->getProduct();
        if (!$product instanceof Mage_Catalog_Model_Product) {
            return;
        }

        if (!$this->_canEditProductPrice) {
            $this->_restoreCustomOptionsPrices($product);
            $this->_restoreConfigurablePrices($product);
            $this->_restoreBundlePrices($product);
            $this->_restoreDownloadablePrices($product);

            if ($product->isObjectNew()) {
                $isDynamicBundle = $product->getTypeId() === Mage_Catalog_Model_Product_Type::TYPE_BUNDLE
                    && (int) $product->getPriceType() === Mage_Bundle_Model_Product_Price::PRICE_TYPE_DYNAMIC;
                if (!$isDynamicBundle) {
                    $product->setPrice((float) $this->_defaultProductPriceString);
                    if ($product->getTypeId() === 'giftcard' && !$product->getData('giftcard_amounts')) {
                        $product->setData('giftcard_amounts', $this->_defaultProductPriceString);
                    }
                }

                $product->setData(
                    'msrp_enabled',
                    Mage_Catalog_Model_Product_Attribute_Source_Msrp_Type_Enabled::MSRP_ENABLE_USE_CONFIG,
                );
                $product->setData(
                    'msrp_display_actual_price_type',
                    Mage_Catalog_Model_Product_Attribute_Source_Msrp_Type_Price::TYPE_USE_CONFIG,
                );
            }
        }

        if ($product->isObjectNew() && !$this->_canEditProductStatus) {
            $product->setStatus(Mage_Catalog_Model_Product_Status::STATUS_DISABLED);
        }
    }

    /**
     * Handle adminhtml_catalog_product_form_prepare_excluded_field_list event
     */
    #[Maho\Config\Observer('adminhtml_catalog_product_form_prepare_excluded_field_list', area: 'adminhtml', type: 'singleton', id: 'enterprise_pricepermissions_excluded_fields')]
    public function adminhtmlCatalogProductFormPrepareExcludedFieldList(Maho\Event\Observer $observer): void
    {
        $block = $observer->getEvent()?->getObject();
        if (!$block instanceof Mage_Core_Block_Abstract) {
            return;
        }

        $excludedFieldList = [];
        if (!$this->_canEditProductPrice) {
            $excludedFieldList = [
                'price', 'special_price', 'tier_price', 'group_price', 'special_from_date', 'special_to_date',
                'cost', 'price_type', 'open_amount_max', 'open_amount_min', 'allow_open_amount',
                'giftcard_amounts', 'giftcard_type', 'giftcard_min_amount', 'giftcard_max_amount',
                'msrp_enabled', 'msrp_display_actual_price_type', 'msrp',
            ];
        }
        if (!$this->_canEditProductStatus) {
            $excludedFieldList[] = 'status';
        }

        $current = $block->getData('form_excluded_field_list');
        $block->setData('form_excluded_field_list', array_merge(is_array($current) ? $current : [], $excludedFieldList));
    }

    /**
     * Handle catalog_product_attribute_update_before event
     */
    #[Maho\Config\Observer('catalog_product_attribute_update_before', area: 'adminhtml', type: 'singleton', id: 'enterprise_pricepermissions_attribute_update')]
    public function catalogProductAttributeUpdateBefore(Maho\Event\Observer $observer): void
    {
        $event = $observer->getEvent();
        if (!$event) {
            return;
        }

        $attributesData = $event->getAttributesData();
        if (!is_array($attributesData)) {
            return;
        }

        $excludedAttributes = [];
        if (!$this->_canEditProductPrice) {
            $excludedAttributes = [
                'price', 'special_price', 'tier_price', 'group_price', 'special_from_date', 'special_to_date',
                'cost', 'price_type', 'open_amount_max', 'open_amount_min', 'allow_open_amount',
                'giftcard_amounts', 'giftcard_type', 'giftcard_min_amount', 'giftcard_max_amount',
                'msrp_enabled', 'msrp_display_actual_price_type', 'msrp',
            ];
        }
        if (!$this->_canEditProductStatus) {
            $excludedAttributes[] = 'status';
        }
        foreach ($excludedAttributes as $excludedAttributeCode) {
            unset($attributesData[$excludedAttributeCode]);
        }
        $event->setAttributesData($attributesData);
    }

    /**
     * Preserve original prices of product custom options when the admin cannot edit prices
     */
    protected function _restoreCustomOptionsPrices(Mage_Catalog_Model_Product $product): void
    {
        $options = $product->getData('product_options');
        if (!is_array($options)) {
            return;
        }

        $originalOptionsAssoc = [];
        foreach ($product->getOptions() as $originalOption) {
            $optionId = $originalOption->getOptionId();
            if ($optionId === null) {
                continue;
            }
            $assoc = [
                'id' => $optionId,
                'option_id' => $optionId,
                'type' => $originalOption->getType(),
            ];
            if ($originalOption->getGroupByType() !== Mage_Catalog_Model_Product_Option::OPTION_GROUP_SELECT) {
                $assoc['price'] = $originalOption->getPrice();
                $assoc['price_type'] = $originalOption->getPriceType();
            } else {
                $values = [];
                foreach ($originalOption->getValues() as $value) {
                    $values[$value->getOptionTypeId()] = [
                        'price' => $value->getPrice(),
                        'price_type' => $value->getPriceType(),
                    ];
                }
                $assoc['values'] = $values;
            }
            $originalOptionsAssoc[$optionId] = $assoc;
        }

        foreach ($options as $optionId => &$option) {
            if (!is_array($option)) {
                continue;
            }
            $optionId = (int) $optionId;
            $isOldOption = isset($originalOptionsAssoc[$optionId])
                && ($option['type'] ?? null) === $originalOptionsAssoc[$optionId]['type'];
            if ($isOldOption && !isset($option['values'])) {
                $option['price'] = $originalOptionsAssoc[$optionId]['price'];
                $option['price_type'] = $originalOptionsAssoc[$optionId]['price_type'];
            } elseif ($isOldOption && is_array($option['values'])) {
                foreach ($option['values'] as &$optionValue) {
                    if (!is_array($optionValue)) {
                        continue;
                    }
                    $valueId = $optionValue['option_type_id'] ?? null;
                    $originalValues = $originalOptionsAssoc[$optionId]['values'] ?? [];
                    if ($valueId !== null && isset($originalValues[$valueId])) {
                        $optionValue['price'] = $originalValues[$valueId]['price'];
                        $optionValue['price_type'] = $originalValues[$valueId]['price_type'];
                    } else {
                        $optionValue['price'] = '0';
                        $optionValue['price_type'] = 0;
                    }
                }
                unset($optionValue);
            } elseif (!isset($option['values'])) {
                $option['price'] = '0';
                $option['price_type'] = 0;
            } elseif (is_array($option['values'])) {
                foreach ($option['values'] as &$newOptionValue) {
                    if (!is_array($newOptionValue)) {
                        continue;
                    }
                    $newOptionValue['price'] = '0';
                    $newOptionValue['price_type'] = 0;
                }
                unset($newOptionValue);
            }
        }
        unset($option);

        $product->setData('product_options', $options);
    }

    /**
     * Preserve original configurable attribute prices
     */
    protected function _restoreConfigurablePrices(Mage_Catalog_Model_Product $product): void
    {
        if ($product->getTypeId() !== Mage_Catalog_Model_Product_Type::TYPE_CONFIGURABLE) {
            return;
        }
        $typeInstance = $product->getTypeInstance(true);
        if (!$typeInstance instanceof Mage_Catalog_Model_Product_Type_Configurable) {
            return;
        }
        $originalAttributesMainInfo = [];
        foreach ($typeInstance->getConfigurableAttributesAsArray($product) as $attribute) {
            $attributeId = (int) $attribute['id'];
            $originalAttributesMainInfo[$attributeId] = [];
            foreach ($attribute['values'] as $value) {
                $originalAttributesMainInfo[$attributeId][$value['value_index']] = [
                    'is_percent' => $value['is_percent'],
                    'pricing_value' => $value['pricing_value'],
                ];
            }
        }

        $attributeData = $product->getConfigurableAttributesData();
        if (!is_array($attributeData)) {
            return;
        }
        foreach ($attributeData as &$data) {
            if (!is_array($data) || !isset($data['id'], $data['values']) || !is_array($data['values'])) {
                continue;
            }
            $attributeId = (int) $data['id'];
            foreach ($data['values'] as &$attributeValue) {
                if (!is_array($attributeValue)) {
                    continue;
                }
                $valueIndex = $attributeValue['value_index'] ?? null;
                if ($valueIndex !== null && isset($originalAttributesMainInfo[$attributeId][$valueIndex])) {
                    $attributeValue['pricing_value'] = $originalAttributesMainInfo[$attributeId][$valueIndex]['pricing_value'];
                    $attributeValue['is_percent'] = $originalAttributesMainInfo[$attributeId][$valueIndex]['is_percent'];
                } else {
                    $attributeValue['pricing_value'] = 0;
                    $attributeValue['is_percent'] = 0;
                }
            }
            unset($attributeValue);
        }
        unset($data);
        $product->setData('configurable_attributes_data', $attributeData);
    }

    /**
     * Preserve original bundle selection prices
     */
    protected function _restoreBundlePrices(Mage_Catalog_Model_Product $product): void
    {
        if ($product->getTypeId() !== Mage_Catalog_Model_Product_Type::TYPE_BUNDLE) {
            return;
        }
        $bundleSelectionsData = $product->getBundleSelectionsData();
        if (!is_array($bundleSelectionsData)) {
            return;
        }
        $typeInstance = $product->getTypeInstance(true);
        if (!$typeInstance instanceof Mage_Bundle_Model_Product_Type) {
            return;
        }
        $typeInstance->setStoreFilter((int) $product->getStoreId(), $product);
        $optionCollection = $typeInstance->getOptionsCollection($product);
        if ($optionCollection === null) {
            return;
        }
        $selectionCollection = $typeInstance->getSelectionsCollection(
            $typeInstance->getOptionsIds($product),
            $product,
        );
        $origBundleOptionsAssoc = [];
        foreach ($optionCollection->appendSelections($selectionCollection) as $origBundleOption) {
            $optionId = (int) $origBundleOption->getOptionId();
            $origBundleOptionsAssoc[$optionId] = [];
            foreach ($origBundleOption->getSelections() ?? [] as $selection) {
                $origBundleOptionsAssoc[$optionId][(int) $selection->getProductId()] = [
                    'selection_price_type' => $selection->getSelectionPriceType(),
                    'selection_price_value' => $selection->getSelectionPriceValue(),
                ];
            }
        }

        foreach ($bundleSelectionsData as &$bundleOptionSelections) {
            if (!is_array($bundleOptionSelections)) {
                continue;
            }
            foreach ($bundleOptionSelections as &$bundleOptionSelection) {
                if (!is_array($bundleOptionSelection)
                    || !isset($bundleOptionSelection['option_id'], $bundleOptionSelection['product_id'])
                ) {
                    continue;
                }
                $optionId = (int) $bundleOptionSelection['option_id'];
                $selectionProductId = (int) $bundleOptionSelection['product_id'];
                $isDeleted = !empty($bundleOptionSelection['delete']);
                if (isset($origBundleOptionsAssoc[$optionId][$selectionProductId]) && !$isDeleted) {
                    $bundleOptionSelection['selection_price_type']
                        = $origBundleOptionsAssoc[$optionId][$selectionProductId]['selection_price_type'];
                    $bundleOptionSelection['selection_price_value']
                        = $origBundleOptionsAssoc[$optionId][$selectionProductId]['selection_price_value'];
                } else {
                    $bundleOptionSelection['selection_price_type'] = 0;
                    $bundleOptionSelection['selection_price_value'] = 0;
                }
            }
            unset($bundleOptionSelection);
        }
        unset($bundleOptionSelections);
        $product->setBundleSelectionsData($bundleSelectionsData);
    }

    /**
     * Preserve original downloadable link prices
     */
    protected function _restoreDownloadablePrices(Mage_Catalog_Model_Product $product): void
    {
        if ($product->getTypeId() !== Mage_Downloadable_Model_Product_Type::TYPE_DOWNLOADABLE) {
            return;
        }
        $downloadableData = $product->getDownloadableData();
        if (!is_array($downloadableData) || !isset($downloadableData['link']) || !is_array($downloadableData['link'])) {
            return;
        }
        $typeInstance = $product->getTypeInstance(true);
        if (!$typeInstance instanceof Mage_Downloadable_Model_Product_Type) {
            return;
        }
        $originalLinks = $typeInstance->getLinks($product) ?? [];
        foreach ($downloadableData['link'] as &$downloadableDataItem) {
            if (!is_array($downloadableDataItem)) {
                continue;
            }
            $linkId = $downloadableDataItem['link_id'] ?? null;
            $isDeleted = !empty($downloadableDataItem['is_delete']);
            if ($linkId !== null && isset($originalLinks[$linkId]) && !$isDeleted) {
                $downloadableDataItem['price'] = $originalLinks[$linkId]->getPrice();
            } else {
                $downloadableDataItem['price'] = 0;
            }
        }
        unset($downloadableDataItem);
        $product->setDownloadableData($downloadableData);
    }

    /**
     * Remove a column from an admin grid
     */
    protected function _removeColumnFromGrid(Mage_Adminhtml_Block_Widget_Grid $block, string $column): void
    {
        $block->removeColumn($column);
    }

    /**
     * Hide price elements on the product attributes tab when needed
     */
    protected function _hidePriceElements(Mage_Adminhtml_Block_Catalog_Product_Edit_Tab_Attributes $block): void
    {
        $form = $block->getForm();
        $group = $block->getData('group');
        if ($form === null || !$group instanceof Mage_Eav_Model_Entity_Attribute_Group) {
            return;
        }
        $fieldset = $form->getElement('group_fields' . $group->getId());
        if ($fieldset === null) {
            return;
        }

        $product = Mage::registry('product');
        if (!$product instanceof Mage_Catalog_Model_Product) {
            return;
        }

        $priceElementIds = [
            'special_price',
            'tier_price',
            'group_price',
            'special_from_date',
            'special_to_date',
            'cost',
            'open_amount_max',
            'open_amount_min',
            'allow_open_amount',
            'giftcard_amounts',
            'giftcard_type',
            'giftcard_min_amount',
            'giftcard_max_amount',
            'msrp_enabled',
            'msrp_display_actual_price_type',
            'msrp',
        ];
        if ($product->getTypeId() !== Mage_Catalog_Model_Product_Type::TYPE_BUNDLE) {
            $priceElementIds[] = 'price';
        }

        foreach ($priceElementIds as $priceId) {
            if (!$this->_canReadProductPrice) {
                $fieldset->removeField($priceId);
            } elseif (!$this->_canEditProductPrice) {
                $priceElement = $form->getElement($priceId);
                if ($priceElement !== null) {
                    $priceElement->setReadonly(true, true);
                }
            }
        }

        if ($product->isObjectNew() && !$this->_canEditProductPrice && $this->_canReadProductPrice) {
            $priceElement = $form->getElement('price');
            if ($priceElement !== null
                && $product->getTypeId() !== Mage_Catalog_Model_Product_Type::TYPE_BUNDLE
            ) {
                $priceElement->setValue($this->_defaultProductPriceString);
            }
            $amountsElement = $form->getElement('giftcard_amounts');
            if ($amountsElement !== null && !$amountsElement->getValue()) {
                $amountsElement->setValue($this->_defaultProductPriceString);
            }
        }
    }
}
