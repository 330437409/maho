<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift Wrapping Image Helper
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Giftwrapping_Helper_Image extends Maho\Data\Form\Element\Image
{
    /**
     * Get gift wrapping image url
     */
    #[\Override]
    protected function _getUrl(): ?string
    {
        $url = false;
        if ($this->getValue()) {
            $form = $this->getForm();
            if ($form instanceof Maho\Data\Form) {
                $dataObject = $form->getDataObject();
                if ($dataObject instanceof Enterprise_GiftWrapping_Model_Wrapping) {
                    $url = $dataObject->getImageUrl();
                }
            }
        }
        return $url === false ? null : $url;
    }

    /**
     * Get default field name
     */
    public function getDefaultName(): string
    {
        $name = (string) $this->getData('name');
        $form = $this->getForm();
        if ($form instanceof Maho\Data\Form) {
            $suffix = $form->getFieldNameSuffix();
            if ($suffix) {
                $name = $form->addSuffixToName($name, $suffix);
            }
        }
        return $name;
    }
}
