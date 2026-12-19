<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA dynamic attributes form template block
 */
class Enterprise_Rma_Block_Form_Template extends Mage_Core_Block_Abstract
{
    /**
     * Array of attribute renderers data keyed by attribute front-end type
     *
     * @var array<string, array{block: string, template: string}>
     */
    protected array $_renderBlocks = [];

    /**
     * Add custom renderer block and template for rendering EAV entity attributes
     */
    public function addRenderer(string $type, string $block, string $template): static
    {
        $this->_renderBlocks[$type] = [
            'block'    => $block,
            'template' => $template,
        ];

        return $this;
    }

    /**
     * Return array of attribute renderers block and template data keyed by front-end type
     *
     * @return array<string, array{block: string, template: string}>
     */
    public function getRenderers(): array
    {
        return $this->_renderBlocks;
    }
}
