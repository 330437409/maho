<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA item attribute form renderer block for file
 */
class Enterprise_Rma_Block_Form_Renderer_File extends Enterprise_Rma_Block_Form_Renderer_Abstract
{
    /**
     * Return escaped value
     */
    public function getEscapedValue(): string
    {
        $value = $this->getValue();
        if ($value) {
            return (string) $this->escapeHtml(Mage::helper('core')->urlEncode((string) $value));
        }
        return '';
    }
}
