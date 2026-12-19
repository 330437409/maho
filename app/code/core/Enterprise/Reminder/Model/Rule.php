<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder Rule data model
 */
class Enterprise_Reminder_Model_Rule extends Mage_Rule_Model_Abstract
{
    public const string XML_PATH_EMAIL_TEMPLATE = 'enterprise_reminder_email_template';

    /**
     * Store template data cached per rule and store.
     *
     * @var array<int, array<int, array<string, mixed>|false>>
     */
    protected array $_storeData = [];

    /**
     * Init resource model.
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->_init('enterprise_reminder/rule');
    }

    /**
     * Getter for rule combine conditions instance.
     */
    #[\Override]
    public function getConditionsInstance(): Mage_Rule_Model_Condition_Combine
    {
        $conditions = Mage::getModel('enterprise_reminder/rule_condition_combine_root');
        if (!$conditions instanceof Mage_Rule_Model_Condition_Combine) {
            throw new Mage_Core_Exception('Reminder root condition model is unavailable.');
        }
        return $conditions;
    }

    /**
     * Getter for rule actions collection instance.
     */
    #[\Override]
    public function getActionsInstance(): Mage_Rule_Model_Action_Collection
    {
        $actions = Mage::getModel('rule/action_collection');
        if (!$actions instanceof Mage_Rule_Model_Action_Collection) {
            throw new Mage_Core_Exception('Rule action collection model is unavailable.');
        }
        return $actions;
    }

    /**
     * Set template, label and description data per store after load.
     */
    #[\Override]
    protected function _afterLoad(): static
    {
        parent::_afterLoad();

        $resource = $this->_getResource();
        if (!$resource instanceof Enterprise_Reminder_Model_Resource_Rule) {
            return $this;
        }
        $storeData = $resource->getStoreData((int) $this->getId());
        $defaultTemplate = self::XML_PATH_EMAIL_TEMPLATE;

        foreach ($storeData as $data) {
            $storeId = (int) $data['store_id'];
            $template = empty($data['template_id']) ? $defaultTemplate : $data['template_id'];
            $this->setData('store_template_' . $storeId, $template);
            $this->setData('store_label_' . $storeId, $data['label']);
            $this->setData('store_description_' . $storeId, $data['description']);
        }

        return $this;
    }

    /**
     * Prepare data before save.
     */
    #[\Override]
    protected function _beforeSave(): static
    {
        $conditions = $this->getConditions();
        if ($conditions instanceof Enterprise_Reminder_Model_Condition_SqlInterface) {
            $this->setConditionSql(
                (string) $conditions->getConditionsSql(null, new Maho\Db\Expr(':website_id')),
            );
        }
        if (!$this->getSalesruleId()) {
            $this->setSalesruleId(null);
        }
        return parent::_beforeSave();
    }

    /**
     * Validate rule data including name and repeat schedule.
     *
     * @return true|list<string>
     */
    #[\Override]
    public function validateData(Maho\DataObject $object): true|array
    {
        $result = parent::validateData($object);
        $errors = $result === true ? [] : array_values($result);

        $name = trim((string) $object->getData('name'));
        if ($name === '') {
            $errors[] = Mage::helper('enterprise_reminder')->__('Rule Name is required.');
        } elseif (mb_strlen($name) > 255) {
            $errors[] = Mage::helper('enterprise_reminder')->__('Rule Name must be 255 characters or less.');
        }

        $schedule = trim((string) $object->getData('schedule'));
        if ($schedule !== '') {
            foreach (explode(',', $schedule) as $part) {
                $part = trim($part);
                if ($part === '' || !ctype_digit($part) || (int) $part < 1) {
                    $errors[] = Mage::helper('enterprise_reminder')->__(
                        'Repeat Schedule must be a comma-separated list of positive days.',
                    );
                    break;
                }
            }
        }

        return $errors === [] ? true : $errors;
    }

    /**
     * Send reminder emails.
     */
    public function sendReminderEmails(): int
    {
        $service = Mage::getService('enterprise_reminder/rule');
        if (!$service instanceof Enterprise_Reminder_Service_Rule) {
            throw new Mage_Core_Exception('Reminder service is unavailable.');
        }
        return $service->sendReminderEmails($this);
    }

    /**
     * Retrieve store template data for a rule and store, with default template fallback.
     *
     * @return array<string, mixed>|false
     */
    public function getStoreData(int $ruleId, int $storeId): array|false
    {
        if (!array_key_exists($ruleId, $this->_storeData)
            || !array_key_exists($storeId, $this->_storeData[$ruleId])
        ) {
            $resource = $this->_getResource();
            if (!$resource instanceof Enterprise_Reminder_Model_Resource_Rule) {
                return false;
            }
            $data = $resource->getStoreTemplateData($ruleId, $storeId);
            if ($data === false) {
                $this->_storeData[$ruleId][$storeId] = false;
            } else {
                if (empty($data['template_id'])) {
                    $data['template_id'] = self::XML_PATH_EMAIL_TEMPLATE;
                }
                $this->_storeData[$ruleId][$storeId] = $data;
            }
        }

        $data = $this->_storeData[$ruleId][$storeId];
        return $data;
    }

    /**
     * Detach SalesRule from all reminder rules using it.
     */
    public function detachSalesRule(int $salesRuleId): static
    {
        $resource = $this->_getResource();
        if ($resource instanceof Enterprise_Reminder_Model_Resource_Rule) {
            $resource->detachSalesRule($salesRuleId);
        }
        return $this;
    }

    /**
     * Retrieve active from date (backwards-compatible property name).
     */
    public function getActiveFrom(): ?string
    {
        $value = $this->getData('from_date');
        return $value === null ? null : (string) $value;
    }

    /**
     * Retrieve active to date (backwards-compatible property name).
     */
    public function getActiveTo(): ?string
    {
        $value = $this->getData('to_date');
        return $value === null ? null : (string) $value;
    }
}
