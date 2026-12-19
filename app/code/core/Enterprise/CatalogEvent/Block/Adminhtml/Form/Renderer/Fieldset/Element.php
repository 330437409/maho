<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Events form fieldset element renderer
 */
class Enterprise_CatalogEvent_Block_Adminhtml_Form_Renderer_Fieldset_Element extends Mage_Adminhtml_Block_Widget_Form_Renderer_Fieldset_Element
{
    /**
     * Initialize block template
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->setTemplate('enterprise/catalogevent/form/renderer/fieldset/element.phtml');
    }

    /**
     * Retrieve data object related with form
     */
    public function getDataObject(): ?Mage_Core_Model_Abstract
    {
        $element = $this->getElement();
        $form = $element?->getForm();
        return $form?->getDataObject();
    }

    /**
     * Check "Use default" checkbox display availability
     */
    public function canDisplayUseDefault(): bool
    {
        $element = $this->getElement();
        if ($element) {
            $scope = $element->getData('scope');
            if ($scope != 'global' && $scope != null) {
                $dataObject = $this->getDataObject();
                if ($dataObject && $dataObject->getId()) {
                    $storeId = $dataObject instanceof Enterprise_CatalogEvent_Model_Event
                        ? $dataObject->getStoreId()
                        : (int) $dataObject->getData('store_id');
                    if ($storeId) {
                        return true;
                    }
                }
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
        $defaultValue = $dataObject->getData($element->getId() . '_default');
        return $defaultValue === null;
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
