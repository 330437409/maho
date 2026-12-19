<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA return view block
 */
class Enterprise_Rma_Block_Return_View extends Enterprise_Rma_Block_Form
{
    /**
     * Values for each visible attribute
     *
     * @var array<int|string, array<string, array{label: string|null, value: mixed, html: string}>>
     */
    protected array $_realValueAttributes = [];

    /**
     * Initialize block
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('rma/return/view.phtml');

        $rma = Mage::registry('current_rma');
        $order = Mage::registry('current_order');
        $this->setRma($rma instanceof Enterprise_Rma_Model_Rma ? $rma : null);
        $this->setOrder($order instanceof Mage_Sales_Model_Order ? $order : null);

        if (!$rma instanceof Enterprise_Rma_Model_Rma) {
            $this->setItems([]);
            $this->setComments([]);
            return;
        }

        $collection = Mage::getResourceModel('enterprise_rma/item_collection');
        if ($collection instanceof Enterprise_Rma_Model_Resource_Item_Collection) {
            $collection->addAttributeToSelect('*')
                ->addFieldToFilter('rma_entity_id', (int) $rma->getEntityId());
        }
        $this->setItems($collection);

        $comments = Mage::getResourceModel('enterprise_rma/rma_status_history_collection');
        if ($comments instanceof Enterprise_Rma_Model_Resource_Rma_Status_History_Collection) {
            $comments->addFieldToFilter('rma_entity_id', (int) $rma->getEntityId());
        }
        $this->setComments($comments);
    }

    /**
     * Returns attributes that are static
     *
     * @return list<string>
     */
    public function getAttributeFilter(): array
    {
        $rma = $this->getRma();
        if (!$rma instanceof Enterprise_Rma_Model_Rma) {
            return [];
        }

        $array = [];
        $collection = Mage::getResourceModel('enterprise_rma/item_collection');
        if ($collection instanceof Enterprise_Rma_Model_Resource_Item_Collection) {
            $collection->addFieldToFilter('rma_entity_id', (int) $rma->getEntityId());
            foreach ($collection as $item) {
                if ($item instanceof Enterprise_Rma_Model_Item) {
                    foreach (array_keys($item->getData()) as $attributeCode) {
                        $array[] = (string) $attributeCode;
                    }
                    break;
                }
            }
        }

        $itemModel = Mage::getModel('enterprise_rma/item');
        $itemForm = Mage::getModel('enterprise_rma/item_form');
        if ($itemForm instanceof Enterprise_Rma_Model_Item_Form && $itemModel instanceof Enterprise_Rma_Model_Item) {
            $itemForm->setFormCode('default')
                ->setStore($this->getStore())
                ->setEntity($itemModel);

            foreach ($itemForm->getSystemAttributes() ?? [] as $attribute) {
                if ($attribute->getIsVisible()) {
                    $array[] = (string) $attribute->getAttributeCode();
                }
            }
        }

        return $array;
    }

    /**
     * Gets values for each visible attribute
     *
     * $excludeAttr is optional array of attribute codes to exclude from additional data array
     *
     * @param list<string> $excludeAttr
     * @return array<int|string, array<string, array{label: string|null, value: mixed, html: string}>>
     */
    protected function _getAdditionalData(array $excludeAttr = []): array
    {
        $data = [];
        $items = $this->getItems();
        if (!is_iterable($items)) {
            return $data;
        }

        $itemForm = null;
        foreach ($items as $item) {
            if (!$item instanceof Enterprise_Rma_Model_Item) {
                continue;
            }
            if (!$itemForm instanceof Enterprise_Rma_Model_Item_Form) {
                $form = Mage::getModel('enterprise_rma/item_form');
                if (!$form instanceof Enterprise_Rma_Model_Item_Form) {
                    continue;
                }
                $form->setFormCode('default')
                    ->setStore($this->getStore())
                    ->setEntity($item);
                $itemForm = $form;
            }
            foreach ($itemForm->getAttributes() as $attribute) {
                $code = (string) $attribute->getAttributeCode();
                if ($attribute->getIsVisible() && !in_array($code, $excludeAttr, true)) {
                    $value = $attribute->getFrontend()->getValue($item);
                    $data[$item->getId()][$code] = [
                        'label' => $attribute->getStoreLabel(),
                        'value' => $value,
                        'html'  => '',
                    ];
                    if ($attribute->getFrontendInput() === 'image') {
                        $html = $this->setEntity($item)->getAttributeHtml($attribute);
                        $data[$item->getId()][$code]['html'] = is_string($html) ? $html : '';
                    }
                }
            }
        }

        return $data;
    }

    /**
     * Gets attribute value by rma item id and attribute code
     */
    public function getAttributeValue(mixed $itemId, string $attributeCode): string
    {
        if (empty($this->_realValueAttributes)) {
            $this->_realValueAttributes = $this->_getAdditionalData();
        }

        $value = $this->_realValueAttributes[$itemId][$attributeCode]['value'] ?? '';
        if (!empty($this->_realValueAttributes[$itemId][$attributeCode]['html'])) {
            $html = $this->_realValueAttributes[$itemId][$attributeCode]['html'];
        } else {
            $html = (string) $this->escapeHtml(is_scalar($value) ? (string) $value : '');
        }
        return $html;
    }

    /**
     * Gets values for each visible attribute depending on item id
     *
     * @return array<int|string, mixed>
     */
    public function getRealValueAttributes(mixed $itemId = null): array
    {
        if (empty($this->_realValueAttributes)) {
            $this->_realValueAttributes = $this->_getAdditionalData();
        }
        if ($itemId && isset($this->_realValueAttributes[$itemId])) {
            return $this->_realValueAttributes[$itemId];
        }
        return $this->_realValueAttributes;
    }

    /**
     * Gets attribute label by rma item id and attribute code
     */
    public function getAttributeLabel(mixed $itemId, string $attributeCode): string|false
    {
        if (empty($this->_realValueAttributes)) {
            $this->_realValueAttributes = $this->_getAdditionalData();
        }

        if (isset($this->_realValueAttributes[$itemId][$attributeCode])) {
            return (string) $this->_realValueAttributes[$itemId][$attributeCode]['label'];
        }

        return false;
    }

    /**
     * Gets item options
     *
     * @return array<int|string, mixed>
     */
    public function getItemOptions(Enterprise_Rma_Model_Item $item): array
    {
        $options = $item->getOptions();
        return is_array($options) ? $options : [];
    }

    public function getOrderUrl(Enterprise_Rma_Model_Rma $rma): string
    {
        return $this->getUrl('sales/order/view/', ['order_id' => $rma->getOrderId()]);
    }

    public function getBackUrl(): string
    {
        if (Mage::getSingleton('customer/session')->isLoggedIn()) {
            return $this->getUrl('rma/return/history');
        }
        return $this->getUrl('rma/guest/returns');
    }

    public function getAddress(): string
    {
        return Mage::helper('enterprise_rma')->getReturnAddress();
    }

    public function getSubmitUrl(): string
    {
        return $this->getUrl('*/*/addComment', [
            'entity_id' => (int) $this->getRequest()?->getParam('entity_id'),
            '_secure'   => $this->_isSecure(),
        ]);
    }

    public function getCustomerName(): string
    {
        if (Mage::getSingleton('customer/session')->isLoggedIn()) {
            return Mage::helper('customer')->getCustomerName();
        }
        $order = Mage::registry('current_order');
        if (!$order instanceof Mage_Sales_Model_Order) {
            return '';
        }
        $billingAddress = $order->getBillingAddress();
        if (!$billingAddress) {
            return '';
        }
        $name = '';
        $config = Mage::getSingleton('eav/config');
        $prefixAttribute = $config->getAttribute('customer', 'prefix');
        if ($prefixAttribute && $prefixAttribute->getIsVisible() && $billingAddress->getPrefix()) {
            $name .= $billingAddress->getPrefix() . ' ';
        }
        $name .= $billingAddress->getFirstname();
        $middleNameAttribute = $config->getAttribute('customer', 'middlename');
        if ($middleNameAttribute && $middleNameAttribute->getIsVisible() && $billingAddress->getMiddlename()) {
            $name .= ' ' . $billingAddress->getMiddlename();
        }
        $name .= ' ' . $billingAddress->getLastname();
        $suffixAttribute = $config->getAttribute('customer', 'suffix');
        if ($suffixAttribute && $suffixAttribute->getIsVisible() && $billingAddress->getSuffix()) {
            $name .= ' ' . $billingAddress->getSuffix();
        }
        return $name;
    }

    /**
     * Get html data of tracking info block
     */
    public function getTrackingInfo(?string $name = null): string
    {
        return $this->getBlockHtml('rma.return.tracking');
    }

    public function getTrackingNumbers(): Enterprise_Rma_Model_Resource_Shipping_Collection
    {
        $rma = $this->getRma();
        if (!$rma instanceof Enterprise_Rma_Model_Rma) {
            return Mage::getResourceModel('enterprise_rma/shipping_collection');
        }
        return $rma->getTrackingNumbers();
    }

    public function getShippingLabel(): Enterprise_Rma_Model_Shipping
    {
        $rma = $this->getRma();
        if ($rma instanceof Enterprise_Rma_Model_Rma) {
            return $rma->getShippingLabel();
        }
        $shipping = Mage::getModel('enterprise_rma/shipping');
        if (!$shipping instanceof Enterprise_Rma_Model_Shipping) {
            throw new Mage_Core_Exception('Invalid shipping model.');
        }
        return $shipping;
    }

    public function canShowButtons(): bool
    {
        $rma = $this->getRma();
        if (!$rma instanceof Enterprise_Rma_Model_Rma) {
            return false;
        }
        return (bool) (
            $this->getShippingLabel()->getId()
            && !in_array($rma->getStatus(), [
                Enterprise_Rma_Model_Rma_Source_Status::STATE_CLOSED,
                Enterprise_Rma_Model_Rma_Source_Status::STATE_PROCESSED_CLOSED,
            ], true)
        );
    }

    /**
     * Get print label button html
     */
    public function getPrintLabelButton(): string
    {
        $rma = $this->getRma();
        if (!$rma instanceof Enterprise_Rma_Model_Rma) {
            return '';
        }
        $url = $this->getUrl('*/rma/printLabel', ['id' => $rma->getId()]);
        $block = $this->getLayout()?->createBlock('core/html_link');
        if (!$block instanceof Mage_Core_Block_Html_Link) {
            return '';
        }
        return $block->setData([
            'label'   => Mage::helper('enterprise_rma')->__('Print Shipping Label'),
            'onclick' => "setLocation('" . $url . "')",
        ])
            ->setAnchorText(Mage::helper('enterprise_rma')->__('Print Shipping Label'))
            ->toHtml();
    }

    /**
     * Show packages button html
     */
    public function getShowPackagesButton(): string
    {
        $rma = $this->getRma();
        if (!$rma instanceof Enterprise_Rma_Model_Rma) {
            return '';
        }
        $block = $this->getLayout()?->createBlock('core/html_link');
        if (!$block instanceof Mage_Core_Block_Html_Link) {
            return '';
        }
        $url = Mage::helper('enterprise_rma')->getPackagePopupUrlByRmaModel($rma);
        return $block->setData([
            'href'    => 'javascript:void(0)',
            'title'   => Mage::helper('enterprise_rma')->__('Show Packages'),
            'onclick' => "popWin('" . $url . "','package','width=800,height=600,top=0,left=0,resizable=yes,scrollbars=yes'); return false;",
        ])
            ->setAnchorText(Mage::helper('enterprise_rma')->__('Show Packages'))
            ->toHtml();
    }

    /**
     * Show print shipping label html
     */
    public function getPrintShippingLabelButton(): string
    {
        $rma = $this->getRma();
        if (!$rma instanceof Enterprise_Rma_Model_Rma) {
            return '';
        }
        $block = $this->getLayout()?->createBlock('core/html_link');
        if (!$block instanceof Mage_Core_Block_Html_Link) {
            return '';
        }
        return $block->setData([
            'href'  => Mage::helper('enterprise_rma')->getPackagePopupUrlByRmaModel($rma, 'printlabel'),
            'title' => Mage::helper('enterprise_rma')->__('Print Shipping Label'),
        ])
            ->setAnchorText(Mage::helper('enterprise_rma')->__('Print Shipping Label'))
            ->toHtml();
    }

    /**
     * Get list of shipping carriers for select
     *
     * @return array<string, string>
     */
    public function getCarriers(): array
    {
        $rma = $this->getRma();
        return Mage::helper('enterprise_rma')->getShippingCarriers(
            $rma instanceof Enterprise_Rma_Model_Rma ? $rma->getStoreId() : null,
        );
    }

    /**
     * Get url for add label action
     */
    public function getAddLabelUrl(): string
    {
        $rma = $this->getRma();
        return $this->getUrl('*/*/addLabel/', [
            'entity_id' => $rma instanceof Enterprise_Rma_Model_Rma ? $rma->getEntityId() : null,
        ]);
    }

    /**
     * Get whether rma is allowed for print label
     */
    public function isPrintShippingLabelAllowed(): bool
    {
        $rma = $this->getRma();
        return $rma instanceof Enterprise_Rma_Model_Rma && $rma->isAvailableForPrintLabel();
    }
}
