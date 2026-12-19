<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner sales rule collection
 */
class Enterprise_Banner_Model_Resource_Salesrule_Collection extends Mage_SalesRule_Model_Resource_Rule_Collection
{
    protected bool $_isBannerFilterAdded = false;
    protected bool $_isCustomerSegmentFilterAdded = false;

    public function resetColumns(): static
    {
        $this->getSelect()
            ->reset()
            ->from(
                ['rule_related_banners' => $this->getTable('enterprise_banner/salesrule')],
                ['banner_id'],
            );
        return $this;
    }

    /**
     * @param array<int, int> $appliedRules
     */
    public function addBannersFilter(array $appliedRules, bool $enabledOnly = false): static
    {
        if (!$this->_isBannerFilterAdded) {
            $select = $this->getSelect();
            if (empty($appliedRules)) {
                $appliedRules = [0];
            }
            $select->where('rule_related_banners.rule_id IN (?)', $appliedRules);
            if ($enabledOnly) {
                $select->join(
                    ['banners' => $this->getTable('enterprise_banner/banner')],
                    'banners.banner_id = rule_related_banners.banner_id AND banners.is_enabled=1',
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
