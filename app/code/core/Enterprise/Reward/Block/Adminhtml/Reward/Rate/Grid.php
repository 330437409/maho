<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward rate grid
 */
class Enterprise_Reward_Block_Adminhtml_Reward_Rate_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('rewardRatesGrid');
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        $model = Mage::getModel('enterprise_reward/reward_rate');
        if ($model instanceof Enterprise_Reward_Model_Reward_Rate) {
            $collection = $model->getCollection();
            if ($collection instanceof Enterprise_Reward_Model_Resource_Reward_Rate_Collection) {
                $this->setCollection($collection);
            }
        }
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_reward');

        $this->addColumn('rate_id', [
            'header' => $helper->__('ID'),
            'align' => 'left',
            'index' => 'rate_id',
            'width' => 1,
        ]);

        $sourceWebsite = Mage::getModel('enterprise_reward/source_website');
        $this->addColumn('website_id', [
            'header' => $helper->__('Website'),
            'index' => 'website_id',
            'type' => 'options',
            'options' => $sourceWebsite instanceof Enterprise_Reward_Model_Source_Website
                ? $sourceWebsite->toOptionArray()
                : [],
        ]);

        $sourceCustomerGroups = Mage::getModel('enterprise_reward/source_customer_groups');
        $this->addColumn('customer_group_id', [
            'header' => $helper->__('Customer Group'),
            'index' => 'customer_group_id',
            'type' => 'options',
            'options' => $sourceCustomerGroups instanceof Enterprise_Reward_Model_Source_Customer_Groups
                ? $sourceCustomerGroups->toOptionArray()
                : [],
        ]);

        $this->addColumn('rate', [
            'renderer' => 'enterprise_reward/adminhtml_reward_rate_grid_renderer_rate',
            'header' => $helper->__('Rate'),
            'filter' => false,
            'sortable' => false,
            'html_decorators' => ['nobr'],
        ]);

        return parent::_prepareColumns();
    }

    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        return $this->getUrl('*/*/edit', ['rate_id' => $row->getId()]);
    }

}
