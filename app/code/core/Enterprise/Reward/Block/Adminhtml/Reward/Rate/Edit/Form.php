<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward rate edit form
 */
class Enterprise_Reward_Block_Adminhtml_Reward_Rate_Edit_Form extends Mage_Adminhtml_Block_Widget_Form
{
    /**
     * Getter for current rate.
     */
    public function getRate(): Enterprise_Reward_Model_Reward_Rate
    {
        $rate = Mage::registry('current_reward_rate');
        if (!$rate instanceof Enterprise_Reward_Model_Reward_Rate) {
            throw new Mage_Core_Exception('Reward rate is unavailable.');
        }
        return $rate;
    }

    #[\Override]
    protected function _prepareForm(): static
    {
        $helper = Mage::helper('enterprise_reward');
        $form = new Maho\Data\Form([
            'id' => 'edit_form',
            'action' => $this->getUrl('*/*/save', ['_current' => true]),
            'method' => 'post',
        ]);
        $form->setFieldNameSuffix('rate');
        $fieldset = $form->addFieldset('base_fieldset', [
            'legend' => $helper->__('Reward Exchange Rate Information'),
        ]);

        $sourceWebsite = Mage::getModel('enterprise_reward/source_website');
        $field = $fieldset->addField('website_id', 'select', [
            'name' => 'website_id',
            'title' => $helper->__('Website'),
            'label' => $helper->__('Website'),
            'values' => $sourceWebsite instanceof Enterprise_Reward_Model_Source_Website
                ? $sourceWebsite->toOptionArray()
                : [],
        ]);
        $layout = $this->getLayout();
        $renderer = $layout
            ? $layout->createBlock('adminhtml/store_switcher_form_renderer_fieldset_element')
            : false;
        if ($renderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
            $field->setRenderer($renderer);
        }

        $sourceCustomerGroups = Mage::getModel('enterprise_reward/source_customer_groups');
        $fieldset->addField('customer_group_id', 'select', [
            'name' => 'customer_group_id',
            'title' => $helper->__('Customer Group'),
            'label' => $helper->__('Customer Group'),
            'values' => $sourceCustomerGroups instanceof Enterprise_Reward_Model_Source_Customer_Groups
                ? $sourceCustomerGroups->toOptionArray()
                : [],
        ]);

        $fieldset->addField('direction', 'select', [
            'name' => 'direction',
            'title' => $helper->__('Direction'),
            'label' => $helper->__('Direction'),
            'values' => $this->getRate()->getDirectionsOptionArray(),
        ]);

        $rateRenderer = $layout
            ? $layout->createBlock('enterprise_reward/adminhtml_reward_rate_edit_form_renderer_rate')
            : false;
        $direction = $this->getRate()->getDirection();
        if ($direction == Enterprise_Reward_Model_Reward_Rate::RATE_EXCHANGE_DIRECTION_TO_CURRENCY) {
            $fromIndex = 'points';
            $toIndex = 'currency_amount';
        } else {
            $fromIndex = 'currency_amount';
            $toIndex = 'points';
        }
        $rateField = $fieldset->addField('rate_to_currency', 'note', [
            'title' => $helper->__('Rate'),
            'label' => $helper->__('Rate'),
            'value_index' => $fromIndex,
            'equal_value_index' => $toIndex,
        ]);
        if ($rateRenderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
            if ($rateRenderer instanceof Enterprise_Reward_Block_Adminhtml_Reward_Rate_Edit_Form_Renderer_Rate) {
                $rateRenderer->setRate($this->getRate());
            }
            $rateField->setRenderer($rateRenderer);
        }

        $form->setUseContainer(true);
        $form->setValues($this->getRate()->getData());
        $this->setForm($form);

        return parent::_prepareForm();
    }
}
