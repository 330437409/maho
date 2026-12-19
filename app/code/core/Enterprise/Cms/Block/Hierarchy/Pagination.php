<?php

/**
 * CMS Hierarchy pagination block.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Block_Hierarchy_Pagination extends Mage_Core_Block_Template
{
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

        $this->setData('sequence', 1);
        $this->setData('outer', 1);
        $this->setData('frame', 10);
        $this->setData('jump', 0);
        $this->setData('use_node_labels', 0);

        $this->_loadNodePaginationParams();
    }

    protected function _loadNodePaginationParams(): static
    {
        $this->setPaginationEnabled(false);

        if ($this->_node instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            $params = $this->_node->getMetadataPagerParams();
            if ($params !== null
                && isset($params['pager_visibility'])
                && $params['pager_visibility'] == Enterprise_Cms_Helper_Hierarchy::METADATA_VISIBILITY_YES
            ) {
                $this->addData([
                    'jump' => $params['pager_jump'] ?? 0,
                    'frame' => $params['pager_frame'] ?? 0,
                ]);

                $this->setPaginationEnabled(true);
            }
        }
        return $this;
    }

    public function getUseNodeLabels(): bool
    {
        return (int) $this->_getData('use_node_labels') > 0;
    }

    public function canShowSequence(): bool
    {
        return (int) $this->_getData('sequence') > 0;
    }

    public function canShowOuter(): bool
    {
        return $this->getJump() > 0 && (int) $this->_getData('outer') > 0;
    }

    public function getFrame(): int
    {
        return abs((int) $this->_getData('frame'));
    }

    public function getJump(): int
    {
        return abs((int) $this->_getData('jump'));
    }

    public function getNodeLabel(Enterprise_Cms_Model_Hierarchy_Node $node, ?string $custom = null): string
    {
        if ($this->getUseNodeLabels()) {
            return (string) $node->getLabel();
        }
        if ($custom !== null) {
            return $custom;
        }
        return (string) $node->getData('page_number');
    }

    public function canShowFirst(): bool
    {
        return (bool) $this->getData('can_show_first');
    }

    public function getFirstNode(): ?Enterprise_Cms_Model_Hierarchy_Node
    {
        $node = $this->_getData('first_node');
        return $node instanceof Enterprise_Cms_Model_Hierarchy_Node ? $node : null;
    }

    public function canShowLast(): bool
    {
        return (bool) $this->getData('can_show_last');
    }

    public function getLastNode(): ?Enterprise_Cms_Model_Hierarchy_Node
    {
        $node = $this->_getData('last_node');
        return $node instanceof Enterprise_Cms_Model_Hierarchy_Node ? $node : null;
    }

    public function canShowPrevious(): bool
    {
        return $this->getPreviousNode() !== null;
    }

    public function getPreviousNode(): ?Enterprise_Cms_Model_Hierarchy_Node
    {
        $node = $this->_getData('previous_node');
        return $node instanceof Enterprise_Cms_Model_Hierarchy_Node ? $node : null;
    }

    public function canShowNext(): bool
    {
        return $this->getNextNode() !== null;
    }

    public function getNextNode(): ?Enterprise_Cms_Model_Hierarchy_Node
    {
        $node = $this->_getData('next_node');
        return $node instanceof Enterprise_Cms_Model_Hierarchy_Node ? $node : null;
    }

    public function canShowPreviousJump(): bool
    {
        return $this->getJump() > 0 && (bool) $this->getData('can_show_previous_jump');
    }

    public function getPreviousJumpNode(): ?Enterprise_Cms_Model_Hierarchy_Node
    {
        $node = $this->_getData('previous_jump');
        return $node instanceof Enterprise_Cms_Model_Hierarchy_Node ? $node : null;
    }

    public function canShowNextJump(): bool
    {
        return $this->getJump() > 0 && (bool) $this->getData('can_show_next_jump');
    }

    public function getNextJumpNode(): ?Enterprise_Cms_Model_Hierarchy_Node
    {
        $node = $this->_getData('next_jump');
        return $node instanceof Enterprise_Cms_Model_Hierarchy_Node ? $node : null;
    }

    public function isShowOutermost(): bool
    {
        return (int) $this->_getData('outermost') > 1;
    }

    /**
     * @return array<int, Enterprise_Cms_Model_Hierarchy_Node>
     */
    public function getNodes(): array
    {
        if (!$this->hasData('_nodes')) {
            $nodes = [];
            if ($this->_node) {
                $nodes = $this->_node
                    ->setCollectActivePagesOnly(true)
                    ->getParentNodeChildren();
            }

            $flags = [
                'previous' => false,
                'next' => false,
            ];
            $count = count($nodes);
            $previous = null;
            $next = null;
            $first = null;
            $last = null;
            $current = 0;
            foreach ($nodes as $k => $node) {
                $node->setData('page_number', $k + 1);
                $node->setData('is_current', false);
                $first ??= $node;
                if ($flags['next']) {
                    $next = $node;
                    $flags['next'] = false;
                }
                if ($this->_node && $node->getId() == $this->_node->getId()) {
                    $flags['next'] = true;
                    $flags['previous'] = true;
                    $current = $k;
                    $node->setData('is_current', true);
                }
                if (!$flags['previous']) {
                    $previous = $node;
                }
                $last = $node;
            }

            $this->setPreviousNode($previous);
            $this->setFirstNode($first);
            $this->setLastNode($last);
            $this->setNextNode($next);
            $this->setData('can_show_next', $next !== null);

            if ($this->getFrame() > 0) {
                $middleFrame = ceil($this->getFrame() / 2);

                if ($count > $this->getFrame() && $current < $middleFrame) {
                    $start = 0;
                } else {
                    $start = $current - $middleFrame + 1;
                    if (($start + 1 + $this->getFrame()) > $count) {
                        $start = $count - $this->getFrame();
                    }
                }
                $start = (int) $start;
                $this->setData('can_show_first', $start > 0);
                $end = $start + $this->getFrame();
                $this->setData('can_show_last', $end < $count);
            } else {
                $this->setData('can_show_first', false);
                $this->setData('can_show_last', false);
                $start = 0;
                $end = $count;
            }

            $this->setData('can_show_previous_jump', false);
            $this->setData('can_show_next_jump', false);
            if ($start > 1) {
                $this->setData('can_show_previous_jump', true);
                if ($start - 1 > $this->getJump() * 2) {
                    $jump = $start - $this->getJump();
                } else {
                    $jump = (int) ceil(($start - 1) / 2);
                }
                $this->setData('previous_jump', $nodes[$jump] ?? null);
            }
            if ($count - 1 > $end) {
                $this->setData('can_show_next_jump', true);
                $difference = $count - $end - 1;
                if ($difference < ($this->getJump() * 2)) {
                    $jump = (int) ($end + ceil($difference / 2) - 1);
                } else {
                    $jump = $end + $this->getJump() - 1;
                }
                $this->setData('next_jump', $nodes[$jump] ?? null);
            }

            $this->setData('range_start', $start);
            $this->setData('range_end', $end);

            $this->setData('_nodes', $nodes);
        }
        $nodes = $this->_getData('_nodes');
        return is_array($nodes) ? $nodes : [];
    }

    public function setFirstNode(?Enterprise_Cms_Model_Hierarchy_Node $node): static
    {
        $this->setData('first_node', $node);
        return $this;
    }

    public function setLastNode(?Enterprise_Cms_Model_Hierarchy_Node $node): static
    {
        $this->setData('last_node', $node);
        return $this;
    }

    public function setPreviousNode(?Enterprise_Cms_Model_Hierarchy_Node $node): static
    {
        $this->setData('previous_node', $node);
        return $this;
    }

    public function setNextNode(?Enterprise_Cms_Model_Hierarchy_Node $node): static
    {
        $this->setData('next_node', $node);
        return $this;
    }

    /**
     * @return array<int, Enterprise_Cms_Model_Hierarchy_Node>
     */
    public function getNodesInRange(): array
    {
        $range = [];
        $nodes = $this->getNodes();
        foreach ($nodes as $k => $node) {
            if ($k >= (int) $this->getData('range_start') && $k < (int) $this->getData('range_end')) {
                $range[] = $node;
            }
        }
        return $range;
    }

    #[\Override]
    protected function _toHtml(): string
    {
        if (!$this->_node || !$this->getData('pagination_enabled')) {
            return '';
        }

        $nodes = $this->getNodes();

        if (count($nodes) <= 1) {
            return '';
        }

        return parent::_toHtml();
    }
}
