<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

use Doctrine\DBAL\Schema\DefaultExpression\CurrentTimestamp;
use Doctrine\DBAL\Schema\ForeignKeyConstraint;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\Index\IndexType;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\SchemaEditor;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Schema\TableEditor;
use Doctrine\DBAL\Types\Types;
use Maho\Db\Schema;

return function (SchemaEditor $schema): void {
    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_reward')
            ->addColumn(Schema::column('reward_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('customer_id', Types::INTEGER, unsigned: true, default: 0, comment: 'Customer Id'))
            ->addColumn(Schema::column('website_id', Types::SMALLINT, unsigned: true, notNull: false, comment: 'Website Id'))
            ->addColumn(Schema::column('points_balance', Types::INTEGER, unsigned: true, default: 0, comment: 'Points Balance'))
            ->addColumn(Schema::column('website_currency_code', Types::STRING, length: 3, notNull: false, comment: 'Website Currency Code'))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('reward_id')->create())
            ->addIndex(Index::editor()->setType(IndexType::UNIQUE)->setUnquotedColumnNames('customer_id', 'website_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('website_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('customer_id')
                    ->setUnquotedReferencedTableName('customer_entity')
                    ->setUnquotedReferencedColumnNames('entity_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Enterprise Reward')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_reward_history')
            ->addColumn(Schema::column('history_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('reward_id', Types::INTEGER, unsigned: true, default: 0, comment: 'Reward Id'))
            ->addColumn(Schema::column('website_id', Types::SMALLINT, unsigned: true, default: 0, comment: 'Website Id'))
            ->addColumn(Schema::column('store_id', Types::SMALLINT, unsigned: true, notNull: false, comment: 'Store Id'))
            ->addColumn(Schema::column('action', Types::SMALLINT, default: 0, comment: 'Action'))
            ->addColumn(Schema::column('entity', Types::INTEGER, notNull: false, comment: 'Entity'))
            ->addColumn(Schema::column('points_balance', Types::INTEGER, unsigned: true, default: 0, comment: 'Points Balance'))
            ->addColumn(Schema::column('points_delta', Types::INTEGER, default: 0, comment: 'Points Delta'))
            ->addColumn(Schema::column('points_used', Types::INTEGER, default: 0, comment: 'Points Used'))
            ->addColumn(Schema::column('points_voided', Types::INTEGER, unsigned: true, default: 0, comment: 'Points Voided'))
            ->addColumn(Schema::column('currency_amount', Types::DECIMAL, precision: 12, scale: 4, default: '0.0000', comment: 'Currency Amount'))
            ->addColumn(Schema::column('currency_delta', Types::DECIMAL, precision: 12, scale: 4, default: '0.0000', comment: 'Currency Delta'))
            ->addColumn(Schema::column('base_currency_code', Types::STRING, length: 5, comment: 'Base Currency Code'))
            ->addColumn(Schema::column('additional_data', Types::TEXT, length: 65535, comment: 'Additional Data'))
            ->addColumn(Schema::column('comment', Types::TEXT, length: 65535, notNull: false, comment: 'Comment'))
            ->addColumn(Schema::column('created_at', Types::DATETIME_IMMUTABLE, default: new CurrentTimestamp(), comment: 'Created At'))
            ->addColumn(Schema::column('expired_at_static', Types::DATETIME_IMMUTABLE, notNull: false, comment: 'Expired At Static'))
            ->addColumn(Schema::column('expired_at_dynamic', Types::DATETIME_IMMUTABLE, notNull: false, comment: 'Expired At Dynamic'))
            ->addColumn(Schema::column('is_expired', Types::SMALLINT, default: 0, comment: 'Is Expired'))
            ->addColumn(Schema::column('is_duplicate_of', Types::INTEGER, unsigned: true, notNull: false, comment: 'Is Duplicate Of'))
            ->addColumn(Schema::column('notification_sent', Types::SMALLINT, default: 0, comment: 'Notification Sent'))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('history_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('reward_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('website_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('store_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('reward_id')
                    ->setUnquotedReferencedTableName('enterprise_reward')
                    ->setUnquotedReferencedColumnNames('reward_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('store_id')
                    ->setUnquotedReferencedTableName('core_store')
                    ->setUnquotedReferencedColumnNames('store_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::SET_NULL)
                    ->create(),
            )
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('website_id')
                    ->setUnquotedReferencedTableName('core_website')
                    ->setUnquotedReferencedColumnNames('website_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Enterprise Reward History')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_reward_rate')
            ->addColumn(Schema::column('rate_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('website_id', Types::SMALLINT, unsigned: true, default: 0, comment: 'Website Id'))
            ->addColumn(Schema::column('customer_group_id', Types::SMALLINT, unsigned: true, default: 0, comment: 'Customer Group Id'))
            ->addColumn(Schema::column('direction', Types::SMALLINT, default: 1, comment: 'Direction'))
            ->addColumn(Schema::column('points', Types::INTEGER, default: 0, comment: 'Points'))
            ->addColumn(Schema::column('currency_amount', Types::DECIMAL, precision: 12, scale: 4, default: '0.0000', comment: 'Currency Amount'))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('rate_id')->create())
            ->addIndex(Index::editor()->setType(IndexType::UNIQUE)->setUnquotedColumnNames('website_id', 'customer_group_id', 'direction'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('website_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('customer_group_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('website_id')
                    ->setUnquotedReferencedTableName('core_website')
                    ->setUnquotedReferencedColumnNames('website_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Enterprise Reward Rate')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_reward_salesrule')
            ->addColumn(Schema::column('rule_id', Types::INTEGER, unsigned: true, default: 0, comment: 'Rule Id'))
            ->addColumn(Schema::column('points_delta', Types::INTEGER, unsigned: true, default: 0, comment: 'Points Delta'))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('rule_id')->create())
            ->addIndex(Index::editor()->setType(IndexType::UNIQUE)->setUnquotedColumnNames('rule_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('rule_id')
                    ->setUnquotedReferencedTableName('salesrule')
                    ->setUnquotedReferencedColumnNames('rule_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Enterprise Reward Reward Salesrule')
            ->create(),
    );

    $schema->modifyTableByUnquotedName('sales_flat_quote', static function (TableEditor $quote): void {
        $quote->addColumn(Schema::column('use_reward_points', Types::INTEGER, notNull: false, comment: 'Use Reward Points'));
        $quote->addColumn(Schema::column('reward_points_balance', Types::INTEGER, notNull: false, comment: 'Reward Points Balance'));
        $quote->addColumn(Schema::column('base_reward_currency_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Base Reward Currency Amount'));
        $quote->addColumn(Schema::column('reward_currency_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Reward Currency Amount'));
    });

    $schema->modifyTableByUnquotedName('sales_flat_quote_address', static function (TableEditor $address): void {
        $address->addColumn(Schema::column('reward_points_balance', Types::INTEGER, notNull: false, comment: 'Reward Points Balance'));
        $address->addColumn(Schema::column('base_reward_currency_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Base Reward Currency Amount'));
        $address->addColumn(Schema::column('reward_currency_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Reward Currency Amount'));
    });

    $schema->modifyTableByUnquotedName('sales_flat_order', static function (TableEditor $order): void {
        $order->addColumn(Schema::column('reward_points_balance', Types::INTEGER, notNull: false, comment: 'Reward Points Balance'));
        $order->addColumn(Schema::column('reward_salesrule_points', Types::INTEGER, notNull: false, comment: 'Reward Salesrule Points'));
        $order->addColumn(Schema::column('base_reward_currency_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Base Reward Currency Amount'));
        $order->addColumn(Schema::column('reward_currency_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Reward Currency Amount'));
        $order->addColumn(Schema::column('base_rwrd_crrncy_amt_invoiced', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Base Rwrd Crrncy Amt Invoiced'));
        $order->addColumn(Schema::column('rwrd_currency_amount_invoiced', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Rwrd Currency Amount Invoiced'));
        $order->addColumn(Schema::column('base_rwrd_crrncy_amnt_refnded', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Base Rwrd Crrncy Amnt Refnded'));
        $order->addColumn(Schema::column('rwrd_crrncy_amnt_refunded', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Rwrd Crrncy Amnt Refunded'));
        $order->addColumn(Schema::column('reward_points_balance_refunded', Types::INTEGER, notNull: false, comment: 'Reward Points Balance Refunded'));
        $order->addColumn(Schema::column('reward_points_balance_refund', Types::INTEGER, notNull: false, comment: 'Reward Points Balance Refund'));
    });

    $schema->modifyTableByUnquotedName('sales_flat_invoice', static function (TableEditor $invoice): void {
        $invoice->addColumn(Schema::column('base_reward_currency_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Base Reward Currency Amount'));
        $invoice->addColumn(Schema::column('reward_currency_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Reward Currency Amount'));
        $invoice->addColumn(Schema::column('reward_points_balance', Types::INTEGER, notNull: false, comment: 'Reward Points Balance'));
    });

    $schema->modifyTableByUnquotedName('sales_flat_creditmemo', static function (TableEditor $creditmemo): void {
        $creditmemo->addColumn(Schema::column('base_reward_currency_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Base Reward Currency Amount'));
        $creditmemo->addColumn(Schema::column('reward_currency_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Reward Currency Amount'));
        $creditmemo->addColumn(Schema::column('reward_points_balance', Types::INTEGER, notNull: false, comment: 'Reward Points Balance'));
        $creditmemo->addColumn(Schema::column('reward_points_balance_refund', Types::INTEGER, notNull: false, comment: 'Reward Points Balance Refund'));
    });
};
