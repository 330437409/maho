<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * "Add by SKU" error block
 *
 * @method $this setListType(string $value)
 * @method string getListType()
 */
abstract class Enterprise_Checkout_Block_Adminhtml_Sku_Errors_Abstract extends Mage_Adminhtml_Block_Widget
{
    public const string LIST_TYPE = 'errors';

    /**
     * List of failed items
     *
     * @var list<array<string, mixed>>|null
     */
    protected ?array $_failedItems = null;

    protected ?Enterprise_Checkout_Model_Cart $_cart = null;

    /**
     * Define ID
     */
    public function __construct()
    {
        parent::__construct();
        $this->setListType(self::LIST_TYPE);
        $this->setTemplate('enterprise/checkout/sku/errors.phtml');
    }

    /**
     * Accordion header
     */
    public function getHeaderText(): string
    {
        return $this->__(
            '<span id="sku-attention-num">%s</span> product(s) require attention',
            count($this->getFailedItems()),
        );
    }

    /**
     * Retrieve CSS class for header
     */
    public function getHeaderCssClass(): string
    {
        return 'sku-errors';
    }

    /**
     * Retrieve "Remove All" button
     */
    public function getButtonsHtml(?string $area = null): string
    {
        $button = $this->getLayout()?->createBlock('adminhtml/widget_button');
        if (!$button instanceof Mage_Core_Block_Abstract) {
            return '';
        }
        return $button->setData([
            'label' => $this->__('Remove All'),
            'onclick' => 'addBySku.removeAllFailed()',
            'class' => 'delete',
        ])->toHtml();
    }

    /**
     * Retrieve items marked as unsuccessful after prepareAddProductsBySku()
     *
     * @return list<array<string, mixed>>
     */
    public function getFailedItems(): array
    {
        $this->_failedItems ??= $this->getCart()->getFailedItems();
        return $this->_failedItems;
    }

    /**
     * Retrieve url to configure item
     */
    abstract public function getConfigureUrl(): string;

    /**
     * Disable output of error grid in case no errors occurred
     */
    #[\Override]
    protected function _toHtml(): string
    {
        $this->getFailedItems();
        if (empty($this->_failedItems)) {
            return '';
        }
        return parent::_toHtml();
    }

    /**
     * Implementation-specific JavaScript to be inserted into template
     */
    public function getAdditionalJavascript(): string
    {
        return '';
    }

    /**
     * Retrieve cart instance
     */
    public function getCart(): Enterprise_Checkout_Model_Cart
    {
        if ($this->_cart === null) {
            $cart = Mage::getSingleton('enterprise_checkout/cart');
            if (!$cart instanceof Enterprise_Checkout_Model_Cart) {
                Mage::throwException('Unable to load enterprise checkout cart model.');
            }
            $this->_cart = $cart;
        }
        return $this->_cart;
    }

    /**
     * Retrieve current store instance
     */
    abstract public function getStore(): Mage_Core_Model_Store;

    /**
     * Get title of button that adds products from grid
     */
    abstract public function getAddButtonTitle(): string;
}
