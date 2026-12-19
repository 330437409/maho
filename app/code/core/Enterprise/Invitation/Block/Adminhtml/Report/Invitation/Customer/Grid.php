<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Adminhtml invitation customer report grid
 */
class Enterprise_Invitation_Block_Adminhtml_Report_Invitation_Customer_Grid extends Mage_Adminhtml_Block_Report_Grid
{
    #[\Override]
    protected function _prepareCollection(): static
    {
        parent::_prepareCollection();
        $collection = $this->getCollection();
        if ($collection instanceof Mage_Reports_Model_Resource_Report_Collection) {
            $collection->initReport('enterprise_invitation/report_invitation_customer_collection');
        }
        return $this;
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_invitation');

        $this->addColumn('id', [
            'header' => $helper->__('ID'),
            'index' => 'entity_id',
        ]);

        $this->addColumn('name', [
            'header' => $helper->__('Name'),
            'index' => 'name',
        ]);

        $this->addColumn('email', [
            'header' => $helper->__('Email'),
            'index' => 'email',
        ]);

        $this->addColumn('group', [
            'header' => $helper->__('Group'),
            'index' => 'group_name',
        ]);

        $this->addColumn('sent', [
            'header' => $helper->__('Invitations Sent'),
            'type' => 'number',
            'index' => 'sent',
        ]);

        $this->addColumn('accepted', [
            'header' => $helper->__('Invitations Accepted'),
            'type' => 'number',
            'index' => 'accepted',
        ]);

        $this->addExportType('*/*/exportCustomerCsv', $helper->__('CSV'));
        $this->addExportType('*/*/exportCustomerExcel', $helper->__('Excel XML'));

        return parent::_prepareColumns();
    }
}
