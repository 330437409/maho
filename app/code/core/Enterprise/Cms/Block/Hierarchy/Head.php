<?php

/**
 * CMS Hierarchy head block.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Block_Hierarchy_Head extends Mage_Core_Block_Abstract
{
    #[\Override]
    protected function _prepareLayout(): static
    {
        $node = Mage::registry('current_cms_hierarchy_node');
        $head = $this->getLayout()?->getBlock('head');
        $helper = Mage::helper('enterprise_cms/hierarchy');

        if ($helper instanceof Enterprise_Cms_Helper_Hierarchy
            && $helper->isMetadataEnabled()
            && $node instanceof Enterprise_Cms_Model_Hierarchy_Node
            && $head instanceof Mage_Page_Block_Html_Head
        ) {
            $treeMetaData = $node->getTreeMetaData();
            if (is_array($treeMetaData)) {
                if (!empty($treeMetaData['meta_cs_enabled'])) {
                    $linkNode = $node->getMetaNodeByType(Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_CHAPTER);
                    if ($linkNode->getId()) {
                        $head->addLinkRel(
                            Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_CHAPTER,
                            $linkNode->getUrl(),
                        );
                    }

                    $linkNode = $node->getMetaNodeByType(Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_SECTION);
                    if ($linkNode->getId()) {
                        $head->addLinkRel(
                            Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_SECTION,
                            $linkNode->getUrl(),
                        );
                    }
                }

                if (!empty($treeMetaData['meta_next_previous'])) {
                    $linkNode = $node->getMetaNodeByType(Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_NEXT);
                    if ($linkNode->getId()) {
                        $head->addLinkRel(
                            Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_NEXT,
                            $linkNode->getUrl(),
                        );
                    }

                    $linkNode = $node->getMetaNodeByType(Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_PREVIOUS);
                    if ($linkNode->getId()) {
                        $head->addLinkRel(
                            Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_PREVIOUS,
                            $linkNode->getUrl(),
                        );
                    }
                }

                if (!empty($treeMetaData['meta_first_last'])) {
                    $linkNode = $node->getMetaNodeByType(Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_FIRST);
                    if ($linkNode->getId()) {
                        $head->addLinkRel(
                            Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_FIRST,
                            $linkNode->getUrl(),
                        );
                    }
                }
            }
        }

        return parent::_prepareLayout();
    }
}
