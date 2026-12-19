<?php

/**
 * CMS Hierarchy context menu block.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Block_Hierarchy_Menu extends Mage_Core_Block_Template
{
    public const string TAG_UL = 'ul';
    public const string TAG_OL = 'ol';
    public const string TAG_LI = 'li';

    /**
     * @var list<string>
     */
    protected array $_allowedListAttributes = [];

    /**
     * @var list<string>
     */
    protected array $_allowedLinkAttributes = [];

    /**
     * @var list<string>
     */
    protected array $_allowedSpanAttributes = [];

    protected int $_totalMenuNodes = 0;

    protected ?Enterprise_Cms_Model_Hierarchy_Node $_node = null;

    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();

        $nodeId = $this->getData('node_id');
        if ($nodeId) {
            $node = Mage::getModel('enterprise_cms/hierarchy_node');
            if ($node instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                $this->_node = $node->load($nodeId);
                if (!$this->_node->getId()) {
                    $this->_node = null;
                }
            }
        } else {
            $currentNode = Mage::registry('current_cms_hierarchy_node');
            if ($currentNode instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                $this->_node = $currentNode;
            }
        }

        $this->_loadNodeMenuParams();

        $this->_allowedListAttributes = [
            'start', 'value', 'compact',
            'id', 'class', 'style', 'title',
            'lang', 'dir',
            'onclick', 'ondblclick', 'onmousedown', 'onmouseup', 'onmouseover', 'onmousemove',
            'onmouseout', 'onkeypress', 'onkeydown', 'onkeyup',
        ];
        $this->_allowedLinkAttributes = [
            'charset', 'type', 'name', 'hreflang', 'rel', 'rev', 'accesskey', 'shape',
            'coords', 'tabindex', 'onfocus', 'onblur',
            'id', 'class', 'style', 'title',
            'lang', 'dir',
            'onclick', 'ondblclick', 'onmousedown', 'onmouseup', 'onmouseover', 'onmousemove',
            'onmouseout', 'onkeypress', 'onkeydown', 'onkeyup',
        ];
        $this->_allowedSpanAttributes = [
            'id', 'class', 'style', 'title',
            'lang', 'dir',
            'onclick', 'ondblclick', 'onmousedown', 'onmouseup', 'onmouseover', 'onmousemove',
            'onmouseout', 'onkeypress', 'onkeydown', 'onkeyup',
        ];
    }

    protected function _loadNodeMenuParams(): static
    {
        $this->setMenuEnabled(false);

        if ($this->_node instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            $params = $this->_node->getMetadataContextMenuParams();
            if ($params !== null
                && isset($params['menu_visibility'])
                && $params['menu_visibility'] == 1
            ) {
                $this->addData([
                    'down' => $params['menu_levels_down'] ?? 0,
                    'ordered' => $params['menu_ordered'] ?? '0',
                    'list_type' => $params['menu_list_type'] ?? '',
                    'menu_brief' => $params['menu_brief'] ?? '0',
                ]);

                $this->setMenuEnabled(true);
            }
        }
        return $this;
    }

    public function isBrief(): bool
    {
        return (bool) $this->_getData('menu_brief');
    }

    public function getListContainer(): string
    {
        $ordered = 1;
        if ($this->hasData('ordered') && $this->getData('ordered') !== '') {
            $ordered = $this->getData('ordered');
        }
        return (int) $ordered ? self::TAG_OL : self::TAG_UL;
    }

    public function getListType(): string|false
    {
        if ($this->hasData('list_type')) {
            $type = (string) $this->_getData('list_type');
            if ($this->getListContainer() === self::TAG_OL) {
                if (in_array($type, ['1', 'A', 'a', 'I', 'i'])) {
                    return $type;
                }
            } elseif ($this->getListContainer() === self::TAG_UL) {
                if (in_array($type, ['disc', 'circle', 'square'])) {
                    return $type;
                }
            }
        }
        return false;
    }

    /**
     * @return array<string, string>
     */
    protected function _getNodeReplacePairs(Enterprise_Cms_Model_Hierarchy_Node $node): array
    {
        return [
            '__ID__' => (string) $node->getId(),
            '__LABEL__' => (string) $this->escapeHtml($node->getLabel()),
            '__HREF__' => $node->getUrl(),
        ];
    }

    protected function _getListTagBegin(bool $addStyles = true): string
    {
        $templateKey = $addStyles ? '_list_template_styles' : '_list_template';
        $template = $this->_getData($templateKey);

        if (!$template) {
            $template = '<' . $this->getListContainer();

            if ($addStyles) {
                $class = 'cms-menu';
                $type = $this->getListType();
                if ($type) {
                    $class .= ' type-' . $type;
                }
                $template .= ' class="' . $class . '"';
            }

            foreach ($this->_allowedListAttributes as $attribute) {
                $value = $this->getData('list_' . $attribute);
                if (!empty($value)) {
                    $template .= ' ' . $attribute . '="' . $this->escapeHtml($value) . '"';
                }
            }
            if ($this->getData('list_props')) {
                $template .= ' ' . $this->getData('list_props');
            }
            $template .= '>';

            $this->setData($templateKey, $template);
        }

        return (string) $template;
    }

    protected function _getListTagEnd(): string
    {
        return '</' . $this->getListContainer() . '>';
    }

    protected function _getItemTagBegin(Enterprise_Cms_Model_Hierarchy_Node $node, bool $hasChilds = false): string
    {
        $templateKey = $hasChilds ? '_item_template_childs' : '_item_template';
        $template = $this->_getData($templateKey);
        if (!$template) {
            $template = '<' . self::TAG_LI;
            if ($hasChilds) {
                $template .= ' class="parent"';
            }
            foreach ($this->_allowedListAttributes as $attribute) {
                $value = $this->getData('item_' . $attribute);
                if (!empty($value)) {
                    $template .= ' ' . $attribute . '="' . $this->escapeHtml($value) . '"';
                }
            }
            if ($this->getData('item_props')) {
                $template .= ' ' . $this->getData('item_props');
            }
            $template .= '>';

            $this->setData($templateKey, $template);
        }

        return strtr((string) $template, $this->_getNodeReplacePairs($node));
    }

    protected function _getItemTagEnd(): string
    {
        return '</' . self::TAG_LI . '>';
    }

    protected function _getNodeLabel(Enterprise_Cms_Model_Hierarchy_Node $node): string
    {
        if ($this->_node && $this->_node->getId() == $node->getId()) {
            return $this->_getSpan($node);
        }
        return $this->_getLink($node);
    }

    protected function _getLink(Enterprise_Cms_Model_Hierarchy_Node $node): string
    {
        $template = $this->_getData('_link_template');
        if (!$template) {
            $template = '<a href="__HREF__"';
            foreach ($this->_allowedLinkAttributes as $attribute) {
                $value = $this->getData('link_' . $attribute);
                if (!empty($value)) {
                    $template .= ' ' . $attribute . '="' . $this->escapeHtml($value) . '"';
                }
            }
            $template .= '><span>__LABEL__</span></a>';
            $this->setData('_link_template', $template);
        }

        return strtr((string) $template, $this->_getNodeReplacePairs($node));
    }

    protected function _getSpan(Enterprise_Cms_Model_Hierarchy_Node $node): string
    {
        $template = $this->_getData('_span_template');
        if (!$template) {
            $template = '<strong';
            foreach ($this->_allowedSpanAttributes as $attribute) {
                $value = $this->getData('span_' . $attribute);
                if (!empty($value)) {
                    $template .= ' ' . $attribute . '="' . $this->escapeHtml($value) . '"';
                }
            }
            $template .= '>__LABEL__</strong>';
            $this->setData('_span_template', $template);
        }

        return strtr((string) $template, $this->_getNodeReplacePairs($node));
    }

    /**
     * @return array<int|string, array<int|string, Enterprise_Cms_Model_Hierarchy_Node>>
     */
    public function getTree(): array
    {
        if (!$this->hasData('_tree')) {
            if (!$this->_node) {
                $this->setData('_tree', []);
                return [];
            }
            $up = (int) ($this->_getData('up'));
            if (!abs($up)) {
                $up = 0;
            }
            $down = (int) ($this->_getData('down'));
            if (!abs($down)) {
                $down = 0;
            }

            $tree = $this->_node
                ->setCollectActivePagesOnly(true)
                ->setCollectIncludedPagesOnly(true)
                ->setTreeMaxDepth($down)
                ->setTreeIsBrief($this->isBrief())
                ->getTreeSlice($up, 1);

            $this->setData('_tree', $tree);
        }
        $tree = $this->_getData('_tree');
        return is_array($tree) ? $tree : [];
    }

    public function geMenuNodesQty(): int
    {
        return $this->_totalMenuNodes;
    }

    /**
     * @param array<int|string, array<int|string, Enterprise_Cms_Model_Hierarchy_Node>> $tree
     */
    public function drawMenu(array $tree, int $parentNodeId = 0): string
    {
        if (!isset($tree[$parentNodeId])) {
            return '';
        }

        $addStyles = ($parentNodeId === 0);
        $html = $this->_getListTagBegin($addStyles);

        foreach ($tree[$parentNodeId] as $nodeId => $node) {
            $nested = $this->drawMenu($tree, (int) $nodeId);
            $hasChilds = ($nested !== '');
            $html .= $this->_getItemTagBegin($node, $hasChilds) . $this->_getNodeLabel($node);
            $html .= $nested;
            $html .= $this->_getItemTagEnd();

            $this->_totalMenuNodes++;
        }

        $html .= $this->_getListTagEnd();

        return $html;
    }

    #[\Override]
    protected function _toHtml(): string
    {
        if (!$this->_node || !$this->getData('menu_enabled')) {
            return '';
        }
        return parent::_toHtml();
    }
}
