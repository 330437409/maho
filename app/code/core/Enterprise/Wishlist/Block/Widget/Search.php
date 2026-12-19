<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist Search Widget Block
 */
class Enterprise_Wishlist_Block_Widget_Search extends Mage_Core_Block_Template implements Mage_Widget_Block_Interface
{
    /**
     * Search form select options
     *
     * @var list<array{value: string, label: string}>|null
     */
    protected ?array $_selectOptions = null;

    /**
     * Retrieve form types list
     *
     * @return list<string>
     */
    protected function _getEnabledFormTypes(): array
    {
        $types = $this->_getData('types');
        if (is_array($types)) {
            return array_values(array_map(strval(...), $types));
        }
        if (empty($types) || !is_string($types)) {
            $types = [];
        } else {
            $types = array_values(array_filter(
                array_map(trim(...), explode(',', $types)),
                static fn(string $value): bool => $value !== '',
            ));
        }
        $this->setData('types', $types);
        return $types;
    }

    /**
     * Check whether specified form must be available as part of quick search form
     */
    protected function _checkForm(string $code): bool
    {
        return in_array($code, $this->_getEnabledFormTypes(), true);
    }

    /**
     * Check if all quick search forms must be used
     */
    public function useAllForms(): bool
    {
        return $this->_checkForm(Enterprise_Wishlist_Model_Config_Source_Search::WISHLIST_SEARCH_DISPLAY_ALL_FORMS);
    }

    /**
     * Check if name quick search form must be used
     */
    public function useNameForm(): bool
    {
        return $this->useAllForms()
            || $this->_checkForm(Enterprise_Wishlist_Model_Config_Source_Search::WISHLIST_SEARCH_DISPLAY_NAME_FORM);
    }

    /**
     * Check if email quick search form must be used
     */
    public function useEmailForm(): bool
    {
        return $this->useAllForms()
            || $this->_checkForm(Enterprise_Wishlist_Model_Config_Source_Search::WISHLIST_SEARCH_DISPLAY_EMAIL_FORM);
    }

    /**
     * Retrieve HTML for search form select
     */
    public function getSearchFormSelect(): string
    {
        $options = array_merge(
            [[
                'value' => '',
                'label' => Mage::helper('enterprise_wishlist')->__('Select Search Type'),
            ]],
            $this->getSearchFormOptions(),
        );

        $select = $this->getLayout()?->createBlock('core/html_select');
        if (!$select instanceof Mage_Core_Block_Html_Select) {
            return '';
        }
        return $select
            ->setName('search_by')
            ->setId($this->getBlockId() . '-search_by')
            ->setOptions($options)
            ->getHtml();
    }

    /**
     * Add current block identifier to dom node id
     */
    public function getBlockId(): string
    {
        $id = $this->getData('id');
        if ($id === null || $id === '') {
            $id = Mage::helper('core')->uniqHash();
            $this->setData('id', $id);
        }
        return (string) $id;
    }

    /**
     * Retrieve options for search form select
     *
     * @return list<array{value: string, label: string}>
     */
    public function getSearchFormOptions(): array
    {
        if ($this->_selectOptions === null) {
            /** @var Enterprise_Wishlist_Model_Config_Source_Search $source */
            $source = Mage::getSingleton('enterprise_wishlist/config_source_search');
            $allForms = $source->getTypes();
            $useForms = $this->_getEnabledFormTypes();
            $codeAll = Enterprise_Wishlist_Model_Config_Source_Search::WISHLIST_SEARCH_DISPLAY_ALL_FORMS;

            if (in_array($codeAll, $useForms, true)) {
                unset($allForms[$codeAll]);
            } else {
                foreach (array_keys($allForms) as $type) {
                    if (!in_array($type, $useForms, true)) {
                        unset($allForms[$type]);
                    }
                }
            }
            $options = [];
            foreach ($allForms as $type => $label) {
                $options[] = [
                    'value' => (string) $type,
                    'label' => (string) $label,
                ];
            }
            $this->_selectOptions = $options;
        }
        return $this->_selectOptions;
    }

    /**
     * Use search form select in quick search form
     */
    public function useSearchFormSelect(): bool
    {
        return count($this->getSearchFormOptions()) > 1;
    }

    /**
     * Retrieve Multiple Search URL
     */
    public function getActionUrl(): string
    {
        return $this->getUrl('wishlist/search/results');
    }
}
