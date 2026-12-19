<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward update points form
 */
class Enterprise_Reward_Block_Adminhtml_Customer_Edit_Tab_Reward_Management_Update extends Mage_Adminhtml_Block_Widget_Form
{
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
    protected function _prepareForm(): static
    {
        $helper = Mage::helper('enterprise_reward');
        $form = new Maho\Data\Form();
        $form->setHtmlIdPrefix('reward_');
        $form->setFieldNameSuffix('reward');
        $fieldset = $form->addFieldset('update_fieldset', [
            'legend' => $helper->__('Update Reward Points Balance'),
        ]);

        if (!Mage::app()->isSingleStoreMode()) {
            $fieldset->addField('store', 'select', [
                'name' => 'store_id',
                'title' => $helper->__('Store'),
                'label' => $helper->__('Store'),
                'values' => $this->_getStoreValues(),
            ]);
        }

        $fieldset->addField('points_delta', 'text', [
            'name' => 'points_delta',
            'title' => $helper->__('Update Points'),
            'label' => $helper->__('Update Points'),
            'note' => $helper->__('Enter a negative number to subtract from balance.'),
        ]);

        $fieldset->addField('comment', 'text', [
            'name' => 'comment',
            'title' => $helper->__('Comment'),
            'label' => $helper->__('Comment'),
        ]);

        $fieldset = $form->addFieldset('notification_fieldset', [
            'legend' => $helper->__('Reward Points Notifications'),
        ]);

        $fieldset->addField('update_notification', 'checkbox', [
            'name' => 'reward_update_notification',
            'label' => $helper->__('Subscribe for balance updates'),
            'checked' => (bool) $this->getCustomer()->getData('reward_update_notification'),
            'value' => 1,
        ]);

        $fieldset->addField('warning_notification', 'checkbox', [
            'name' => 'reward_warning_notification',
            'label' => $helper->__('Subscribe for points expiration notifications'),
            'checked' => (bool) $this->getCustomer()->getData('reward_warning_notification'),
            'value' => 1,
        ]);

        $this->setForm($form);
        return parent::_prepareForm();
    }

    /**
     * Retrieve source values for store drop-down.
     *
     * @return array<int|string, mixed>
     */
    protected function _getStoreValues(): array
    {
        $customer = $this->getCustomer();
        $systemStore = Mage::getModel('adminhtml/system_store');
        if (!$systemStore instanceof Mage_Adminhtml_Model_System_Store) {
            return [];
        }
        if (!$customer->getWebsiteId()
            || Mage::app()->isSingleStoreMode()
            || $customer->getSharingConfig()->isGlobalScope()
        ) {
            return $systemStore->getStoreValuesForForm();
        }

        $customerWebsiteId = (int) $customer->getWebsiteId();
        $stores = $systemStore->getStoresStructure(false, [], [], [$customerWebsiteId]);
        $values = [];

        $nonEscapableNbspChar = html_entity_decode('&#160;', ENT_NOQUOTES, 'UTF-8');
        foreach ($stores as $website) {
            $values[] = [
                'label' => $this->escapeHtml((string) ($website['label'] ?? '')),
                'value' => [],
            ];
            if (isset($website['children']) && is_array($website['children'])) {
                foreach ($website['children'] as $group) {
                    if (isset($group['children']) && is_array($group['children'])) {
                        $options = [];
                        foreach ($group['children'] as $storeId => $store) {
                            $options[] = [
                                'label' => str_repeat($nonEscapableNbspChar, 4)
                                    . (string) ($store['label'] ?? ''),
                                'value' => $store['value'] ?? $storeId,
                            ];
                        }
                        $values[] = [
                            'label' => str_repeat($nonEscapableNbspChar, 4)
                                . $this->escapeHtml((string) ($group['label'] ?? '')),
                            'value' => $options,
                        ];
                    }
                }
            }
        }
        return $values;
    }
}
