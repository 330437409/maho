<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support HTML helper for system report tables
 */
class Enterprise_Support_Helper_Html extends Mage_Core_Helper_Abstract
{
    /**
     * Normalize, format and construct HTML table cell text for Magento grid block(s)
     */
    public function getGridCellHtml(string $text, string $rawText): string
    {
        $preparedText = $this->_prepareCellHtml($text);

        $cellCss = $this->_getCellClassByValue($rawText);
        return $cellCss !== null
            ? '<span class="cell-value-' . $cellCss . '">' . $preparedText . '</span>'
            : $preparedText;
    }

    /**
     * Normalize, format and construct HTML table cell text
     */
    public function getExportTableCellHtml(string $text, string $rawText, string $cellId): string
    {
        $preparedText = $this->_prepareCellHtml($text);

        $maxLength = Enterprise_Support_Helper_Data::SYSREPORT_DATA_MAX_NONE_COLLAPSIBLE_CELL_STRING_LENGTH;
        $isTextLengthMustBeCut = mb_strlen($rawText, 'UTF-8') > $maxLength;
        if ($isTextLengthMustBeCut) {
            $fullText = mb_substr($preparedText, 0, $maxLength, 'UTF-8');
            $fullText .= '<a href="javascript:void(0)" onclick="showFullText(\'cell_' . $cellId . '\')"> ... More</a>';
            $fullText .= '<div class="report-cell-text">' . $preparedText . '</div>';

            $preparedText = $fullText;
        }

        $cellCss = $this->_getCellClassByValue($rawText);
        return '<td' . ($isTextLengthMustBeCut ? ' id="cell_' . $cellId . '"' : '')
            . ($cellCss !== null ? ' class="' . $cellCss . '"' : '') . '>' . $preparedText . '</td>';
    }

    /**
     * Prepare HTML for text value of table cell
     */
    protected function _prepareCellHtml(string $text): string
    {
        $text = $this->escapeHtml($text) ?? '';
        $text = $this->_replaceLeadingSpacesWithNoneBreakSpaces($text);
        $text = $this->_prepareHtmlForFilePathStrings($text);
        $text = $this->_prepareHtmlForDiffStrings($text);
        $text = str_replace(["\n", "\r"], '<br />', $text);

        return $text;
    }

    /**
     * Replace the leading spaces with &nbsp; with same number of times
     */
    protected function _replaceLeadingSpacesWithNoneBreakSpaces(string $text): string
    {
        $originalLength = mb_strlen($text, 'UTF-8');
        $text = ltrim($text, ' ');
        $newLength = mb_strlen($text, 'UTF-8');
        return str_repeat('&nbsp;', $originalLength - $newLength) . $text;
    }

    /**
     * Replace special {text} constructions with styled HTML
     */
    protected function _prepareHtmlForFilePathStrings(string $string): string
    {
        $string = preg_replace('~\{\{([^}]+)\}\}~is', '[[[\1]]]', $string) ?? $string;
        $string = preg_replace('~\{([^{}]+)\}~is', '<span class="file-path">\1</span>', $string) ?? $string;
        return preg_replace('~\[\[\[([^]]+)\]\]\]~is', '{{\1}}', $string) ?? $string;
    }

    /**
     * Replace special (diff: +-<digit>) constructions with styled HTML
     */
    protected function _prepareHtmlForDiffStrings(string $string): string
    {
        $string = preg_replace('~\(diff: (\-[^\)]+)\)~is', '<span class="diff-negative">(\1)</span>', $string) ?? $string;
        return preg_replace('~\(diff: (\+[^\)]+)\)~is', '<span class="diff-positive">(\1)</span>', $string) ?? $string;
    }

    /**
     * Get table cell css class depending on its specific value
     * Used in HTML format report
     */
    protected function _getCellClassByValue(mixed $value): ?string
    {
        $yesValues = ['Yes', 'Enabled', 'Ready', 'Exists', 'success'];
        $processValues = ['Processing', 'Invalidated', 'running', 'pending', 'Scheduled'];
        $noValues = ['No', 'Disabled', 'Reindex Required', 'Missing', 'error'];

        $class = null;
        if ($value !== '' && in_array($value, $yesValues, true)) {
            $class = 'flag-yes';
        } elseif ($value !== '' && in_array($value, $processValues, true)) {
            $class = 'flag-processing';
        } elseif ($value !== '' && in_array($value, $noValues, true)) {
            $class = 'flag-no';
        }

        return $class;
    }
}
