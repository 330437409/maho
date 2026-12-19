<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry form fieldset element renderer
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Giftregistry_Form_Renderer_Element extends Mage_Adminhtml_Block_Widget_Form_Renderer_Fieldset_Element
{
    #[\Override]
    protected function _construct(): void
    {
        $this->setTemplate('enterprise/giftregistry/form/renderer/element.phtml');
    }

    /**
     * Retrieve data object related with form
     */
    public function getDataObject(): ?Mage_Core_Model_Abstract
    {
        $element = $this->getElement();
        return $element?->getForm()?->getDataObject();
    }

    /**
     * Check "Use default" checkbox display availability
     */
    public function canDisplayUseDefault(): bool
    {
        $element = $this->getElement();
        if ($element) {
            $scope = $element->getData('scope');
            $dataObject = $this->getDataObject();
            if ($scope != 'global' && $scope !== null && $dataObject && $dataObject->getId()) {
                $storeId = $dataObject instanceof Enterprise_GiftRegistry_Model_Type
                    ? $dataObject->getStoreId()
                    : (int) $dataObject->getData('store_id');
                return (bool) $storeId;
            }
        }
        return false;
    }

    /**
     * Check default value usage fact
     */
    public function usedDefault(): bool
    {
        $element = $this->getElement();
        $dataObject = $this->getDataObject();
        if (!$element || !$dataObject) {
            return false;
        }
        $storeValue = $dataObject->getData($element->getId() . '_store');
        return $storeValue === null;
    }

    /**
     * Disable field in default value using case
     */
    public function checkFieldDisable(): static
    {
        if ($this->canDisplayUseDefault() && $this->usedDefault()) {
            $this->getElement()?->setDisabled(true);
        }
        return $this;
    }

    /**
     * Retrieve label of attribute scope
     */
    public function getScopeLabel(): string
    {
        $html = '';
        $element = $this->getElement();
        if (!$element || Mage::app()->isSingleStoreMode()) {
            return $html;
        }
        $scope = $element->getData('scope');
        if ($scope == 'global' || $scope === null) {
            $html .= Mage::helper('adminhtml')->__('[GLOBAL]');
        } elseif ($scope == 'website') {
            $html .= Mage::helper('adminhtml')->__('[WEBSITE]');
        } elseif ($scope == 'store') {
            $html .= Mage::helper('adminhtml')->__('[STORE VIEW]');
        }

        return $html;
    }

    /**
     * Retrieve element label html
     */
    public function getElementLabelHtml(): string
    {
        return (string) $this->getElement()?->getLabelHtml();
    }

    /**
     * Retrieve element html
     */
    public function getElementHtml(): string
    {
        return (string) $this->getElement()?->getElementHtml();
    }
}
