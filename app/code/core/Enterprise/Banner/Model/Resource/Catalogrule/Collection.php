<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner catalog rule collection
 */
class Enterprise_Banner_Model_Resource_Catalogrule_Collection extends Mage_CatalogRule_Model_Resource_Rule_Collection
{
    protected bool $_isBannerFilterAdded = false;
    protected bool $_isCustomerSegmentFilterAdded = false;

    public function resetSelect(): static
    {
        $this->getSelect()
            ->reset()
            ->from(
                ['rule_related_banners' => $this->getTable('enterprise_banner/catalogrule')],
                ['banner_id'],
            );
        return $this;
    }

    public function addAppliedRuleFilter(int $websiteId, int $customerGroupId): static
    {
        $connection = $this->getConnection();
        $joinConditions = [
            $connection->quoteInto('rule_group_website.customer_group_id = ?', $customerGroupId),
            $connection->quoteInto('rule_group_website.website_id = ?', $websiteId),
            'rule_group_website.rule_id = rule_related_banners.rule_id',
        ];
        $this->getSelect()->join(
            ['rule_group_website' => $this->getTable('catalogrule/rule_group_website')],
            implode(' AND ', $joinConditions),
            [],
        );
        return $this;
    }

    public function addBannersFilter(bool $enabledOnly = false): static
    {
        if (!$this->_isBannerFilterAdded) {
            $select = $this->getSelect();
            if ($enabledOnly) {
                $select->join(
                    ['banners' => $this->getTable('enterprise_banner/banner')],
                    'banners.banner_id = rule_related_banners.banner_id AND banners.is_enabled = 1',
                    [],
                );
            }
            $select->group('rule_related_banners.banner_id');
            $this->_isBannerFilterAdded = true;
        }
        return $this;
    }

    /**
     * @param array<int, int> $matchedCustomerSegments
     */
    public function addCustomerSegmentFilter(array $matchedCustomerSegments): static
    {
        if (!$this->_isCustomerSegmentFilterAdded) {
            $select = $this->getSelect();
            $select->joinLeft(
                ['banner_segments' => $this->getTable('enterprise_banner/customersegment')],
                'rule_related_banners.banner_id = banner_segments.banner_id',
                [],
            );
            if (empty($matchedCustomerSegments)) {
                $select->where('banner_segments.segment_id IS NULL');
            } else {
                $select->where(
                    'banner_segments.segment_id IS NULL OR banner_segments.segment_id IN (?)',
                    $matchedCustomerSegments,
                );
            }
            $this->_isCustomerSegmentFilterAdded = true;
        }
        return $this;
    }
}
