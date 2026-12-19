<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry search results
 */
class Enterprise_GiftRegistry_Block_Search_Results extends Mage_Core_Block_Template
{
    /**
     * Set search results and create html pager block
     */
    public function setSearchResults(Maho\Data\Collection $results): void
    {
        $this->setData('search_results', $results);
        $pager = $this->getLayout()->createBlock('page/html_pager', 'giftregistry.search.pager');
        if ($pager instanceof Mage_Page_Block_Html_Pager) {
            $pager->setCollection($results)->setIsOutputRequired(false);
            $this->setChild('pager', $pager);
        }
    }

    /**
     * Return frontend registry link
     */
    public function getRegistryLink(Enterprise_GiftRegistry_Model_Entity $item): string
    {
        return $this->getUrl('*/view/index', ['id' => $item->getUrlKey()]);
    }

    /**
     * Retrieve item formatted date
     */
    public function getFormattedDate(Enterprise_GiftRegistry_Model_Entity $item): string
    {
        if ($item->getEventDate()) {
            return $this->formatDate($item->getEventDate(), Mage_Core_Model_Locale::FORMAT_TYPE_MEDIUM);
        }
        return '';
    }
}
