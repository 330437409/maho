<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Customer account reward history block
 */
class Enterprise_Reward_Block_Customer_Reward_History extends Mage_Core_Block_Template
{
    protected ?Enterprise_Reward_Model_Resource_Reward_History_Collection $_collection = null;

    /**
     * Get history collection if needed.
     */
    public function getHistory(): Enterprise_Reward_Model_Resource_Reward_History_Collection|false
    {
        if ($this->_getCollection()->getSize() === 0) {
            return false;
        }
        return $this->_collection;
    }

    /**
     * History item points delta getter.
     */
    public function getPointsDelta(Enterprise_Reward_Model_Reward_History $item): string
    {
        return Mage::helper('enterprise_reward')->formatPointsDelta($item->getPointsDelta());
    }

    /**
     * History item points balance getter.
     */
    public function getPointsBalance(Enterprise_Reward_Model_Reward_History $item): int
    {
        return $item->getPointsBalance();
    }

    /**
     * History item currency balance getter.
     */
    public function getCurrencyBalance(Enterprise_Reward_Model_Reward_History $item): string
    {
        return (string) Mage::helper('core')->currency($item->getCurrencyAmount());
    }

    /**
     * History item reference message getter.
     */
    public function getMessage(Enterprise_Reward_Model_Reward_History $item): string
    {
        return $item->getMessage();
    }

    /**
     * History item reference additional explanation getter.
     */
    public function getExplanation(Enterprise_Reward_Model_Reward_History $item): string
    {
        return '';
    }

    /**
     * History item creation date getter.
     */
    public function getDate(Enterprise_Reward_Model_Reward_History $item): string
    {
        return Mage::helper('core')->formatDate($item->getCreatedAt(), 'short', true);
    }

    /**
     * History item expiration date getter.
     */
    public function getExpirationDate(Enterprise_Reward_Model_Reward_History $item): string
    {
        $expiresAt = $item->getExpiresAt();
        if ($expiresAt) {
            return Mage::helper('core')->formatDate($expiresAt, 'short', true);
        }
        return '';
    }

    /**
     * Return reward points update history collection by customer and website.
     */
    protected function _getCollection(): Enterprise_Reward_Model_Resource_Reward_History_Collection
    {
        if (!$this->_collection instanceof Enterprise_Reward_Model_Resource_Reward_History_Collection) {
            $websiteId = (int) Mage::app()->getWebsite()->getId();
            $model = Mage::getModel('enterprise_reward/reward_history');
            if (!$model instanceof Enterprise_Reward_Model_Reward_History) {
                throw new Mage_Core_Exception('Reward history model is unavailable.');
            }
            $collection = $model->getCollection();
            if (!$collection instanceof Enterprise_Reward_Model_Resource_Reward_History_Collection) {
                throw new Mage_Core_Exception('Reward history collection is unavailable.');
            }
            $collection
                ->addCustomerFilter(Mage::getSingleton('customer/session')->getCustomerId())
                ->addWebsiteFilter($websiteId)
                ->setExpiryConfig(Mage::helper('enterprise_reward')->getExpiryConfig())
                ->addExpirationDate($websiteId)
                ->skipExpiredDuplicates()
                ->setDefaultOrder();
            $this->_collection = $collection;
        }
        return $this->_collection;
    }

    #[\Override]
    protected function _prepareLayout(): static
    {
        if ($this->_isEnabled()) {
            $layout = $this->getLayout();
            $pager = $layout ? $layout->createBlock('page/html_pager', 'reward.history.pager') : false;
            if ($pager instanceof Mage_Page_Block_Html_Pager) {
                $pager->setCollection($this->_getCollection());
                $pager->setIsOutputRequired(false);
                $this->setChild('pager', $pager);
            }
        }
        return parent::_prepareLayout();
    }

    #[\Override]
    protected function _toHtml(): string
    {
        if ($this->_isEnabled()) {
            return parent::_toHtml();
        }
        return '';
    }

    /**
     * Whether the history is supposed to be rendered.
     */
    protected function _isEnabled(): bool
    {
        return Mage::helper('enterprise_reward')->isEnabledOnFront()
            && (bool) Mage::helper('enterprise_reward')->getGeneralConfig('publish_history');
    }
}
