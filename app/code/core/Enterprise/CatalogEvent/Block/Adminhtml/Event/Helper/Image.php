<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Events edit image element
 */
class Enterprise_CatalogEvent_Block_Adminhtml_Event_Helper_Image extends Maho\Data\Form\Element\Image
{
    /**
     * Get url for image
     */
    #[\Override]
    protected function _getUrl(): ?string
    {
        if ($this->getValue()) {
            $form = $this->getForm();
            $dataObject = $form?->getDataObject();
            if ($dataObject instanceof Enterprise_CatalogEvent_Model_Event) {
                $url = $dataObject->getImageUrl();
                if ($url !== false) {
                    return $url;
                }
            }
        }
        return null;
    }

    /**
     * Get default field name
     */
    public function getDefaultName(): ?string
    {
        $name = $this->getData('name');
        if ($name === null) {
            return null;
        }
        $name = (string) $name;
        $form = $this->getForm();
        if ($form && ($suffix = $form->getFieldNameSuffix())) {
            $name = $form->addSuffixToName($name, $suffix);
        }
        return $name;
    }
}
