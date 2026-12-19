<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry attribute edit block
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Giftregistry_Edit_Attribute_Attribute extends Mage_Adminhtml_Block_Widget_Form
{
    /**
     * Instance of gift registry type model
     */
    protected ?Enterprise_GiftRegistry_Model_Type $_typeInstance = null;

    public function __construct()
    {
        parent::__construct();
        $this->setTemplate('enterprise/giftregistry/edit/attributes.phtml');
    }

    /**
     * Preparing block layout
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $helper = Mage::helper('enterprise_giftregistry');
        $this->setChild(
            'add_button',
            $this->getLayout()->createBlock('adminhtml/widget_button')->setData([
                'label' => $helper->__('Add Attribute'),
                'class' => 'add',
                'id' => $this->getFieldPrefix() . '_add_new_attribute',
            ]),
        );

        $this->setChild(
            'delete_button',
            $this->getLayout()->createBlock('adminhtml/widget_button')->setData([
                'label' => $helper->__('Delete Attribute'),
                'class' => 'delete delete-attribute-option',
            ]),
        );
        return parent::_prepareLayout();
    }

    /**
     * Retrieve field prefix
     */
    public function getFieldPrefix(): string
    {
        return 'registry';
    }

    /**
     * Retrieve add button html
     */
    public function getAddButtonHtml(): string
    {
        if (!$this->getTypeStoreId()) {
            return (string) $this->getChildHtml('add_button');
        }
        return '';
    }

    /**
     * Retrieve id of add button
     */
    public function getAddButtonId(): string
    {
        $button = $this->getChild('add_button');
        return $button instanceof Mage_Core_Block_Abstract ? (string) $button->getId() : '';
    }

    /**
     * Retrieve delete button html
     */
    public function getDeleteButtonHtml(): string
    {
        if (!$this->getTypeStoreId()) {
            return (string) $this->getChildHtml('delete_button');
        }
        return '';
    }

    /**
     * Get gift registry attribute config model
     */
    public function getConfig(): Enterprise_GiftRegistry_Model_Attribute_Config
    {
        $config = Mage::getSingleton('enterprise_giftregistry/attribute_config');
        if (!$config instanceof Enterprise_GiftRegistry_Model_Attribute_Config) {
            throw new Mage_Core_Exception('Gift registry attribute config model is unavailable.');
        }
        return $config;
    }

    /**
     * Get gift registry attribute type model
     */
    public function getType(): Enterprise_GiftRegistry_Model_Type
    {
        if ($this->_typeInstance === null) {
            $type = Mage::registry('current_giftregistry_type');
            if ($type instanceof Enterprise_GiftRegistry_Model_Type) {
                $this->_typeInstance = $type;
            } else {
                $type = Mage::getSingleton('enterprise_giftregistry/type');
                if (!$type instanceof Enterprise_GiftRegistry_Model_Type) {
                    throw new Mage_Core_Exception('Gift registry type model is unavailable.');
                }
                $this->_typeInstance = $type;
            }
        }
        return $this->_typeInstance;
    }

    /**
     * Retrieve store id of current registry type model
     */
    public function getTypeStoreId(): int
    {
        return $this->getType()->getStoreId();
    }

    /**
     * Select element for choosing attribute type
     */
    public function getTypeSelectHtml(): string
    {
        $select = $this->getLayout()->createBlock('adminhtml/html_select')
            ->setData([
                'id' => $this->getFieldPrefix() . '_attribute_{{id}}_type',
                'class' => 'select required-entry attribute-type global-scope',
            ])
            ->setName('attributes[' . $this->getFieldPrefix() . '][{{id}}][type]')
            ->setOptions($this->getConfig()->getAttributeTypesOptions());

        return (string) $select->getHtml();
    }

    /**
     * Select element for choosing attribute group
     */
    public function getGroupSelectHtml(): string
    {
        $select = $this->getLayout()->createBlock('adminhtml/html_select')
            ->setData([
                'id' => $this->getFieldPrefix() . '_attribute_{{id}}_group',
                'class' => 'select required-entry global-scope',
            ])
            ->setName('attributes[' . $this->getFieldPrefix() . '][{{id}}][group]')
            ->setOptions($this->getConfig()->getAttributeGroupsOptions());

        return (string) $select->getHtml();
    }

    /**
     * Select element for choosing searcheable option
     */
    public function getSearcheableSelectHtml(): string
    {
        $select = $this->getLayout()->createBlock('adminhtml/html_select')
            ->setData([
                'id' => $this->getFieldPrefix() . '_attribute_{{id}}_is_searcheable',
                'class' => 'select required-entry global-scope',
            ])
            ->setName('attributes[' . $this->getFieldPrefix() . '][{{id}}][frontend][is_searcheable]')
            ->setOptions(Mage::getSingleton('adminhtml/system_config_source_yesno')->toOptionArray());

        return (string) $select->getHtml();
    }

    /**
     * Select element for choosing listed option
     */
    public function getListedSelectHtml(): string
    {
        $select = $this->getLayout()->createBlock('adminhtml/html_select')
            ->setData([
                'id' => $this->getFieldPrefix() . '_attribute_{{id}}_is_listed',
                'class' => 'select required-entry global-scope',
            ])
            ->setName('attributes[' . $this->getFieldPrefix() . '][{{id}}][frontend][is_listed]')
            ->setOptions(Mage::getSingleton('adminhtml/system_config_source_yesno')->toOptionArray());

        return (string) $select->getHtml();
    }

    /**
     * Select element for choosing required option
     */
    public function getRequiredSelectHtml(): string
    {
        $select = $this->getLayout()->createBlock('adminhtml/html_select')
            ->setData([
                'id' => $this->getFieldPrefix() . '_attribute_{{id}}_is_required',
                'class' => 'select required-entry global-scope',
            ])
            ->setName('attributes[' . $this->getFieldPrefix() . '][{{id}}][frontend][is_required]')
            ->setOptions(Mage::getSingleton('adminhtml/system_config_source_yesno')->toOptionArray());

        return (string) $select->getHtml();
    }

    /**
     * Prepare and return html of available attribute renderers
     */
    public function getTemplatesHtml(): string
    {
        $templates = [];
        foreach (['select', 'date', 'country'] as $type) {
            $renderer = 'enterprise_giftregistry/adminhtml_giftregistry_edit_attribute_type_' . $type;
            $block = $this->getLayout()->createBlock($renderer);
            if ($block instanceof Mage_Core_Block_Abstract) {
                $block->setFieldPrefix($this->getFieldPrefix());
                $templates[] = $block->toHtml();
            }
        }
        return implode("\n", $templates);
    }

    /**
     * Prepare and return attribute values
     *
     * @return list<Maho\DataObject>
     */
    public function getAttributeValues(): array
    {
        $values = [];
        $attributes = [];
        $groups = $this->getType()->getAttributes();
        $innerId = 0;

        if (!is_array($groups)) {
            return $values;
        }
        foreach ($groups as $group) {
            if (is_array($group)) {
                $attributes = array_merge($attributes, $group);
            }
        }
        $attributes = array_reverse($attributes, true);

        foreach ($attributes as $code => $attribute) {
            if (!is_array($attribute)) {
                continue;
            }
            $value = $attribute;
            $value['code'] = (string) $code;
            $value['id'] = $innerId;
            $value['prefix'] = $this->getFieldPrefix();
            $value['group'] = $this->escapeHtml((string) ($value['group'] ?? ''));

            if ($this->getType()->getStoreId() != 0) {
                $value['checkbox_scope'] = $this->getCheckboxScopeHtml(
                    $innerId,
                    'label',
                    !isset($value['default_label']),
                );
                $value['label_disabled'] = !isset($value['default_label']);
            }
            if (isset($value['options']) && is_array($value['options'])) {
                $selectId = 0;
                $defaultCode = $value['default'] ?? '';
                foreach ($value['options'] as $option) {
                    if (!is_array($option)) {
                        continue;
                    }
                    $optionData = [
                        'code' => $option['code'] ?? '',
                        'label' => $option['label'] ?? '',
                        'id' => $innerId,
                        'select_id' => $selectId,
                        'checked' => (($option['code'] ?? '') == $defaultCode) ? 'checked="checked"' : '',
                    ];

                    if ($this->getType()->getStoreId() != 0) {
                        $optionData['checkbox_scope'] = $this->getCheckboxScopeHtml(
                            $innerId,
                            'label',
                            !isset($option['default_label']),
                            $selectId,
                        );
                        $optionData['label_disabled'] = !isset($option['default_label']);
                    }
                    $value['items'][] = $optionData;
                    $selectId++;
                }
            }
            if (isset($value['frontend']) && is_array($value['frontend'])) {
                foreach ($value['frontend'] as $param => $paramValue) {
                    $value[$param] = $paramValue;
                }
            }

            $values[] = new Maho\DataObject($value);
            $innerId++;
        }
        return $values;
    }

    /**
     * Checkbox html for store scope
     */
    public function getCheckboxScopeHtml(int $id, string $name, bool $checked = true, ?int $selectId = null): string
    {
        $selectNameHtml = '';
        $selectIdHtml = '';
        $checkedHtml = $checked ? ' checked="checked"' : '';
        $elementLabel = Mage::helper('enterprise_giftregistry')->__('Use Default Value');

        if ($selectId !== null) {
            $selectNameHtml = '[options][' . $selectId . ']';
            $selectIdHtml = 'select_' . $selectId . '_';
        }

        $prefix = $this->getFieldPrefix();
        $checkbox = '<div><input type="checkbox" id="' . $prefix . '_attribute_' . $id . '_' . $selectIdHtml
            . $name . '_use_default" class="attribute-option-scope-checkbox" name="attributes[' . $prefix . ']['
            . $id . ']' . $selectNameHtml . '[use_default][' . $name . ']" value="1" ' . $checkedHtml . '/>';
        $checkbox .= '<label class="normal" for="' . $prefix . '_attribute_' . $id . '_' . $selectIdHtml
            . $name . '_use_default"> ' . $elementLabel . '</label></div>';
        return $checkbox;
    }

    /**
     * Prepare and return static types as DataObject
     */
    public function getStaticTypes(): Maho\DataObject
    {
        return new Maho\DataObject($this->getConfig()->getStaticTypes());
    }
}
