<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry quick search widget block
 */
class Enterprise_GiftRegistry_Block_Search_Widget_Form extends Enterprise_GiftRegistry_Block_Search_Quick implements Mage_Widget_Block_Interface
{
    /**
     * Search form select options
     *
     * @var list<array{value: string, label: string}>|null
     */
    protected ?array $_selectOptions = null;

    /**
     * Make form types getter always return array
     *
     * @return list<string>
     */
    protected function _getFormTypes(): array
    {
        $types = $this->_getData('types');
        if (is_array($types)) {
            return array_map(strval(...), $types);
        }
        if (empty($types)) {
            $types = [];
        } else {
            $types = explode(',', (string) $types);
        }
        $this->setData('types', $types);

        return $types;
    }

    /**
     * Check if specified form must be available as part of quick search form
     */
    protected function _checkForm(string $code): bool
    {
        return in_array($code, $this->_getFormTypes(), true);
    }

    /**
     * Check if all quick search forms must be used
     */
    public function useAllForms(): bool
    {
        return $this->_checkForm(Enterprise_GiftRegistry_Model_Source_Search::SEARCH_ALL_FORM);
    }

    /**
     * Check if name quick search form must be used
     */
    public function useNameForm(): bool
    {
        return $this->useAllForms()
            || $this->_checkForm(Enterprise_GiftRegistry_Model_Source_Search::SEARCH_NAME_FORM);
    }

    /**
     * Check if email quick search form must be used
     */
    public function useEmailForm(): bool
    {
        return $this->useAllForms()
            || $this->_checkForm(Enterprise_GiftRegistry_Model_Source_Search::SEARCH_EMAIL_FORM);
    }

    /**
     * Check if id quick search form must be used
     */
    public function useIdForm(): bool
    {
        return $this->useAllForms()
            || $this->_checkForm(Enterprise_GiftRegistry_Model_Source_Search::SEARCH_ID_FORM);
    }

    /**
     * Retrieve HTML for search form select
     */
    public function getSearchFormSelect(): string
    {
        $options = array_merge([[
            'value' => '',
            'label' => Mage::helper('enterprise_giftregistry')->__('Select Search Type'),
        ]], $this->getSearchFormOptions());

        $select = $this->getLayout()->createBlock('core/html_select');
        if (!$select instanceof Mage_Core_Block_Html_Select) {
            return '';
        }
        $select->setName('search_by')->setId('search_by')->setOptions($options);

        return (string) $select->getHtml();
    }

    /**
     * Retrieve options for search form select
     *
     * @return list<array{value: string, label: string}>
     */
    public function getSearchFormOptions(): array
    {
        if ($this->_selectOptions === null) {
            $source = Mage::getSingleton('enterprise_giftregistry/source_search');
            $allForms = $source instanceof Enterprise_GiftRegistry_Model_Source_Search
                ? $source->getTypes()
                : [];
            $useForms = $this->_getFormTypes();
            $codeAll = Enterprise_GiftRegistry_Model_Source_Search::SEARCH_ALL_FORM;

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
}
