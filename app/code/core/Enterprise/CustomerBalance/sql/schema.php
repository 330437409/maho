<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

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
            ->setUnquotedName('enterprise_customerbalance')
            ->addColumn(Schema::column('balance_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('customer_id', Types::INTEGER, unsigned: true, default: 0, comment: 'Customer Id'))
            ->addColumn(Schema::column('website_id', Types::SMALLINT, unsigned: true, notNull: false, comment: 'Website Id'))
            ->addColumn(Schema::column('amount', Types::DECIMAL, precision: 12, scale: 4, default: '0.0000', comment: 'Balance Amount'))
            ->addColumn(Schema::column('base_currency_code', Types::STRING, length: 3, notNull: false, comment: 'Base Currency Code'))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('balance_id')->create())
            ->addIndex(Index::editor()->setType(IndexType::UNIQUE)->setUnquotedColumnNames('customer_id', 'website_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('website_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('website_id')
                    ->setUnquotedReferencedTableName('core_website')
                    ->setUnquotedReferencedColumnNames('website_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::SET_NULL)
                    ->create(),
            )
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('customer_id')
                    ->setUnquotedReferencedTableName('customer_entity')
                    ->setUnquotedReferencedColumnNames('entity_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Enterprise Customerbalance')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_customerbalance_history')
            ->addColumn(Schema::column('history_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('balance_id', Types::INTEGER, unsigned: true, default: 0, comment: 'Balance Id'))
            ->addColumn(Schema::column('updated_at', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('action', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('balance_amount', Types::DECIMAL, precision: 12, scale: 4, default: '0.0000', comment: 'Balance Amount'))
            ->addColumn(Schema::column('balance_delta', Types::DECIMAL, precision: 12, scale: 4, default: '0.0000', comment: 'Balance Delta'))
            ->addColumn(Schema::column('additional_info', Types::STRING, length: 255, notNull: false, comment: 'Additional Info'))
            ->addColumn(Schema::column('is_customer_notified', Types::SMALLINT, unsigned: true, default: 0))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('history_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('balance_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('balance_id')
                    ->setUnquotedReferencedTableName('enterprise_customerbalance')
                    ->setUnquotedReferencedColumnNames('balance_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Enterprise Customerbalance History')
            ->create(),
    );

    $schema->modifyTableByUnquotedName('sales_flat_quote', static function (TableEditor $quote): void {
        $quote->addColumn(Schema::column('customer_balance_amount_used', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Customer Balance Amount Used'));
        $quote->addColumn(Schema::column('base_customer_bal_amount_used', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Base Customer Bal Amount Used'));
        $quote->addColumn(Schema::column('use_customer_balance', Types::INTEGER, notNull: false, comment: 'Use Customer Balance'));
        $quote->addColumn(Schema::column('base_customer_balance_virtual_amount', Types::DECIMAL, precision: 12, scale: 4, default: '0.0000', comment: 'Customer Balance Virtual Amount'));
    });

    $schema->modifyTableByUnquotedName('sales_flat_quote_address', static function (TableEditor $address): void {
        $address->addColumn(Schema::column('base_customer_balance_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Base Customer Balance Amount'));
        $address->addColumn(Schema::column('customer_balance_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Customer Balance Amount'));
    });

    $schema->modifyTableByUnquotedName('sales_flat_order', static function (TableEditor $order): void {
        $order->addColumn(Schema::column('base_customer_balance_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Base Customer Balance Amount'));
        $order->addColumn(Schema::column('customer_balance_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Customer Balance Amount'));
        $order->addColumn(Schema::column('base_customer_balance_invoiced', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Base Customer Balance Invoiced'));
        $order->addColumn(Schema::column('customer_balance_invoiced', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Customer Balance Invoiced'));
        $order->addColumn(Schema::column('base_customer_balance_refunded', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Base Customer Balance Refunded'));
        $order->addColumn(Schema::column('customer_balance_refunded', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Customer Balance Refunded'));
        $order->addColumn(Schema::column('bs_customer_bal_total_refunded', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Bs Customer Bal Total Refunded'));
        $order->addColumn(Schema::column('customer_bal_total_refunded', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Customer Bal Total Refunded'));
    });

    $schema->modifyTableByUnquotedName('sales_flat_invoice', static function (TableEditor $invoice): void {
        $invoice->addColumn(Schema::column('base_customer_balance_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Base Customer Balance Amount'));
        $invoice->addColumn(Schema::column('customer_balance_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Customer Balance Amount'));
    });

    $schema->modifyTableByUnquotedName('sales_flat_creditmemo', static function (TableEditor $creditmemo): void {
        $creditmemo->addColumn(Schema::column('base_customer_balance_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Base Customer Balance Amount'));
        $creditmemo->addColumn(Schema::column('customer_balance_amount', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Customer Balance Amount'));
        $creditmemo->addColumn(Schema::column('bs_customer_bal_total_refunded', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Bs Customer Bal Total Refunded'));
        $creditmemo->addColumn(Schema::column('customer_bal_total_refunded', Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: 'Customer Bal Total Refunded'));
    });
};
