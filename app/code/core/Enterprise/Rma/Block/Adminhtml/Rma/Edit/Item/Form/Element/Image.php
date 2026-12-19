<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Item Widget Form Image File Element Block
 *
 * @phpstan-import-type ElementConfig from \Maho\Data\Form\Element\AbstractElement
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Item_Form_Element_Image extends \Maho\Data\Form\Element\AbstractElement
{
    /**
     * Initialize Form Element
     *
     * @param ElementConfig $attributes
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setType('file');
    }

    /**
     * Return Form Element HTML
     */
    #[\Override]
    public function getElementHtml(): string
    {
        $this->addClass('input-file');
        if ($this->getRequired()) {
            $this->removeClass('required-entry');
            $this->addClass('required-file');
        }

        $element = sprintf(
            '<input id="%s" name="%s" %s />%s%s',
            $this->getHtmlId(),
            $this->getName(),
            $this->serialize($this->getHtmlAttributes()),
            $this->getAfterElementHtml(),
            $this->_getHiddenInput(),
        );

        return $this->_getPreviewHtml() . $element . $this->_getDeleteCheckboxHtml();
    }

    /**
     * Return Delete CheckBox Label
     */
    protected function _getDeleteCheckboxLabel(): string
    {
        return Mage::helper('adminhtml')->__('Delete Image');
    }

    /**
     * Return Delete File CheckBox HTML
     */
    protected function _getDeleteCheckboxHtml(): string
    {
        $html = '';
        $value = $this->getValue();
        if ($value && !$this->getRequired() && !is_array($value)) {
            $checkboxId = sprintf('%s_delete', $this->getHtmlId());
            $checkbox = [
                'type'  => 'checkbox',
                'name'  => sprintf('%s[delete]', $this->getName()),
                'value' => '1',
                'class' => 'checkbox',
                'id'    => $checkboxId,
            ];
            $label = ['for' => $checkboxId];
            if ($this->getDisabled()) {
                $checkbox['disabled'] = 'disabled';
                $label['class'] = 'disabled';
            }

            $html .= '<span class="' . $this->_getDeleteCheckboxSpanClass() . '">';
            $html .= $this->_drawElementHtml('input', $checkbox) . ' ';
            $html .= $this->_drawElementHtml('label', $label, false) . $this->_getDeleteCheckboxLabel() . '</label>';
            $html .= '</span>';
        }
        return $html;
    }

    /**
     * Return Delete CheckBox SPAN Class name
     */
    protected function _getDeleteCheckboxSpanClass(): string
    {
        return 'delete-image';
    }

    /**
     * Return File preview link HTML
     */
    protected function _getPreviewHtml(): string
    {
        $html = '';
        $value = $this->getValue();
        if ($value && !is_array($value)) {
            $url = $this->_getPreviewUrl();
            $imageId = sprintf('%s_image', $this->getHtmlId());
            $image = [
                'alt'    => Mage::helper('adminhtml')->__('View Full Size'),
                'title'  => Mage::helper('adminhtml')->__('View Full Size'),
                'src'    => $url,
                'class'  => 'small-image-preview v-middle',
                'height' => 22,
                'width'  => 22,
                'id'     => $imageId,
            ];
            $link = [
                'href'    => $url,
                'onclick' => "imagePreview('{$imageId}'); return false;",
            ];

            $html = sprintf(
                '%s%s</a> ',
                $this->_drawElementHtml('a', $link, false),
                $this->_drawElementHtml('img', $image),
            );
        }
        return $html;
    }

    /**
     * Return Image URL
     */
    protected function _getPreviewUrl(): string|false
    {
        if (is_array($this->getValue())) {
            return false;
        }
        $value = $this->getValue();
        return Mage::helper('adminhtml')->getUrl('adminhtml/rma/viewfile', [
            'image' => Mage::helper('core')->urlEncode(is_scalar($value) ? (string) $value : ''),
        ]);
    }

    /**
     * Return Hidden element with current value
     */
    protected function _getHiddenInput(): string
    {
        return $this->_drawElementHtml('input', [
            'type'  => 'hidden',
            'name'  => sprintf('%s[value]', $this->getName()),
            'id'    => sprintf('%s_value', $this->getHtmlId()),
            'value' => $this->getEscapedValue(),
        ]);
    }

    /**
     * Return Element HTML
     *
     * @param array<string, string|int|false> $attributes
     */
    protected function _drawElementHtml(string $element, array $attributes, bool $closed = true): string
    {
        $parts = [];
        foreach ($attributes as $k => $v) {
            $parts[] = sprintf('%s="%s"', $k, $v);
        }

        return sprintf('<%s %s%s>', $element, implode(' ', $parts), $closed ? ' /' : '');
    }

    /**
     * Return escaped value
     */
    #[\Override]
    public function getEscapedValue(?int $index = null): string
    {
        if (is_array($this->getValue())) {
            return '';
        }
        return parent::getEscapedValue($index);
    }
}
