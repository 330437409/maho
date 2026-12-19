<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Adminhtml invitation order conversion report grid
 */
class Enterprise_Invitation_Block_Adminhtml_Report_Invitation_Order_Grid extends Mage_Adminhtml_Block_Report_Grid
{
    #[\Override]
    protected function _prepareCollection(): static
    {
        parent::_prepareCollection();
        $collection = $this->getCollection();
        if ($collection instanceof Mage_Reports_Model_Resource_Report_Collection) {
            $collection->initReport('enterprise_invitation/report_invitation_order_collection');
        }
        return $this;
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_invitation');

        $this->addColumn('sent', [
            'header' => $helper->__('Invitations Sent'),
            'type' => 'number',
            'index' => 'sent',
            'width' => '200',
        ]);

        $this->addColumn('accepted', [
            'header' => $helper->__('Invitations Accepted'),
            'type' => 'number',
            'index' => 'accepted',
            'width' => '200',
        ]);

        $this->addColumn('purchased', [
            'header' => $helper->__('Accepted and Purchased'),
            'type' => 'number',
            'index' => 'purchased',
            'width' => '220',
        ]);

        $this->addColumn('purchased_rate', [
            'header' => $helper->__('Conversion Rate'),
            'index' => 'purchased_rate',
            'renderer' => 'enterprise_invitation/adminhtml_grid_column_renderer_percent',
            'type' => 'string',
            'width' => '100',
        ]);

        $this->addExportType('*/*/exportOrderCsv', $helper->__('CSV'));
        $this->addExportType('*/*/exportOrderExcel', $helper->__('Excel XML'));

        return parent::_prepareColumns();
    }
}
