<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder condition that narrows items of a parent combine via a subfilter SQL clause.
 */
interface Enterprise_Reminder_Model_Condition_SubfilterInterface
{
    public function getSubfilterType(): string;

    public function getSubfilterSql(
        string $fieldName,
        bool $requireValid,
        int|string|Maho\Db\Expr|null $website,
    ): string;
}
