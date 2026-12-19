<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Comments History Block at RMA page
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_History extends Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_Abstract
{
    /**
     * Prepare child blocks
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $onclick = "submitAndReloadArea(document.getElementById('rma-history-block').parentNode, '"
            . $this->getSubmitUrl() . "')";
        $button = $this->getLayout()?->createBlock('adminhtml/widget_button');
        if ($button instanceof Mage_Core_Block_Abstract) {
            $button->setData([
                'label'   => Mage::helper('enterprise_rma')->__('Submit Comment'),
                'class'   => 'save',
                'onclick' => $onclick,
            ]);
            $this->setChild('submit_button', $button);
        }

        return parent::_prepareLayout();
    }

    /**
     * Get config value - is Enabled RMA Comments Email
     */
    public function canSendCommentEmail(): bool
    {
        $configRmaEmail = Mage::getSingleton('enterprise_rma/config');
        $order = $this->getOrder();
        if (!$configRmaEmail instanceof Enterprise_Rma_Model_Config || !$order) {
            return false;
        }
        $configRmaEmail->init($configRmaEmail->getRootCommentEmail(), $order->getStore());
        return $configRmaEmail->isEnabled();
    }

    /**
     * Get config value - is Enabled RMA Email
     */
    public function canSendConfirmationEmail(): bool
    {
        $configRmaEmail = Mage::getSingleton('enterprise_rma/config');
        $order = $this->getOrder();
        if (!$configRmaEmail instanceof Enterprise_Rma_Model_Config || !$order) {
            return false;
        }
        $configRmaEmail->init($configRmaEmail->getRootRmaEmail(), $order->getStore());
        return $configRmaEmail->isEnabled();
    }

    /**
     * Get URL to add comment action
     */
    public function getSubmitUrl(): string
    {
        return $this->getUrl('*/*/addComment', ['id' => $this->getRmaData('entity_id')]);
    }

    /**
     * Get RMA comments
     */
    public function getComments(): Enterprise_Rma_Model_Resource_Rma_Status_History_Collection
    {
        $collection = Mage::getResourceModel('enterprise_rma/rma_status_history_collection');
        if (!$collection instanceof Enterprise_Rma_Model_Resource_Rma_Status_History_Collection) {
            throw new Mage_Core_Exception('Invalid history collection.');
        }
        $rma = Mage::registry('current_rma');
        return $collection->addFieldToFilter(
            'rma_entity_id',
            $rma instanceof Enterprise_Rma_Model_Rma ? $rma->getId() : 0,
        );
    }
}
