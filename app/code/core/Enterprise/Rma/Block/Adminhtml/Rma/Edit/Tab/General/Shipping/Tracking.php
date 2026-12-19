<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Shipment tracking
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_Shipping_Tracking extends Mage_Adminhtml_Block_Template
{
    /**
     * Retrieve RMA model instance
     */
    public function getRma(): ?Enterprise_Rma_Model_Rma
    {
        $rma = Mage::registry('current_rma');
        return $rma instanceof Enterprise_Rma_Model_Rma ? $rma : null;
    }

    /**
     * Gets available carriers
     *
     * @return array<string, string>
     */
    public function getCarriers(): array
    {
        $rma = $this->getRma();
        return Mage::helper('enterprise_rma')->getAllowedShippingCarriers($rma ? $rma->getStoreId() : null);
    }

    /**
     * Gets all tracks
     */
    public function getAllTracks(): Enterprise_Rma_Model_Resource_Shipping_Collection
    {
        $collection = Mage::getResourceModel('enterprise_rma/shipping_collection');
        if (!$collection instanceof Enterprise_Rma_Model_Resource_Shipping_Collection) {
            throw new Mage_Core_Exception('Invalid shipping collection.');
        }
        $rma = $this->getRma();
        return $collection
            ->addFieldToFilter('rma_entity_id', $rma ? $rma->getId() : 0)
            ->addFieldToFilter('is_admin', ['neq' => Enterprise_Rma_Model_Shipping::IS_ADMIN_STATUS_ADMIN_LABEL]);
    }

    /**
     * Prepares layout of block
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $onclick = "submitAndReloadArea(document.getElementById('shipment_tracking_info').parentNode, '"
            . $this->getSubmitUrl() . "')";
        $button = $this->getLayout()?->createBlock('adminhtml/widget_button');
        if ($button instanceof Mage_Core_Block_Abstract) {
            $button->setData([
                'label'   => Mage::helper('sales')->__('Add'),
                'class'   => 'save',
                'onclick' => $onclick,
            ]);
            $this->setChild('save_button', $button);
        }
        return parent::_prepareLayout();
    }

    /**
     * Retrieve shipment model instance
     */
    public function getShipment(): ?Mage_Sales_Model_Order_Shipment
    {
        $shipment = Mage::registry('current_shipment');
        return $shipment instanceof Mage_Sales_Model_Order_Shipment ? $shipment : null;
    }

    /**
     * Retrieve save url
     */
    public function getSubmitUrl(): string
    {
        $rma = $this->getRma();
        return $this->getUrl('*/*/addTrack/', ['id' => $rma ? $rma->getId() : null]);
    }

    /**
     * Retrieve save button html
     */
    public function getSaveButtonHtml(): string
    {
        return $this->getChildHtml('save_button');
    }

    /**
     * Retrieve remove url
     */
    public function getRemoveUrl(Enterprise_Rma_Model_Shipping $track): string
    {
        $rma = $this->getRma();
        return $this->getUrl('*/*/removeTrack/', [
            'id'       => $rma ? $rma->getId() : null,
            'track_id' => $track->getId(),
        ]);
    }

    /**
     * Get Carrier Title
     */
    public function getCarrierTitle(string $code): string
    {
        $carrier = Mage::getSingleton('shipping/config')->getCarrierInstance($code);
        if ($carrier) {
            return (string) $carrier->getConfigData('title');
        }
        return Mage::helper('sales')->__('Custom Value');
    }
}
