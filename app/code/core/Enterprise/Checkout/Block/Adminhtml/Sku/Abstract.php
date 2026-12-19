<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Admin Checkout SKU form container
 *
 * @method string getAdditionalJavascript()
 * @method string getListType()
 * @method $this setListType(string $value)
 * @method string getDataContainerId()
 * @method $this setDataContainerId(string $value)
 */
abstract class Enterprise_Checkout_Block_Adminhtml_Sku_Abstract extends Mage_Adminhtml_Block_Template
{
    public const string LIST_TYPE = 'add_by_sku';

    /**
     * Initialize SKU container
     */
    public function __construct()
    {
        parent::__construct();
        $this->setTemplate('enterprise/checkout/sku/add.phtml');
        // Used by JS to tell accordions from each other
        $this->setId('sku');
        /* @see Enterprise_Checkout_Adminhtml_CheckoutController::_getInfoForListItem() */
        $this->setListType(self::LIST_TYPE);
        $this->setDataContainerId('sku_container');
    }

    /**
     * Define ADD and DEL buttons
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $headBlock = $this->getLayout()?->getBlock('head');
        if ($headBlock instanceof Mage_Page_Block_Html_Head) {
            // Head block is not defined on AJAX request
            $headBlock->addJs('enterprise/adminhtml/addbysku.js');
        }

        $layout = $this->getLayout();
        if (!$layout) {
            return $this;
        }
        $deleteButton = $layout->createBlock('adminhtml/widget_button');
        if ($deleteButton instanceof Mage_Core_Block_Abstract) {
            $this->setChild('deleteButton', $deleteButton->setData([
                'label' => '',
                'onclick' => 'addBySku.del(this)',
                'class' => 'delete',
            ]));
        }

        $addButton = $layout->createBlock('adminhtml/widget_button');
        if ($addButton instanceof Mage_Core_Block_Abstract) {
            $this->setChild('addButton', $addButton->setData([
                'label' => '', // Widget button of class 'add' has '+' icon by default
                'onclick' => 'addBySku.add()',
                'class' => 'add',
            ]));
        }

        return $this;
    }

    /**
     * HTML of "+" button, which adds new field for SKU and qty
     */
    public function getAddButtonHtml(): string
    {
        return $this->getChildHtml('addButton');
    }

    /**
     * HTML of "x" button, which removes field with SKU and qty
     */
    public function getDeleteButtonHtml(): string
    {
        return $this->getChildHtml('deleteButton');
    }

    /**
     * Returns URL to which CSV file should be submitted
     */
    abstract public function getFileUploadUrl(): string;

    /**
     * Configuration data for AddBySku instance
     */
    public function getAddBySkuDataJson(): string
    {
        $data = [
            'dataContainerId' => $this->getDataContainerId(),
            'deleteButtonHtml' => $this->getDeleteButtonHtml(),
            'fileUploaded' => Enterprise_Checkout_Helper_Data::REQUEST_PARAMETER_SKU_FILE_IMPORTED_FLAG,
            // All functions requiring listType affect error grid only
            'listType' => Enterprise_Checkout_Block_Adminhtml_Sku_Errors_Abstract::LIST_TYPE,
            'errorGridId' => $this->getErrorGridId(),
            'fileFieldName' => Enterprise_Checkout_Model_Import::FIELD_NAME_SOURCE_FILE,
            'fileUploadUrl' => $this->getFileUploadUrl(),
        ];

        return Mage::helper('core')->jsonEncode($data);
    }

    /**
     * JavaScript instance of AdminOrder or AdminCheckout
     */
    abstract public function getJsOrderObject(): string;

    /**
     * HTML ID of error grid container
     */
    abstract public function getErrorGridId(): string;

    /**
     * Retrieve context specific JavaScript
     */
    public function getContextSpecificJs(): string
    {
        return '';
    }

    /**
     * Retrieve additional JavaScript
     */
    public function getAdditionalJavascript(): string
    {
        return '';
    }
}
