<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA return create block
 */
class Enterprise_Rma_Block_Return_Create extends Enterprise_Rma_Block_Form
{
    /**
     * Initialize block
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $order = Mage::registry('current_order');
        if (!$order instanceof Mage_Sales_Model_Order) {
            return;
        }
        $this->setOrder($order);

        $items = Mage::helper('enterprise_rma')->getOrderItems($order);
        $this->setItems($items);

        $session = Mage::getSingleton('core/session');
        $formData = $session->getRmaFormData(true);
        if (!empty($formData) && is_array($formData)) {
            $data = new Maho\DataObject();
            $data->addData($formData);
            $this->setFormData($data);
        } else {
            $this->setFormData(new Maho\DataObject());
        }
        $errorKeys = $session->getRmaErrorKeys(true);
        if (!empty($errorKeys) && is_array($errorKeys)) {
            $data = new Maho\DataObject();
            $data->addData($errorKeys);
            $this->setErrorKeys($data);
        }
    }

    /**
     * Retrieves item qty available for return
     */
    public function getAvailableQty(Mage_Sales_Model_Order_Item $item): int|float
    {
        $return = (float) $item->getAvailableQty();
        if (!$item->getIsQtyDecimal()) {
            return (int) $return;
        }
        return $return;
    }

    public function getBackUrl(): string
    {
        return Mage::getUrl('sales/order/history');
    }

    /**
     * Prepare rma item attributes
     *
     * @return array<string, Mage_Eav_Model_Attribute>
     */
    public function getAttributes(): array
    {
        $itemModel = Mage::getModel('enterprise_rma/item');
        $itemForm = Mage::getModel('enterprise_rma/item_form');
        if (!$itemForm instanceof Enterprise_Rma_Model_Item_Form
            || !$itemModel instanceof Enterprise_Rma_Model_Item
        ) {
            return [];
        }
        $itemForm->setFormCode('default')
            ->setStore($this->getStore())
            ->setEntity($itemModel);

        $attributes = [];
        foreach ($itemForm->getSystemAttributes() ?? [] as $attribute) {
            if ($attribute->getIsVisible()) {
                $attributes[(string) $attribute->getAttributeCode()] = $attribute;
            }
        }
        foreach ($itemForm->getUserAttributes() ?? [] as $attribute) {
            if ($attribute->getIsVisible()) {
                $attributes[(string) $attribute->getAttributeCode()] = $attribute;
            }
        }

        uasort($attributes, $this->_compareSortOrder(...));

        return $attributes;
    }

    /**
     * Retrieves Contact Email Address on error
     */
    public function getContactEmail(): string
    {
        $data = $this->getFormData();
        if (!$data instanceof Maho\DataObject) {
            return '';
        }
        return (string) $this->escapeHtml((string) $data->getCustomerCustomEmail());
    }

    /**
     * Compares sort order of attributes
     */
    protected function _compareSortOrder(
        Mage_Eav_Model_Attribute $a,
        Mage_Eav_Model_Attribute $b,
    ): int {
        $diff = (int) $a->getData('sort_order') - (int) $b->getData('sort_order');
        return $diff ? ($diff > 0 ? 1 : -1) : 0;
    }
}
