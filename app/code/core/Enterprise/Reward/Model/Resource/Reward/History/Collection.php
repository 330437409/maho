<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward history collection
 */
class Enterprise_Reward_Model_Resource_Reward_History_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    /**
     * Expiry config, keyed by website id.
     *
     * @var array<int, Maho\DataObject>
     */
    protected array $_expiryConfig = [];

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_reward/reward_history');
    }

    /**
     * Join reward table and retrieve total balance with customer_id.
     */
    protected function _joinReward(): static
    {
        if ($this->getFlag('reward_joined')) {
            return $this;
        }
        $select = $this->getSelect();
        if ($select) {
            $select->joinInner(
                ['reward_table' => $this->getTable('enterprise_reward/reward')],
                'reward_table.reward_id = main_table.reward_id',
                ['customer_id', 'points_balance_total' => 'points_balance'],
            );
        }
        $this->setFlag('reward_joined', true);
        return $this;
    }

    /**
     * Getter for $_expiryConfig.
     *
     * @return Maho\DataObject|array<int, Maho\DataObject>
     */
    protected function _getExpiryConfig(?int $websiteId = null): Maho\DataObject|array
    {
        if ($websiteId !== null && isset($this->_expiryConfig[$websiteId])) {
            return $this->_expiryConfig[$websiteId];
        }
        return $this->_expiryConfig;
    }

    /**
     * Setter for $_expiryConfig.
     *
     * @param array<int, Maho\DataObject> $config
     */
    public function setExpiryConfig(array $config): static
    {
        $this->_expiryConfig = $config;
        return $this;
    }

    /**
     * Join reward table to filter history by customer id.
     */
    public function addCustomerFilter(int|string|null $customerId): static
    {
        if ($customerId) {
            $this->_joinReward();
            $this->getSelect()?->where('reward_table.customer_id = ?', $customerId);
        }
        return $this;
    }

    /**
     * Skip expired duplicate records.
     */
    public function skipExpiredDuplicates(): static
    {
        $this->getSelect()?->where('main_table.is_duplicate_of IS NULL');
        return $this;
    }

    /**
     * Add filter by website id.
     *
     * @param int|string|array<int|string> $websiteId
     */
    public function addWebsiteFilter(int|string|array $websiteId): static
    {
        $this->getSelect()?->where(
            is_array($websiteId) ? 'main_table.website_id IN (?)' : 'main_table.website_id = ?',
            $websiteId,
        );
        return $this;
    }

    /**
     * Join additional customer information, such as email, name, etc.
     */
    public function addCustomerInfo(): static
    {
        if ($this->getFlag('customer_added')) {
            return $this;
        }

        $this->_joinReward();

        $customer = Mage::getModel('customer/customer');
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            return $this;
        }
        $email = $this->_requireCustomerAttribute($customer, 'email');
        $groupId = $this->_requireCustomerAttribute($customer, 'group_id');
        $firstname = $this->_requireCustomerAttribute($customer, 'firstname');
        $middlename = $this->_requireCustomerAttribute($customer, 'middlename');
        $lastname = $this->_requireCustomerAttribute($customer, 'lastname');
        $warningNotification = $this->_requireCustomerAttribute($customer, 'reward_warning_notification');

        $connection = $this->getConnection();
        $select = $this->getSelect();
        if (!$connection || !$select) {
            return $this;
        }

        $select
            ->joinInner(
                ['ce' => $this->_getAttributeTable($email)],
                'ce.entity_id=reward_table.customer_id',
                ['customer_email' => 'email'],
            )
            ->joinInner(
                ['cg' => $this->_getAttributeTable($groupId)],
                'cg.entity_id=reward_table.customer_id',
                ['customer_group_id' => 'group_id'],
            )
            ->joinLeft(
                ['clt' => $this->_getAttributeTable($lastname)],
                $connection->quoteInto(
                    'clt.entity_id=reward_table.customer_id AND clt.attribute_id = ?',
                    $lastname->getAttributeId(),
                ),
                ['customer_lastname' => 'value'],
            )
            ->joinLeft(
                ['crt' => $this->_getAttributeTable($middlename)],
                $connection->quoteInto(
                    'crt.entity_id=reward_table.customer_id AND crt.attribute_id = ?',
                    $middlename->getAttributeId(),
                ),
                ['customer_middlename' => 'value'],
            )
            ->joinLeft(
                ['cft' => $this->_getAttributeTable($firstname)],
                $connection->quoteInto(
                    'cft.entity_id=reward_table.customer_id AND cft.attribute_id = ?',
                    $firstname->getAttributeId(),
                ),
                ['customer_firstname' => 'value'],
            )
            ->joinLeft(
                ['warning_notification' => $this->_getAttributeTable($warningNotification)],
                $connection->quoteInto(
                    'warning_notification.entity_id=reward_table.customer_id AND warning_notification.attribute_id = ?',
                    $warningNotification->getAttributeId(),
                ),
                ['reward_warning_notification' => 'value'],
            );

        $this->setFlag('customer_added', true);
        return $this;
    }

    /**
     * Retrieve required customer attribute or fail if the module data is missing.
     */
    protected function _requireCustomerAttribute(
        Mage_Customer_Model_Customer $customer,
        string $attributeCode,
    ): Mage_Eav_Model_Entity_Attribute_Abstract {
        $attribute = $customer->getAttribute($attributeCode);
        if (!$attribute) {
            throw new Mage_Core_Exception(
                sprintf('Customer attribute "%s" is not installed.', $attributeCode),
            );
        }
        return $attribute;
    }

    /**
     * Retrieve the value table of a customer attribute.
     */
    protected function _getAttributeTable(Mage_Eav_Model_Entity_Attribute_Abstract $attribute): string
    {
        $table = $attribute->getBackendTable();
        if (!$table) {
            $table = $attribute->getBackend()->getTable();
        }
        if (!$table) {
            throw new Mage_Core_Exception('Customer attribute table is unavailable.');
        }
        return $table;
    }

    /**
     * Add correction to expiration date based on expiry calculation.
     */
    public function addExpirationDate(?int $websiteId = null): static
    {
        $expiryConfig = $this->_getExpiryConfig($websiteId);
        $adapter = $this->getConnection();
        $select = $this->getSelect();
        if (!$expiryConfig || !$adapter || !$select) {
            return $this;
        }

        if ($websiteId !== null) {
            if (!$expiryConfig instanceof Maho\DataObject) {
                return $this;
            }
            $field = $expiryConfig->getData('expiry_calculation') === 'static'
                ? 'expired_at_static'
                : 'expired_at_dynamic';
            $select->columns(['expiration_date' => $field]);
        } else {
            $cases = [];
            foreach ($expiryConfig as $wId => $config) {
                if (!$config instanceof Maho\DataObject) {
                    continue;
                }
                $cases[$wId] = $config->getData('expiry_calculation') === 'static'
                    ? 'expired_at_static'
                    : 'expired_at_dynamic';
            }

            if ($cases !== []) {
                $select->columns(['expiration_date' => $adapter->getCaseSql('main_table.website_id', $cases)]);
            }
        }

        return $this;
    }

    /**
     * Return total amounts of points that will be expired soon for specified website.
     */
    public function loadExpiredSoonPoints(int $websiteId, bool $subscribedOnly = true): static
    {
        $expiryConfig = $this->_getExpiryConfig($websiteId);
        if (!$expiryConfig instanceof Maho\DataObject) {
            return $this;
        }
        $inDays = (int) $expiryConfig->getData('expiry_day_before');
        if (!$inDays) {
            return $this;
        }

        // join info about current balance and filter records by website
        $this->_joinReward();
        $this->addWebsiteFilter($websiteId);

        $field = $expiryConfig->getData('expiry_calculation') === 'static'
            ? 'expired_at_static'
            : 'expired_at_dynamic';
        $expireAtLimit = Mage::app()->getLocale()->formatDateForDb(time() + $inDays * 86400);

        $select = $this->getSelect();
        if (!$select) {
            return $this;
        }
        $select
            ->columns(['total_expired' => new Maho\Db\Expr('SUM(points_delta-points_used)')])
            ->where('points_delta-points_used > 0')
            ->where('is_expired=0')
            ->where("{$field} IS NOT NULL")
            ->where("{$field} < ?", $expireAtLimit)
            ->group(['reward_table.customer_id', 'main_table.store_id']);

        if ($subscribedOnly) {
            $this->addCustomerInfo();
            $this->getSelect()?->where('warning_notification.value=1');
        }

        $this->setFlag('expired_soon_points_loaded', true);

        return $this;
    }

    /**
     * Add filter for notification_sent field.
     */
    public function addNotificationSentFlag(bool $flag): static
    {
        $this->addFieldToFilter('notification_sent', $flag ? 1 : 0);
        return $this;
    }

    /**
     * Return array of history ids records that will be expired.
     *
     * @return list<int|string>
     */
    public function getExpiredSoonIds(): array
    {
        if (!$this->getFlag('expired_soon_points_loaded')) {
            return [];
        }

        $connection = $this->getConnection();
        if (!$connection) {
            return [];
        }
        $additionalWhere = [];
        foreach ($this as $item) {
            $where = [
                $connection->quoteInto('reward_table.customer_id=?', $item->getData('customer_id')),
                $connection->quoteInto('main_table.store_id=?', $item->getData('store_id')),
            ];
            $additionalWhere[] = '(' . implode(' AND ', $where) . ')';
        }
        if ($additionalWhere === []) {
            return [];
        }
        // filter rows by customer and store, as result of grouped query
        $where = implode(' OR ', $additionalWhere);

        $select = $this->getSelect();
        if (!$select) {
            return [];
        }
        $select = clone $select;
        $select->reset(Maho\Db\Select::COLUMNS)
            ->columns('history_id')
            ->reset(Maho\Db\Select::GROUP)
            ->reset(Maho\Db\Select::LIMIT_COUNT)
            ->reset(Maho\Db\Select::LIMIT_OFFSET)
            ->where((string) $where);

        $ids = $connection->fetchCol($select);
        return array_values($ids);
    }

    /**
     * Order by primary key desc.
     */
    public function setDefaultOrder(): static
    {
        $this->getSelect()?->reset(Maho\Db\Select::ORDER);

        return $this
            ->addOrder('created_at', 'DESC')
            ->addOrder('history_id', 'DESC');
    }
}
