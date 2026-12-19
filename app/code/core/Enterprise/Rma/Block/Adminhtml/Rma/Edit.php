<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA edit container
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    /**
     * Variable to store RMA instance
     */
    protected ?Enterprise_Rma_Model_Rma $_rma = null;

    /**
     * Initialize RMA edit page. Set management buttons
     */
    public function __construct()
    {
        $this->_objectId = 'entity_id';
        $this->_controller = 'adminhtml_rma';
        $this->_blockGroup = 'enterprise_rma';

        parent::__construct();

        $rma = $this->getRma();
        $statusIsClosed = $rma && in_array(
            $rma->getData('status'),
            [
                Enterprise_Rma_Model_Rma_Source_Status::STATE_CLOSED,
                Enterprise_Rma_Model_Rma_Source_Status::STATE_PROCESSED_CLOSED,
            ],
            true,
        );

        $helper = Mage::helper('enterprise_rma');
        if (!$statusIsClosed) {
            $this->_addButton('save_and_edit_button', [
                'label'   => $helper->__('Save and Continue Edit'),
                'onclick' => 'saveAndContinueEdit()',
                'class'   => 'save',
            ], 100);
            $this->_formScripts[] = 'function saveAndContinueEdit() {
                editForm.submit(document.getElementById(\'edit_form\').action + \'back/edit/\');}';

            $confirmationMessage = Mage::helper('core')->jsQuoteEscape(
                $helper->__('Are you sure you want to close this RMA request?'),
            );
            $this->_addButton('close', [
                'label'   => $helper->__('Close'),
                'onclick' => 'confirmSetLocation(\'' . $confirmationMessage . '\', \'' . $this->getCloseUrl() . '\')',
            ]);
        } else {
            $this->_removeButton('save');
            $this->_removeButton('reset');
        }

        $this->_addButton('print', [
            'label'   => $helper->__('Print'),
            'class'   => 'save',
            'onclick' => 'setLocation(\'' . $this->getPrintUrl() . '\')',
        ], 101);

        $this->_removeButton('delete');
    }

    /**
     * Get URL for back (reset) button
     */
    #[\Override]
    public function getBackUrl(): string
    {
        $request = $this->getRequest();
        $referer = $request ? (string) $request->getServer('HTTP_REFERER') : '';
        $rma = $this->getRma();
        if ($rma && str_contains($referer, 'sales_order')) {
            return $this->getUrl('*/sales_order/view/', [
                'order_id'   => $rma->getData('order_id'),
                'active_tab' => 'order_rma',
            ]);
        }

        if ($rma && str_contains($referer, 'customer')) {
            return $this->getUrl('*/customer/edit/', [
                'id'         => $rma->getData('customer_id'),
                'active_tab' => 'customer_edit_tab_rma',
            ]);
        }
        return parent::getBackUrl();
    }

    /**
     * Declare rma instance
     */
    public function getRma(): ?Enterprise_Rma_Model_Rma
    {
        if ($this->_rma === null) {
            $rma = Mage::registry('current_rma');
            $this->_rma = $rma instanceof Enterprise_Rma_Model_Rma ? $rma : null;
        }
        return $this->_rma;
    }

    /**
     * Get header text for RMA edit page
     */
    #[\Override]
    public function getHeaderText(): string
    {
        $rma = $this->getRma();
        if ($rma && $rma->getId()) {
            return Mage::helper('enterprise_rma')->__(
                'RMA #%s - %s',
                $rma->getData('increment_id'),
                $rma->getStatusLabel(),
            );
        }
        return '';
    }

    /**
     * Get form action URL
     */
    #[\Override]
    public function getFormActionUrl(): ?string
    {
        $rma = $this->getRma();
        return $this->getUrl('*/*/save', ['rma_id' => $rma ? $rma->getId() : null]);
    }

    /**
     * Get print RMA action URL
     */
    public function getPrintUrl(): string
    {
        $rma = $this->getRma();
        return $this->getUrl('*/*/print', ['rma_id' => $rma ? $rma->getId() : null]);
    }

    /**
     * Get close RMA action URL
     */
    public function getCloseUrl(): string
    {
        $rma = $this->getRma();
        return $this->getUrl('*/*/close', ['entity_id' => $rma ? $rma->getId() : null]);
    }
}
