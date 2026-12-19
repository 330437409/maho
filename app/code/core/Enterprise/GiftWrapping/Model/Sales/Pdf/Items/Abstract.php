<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Abstract gift wrapping PDF item renderer
 */
abstract class Enterprise_GiftWrapping_Model_Sales_Pdf_Items_Abstract extends Mage_Sales_Model_Order_Pdf_Items_Abstract
{
    /**
     * Prepare item lines
     *
     * @return array<int, mixed>
     */
    abstract protected function _prepareLines(): array;

    /**
     * Draw item line
     */
    public function draw(): void
    {
        $pdf = $this->getPdf();
        if (!$pdf) {
            return;
        }
        $lineBlock = [
            'lines' => $this->_prepareLines(),
            'height' => 20,
        ];

        $drawLineBlocks = 'drawLineBlocks';
        if (!method_exists($pdf, $drawLineBlocks)) {
            return;
        }
        $getPage = 'getPage';
        $page = method_exists($this, $getPage) ? $this->{$getPage}() : null;
        $page = $pdf->{$drawLineBlocks}(
            $page,
            [$lineBlock],
            ['table_header' => true],
        );
        $setPage = 'setPage';
        if (method_exists($this, $setPage)) {
            $this->{$setPage}($page);
        }
    }
}
