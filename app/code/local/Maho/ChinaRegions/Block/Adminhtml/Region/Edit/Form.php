<?php

/**
 * Form for one China administrative region.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

class Maho_ChinaRegions_Block_Adminhtml_Region_Edit_Form extends Mage_Adminhtml_Block_Widget_Form
{
    #[\Override]
    protected function _prepareForm(): static
    {
        /** @var Maho_ChinaRegions_Model_Region|null $model */
        $model = Mage::registry('china_region');
        $helper = Mage::helper('chinaregions');

        $form = new \Maho\Data\Form();
        $form->setId('edit_form');
        $form->setMethod('post');
        $form->setAction($this->getUrl('*/*/save'));
        $form->setUseContainer(true);

        $fieldset = $form->addFieldset('base_fieldset', [
            'legend' => $helper->__('Region Information'),
            'class' => 'fieldset-wide',
        ]);

        $fieldset->addField('level', 'select', [
            'name' => 'level',
            'label' => $helper->__('Level'),
            'title' => $helper->__('Level'),
            'required' => true,
            'values' => $helper->getLevelOptions(),
        ]);

        $parentOptions = ['' => $helper->__('Please Select')];
        $collection = Mage::getResourceModel('chinaregions/region_collection')->orderBySortOrder();
        foreach ($collection as $node) {
            if ($model !== null && $node->getRegionNodeId() === $model->getRegionNodeId()) {
                continue;
            }
            $indent = str_repeat('· ', max(0, (int) $node->getLevel() - 1));
            $parentOptions[$node->getRegionNodeId()] = $indent . $node->getName() . ' (' . $node->getAdcode() . ')';
        }

        $fieldset->addField('parent_id', 'select', [
            'name' => 'parent_id',
            'label' => $helper->__('Parent'),
            'title' => $helper->__('Parent'),
            'values' => $parentOptions,
            'note' => $helper->__('A province has no parent. Every other level uses the next higher level as its parent.'),
        ]);

        $fieldset->addField('adcode', 'text', [
            'name' => 'adcode',
            'label' => $helper->__('Adcode'),
            'title' => $helper->__('Adcode'),
            'required' => true,
            'note' => $helper->__('National administrative division code, 6 to 12 digits.'),
        ]);

        $fieldset->addField('name', 'text', [
            'name' => 'name',
            'label' => $helper->__('Name'),
            'title' => $helper->__('Name'),
            'required' => true,
            'maxlength' => 255,
        ]);

        $fieldset->addField('short_name', 'text', [
            'name' => 'short_name',
            'label' => $helper->__('Short Name'),
            'title' => $helper->__('Short Name'),
            'maxlength' => 255,
        ]);

        $fieldset->addField('status', 'select', [
            'name' => 'status',
            'label' => $helper->__('Status'),
            'title' => $helper->__('Status'),
            'values' => $helper->getStatusOptions(),
        ]);

        $fieldset->addField('sort_order', 'text', [
            'name' => 'sort_order',
            'label' => $helper->__('Sort Order'),
            'title' => $helper->__('Sort Order'),
            'class' => 'validate-digits',
        ]);

        if ($model !== null) {
            $form->setValues($model->getData());
        } else {
            $form->setValues([
                'level' => Maho_ChinaRegions_Model_Region::LEVEL_PROVINCE,
                'status' => 1,
                'sort_order' => 0,
            ]);
        }

        $this->setForm($form);
        return parent::_prepareForm();
    }
}
