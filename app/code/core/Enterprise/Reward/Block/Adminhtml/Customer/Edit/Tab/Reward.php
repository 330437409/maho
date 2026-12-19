<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward tab block
 */
class Enterprise_Reward_Block_Adminhtml_Customer_Edit_Tab_Reward extends Mage_Adminhtml_Block_Template implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    #[\Override]
    public function getTabLabel(): string
    {
        return Mage::helper('enterprise_reward')->__('Reward Points');
    }

    #[\Override]
    public function getTabTitle(): string
    {
        return Mage::helper('enterprise_reward')->__('Reward Points');
    }

    #[\Override]
    public function canShowTab(): bool
    {
        $customer = Mage::registry('current_customer');
        return $customer instanceof Mage_Customer_Model_Customer
            && (bool) $customer->getId()
            && Mage::helper('enterprise_reward')->isEnabled()
            && (bool) Mage::getSingleton('admin/session')
                ->isAllowed(Enterprise_Reward_Helper_Data::XML_PATH_PERMISSION_BALANCE);
    }

    #[\Override]
    public function isHidden(): bool
    {
        return false;
    }

    #[\Override]
    protected function _prepareLayout(): static
    {
        $layout = $this->getLayout();
        if ($layout) {
            $accordion = $layout->createBlock('adminhtml/widget_accordion');
            if ($accordion instanceof Mage_Adminhtml_Block_Widget_Accordion) {
                $accordion->addItem('reward_points_history', [
                    'title' => Mage::helper('enterprise_reward')->__('Reward Points History'),
                    'open' => false,
                    'class' => '',
                    'ajax' => true,
                    'content_url' => $this->getUrl('*/customer_reward/history', ['_current' => true]),
                ]);
                $this->setChild('history_accordion', $accordion);
            }
        }

        return parent::_prepareLayout();
    }

    /**
     * Predecessor tab ID getter.
     */
    public function getAfter(): string
    {
        return 'tags';
    }
}
