<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder Rule resource model
 */
class Enterprise_Reminder_Model_Resource_Rule extends Mage_Rule_Model_Resource_Abstract
{
    /**
     * Store associated with rule entities information map
     *
     * @var array<string, array{associations_table: string, rule_id_field: string, entity_id_field: string}>
     */
    #[\Override]
    protected array $_associatedEntitiesMap = [
        'website' => [
            'associations_table' => 'enterprise_reminder/website',
            'rule_id_field' => 'rule_id',
            'entity_id_field' => 'website_id',
        ],
    ];

    /**
     * Initialize main table and table id field.
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_reminder/rule', 'rule_id');
    }

    /**
     * Create select object for reminder condition queries.
     */
    public function createSelect(): Maho\Db\Select
    {
        return $this->_requireReadAdapter()->select();
    }

    /**
     * Add website ids to rule data after load.
     */
    #[\Override]
    protected function _afterLoad(Mage_Core_Model_Abstract $object): static
    {
        if ($object instanceof Enterprise_Reminder_Model_Rule) {
            $object->setData('website_ids', $this->getWebsiteIds((int) $object->getId()));
        }

        return parent::_afterLoad($object);
    }

    /**
     * Bind reminder rule to websites and save store template data.
     */
    #[\Override]
    protected function _afterSave(Mage_Core_Model_Abstract $rule): static
    {
        if ($rule instanceof Enterprise_Reminder_Model_Rule) {
            if ($rule->hasWebsiteIds()) {
                $this->bindRuleToEntity($rule->getId(), $rule->getWebsiteIds(), 'website');
            }

            if ($rule->hasData('store_templates')) {
                $this->_saveStoreData($rule);
            }
        }

        return parent::_afterSave($rule);
    }

    /**
     * Save per-store template data for a reminder rule.
     */
    protected function _saveStoreData(Enterprise_Reminder_Model_Rule $rule): void
    {
        $adapter = $this->_requireWriteAdapter();
        $templateTable = $this->getTable('enterprise_reminder/template');

        $labels = $rule->getData('store_labels');
        $descriptions = $rule->getData('store_descriptions');
        $templates = $rule->getData('store_templates');
        $labels = is_array($labels) ? $labels : [];
        $descriptions = is_array($descriptions) ? $descriptions : [];
        $templates = is_array($templates) ? $templates : [];

        $ruleId = (int) $rule->getId();
        $data = [];
        foreach ($templates as $storeId => $templateId) {
            if (empty($templateId)) {
                continue;
            }
            if (!is_numeric($templateId)) {
                $templateId = null;
            } else {
                $templateId = (int) $templateId;
            }

            $label = $labels[$storeId] ?? null;
            $label = is_scalar($label) && trim((string) $label) !== '' ? (string) $label : null;
            $description = $descriptions[$storeId] ?? null;
            $description = is_scalar($description) && trim((string) $description) !== ''
                ? (string) $description
                : null;

            $data[] = [
                'rule_id' => $ruleId,
                'store_id' => (int) $storeId,
                'template_id' => $templateId,
                'label' => $label,
                'description' => $description,
            ];
        }

        $adapter->beginTransaction();
        try {
            $adapter->delete($templateTable, ['rule_id = ?' => $ruleId]);
            if ($data !== []) {
                $adapter->insertMultiple($templateTable, $data);
            }
            $adapter->commit();
        } catch (Throwable $e) {
            $adapter->rollBack();
            throw $e;
        }
    }

    /**
     * Get store template rows assigned to a reminder rule.
     *
     * @return list<array<string, mixed>>
     */
    public function getStoreData(int $ruleId): array
    {
        $adapter = $this->_requireReadAdapter();
        $select = $adapter->select()
            ->from(
                $this->getTable('enterprise_reminder/template'),
                ['store_id', 'template_id', 'label', 'description'],
            )
            ->where('rule_id = ?', $ruleId);

        return array_values($adapter->fetchAll($select));
    }

    /**
     * Get store template data, falling back to rule default label and description.
     *
     * @return array<string, mixed>|false
     */
    public function getStoreTemplateData(int $ruleId, int $storeId): array|false
    {
        $adapter = $this->_requireReadAdapter();
        $templateTable = $this->getTable('enterprise_reminder/template');
        $ruleTable = $this->getTable('enterprise_reminder/rule');

        $select = $adapter->select()
            ->from(
                ['t' => $templateTable],
                [
                    'template_id',
                    'label' => $adapter->getCheckSql('t.label IS NOT NULL', 't.label', 'r.default_label'),
                    'description' => $adapter->getCheckSql(
                        't.description IS NOT NULL',
                        't.description',
                        'r.default_description',
                    ),
                ],
            )
            ->join(['r' => $ruleTable], 'r.rule_id = t.rule_id', [])
            ->where('t.rule_id = ?', $ruleId)
            ->where('t.store_id = ?', $storeId);

        $row = $adapter->fetchRow($select);
        return is_array($row) && $row !== [] ? $row : false;
    }

    /**
     * Deactivate already matched customers before a new matching process.
     */
    public function deactivateMatchedCustomers(int $ruleId): static
    {
        $this->_requireWriteAdapter()->update(
            $this->getTable('enterprise_reminder/coupon'),
            ['is_active' => 0],
            ['rule_id = ?' => $ruleId],
        );
        return $this;
    }

    /**
     * Associate matched customers of one rule and website with coupons.
     */
    public function saveMatchedCustomers(
        Enterprise_Reminder_Model_Rule $rule,
        ?Mage_SalesRule_Model_Rule $salesRule,
        int $websiteId,
        ?int $threshold = null,
    ): static {
        $rootConditions = $rule->getConditions();
        if (!$rootConditions instanceof Enterprise_Reminder_Model_Condition_Combine_Abstract
            || $rootConditions->getConditions() === []
        ) {
            return $this;
        }

        $select = $rootConditions->getConditionsSql(null, $websiteId);
        if (!$select->getPart(Maho\Db\Select::FROM)) {
            return $this;
        }

        if ($threshold !== null && $threshold > 0) {
            $select->where('(c.emails_failed IS NULL OR c.emails_failed < ?)', $threshold);
        }

        $ruleId = (int) $rule->getId();
        $adapter = $this->_requireWriteAdapter();
        $couponsTable = $this->getTable('enterprise_reminder/coupon');
        $currentDate = Mage::app()->getLocale()->formatDateForDb('now');
        $rows = $this->_requireReadAdapter()->fetchAll($select, ['rule_id' => $ruleId]);

        $dataToInsert = [];
        $adapter->beginTransaction();
        try {
            foreach ($rows as $row) {
                $customerId = (int) ($row['entity_id'] ?? 0);
                if ($customerId <= 0) {
                    continue;
                }

                $couponId = isset($row['coupon_id']) ? (int) $row['coupon_id'] : null;
                if ($couponId === null && $salesRule !== null) {
                    $coupon = $salesRule->acquireCoupon();
                    $couponId = $coupon?->getId() !== null ? (int) $coupon->getId() : null;
                }

                $dataToInsert[] = [
                    'rule_id' => $ruleId,
                    'coupon_id' => $couponId,
                    'customer_id' => $customerId,
                    'associated_at' => $currentDate,
                    'is_active' => 1,
                ];

                if (count($dataToInsert) >= 1000) {
                    $adapter->insertOnDuplicate($couponsTable, $dataToInsert, ['is_active', 'coupon_id']);
                    $dataToInsert = [];
                }
            }

            if ($dataToInsert !== []) {
                $adapter->insertOnDuplicate($couponsTable, $dataToInsert, ['is_active', 'coupon_id']);
            }
            $adapter->commit();
        } catch (Throwable $e) {
            $adapter->rollBack();
            throw $e;
        }

        return $this;
    }

    /**
     * Retrieve list of customers due for notification.
     *
     * A customer is due on first match, and then on days listed in schedule relative to the first sent date.
     * A customer is never sent twice on the same day.
     *
     * @return list<array{customer_id: int, coupon_id: int|null, rule_id: int}>
     */
    public function getCustomersForNotification(?int $limit = null, ?int $ruleId = null): array
    {
        $couponTable = $this->getTable('enterprise_reminder/coupon');
        $ruleTable = $this->getTable('enterprise_reminder/rule');
        $logTable = $this->getTable('enterprise_reminder/log');
        $adapter = $this->_requireReadAdapter();
        $today = Mage::app()->getLocale()->formatDateForDb('now', false);

        $select = $adapter->select()
            ->from(['c' => $couponTable], ['customer_id', 'coupon_id', 'rule_id'])
            ->join(['r' => $ruleTable], 'c.rule_id = r.rule_id', ['schedule'])
            ->joinLeft(
                ['l' => $logTable],
                'c.rule_id = l.rule_id AND c.customer_id = l.customer_id',
                [],
            )
            ->where('c.is_active = ?', 1)
            ->where('r.is_active = ?', 1)
            ->where('(r.from_date IS NULL OR r.from_date <= ?)', $today)
            ->where('(r.to_date IS NULL OR r.to_date >= ?)', $today)
            ->group(['c.customer_id', 'c.rule_id', 'c.coupon_id', 'r.schedule'])
            ->order(['c.rule_id ASC', 'c.customer_id ASC']);
        $select->columns([
            'log_sent_at_max' => 'MAX(l.sent_at)',
            'log_sent_at_min' => 'MIN(l.sent_at)',
        ]);

        if ($ruleId !== null) {
            $select->where('c.rule_id = ?', $ruleId);
        }

        $rows = $adapter->fetchAll($select);
        $recipients = [];

        foreach ($rows as $row) {
            $firstSent = $row['log_sent_at_min'] ?? null;
            $lastSent = $row['log_sent_at_max'] ?? null;

            if ($firstSent !== null && $firstSent !== '') {
                if ($lastSent !== null && $lastSent !== '' && substr((string) $lastSent, 0, 10) === $today) {
                    continue;
                }

                $daysSinceFirst = $this->_getDaysBetween((string) $firstSent, $today);
                $schedule = $this->_parseSchedule((string) ($row['schedule'] ?? ''));
                if ($daysSinceFirst === null || !in_array($daysSinceFirst, $schedule, true)) {
                    continue;
                }
            }

            $recipients[] = [
                'customer_id' => (int) $row['customer_id'],
                'coupon_id' => isset($row['coupon_id']) ? (int) $row['coupon_id'] : null,
                'rule_id' => (int) $row['rule_id'],
            ];

            if ($limit !== null && $limit > 0 && count($recipients) >= $limit) {
                break;
            }
        }

        return $recipients;
    }

    /**
     * Add notification log row after email was successfully sent.
     */
    public function addNotificationLog(int $ruleId, int $customerId): static
    {
        $this->_requireWriteAdapter()->insert($this->getTable('enterprise_reminder/log'), [
            'rule_id' => $ruleId,
            'customer_id' => $customerId,
            'sent_at' => Mage::app()->getLocale()->formatDateForDb('now'),
        ]);

        return $this;
    }

    /**
     * Update failed email counter for a matched customer.
     */
    public function updateFailedEmailsCounter(int $ruleId, int $customerId): static
    {
        $this->_requireWriteAdapter()->update(
            $this->getTable('enterprise_reminder/coupon'),
            ['emails_failed' => new Maho\Db\Expr('emails_failed + 1')],
            ['rule_id = ?' => $ruleId, 'customer_id = ?' => $customerId],
        );

        return $this;
    }

    /**
     * Retrieve count of reminder rules assigned to specified SalesRule.
     */
    public function getAssignedRulesCount(int $salesRuleId): int
    {
        $adapter = $this->_requireReadAdapter();
        $select = $adapter->select()
            ->from($this->getTable('enterprise_reminder/rule'), [new Maho\Db\Expr('COUNT(1)')])
            ->where('salesrule_id = ?', $salesRuleId);

        return (int) $adapter->fetchOne($select);
    }

    /**
     * Detach SalesRule from all Email Reminder Rules that use it.
     */
    public function detachSalesRule(int $salesRuleId): static
    {
        $this->_requireWriteAdapter()->update(
            $this->getTable('enterprise_reminder/rule'),
            ['salesrule_id' => new Maho\Db\Expr('NULL')],
            ['salesrule_id = ?' => $salesRuleId],
        );

        return $this;
    }

    /**
     * Get SQL comparison operator for a condition operator.
     */
    public function getSqlOperator(string $operator): string
    {
        return match ($operator) {
            '==' => '=',
            '!=' => '<>',
            '{}' => 'LIKE',
            '!{}' => 'NOT LIKE',
            '()', '[]' => 'IN',
            '!()', '![]' => 'NOT IN',
            'between' => 'BETWEEN %s AND %s',
            '>', '<', '>=', '<=' => $operator,
            default => throw new Mage_Core_Exception(
                Mage::helper('enterprise_reminder')->__('Unknown operator specified.'),
            ),
        };
    }

    /**
     * Create SQL WHERE fragment for field, comparison operator and value.
     */
    public function createConditionSql(string $field, string $operator, mixed $value): string
    {
        $sqlOperator = $this->getSqlOperator($operator);
        $adapter = $this->_requireReadAdapter();

        if (in_array($operator, ['{}', '!{}'], true)) {
            if (is_array($value)) {
                return $this->_createInConditionSql($field, $operator === '!{}', $value);
            }
            return $adapter->quoteInto(
                $field . ' ' . $sqlOperator . ' ?',
                '%' . (string) $value . '%',
            );
        }

        if (in_array($operator, ['()', '!()', '[]', '![]'], true)) {
            $values = is_array($value) ? $value : explode(',', (string) $value);
            return $this->_createInConditionSql($field, str_starts_with($operator, '!'), $values);
        }

        if ($operator === 'between') {
            $start = is_array($value) ? ($value['start'] ?? '') : '';
            $end = is_array($value) ? ($value['end'] ?? '') : '';
            return $field . ' ' . sprintf(
                $sqlOperator,
                $adapter->quote((string) $start),
                $adapter->quote((string) $end),
            );
        }

        return $adapter->quoteInto($field . ' ' . $sqlOperator . ' ?', $value);
    }

    /**
     * @param array<int|string, mixed> $values
     */
    protected function _createInConditionSql(string $field, bool $negate, array $values): string
    {
        $values = array_values(array_filter($values, static fn(mixed $v): bool => $v !== null && $v !== ''));
        if ($values === []) {
            return $negate ? '1=1' : '1=0';
        }
        $adapter = $this->_requireReadAdapter();
        return $adapter->quoteInto(
            $field . ($negate ? ' NOT IN (?)' : ' IN (?)'),
            $values,
        );
    }

    /**
     * Parse comma-separated repeat schedule days.
     *
     * @return list<int>
     */
    protected function _parseSchedule(string $schedule): array
    {
        $days = [];
        foreach (explode(',', $schedule) as $part) {
            $part = trim($part);
            if ($part !== '' && ctype_digit($part) && (int) $part > 0) {
                $days[] = (int) $part;
            }
        }
        return array_values(array_unique($days));
    }

    /**
     * Return whole days from $fromDate to $toDate (UTC date strings).
     */
    protected function _getDaysBetween(string $fromDate, string $toDate): ?int
    {
        try {
            $timezone = new DateTimeZone('UTC');
            $from = new DateTimeImmutable(substr($fromDate, 0, 10), $timezone);
            $to = new DateTimeImmutable(substr($toDate, 0, 10), $timezone);
            return (int) $from->diff($to)->format('%r%a');
        } catch (Exception) {
            return null;
        }
    }

    protected function _requireReadAdapter(): Maho\Db\Adapter\AdapterInterface
    {
        $adapter = $this->_getReadAdapter();
        if (!$adapter) {
            throw new Mage_Core_Exception('Reminder rule read adapter is unavailable.');
        }
        return $adapter;
    }

    protected function _requireWriteAdapter(): Maho\Db\Adapter\AdapterInterface
    {
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            throw new Mage_Core_Exception('Reminder rule write adapter is unavailable.');
        }
        return $adapter;
    }
}
