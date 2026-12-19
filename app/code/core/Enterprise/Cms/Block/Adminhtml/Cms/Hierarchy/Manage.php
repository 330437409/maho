<?php

/**
 * CMS Hierarchy copy/delete form container block.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Block_Adminhtml_Cms_Hierarchy_Manage extends Mage_Adminhtml_Block_Widget_Form
{
    public function getDeleteHierarchiesUrl(): string
    {
        return $this->getUrl('*/*/delete');
    }

    public function getCopyHierarchyUrl(): string
    {
        return $this->getUrl('*/*/copy');
    }

    #[\Override]
    protected function _prepareForm(): static
    {
        $helper = Mage::helper('enterprise_cms');
        $form = new Maho\Data\Form([
            'id' => 'manage_form',
            'method' => 'post',
        ]);

        $request = $this->getRequest();
        $currentWebsite = $request?->getParam('website');
        $currentStore = $request?->getParam('store');
        $excludeScopes = [];
        if (is_scalar($currentStore) && (string) $currentStore !== '') {
            try {
                $storeId = (int) Mage::app()->getStore((string) $currentStore)->getId();
                $excludeScopes = [Enterprise_Cms_Helper_Hierarchy::SCOPE_PREFIX_STORE . $storeId];
            } catch (Mage_Core_Model_Store_Exception) {
                // Leave the exclusion list empty.
            }
        } elseif (is_scalar($currentWebsite) && (string) $currentWebsite !== '') {
            $website = Mage::app()->getWebsite((string) $currentWebsite);
            if ($website) {
                $excludeScopes = [Enterprise_Cms_Helper_Hierarchy::SCOPE_PREFIX_WEBSITE . $website->getId()];
            }
        }
        $allStoreViews = (is_scalar($currentStore) && (string) $currentStore !== '')
            || (is_scalar($currentWebsite) && (string) $currentWebsite !== '');
        $form->addField('scopes', 'multiselect', [
            'name' => 'scopes[]',
            'class' => 'manage-select',
            'title' => $helper->__('Manage Hierarchies'),
            'values' => $this->_prepareOptions($allStoreViews, $excludeScopes),
        ]);

        if (is_scalar($currentWebsite) && (string) $currentWebsite !== '') {
            $form->addField('website', 'hidden', [
                'name' => 'website',
                'value' => (string) $currentWebsite,
            ]);
        }
        if (is_scalar($currentStore) && (string) $currentStore !== '') {
            $form->addField('store', 'hidden', [
                'name' => 'store',
                'value' => (string) $currentStore,
            ]);
        }

        $form->setUseContainer(true);
        $this->setForm($form);

        return parent::_prepareForm();
    }

    /**
     * @param list<string> $excludeScopes
     * @return list<array<string, mixed>>
     */
    protected function _prepareOptions(bool $all, array $excludeScopes): array
    {
        $storeModel = Mage::getSingleton('adminhtml/system_store');
        $storeStructure = $storeModel instanceof Mage_Adminhtml_Model_System_Store
            ? $storeModel->getStoresStructure($all)
            : [];
        $nonEscapableNbspChar = html_entity_decode('&#160;', ENT_NOQUOTES, 'UTF-8');
        $options = [];

        $cmsHierarchyScopes = new Maho\DataObject();
        $cmsHierarchyScopes->setStoreStructure($storeStructure);
        $cmsHierarchyScopes->setExclude($excludeScopes);
        Mage::dispatchEvent('cms_hierarchy_manage_prepare_form', ['scopes' => $cmsHierarchyScopes]);
        $exclude = $cmsHierarchyScopes->getData('exclude');
        $excludeScopes = is_array($exclude) ? $exclude : $excludeScopes;

        foreach ($storeStructure as $website) {
            $websiteValue = $website['value'];
            $value = Enterprise_Cms_Helper_Hierarchy::SCOPE_PREFIX_WEBSITE . $websiteValue;
            if (isset($website['children']) && is_array($website['children'])) {
                $website['value'] = in_array($value, $excludeScopes) ? [] : $value;
                $options[] = [
                    'label' => (string) ($website['label'] ?? ''),
                    'value' => $website['value'],
                    'style' => 'border-bottom: none; font-weight: bold;',
                ];
                foreach ($website['children'] as $group) {
                    if (!isset($group['children']) || !is_array($group['children'])) {
                        continue;
                    }
                    if (in_array($group['value'], $excludeScopes)) {
                        continue;
                    }
                    $storeViewOptions = [];
                    foreach ($group['children'] as $storeView) {
                        $storeViewValue = Enterprise_Cms_Helper_Hierarchy::SCOPE_PREFIX_STORE
                            . ($storeView['value'] ?? '');
                        if (!in_array($storeViewValue, $excludeScopes)) {
                            $storeView['value'] = $storeViewValue;
                            $storeView['label'] = str_repeat($nonEscapableNbspChar, 4)
                                . ($storeView['label'] ?? '');
                            $storeViewOptions[] = $storeView;
                        }
                    }
                    if ($storeViewOptions) {
                        $options[] = [
                            'label' => str_repeat($nonEscapableNbspChar, 4) . ($group['label'] ?? ''),
                            'value' => $storeViewOptions,
                        ];
                    }
                }
            } elseif ($websiteValue == Mage_Catalog_Model_Abstract::DEFAULT_STORE_ID) {
                $website['value'] = in_array($websiteValue, $excludeScopes)
                    ? []
                    : Enterprise_Cms_Helper_Hierarchy::SCOPE_PREFIX_STORE
                        . Mage_Catalog_Model_Abstract::DEFAULT_STORE_ID;
                $options[] = [
                    'label' => (string) ($website['label'] ?? ''),
                    'value' => $website['value'],
                ];
            }
        }
        return $options;
    }
}
