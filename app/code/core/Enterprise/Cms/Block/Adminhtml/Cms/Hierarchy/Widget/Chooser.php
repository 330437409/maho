<?php

/**
 * CMS Pages hierarchy widget chooser block.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Block_Adminhtml_Cms_Hierarchy_Widget_Chooser extends Mage_Adminhtml_Block_Template
{
    public function prepareElementHtml(
        Maho\Data\Form\Element\AbstractElement $element,
    ): Maho\Data\Form\Element\AbstractElement {
        $uniqueId = Mage::helper('core')->uniqHash((string) $element->getId());
        $sourceUrl = $this->getUrl('*/cms_hierarchy_widget/chooser', ['uniq_id' => $uniqueId]);

        $chooser = $this->getLayout()?->createBlock('widget/adminhtml_widget_chooser');
        if ($chooser instanceof Mage_Widget_Block_Adminhtml_Widget_Chooser) {
            $chooser->setElement($element)
                ->setTranslationHelper($this->getTranslationHelper())
                ->setConfig($this->getConfig())
                ->setFieldsetId($this->getFieldsetId() === null ? null : (string) $this->getFieldsetId())
                ->setSourceUrl($sourceUrl)
                ->setUniqId($uniqueId);

            if ($element->getValue()) {
                $node = Mage::getModel('enterprise_cms/hierarchy_node');
                if ($node instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                    $node->load($element->getValue());
                    if ($node->getId()) {
                        $chooser->setLabel($node->getLabel());
                    }
                }
            }
        }

        $radioHtml = '';
        $radio = Mage::getBlockSingleton('enterprise_cms/adminhtml_cms_hierarchy_widget_radio');
        if ($radio instanceof Enterprise_Cms_Block_Adminhtml_Cms_Hierarchy_Widget_Radio) {
            $radioHtml = $radio->setUniqId($uniqueId)->toHtml();
        }

        $element->setData(
            'after_element_html',
            ($chooser instanceof Mage_Core_Block_Abstract ? $chooser->toHtml() : '') . $radioHtml,
        );

        return $element;
    }

    public function getTreeHtml(): string
    {
        $chooserJsObject = (string) $this->getId();
        $divId = 'tree' . preg_replace('/[^A-Za-z0-9_-]/', '_', $chooserJsObject);
        $rootLabel = Mage::helper('core')->jsonEncode($this->__('Root'));
        $noNodesLabel = Mage::helper('core')->jsonEncode($this->__('No Nodes available'));
        $chooserRef = Mage::helper('core')->jsonEncode($chooserJsObject);
        $nodesJson = $this->getNodesJson();

        return <<<HTML
<div id="{$divId}" class="cms-tree tree"></div>
<script type="module">
(() => {
    const containerId = '{$divId}';
    const chooserObjectName = {$chooserRef};
    const nodes = {$nodesJson};
    const container = document.getElementById(containerId);
    if (!container) {
        return;
    }
    if (!nodes.length) {
        container.textContent = {$noNodesLabel};
        return;
    }

    const buildChildren = (parentId) => nodes
        .filter((node) => String(node.parent_node_id ?? '') === String(parentId ?? ''))
        .map((node) => {
            const children = buildChildren(node.node_id);
            return {
                id: String(node.node_id),
                text: node.label ?? '',
                type: children.length > 0 || !node.page_id ? 'folder' : 'leaf',
                expanded: true,
                children: children,
            };
        });

    const tree = new MahoTree(containerId, {
        showRootNode: false,
        showIcons: false,
        selectable: {
            mode: 'radio',
            showInputs: false,
            onSelect: ([node]) => {
                if (!node) {
                    return;
                }
                const chooser = window[chooserObjectName];
                if (!chooser) {
                    return;
                }
                chooser.setElementValue(node.id);
                chooser.setElementLabel(node.text);
                chooser.close();
            },
        },
    });
    tree.setRootNode({
        id: 'root',
        text: {$rootLabel},
        expanded: true,
        children: buildChildren(null),
    });
})();
</script>
HTML;
    }

    public function getNodesJson(): string
    {
        return json_encode(
            $this->getNodes(),
            JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getNodes(): array
    {
        $hierarchyNode = Mage::getModel('enterprise_cms/hierarchy_node');
        if (!$hierarchyNode instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            return [];
        }
        $scope = $this->getData('scope');
        $scopeId = $this->getData('scope_id');
        $hierarchyNode->setScope(is_string($scope) ? $scope : null);
        $hierarchyNode->setScopeId(is_int($scopeId) || is_string($scopeId) ? $scopeId : null);

        return $hierarchyNode->getHeritage()->getNodesData();
    }
}
