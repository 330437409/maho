<?php

/**
 * CMS Pages tree edit form block.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Block_Adminhtml_Cms_Hierarchy_Edit_Form extends Mage_Adminhtml_Block_Widget_Form
{
    protected ?string $_currentStore = null;

    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('enterprise/cms/hierarchy/edit.phtml');
        $request = $this->getRequest();
        $store = $request?->getParam('store');
        if (is_scalar($store)) {
            $this->_currentStore = (string) $store;
        }
    }

    #[\Override]
    protected function _prepareForm(): static
    {
        $helper = Mage::helper('enterprise_cms');
        $form = new Maho\Data\Form([
            'id' => 'edit_form',
            'action' => $this->getUrl('*/*/save'),
            'method' => 'post',
        ]);

        $fieldset = $form->addFieldset('node_properties_fieldset', [
            'legend' => $helper->__('Page Properties'),
        ]);

        $fieldset->addField('nodes_data', 'hidden', ['name' => 'nodes_data']);
        $fieldset->addField('use_default_scope_property', 'hidden', ['name' => 'use_default_scope_property']);

        $request = $this->getRequest();
        $currentWebsite = $request?->getParam('website');
        $currentStore = $request?->getParam('store');
        if ($currentStore !== null && $currentStore !== '') {
            $fieldset->addField('store', 'hidden', [
                'name' => 'store',
                'value' => (string) $currentStore,
            ]);
        }
        if ($currentWebsite !== null && $currentWebsite !== '') {
            $fieldset->addField('website', 'hidden', [
                'name' => 'website',
                'value' => (string) $currentWebsite,
            ]);
        }

        $fieldset->addField('removed_nodes', 'hidden', ['name' => 'removed_nodes']);
        $fieldset->addField('node_id', 'hidden', ['name' => 'node_id']);
        $fieldset->addField('node_page_id', 'hidden', ['name' => 'node_page_id']);

        $fieldset->addField('node_label', 'text', [
            'name' => 'label',
            'label' => $helper->__('Title'),
            'required' => true,
            'onchange' => 'hierarchyNodes.nodeChanged()',
            'tabindex' => '10',
        ]);
        $fieldset->addField('node_identifier', 'text', [
            'name' => 'identifier',
            'label' => $helper->__('URL Key'),
            'required' => true,
            'class' => 'validate-identifier',
            'onchange' => 'hierarchyNodes.nodeChanged()',
            'tabindex' => '20',
        ]);

        $fieldset->addField('node_label_text', 'note', ['label' => $helper->__('Title')]);
        $fieldset->addField('node_identifier_text', 'note', ['label' => $helper->__('URL Key')]);
        $fieldset->addField('node_preview', 'link', [
            'label' => $helper->__('Preview'),
            'href' => '#',
            'value' => $helper->__('No preview available'),
        ]);

        $yesNoOptions = $this->_getSourceOptions('adminhtml/system_config_source_yesno');

        if (Mage::helper('enterprise_cms/hierarchy')->isMetadataEnabled()) {
            $fieldset = $form->addFieldset('metadata_fieldset', [
                'legend' => $helper->__('Render Metadata in HTML Head'),
            ]);

            $fieldset->addField('meta_first_last', 'select', [
                'label' => $helper->__('First'),
                'title' => $helper->__('First'),
                'name' => 'meta_first_last',
                'values' => $yesNoOptions,
                'onchange' => 'hierarchyNodes.nodeChanged()',
                'container_id' => 'field_meta_first_last',
                'tabindex' => '30',
            ]);
            $fieldset->addField('meta_next_previous', 'select', [
                'label' => $helper->__('Next/Previous'),
                'title' => $helper->__('Next/Previous'),
                'name' => 'meta_next_previous',
                'values' => $yesNoOptions,
                'onchange' => 'hierarchyNodes.nodeChanged()',
                'container_id' => 'field_meta_next_previous',
                'tabindex' => '40',
            ]);
            $fieldset->addField('meta_cs_enabled', 'select', [
                'label' => $helper->__('Enable Chapter/Section'),
                'title' => $helper->__('Enable Chapter/Section'),
                'name' => 'meta_cs_enabled',
                'values' => $yesNoOptions,
                'onchange' => 'hierarchyNodes.nodeChanged()',
                'container_id' => 'field_meta_cs_enabled',
                'note' => $helper->__('Enables Chapter/Section functionality for this node, its sub-nodes and pages'),
                'tabindex' => '45',
            ]);
            $fieldset->addField('meta_chapter_section', 'select', [
                'label' => $helper->__('Chapter/Section'),
                'title' => $helper->__('Chapter/Section'),
                'name' => 'meta_chapter_section',
                'values' => $this->_getSourceOptions('enterprise_cms/source_hierarchy_menu_chapter'),
                'onchange' => 'hierarchyNodes.nodeChanged()',
                'container_id' => 'field_meta_chapter_section',
                'note' => $helper->__('Defines this node as Chapter/Section'),
                'tabindex' => '50',
            ]);
        }

        $pagerFieldset = $form->addFieldset('pager_fieldset', [
            'legend' => $helper->__('Pagination Options for Nested Pages'),
        ]);
        $pagerFieldset->addField('pager_visibility', 'select', [
            'label' => $helper->__('Enable Pagination'),
            'name' => 'pager_visibility',
            'values' => $this->_getSourceOptions('enterprise_cms/source_hierarchy_visibility'),
            'value' => Enterprise_Cms_Helper_Hierarchy::METADATA_VISIBILITY_PARENT,
            'onchange' => "hierarchyNodes.metadataChanged('pager_visibility', 'pager_fieldset')",
            'tabindex' => '70',
        ]);
        $pagerFieldset->addField('pager_frame', 'text', [
            'name' => 'pager_frame',
            'label' => $helper->__('Frame'),
            'class' => 'validate-digits',
            'onchange' => 'hierarchyNodes.nodeChanged()',
            'container_id' => 'field_pager_frame',
            'note' => $helper->__('How many Links to display at once'),
            'tabindex' => '80',
        ]);
        $pagerFieldset->addField('pager_jump', 'text', [
            'name' => 'pager_jump',
            'label' => $helper->__('Frame Skip'),
            'class' => 'validate-digits',
            'onchange' => 'hierarchyNodes.nodeChanged()',
            'container_id' => 'field_pager_jump',
            'note' => $helper->__('If the Current Frame Position does not cover Utmost Pages, will render Link to Current Position plus/minus this Value'),
            'tabindex' => '90',
        ]);

        $menuFieldset = $form->addFieldset('menu_fieldset', [
            'legend' => $helper->__('Page Navigation Menu Options'),
        ]);
        $menuFieldset->addField('menu_excluded', 'select', [
            'label' => $helper->__('Exclude from Navigation Menu'),
            'name' => 'menu_excluded',
            'values' => $yesNoOptions,
            'onchange' => 'hierarchyNodes.nodeChanged()',
            'container_id' => 'field_menu_excluded',
            'tabindex' => '100',
        ]);
        $menuFieldset->addField('menu_visibility', 'select', [
            'label' => $helper->__('Show in Navigation Menu'),
            'name' => 'menu_visibility',
            'values' => $yesNoOptions,
            'onchange' => "hierarchyNodes.metadataChanged('menu_visibility', 'menu_fieldset')",
            'container_id' => 'field_menu_visibility',
            'tabindex' => '110',
        ]);
        $menuFieldset->addField('menu_layout', 'select', [
            'label' => $helper->__('Menu Layout'),
            'name' => 'menu_layout',
            'values' => $this->_getSourceOptions('enterprise_cms/source_hierarchy_menu_layout', true),
            'onchange' => 'hierarchyNodes.nodeChanged()',
            'container_id' => 'field_menu_layout',
            'tabindex' => '115',
        ]);

        $menuBriefOptions = [
            ['value' => 1, 'label' => $helper->__('Only Children')],
            ['value' => 0, 'label' => $helper->__('Neighbours and Children')],
        ];
        $menuFieldset->addField('menu_brief', 'select', [
            'label' => $helper->__('Menu Detalization'),
            'name' => 'menu_brief',
            'values' => $menuBriefOptions,
            'onchange' => 'hierarchyNodes.nodeChanged()',
            'container_id' => 'field_menu_brief',
            'tabindex' => '120',
        ]);
        $menuFieldset->addField('menu_levels_down', 'text', [
            'name' => 'menu_levels_down',
            'label' => $helper->__('Maximal Depth'),
            'class' => 'validate-digits',
            'onchange' => 'hierarchyNodes.nodeChanged()',
            'container_id' => 'field_menu_levels_down',
            'note' => $helper->__('Node Levels to Include'),
            'tabindex' => '130',
        ]);
        $menuFieldset->addField('menu_ordered', 'select', [
            'label' => $helper->__('List Type'),
            'title' => $helper->__('List Type'),
            'name' => 'menu_ordered',
            'values' => $this->_getSourceOptions('enterprise_cms/source_hierarchy_menu_listtype'),
            'onchange' => 'hierarchyNodes.menuListTypeChanged()',
            'container_id' => 'field_menu_ordered',
            'tabindex' => '140',
        ]);
        $menuFieldset->addField('menu_list_type', 'select', [
            'label' => $helper->__('List Style'),
            'title' => $helper->__('List Style'),
            'name' => 'menu_list_type',
            'values' => $this->_getSourceOptions('enterprise_cms/source_hierarchy_menu_listmode'),
            'onchange' => 'hierarchyNodes.nodeChanged()',
            'container_id' => 'field_menu_list_type',
            'tabindex' => '150',
        ]);

        $menuFieldset = $form->addFieldset('top_menu_fieldset', [
            'legend' => $helper->__('Main Navigation Menu Options'),
        ]);
        $menuFieldset->addField('top_menu_excluded', 'select', [
            'label' => $helper->__('Exclude from Navigation Menu'),
            'name' => 'top_menu_excluded',
            'values' => $yesNoOptions,
            'onchange' => 'hierarchyNodes.nodeChanged()',
            'container_id' => 'field_top_menu_excluded',
            'tabindex' => '170',
        ]);
        $menuFieldset->addField('top_menu_visibility', 'select', [
            'label' => $helper->__('Show in Navigation Menu'),
            'name' => 'top_menu_visibility',
            'values' => $yesNoOptions,
            'onchange' => "hierarchyNodes.metadataChanged('top_menu_visibility', 'top_menu_fieldset')",
            'container_id' => 'field_top_menu_visibility',
            'tabindex' => '160',
        ]);

        $form->setUseContainer(true);
        $this->setForm($form);

        return parent::_prepareForm();
    }

    /**
     * @return array<int|string, mixed>
     */
    protected function _getSourceOptions(string $sourceAlias, bool $parameter = false): array
    {
        $model = Mage::getSingleton($sourceAlias);
        if (!is_object($model) || !method_exists($model, 'toOptionArray')) {
            return [];
        }
        $options = $parameter ? $model->toOptionArray(true) : $model->toOptionArray();
        return is_array($options) ? $options : [];
    }

    public function getPageGridButtonsHtml(): string
    {
        $block = $this->getLayout()?->createBlock('adminhtml/widget_button');
        if (!$block instanceof Mage_Adminhtml_Block_Widget_Button) {
            return '';
        }
        return $block->setData([
            'id' => 'add_cms_pages',
            'label' => Mage::helper('enterprise_cms')->__('Add Selected Page(s) to Tree'),
            'onclick' => 'hierarchyNodes.pageGridAddSelected()',
            'class' => 'add',
        ])->toHtml();
    }

    public function getPagePropertiesButtons(): string
    {
        $helper = Mage::helper('enterprise_cms');
        $layout = $this->getLayout();
        if (!$layout) {
            return '';
        }
        $buttons = [];
        $configs = [
            [
                'id' => 'delete_node_button',
                'label' => $helper->__('Remove From Tree'),
                'onclick' => 'hierarchyNodes.deleteNodePage()',
                'class' => 'delete',
            ],
            [
                'id' => 'cancel_node_button',
                'label' => $helper->__('Cancel'),
                'onclick' => 'hierarchyNodes.cancelNodePage()',
                'class' => 'delete',
            ],
            [
                'id' => 'save_node_button',
                'label' => $helper->__('Save'),
                'onclick' => 'hierarchyNodes.saveNodePage()',
                'class' => 'save',
            ],
        ];
        foreach ($configs as $config) {
            $block = $layout->createBlock('adminhtml/widget_button');
            if ($block instanceof Mage_Adminhtml_Block_Widget_Button) {
                $buttons[] = $block->setData($config)->toHtml();
            }
        }
        return implode(' ', $buttons);
    }

    public function getTreeButtonsHtml(): string
    {
        $block = $this->getLayout()?->createBlock('adminhtml/widget_button');
        if (!$block instanceof Mage_Adminhtml_Block_Widget_Button) {
            return '';
        }
        return $block->setData([
            'id' => 'new_node_button',
            'label' => Mage::helper('enterprise_cms')->__('Add Node...'),
            'onclick' => 'hierarchyNodes.newNodePage()',
            'class' => 'add',
        ])->toHtml();
    }

    public function getNodesJson(): string
    {
        $nodeModel = Mage::registry('current_hierarchy_node');
        if (!$nodeModel instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            $nodeModel = Mage::getModel('enterprise_cms/hierarchy_node');
            if (!$nodeModel instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                throw new Mage_Core_Exception('Hierarchy node model is unavailable.');
            }
        }
        $this->setData('current_scope', $nodeModel->getScope());
        $this->setData('current_scope_id', $nodeModel->getScopeId());
        $this->setData('use_default_scope', $nodeModel->getIsInherited());

        $nodes = $nodeModel->getHeritage()->getNodesData();
        foreach ($nodes as &$node) {
            $node['assigned_to_store'] = !$this->getData('use_default_scope');
        }
        unset($node);

        $count = count($nodes);
        for ($i = 0; $i < $count; $i++) {
            if (!empty($nodes[$i]['meta_chapter']) && !empty($nodes[$i]['meta_section'])) {
                $nodes[$i]['meta_chapter_section'] = 'both';
            } elseif (!empty($nodes[$i]['meta_chapter'])) {
                $nodes[$i]['meta_chapter_section'] = 'chapter';
            } elseif (!empty($nodes[$i]['meta_section'])) {
                $nodes[$i]['meta_chapter_section'] = 'section';
            } else {
                $nodes[$i]['meta_chapter_section'] = '';
            }
            $nodes[$i]['label_esc'] = (string) $this->escapeHtml((string) ($nodes[$i]['label'] ?? ''));
        }

        return json_encode(
            $nodes,
            JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
        );
    }

    public function isNodeAvailableForStore(Enterprise_Cms_Model_Hierarchy_Node $node, ?int $store): bool
    {
        if (!$node->getData('page_id')) {
            return true;
        }
        if (!$store) {
            return true;
        }
        $pageInStores = (string) $node->getData('page_in_stores');
        if ($pageInStores === '0') {
            return true;
        }
        $stores = explode(',', $pageInStores);
        return in_array((string) $store, $stores, true);
    }

    public function getGridJsObject(): string
    {
        $parent = $this->getParentBlock();
        if ($parent) {
            $grid = $parent->getChild('cms_page_grid');
            if ($grid instanceof Mage_Adminhtml_Block_Widget_Grid) {
                return $grid->getJsObjectName();
            }
        }
        return 'cms_page_gridJsObject';
    }

    public function getButtonSaveLabel(): string
    {
        return Mage::helper('enterprise_cms')->__('Add To Tree');
    }

    public function getButtonUpdateLabel(): string
    {
        return Mage::helper('enterprise_cms')->__('Update');
    }

    public function getNodeFieldsetLegend(): string
    {
        return Mage::helper('enterprise_cms')->__('Node Properties');
    }

    public function getPageFieldsetLegend(): string
    {
        return Mage::helper('enterprise_cms')->__('Page Properties');
    }

    public function getCurrentStore(): ?string
    {
        return $this->_currentStore;
    }

    protected function _getStore(): Mage_Core_Model_Store
    {
        $store = null;
        if ($this->_currentStore) {
            try {
                $store = Mage::app()->getStore($this->_currentStore);
            } catch (Mage_Core_Model_Store_Exception) {
                // Fall through to the default store.
            }
        } elseif ($this->getData('current_scope') === Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_WEBSITE) {
            $website = Mage::app()->getWebsite((int) $this->getData('current_scope_id'));
            $store = $website?->getDefaultStore();
        }

        if (!$store) {
            $store = Mage::app()->getAnyStoreView();
        }
        if (!$store) {
            $store = Mage::app()->getStore();
        }

        return $store;
    }

    public function getCurrentStoreUrlParam(): string
    {
        return '?___store=' . $this->_getStore()->getCode();
    }

    public function getStoreBaseUrl(): string
    {
        return $this->_getStore()->getBaseUrl();
    }

    public function getStoreSwitcherHtml(): string
    {
        $block = $this->getLayout()?->getBlock('scope_switcher');
        return $block instanceof Mage_Core_Block_Abstract ? $block->toHtml() : '';
    }

    public function getListModesJson(): string
    {
        $source = Mage::getSingleton('enterprise_cms/source_hierarchy_menu_listmode');
        $listModes = $source instanceof Enterprise_Cms_Model_Source_Hierarchy_Menu_Listmode
            ? $source->toOptionArray()
            : [];
        $result = [];
        foreach ($listModes as $type => $label) {
            if ($type === '') {
                continue;
            }
            $listType = in_array($type, ['circle', 'disc', 'square']) ? '0' : '1';
            $result[$listType][$type] = $label;
        }

        return Mage::helper('core')->jsonEncode($result);
    }

    public function canDragNodes(): bool
    {
        return !$this->isLockedByOther();
    }

    public function isLockedByOther(): bool
    {
        if (!$this->hasData('locked_by_other')) {
            $this->setData('locked_by_other', $this->_getLockModel()->isLockedByOther());
        }
        return (bool) $this->getData('locked_by_other');
    }

    public function isLockedByMe(): bool
    {
        if (!$this->hasData('locked_by_me')) {
            $this->setData('locked_by_me', $this->_getLockModel()->isLockedByMe());
        }
        return (bool) $this->getData('locked_by_me');
    }

    public function getLockLifetime(): int
    {
        return $this->_getLockModel()->getLockLifeTime();
    }

    public function getLockAlertMessage(): string
    {
        return Mage::helper('enterprise_cms')->__('Page lock expires in 60 seconds. Save changes to avoid possible data loss.');
    }

    public function getDeleteHierarchyUrl(): string
    {
        $request = $this->getRequest();
        $nodeModel = Mage::registry('current_hierarchy_node');
        $scope = $this->getData('current_scope');
        if ($scope === null && $nodeModel instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            $scope = $nodeModel->getScope();
        }
        $scopeId = $this->getData('current_scope_id');
        if ($scopeId === null && $nodeModel instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            $scopeId = $nodeModel->getScopeId();
        }
        $params = [
            'website' => $request?->getParam('website'),
            'store' => $request?->getParam('store'),
            'scopes' => $scope . '_' . $scopeId,
        ];
        return $this->getUrl('*/*/delete', $params);
    }

    protected function _getLockModel(): Enterprise_Cms_Model_Hierarchy_Lock
    {
        $model = Mage::getSingleton('enterprise_cms/hierarchy_lock');
        if (!$model instanceof Enterprise_Cms_Model_Hierarchy_Lock) {
            throw new Mage_Core_Exception('Hierarchy lock model is unavailable.');
        }
        return $model;
    }
}
