<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward points balance grid
 */
class Enterprise_Reward_Block_Adminhtml_Customer_Edit_Tab_Reward_Management_Balance_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    /**
     * Flag to store if customer has orphan points.
     */
    protected bool $_customerHasOrphanPoints = false;

    public function __construct()
    {
        parent::__construct();
        $this->setId('rewardPointsBalanceGrid');
        $this->setUseAjax(true);
        $this->setFilterVisibility(false);
        $this->setPagerVisibility(false);
    }

    /**
     * Getter for current customer.
     */
    public function getCustomer(): Mage_Customer_Model_Customer
    {
        $customer = Mage::registry('current_customer');
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            throw new Mage_Core_Exception('Customer is unavailable.');
        }
        return $customer;
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        $model = Mage::getModel('enterprise_reward/reward');
        if ($model instanceof Enterprise_Reward_Model_Reward) {
            $collection = $model->getCollection();
            if ($collection instanceof Enterprise_Reward_Model_Resource_Reward_Collection) {
                $collection->addFieldToFilter('customer_id', (int) $this->getCustomer()->getId());
                $this->setCollection($collection);
            }
        }
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _afterLoadCollection(): static
    {
        parent::_afterLoadCollection();
        $helper = Mage::helper('enterprise_reward');
        $collection = $this->getCollection();
        if ($collection) {
            foreach ($collection as $item) {
                if (!$item instanceof Enterprise_Reward_Model_Reward) {
                    continue;
                }
                $website = $item->getData('website_id');
                if ($website !== null) {
                    $minBalance = $helper->getGeneralConfig('min_points_balance', (int) $website);
                    $maxBalance = $helper->getGeneralConfig('max_points_balance', (int) $website);
                    $item->addData([
                        'min_points_balance' => (int) $minBalance,
                        'max_points_balance' => !((int) $maxBalance)
                            ? Mage::helper('adminhtml')->__('Unlimited')
                            : $maxBalance,
                    ]);
                } else {
                    $this->_customerHasOrphanPoints = true;
                    $item->addData([
                        'min_points_balance' => Mage::helper('adminhtml')->__('No Data'),
                        'max_points_balance' => Mage::helper('adminhtml')->__('No Data'),
                    ]);
                }
                $item->setCustomer($this->getCustomer());
            }
        }
        return $this;
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_reward');
        $sourceWebsite = Mage::getModel('enterprise_reward/source_website');
        $websiteOptions = $sourceWebsite instanceof Enterprise_Reward_Model_Source_Website
            ? $sourceWebsite->toOptionArray(false)
            : [];

        $this->addColumn('website_id', [
            'header' => $helper->__('Website'),
            'index' => 'website_id',
            'sortable' => false,
            'type' => 'options',
            'options' => $websiteOptions,
        ]);

        $this->addColumn('points_balance', [
            'header' => $helper->__('Balance'),
            'index' => 'points_balance',
            'sortable' => false,
            'align' => 'center',
        ]);

        $this->addColumn('currency_amount', [
            'header' => $helper->__('Currency Amount'),
            'getter' => 'getFormatedCurrencyAmount',
            'align' => 'right',
            'sortable' => false,
        ]);

        $this->addColumn('min_balance', [
            'header' => $helper->__('Minimum Reward Points Balance to be able to Redeem'),
            'index' => 'min_points_balance',
            'sortable' => false,
            'align' => 'center',
        ]);

        $this->addColumn('max_balance', [
            'header' => $helper->__('Cap Reward Points Balance At'),
            'index' => 'max_points_balance',
            'sortable' => false,
            'align' => 'center',
        ]);

        return parent::_prepareColumns();
    }

    /**
     * Return url to delete orphan points.
     */
    public function getDeleteOrphanPointsUrl(): string
    {
        return $this->getUrl('*/customer_reward/deleteOrphanPoints', ['_current' => true]);
    }

    /**
     * Processing block html after rendering.
     */
    #[\Override]
    protected function _afterToHtml(string $html): ?string
    {
        $html = (string) parent::_afterToHtml($html);
        if ($this->_customerHasOrphanPoints) {
            $layout = $this->getLayout();
            $deleteOrphanPointsButton = $layout
                ? $layout->createBlock('adminhtml/widget_button')
                : false;
            if ($deleteOrphanPointsButton instanceof Mage_Core_Block_Abstract) {
                $deleteOrphanPointsButton->setData([
                    'label' => Mage::helper('enterprise_reward')->__('Delete Orphan Points'),
                    'onclick' => 'setLocation(\'' . $this->getDeleteOrphanPointsUrl() . '\')',
                    'class' => 'scalable delete',
                ]);
                $html .= $deleteOrphanPointsButton->toHtml();
            }
        }
        return $html;
    }

    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        return '';
    }
}
