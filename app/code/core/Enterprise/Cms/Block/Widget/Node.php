<?php

/**
 * CMS Hierarchy node widget block.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Block_Widget_Node extends Mage_Core_Block_Html_Link implements Mage_Widget_Block_Interface
{
    protected ?Enterprise_Cms_Model_Hierarchy_Node $_node = null;

    protected ?int $_storeId = null;

    public function getAnchorText(): string
    {
        $value = $this->_getInstanceData('anchor_text');
        if ($value !== false) {
            return (string) $value;
        }
        return (string) $this->_node?->getLabel();
    }

    public function getTitle(): ?string
    {
        $value = $this->_getInstanceData('title');
        if ($value !== false) {
            return (string) $value;
        }
        return $this->_node?->getLabel();
    }

    public function getNodeId(): mixed
    {
        return $this->_getInstanceData('node_id');
    }

    public function getHref(): string
    {
        return $this->_node ? $this->_node->getUrl() : '';
    }

    #[\Override]
    protected function _toHtml(): string
    {
        $nodeId = $this->getNodeId();
        if ($nodeId) {
            $node = Mage::getModel('enterprise_cms/hierarchy_node');
            if ($node instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                $this->_node = $node->load($nodeId);
            }
        } else {
            $currentNode = Mage::registry('current_cms_hierarchy_node');
            if ($currentNode instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                $this->_node = $currentNode;
            }
        }

        if (!$this->_node) {
            return '';
        }

        return parent::_toHtml();
    }

    protected function _getStoreId(): int
    {
        $this->_storeId ??= (int) Mage::app()->getStore()->getId();
        return $this->_storeId;
    }

    protected function _getInstanceData(string $key): mixed
    {
        $dataKeys = [
            $key . '_' . $this->_getStoreId(),
            $key . '_' . Mage_Catalog_Model_Abstract::DEFAULT_STORE_ID,
            $key,
        ];
        foreach ($dataKeys as $value) {
            if ($this->getData($value) !== null) {
                return $this->getData($value);
            }
        }
        return false;
    }
}
