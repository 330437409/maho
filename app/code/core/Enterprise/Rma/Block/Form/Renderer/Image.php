<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA item form renderer block for image
 */
class Enterprise_Rma_Block_Form_Renderer_Image extends Enterprise_Rma_Block_Form_Renderer_File
{
    /**
     * Gets image url path
     */
    public function getImageUrl(): string
    {
        $url = Mage::getBaseUrl('media') . Enterprise_Rma_Model_Item::ITEM_IMAGE_URL;
        $file = (string) $this->getValue();
        return $url . $file;
    }
}
