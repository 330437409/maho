<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder condition that produces a customer matching select.
 */
interface Enterprise_Reminder_Model_Condition_SqlInterface
{
    public function getConditionsSql(mixed $customer, int|string|Maho\Db\Expr|null $website): Maho\Db\Select;
}
