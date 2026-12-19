<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support sysreport view container
 */
class Enterprise_Support_Block_Adminhtml_Sysreport_View extends Mage_Adminhtml_Block_Widget_Form_Container
{
    /**
     * Add back button
     */
    public function __construct()
    {
        $this->_controller = 'adminhtml_sysreport';
        $this->_blockGroup = 'enterprise_support';
        $this->_mode = 'view';
        parent::__construct();

        $this->removeButton('reset');
        $this->updateButton('save', 'label', Mage::helper('adminhtml')->__('Download'));
        $this->updateButton('save', 'onclick', "setLocation('{$this->getDownloadUrl()}')");
        $this->updateButton(
            'delete',
            'onclick',
            'deleteConfirm(\''
            . Mage::helper('core')->jsQuoteEscape(
                Mage::helper('enterprise_support')->__('Are you sure you want to delete the system report?'),
            )
            . '\', \'' . $this->getDeleteUrl() . '\')',
        );
        $this->addButton('go_to_top', [
            'label' => Mage::helper('adminhtml')->__('Go to Top'),
            'onclick' => 'setLocation(\'#top\')',
            'class' => 'go',
        ], 0, 1);
    }

    /**
     * Get header text for system report view page
     */
    #[\Override]
    public function getHeaderText(): string
    {
        $systemReport = $this->getSystemReport();
        if ($systemReport && $systemReport->getId()) {
            $dateString = (string) $systemReport->getCreatedAt();
            return $this->escapeHtml(
                $dateString . ' ' . Mage::helper('enterprise_support')->getSinceTimeString($dateString),
            );
        }
        return Mage::helper('enterprise_support')->__("Requested report doesn't exist");
    }

    /**
     * Retrieve current system report model
     */
    public function getSystemReport(): ?Enterprise_Support_Model_Sysreport
    {
        $report = Mage::registry('current_sysreport');
        return $report instanceof Enterprise_Support_Model_Sysreport ? $report : null;
    }

    /**
     * Retrieve download URL
     */
    public function getDownloadUrl(): string
    {
        $request = $this->getRequest();
        return $this->getUrl(
            '*/*/download',
            [$this->_objectId => $request ? $request->getParam($this->_objectId) : null],
        );
    }
}
