<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Adminhtml invitation general report grid
 */
class Enterprise_Invitation_Block_Adminhtml_Report_Invitation_General_Grid extends Mage_Adminhtml_Block_Report_Grid
{
    #[\Override]
    protected function _prepareCollection(): static
    {
        parent::_prepareCollection();
        $collection = $this->getCollection();
        if ($collection instanceof Mage_Reports_Model_Resource_Report_Collection) {
            $collection->initReport('enterprise_invitation/report_invitation_collection');
        }
        return $this;
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_invitation');

        $this->addColumn('sent', [
            'header' => $helper->__('Sent'),
            'type' => 'number',
            'index' => 'sent',
        ]);

        $this->addColumn('accepted', [
            'header' => $helper->__('Accepted'),
            'type' => 'number',
            'index' => 'accepted',
            'width' => '',
        ]);

        $this->addColumn('canceled', [
            'header' => $helper->__('Discarded'),
            'type' => 'number',
            'index' => 'canceled',
            'width' => '',
        ]);

        $this->addColumn('accepted_rate', [
            'header' => $helper->__('Acceptance Rate'),
            'index' => 'accepted_rate',
            'renderer' => 'enterprise_invitation/adminhtml_grid_column_renderer_percent',
            'type' => 'string',
            'width' => '170',
        ]);

        $this->addColumn('canceled_rate', [
            'header' => $helper->__('Discard Rate'),
            'index' => 'canceled_rate',
            'type' => 'number',
            'renderer' => 'enterprise_invitation/adminhtml_grid_column_renderer_percent',
            'width' => '170',
        ]);

        $this->addExportType('*/*/exportCsv', $helper->__('CSV'));
        $this->addExportType('*/*/exportExcel', $helper->__('Excel XML'));

        return parent::_prepareColumns();
    }
}
