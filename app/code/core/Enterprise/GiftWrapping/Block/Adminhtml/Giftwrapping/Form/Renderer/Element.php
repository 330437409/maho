<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping form fieldset element renderer
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Giftwrapping_Form_Renderer_Element extends Mage_Adminhtml_Block_Widget_Form_Renderer_Fieldset_Element
{
    /**
     * Initialize block template
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->setTemplate('enterprise/giftwrapping/form/renderer/element.phtml');
    }

    /**
     * Retrieve data object related with form
     */
    public function getDataObject(): ?Maho\DataObject
    {
        $element = $this->getElement();
        $form = $element ? $element->getForm() : null;
        if ($form instanceof Maho\Data\Form) {
            return $form->getDataObject();
        }
        return null;
    }

    /**
     * Check "Use default" checkbox display availability
     */
    public function canDisplayUseDefault(): bool
    {
        $element = $this->getElement();
        if (!$element) {
            return false;
        }
        if ($element->getScope() != 'global'
            && $element->getScope() != null
            && $this->getDataObject()
            && $this->getDataObject()->getId()
            && $this->getDataObject()->getStoreId()
        ) {
            return true;
        }
        return false;
    }

    /**
     * Check default value usage fact
     */
    public function usedDefault(): bool
    {
        $dataObject = $this->getDataObject();
        $element = $this->getElement();
        if (!$dataObject || !$element) {
            return true;
        }
        $storeValue = $dataObject->getData((string) $element->getId() . '_store');
        return $storeValue === null;
    }

    /**
     * Disable field in default value using case
     */
    public function checkFieldDisable(): static
    {
        if ($this->canDisplayUseDefault() && $this->usedDefault()) {
            $element = $this->getElement();
            if ($element) {
                $element->setDisabled(true);
            }
        }
        return $this;
    }

    /**
     * Retrieve label of attribute scope
     *
     * GLOBAL | WEBSITE | STORE
     */
    public function getScopeLabel(): string
    {
        $html = '';
        $element = $this->getElement();
        if (!$element || Mage::app()->isSingleStoreMode()) {
            return $html;
        }
        if ($element->getScope() == 'global' || $element->getScope() === null) {
            $html .= Mage::helper('adminhtml')->__('[GLOBAL]');
        } elseif ($element->getScope() == 'website') {
            $html .= Mage::helper('adminhtml')->__('[WEBSITE]');
        } elseif ($element->getScope() == 'store') {
            $html .= Mage::helper('adminhtml')->__('[STORE VIEW]');
        }

        return $html;
    }

    /**
     * Retrieve element label html
     */
    public function getElementLabelHtml(): string
    {
        $element = $this->getElement();
        return $element ? $element->getLabelHtml() : '';
    }

    /**
     * Retrieve element html
     */
    public function getElementHtml(): string
    {
        $element = $this->getElement();
        return $element ? (string) $element->getElementHtml() : '';
    }
}
