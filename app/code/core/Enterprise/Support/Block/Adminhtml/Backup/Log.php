<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support backup log block
 */
class Enterprise_Support_Block_Adminhtml_Backup_Log extends Mage_Adminhtml_Block_Widget_Container
{
    /**
     * Current backup
     */
    protected ?Enterprise_Support_Model_Backup $_backup = null;

    /**
     * Add back button
     */
    public function __construct()
    {
        parent::__construct();
        $this->_addButton('back', [
            'label' => Mage::helper('enterprise_support')->__('Back'),
            'onclick' => "setLocation('" . $this->getUrl('*/*/') . "')",
            'class' => 'back',
        ]);
    }

    /**
     * Header text getter
     */
    #[\Override]
    public function getHeaderText(): string
    {
        return Mage::helper('enterprise_support')->__('Backup Log Details');
    }

    /**
     * Get Backup
     */
    public function getBackup(): Enterprise_Support_Model_Backup
    {
        if (!$this->_backup) {
            $request = $this->getRequest();
            $id = $request ? (int) $request->getParam('id', 0) : 0;
            $backup = Mage::getModel('enterprise_support/backup');
            if (!$backup instanceof Enterprise_Support_Model_Backup) {
                Mage::throwException(Mage::helper('enterprise_support')->__('Unable to load backup model.'));
            }
            $this->_backup = $backup->load($id);
        }

        return $this->_backup;
    }

    /**
     * Set Backup
     */
    public function setBackup(Enterprise_Support_Model_Backup $backup): void
    {
        $this->_backup = $backup;
    }
}
