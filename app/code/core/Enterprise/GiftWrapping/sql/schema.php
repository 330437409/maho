<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

use Doctrine\DBAL\Schema\ForeignKeyConstraint;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\SchemaEditor;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Schema\TableEditor;
use Doctrine\DBAL\Types\Types;
use Maho\Db\Schema;

return function (SchemaEditor $schema): void {
    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_giftwrapping')
            ->addColumn(Schema::column('wrapping_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('status', Types::SMALLINT, unsigned: true))
            ->addColumn(Schema::column('base_price', Types::DECIMAL, precision: 12, scale: 4))
            ->addColumn(Schema::column('image', Types::STRING, length: 255, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('wrapping_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('status'))
            ->setComment('Enterprise Gift Wrapping Table')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_giftwrapping_store_attributes')
            ->addColumn(Schema::column('wrapping_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('store_id', Types::SMALLINT, unsigned: true))
            ->addColumn(Schema::column('design', Types::STRING, length: 255))
            ->addPrimaryKeyConstraint(
                PrimaryKeyConstraint::editor()->setUnquotedColumnNames('wrapping_id', 'store_id')->create(),
            )
            ->addIndex(Index::editor()->setUnquotedColumnNames('store_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('wrapping_id')
                    ->setUnquotedReferencedTableName('enterprise_giftwrapping')
                    ->setUnquotedReferencedColumnNames('wrapping_id')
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
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Enterprise Gift Wrapping Attribute Table')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_giftwrapping_website')
            ->addColumn(Schema::column('wrapping_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('website_id', Types::SMALLINT, unsigned: true))
            ->addPrimaryKeyConstraint(
                PrimaryKeyConstraint::editor()->setUnquotedColumnNames('wrapping_id', 'website_id')->create(),
            )
            ->addIndex(Index::editor()->setUnquotedColumnNames('website_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('wrapping_id')
                    ->setUnquotedReferencedTableName('enterprise_giftwrapping')
                    ->setUnquotedReferencedColumnNames('wrapping_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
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
            ->setComment('Enterprise Gift Wrapping Website Table')
            ->create(),
    );

    $integerColumns = [
        'gw_id' => 'Gw Id',
        'gw_allow_gift_receipt' => 'Gw Allow Gift Receipt',
        'gw_add_card' => 'Gw Add Card',
    ];
    $baseDecimalColumns = [
        'gw_base_price' => 'Gw Base Price',
        'gw_price' => 'Gw Price',
        'gw_items_base_price' => 'Gw Items Base Price',
        'gw_items_price' => 'Gw Items Price',
        'gw_card_base_price' => 'Gw Card Base Price',
        'gw_card_price' => 'Gw Card Price',
        'gw_base_tax_amount' => 'Gw Base Tax Amount',
        'gw_tax_amount' => 'Gw Tax Amount',
        'gw_items_base_tax_amount' => 'Gw Items Base Tax Amount',
        'gw_items_tax_amount' => 'Gw Items Tax Amount',
        'gw_card_base_tax_amount' => 'Gw Card Base Tax Amount',
        'gw_card_tax_amount' => 'Gw Card Tax Amount',
    ];
    $orderExtraDecimalColumns = [
        'gw_base_price_invoiced' => 'Gw Base Price Invoiced',
        'gw_price_invoiced' => 'Gw Price Invoiced',
        'gw_items_base_price_invoiced' => 'Gw Items Base Price Invoiced',
        'gw_items_price_invoiced' => 'Gw Items Price Invoiced',
        'gw_card_base_price_invoiced' => 'Gw Card Base Price Invoiced',
        'gw_card_price_invoiced' => 'Gw Card Price Invoiced',
        'gw_base_tax_amount_invoiced' => 'Gw Base Tax Amount Invoiced',
        'gw_tax_amount_invoiced' => 'Gw Tax Amount Invoiced',
        'gw_items_base_tax_invoiced' => 'Gw Items Base Tax Invoiced',
        'gw_items_tax_invoiced' => 'Gw Items Tax Invoiced',
        'gw_card_base_tax_invoiced' => 'Gw Card Base Tax Invoiced',
        'gw_card_tax_invoiced' => 'Gw Card Tax Invoiced',
        'gw_base_price_refunded' => 'Gw Base Price Refunded',
        'gw_price_refunded' => 'Gw Price Refunded',
        'gw_items_base_price_refunded' => 'Gw Items Base Price Refunded',
        'gw_items_price_refunded' => 'Gw Items Price Refunded',
        'gw_card_base_price_refunded' => 'Gw Card Base Price Refunded',
        'gw_card_price_refunded' => 'Gw Card Price Refunded',
        'gw_base_tax_amount_refunded' => 'Gw Base Tax Amount Refunded',
        'gw_tax_amount_refunded' => 'Gw Tax Amount Refunded',
        'gw_items_base_tax_refunded' => 'Gw Items Base Tax Refunded',
        'gw_items_tax_refunded' => 'Gw Items Tax Refunded',
        'gw_card_base_tax_refunded' => 'Gw Card Base Tax Refunded',
        'gw_card_tax_refunded' => 'Gw Card Tax Refunded',
    ];
    $itemDecimalColumns = [
        'gw_base_price' => 'Gw Base Price',
        'gw_price' => 'Gw Price',
        'gw_base_tax_amount' => 'Gw Base Tax Amount',
        'gw_tax_amount' => 'Gw Tax Amount',
    ];
    $itemExtraDecimalColumns = [
        'gw_base_price_invoiced' => 'Gw Base Price Invoiced',
        'gw_price_invoiced' => 'Gw Price Invoiced',
        'gw_base_tax_amount_invoiced' => 'Gw Base Tax Amount Invoiced',
        'gw_tax_amount_invoiced' => 'Gw Tax Amount Invoiced',
        'gw_base_price_refunded' => 'Gw Base Price Refunded',
        'gw_price_refunded' => 'Gw Price Refunded',
        'gw_base_tax_amount_refunded' => 'Gw Base Tax Amount Refunded',
        'gw_tax_amount_refunded' => 'Gw Tax Amount Refunded',
    ];
    $invoiceDecimalColumns = [
        'gw_base_price' => 'Gw Base Price',
        'gw_price' => 'Gw Price',
        'gw_items_base_price' => 'Gw Items Base Price',
        'gw_items_price' => 'Gw Items Price',
        'gw_card_base_price' => 'Gw Card Base Price',
        'gw_card_price' => 'Gw Card Price',
        'gw_base_tax_amount' => 'Gw Base Tax Amount',
        'gw_tax_amount' => 'Gw Tax Amount',
        'gw_items_base_tax_amount' => 'Gw Items Base Tax Amount',
        'gw_items_tax_amount' => 'Gw Items Tax Amount',
        'gw_card_base_tax_amount' => 'Gw Card Base Tax Amount',
        'gw_card_tax_amount' => 'Gw Card Tax Amount',
    ];

    $addIntegerColumns = static function (TableEditor $table, array $columns): void {
        foreach ($columns as $name => $comment) {
            $table->addColumn(Schema::column($name, Types::INTEGER, notNull: false, comment: $comment));
        }
    };
    $addDecimalColumns = static function (TableEditor $table, array $columns): void {
        foreach ($columns as $name => $comment) {
            $table->addColumn(
                Schema::column($name, Types::DECIMAL, precision: 12, scale: 4, notNull: false, comment: $comment),
            );
        }
    };

    $addEntityColumns = static function (TableEditor $table) use (
        $integerColumns,
        $baseDecimalColumns,
        $addIntegerColumns,
        $addDecimalColumns,
    ): void {
        $addIntegerColumns($table, $integerColumns);
        $addDecimalColumns($table, $baseDecimalColumns);
    };

    $schema->modifyTableByUnquotedName('sales_flat_quote', static function (TableEditor $table) use ($addEntityColumns): void {
        $addEntityColumns($table);
    });
    $schema->modifyTableByUnquotedName('sales_flat_quote_address', static function (TableEditor $table) use ($addEntityColumns): void {
        $addEntityColumns($table);
    });
    $schema->modifyTableByUnquotedName('sales_flat_order', static function (TableEditor $table) use (
        $addEntityColumns,
        $addDecimalColumns,
        $orderExtraDecimalColumns,
    ): void {
        $addEntityColumns($table);
        $addDecimalColumns($table, $orderExtraDecimalColumns);
    });

    $addItemColumns = static function (TableEditor $table) use (
        $integerColumns,
        $itemDecimalColumns,
        $addIntegerColumns,
        $addDecimalColumns,
    ): void {
        $addIntegerColumns($table, array_intersect_key($integerColumns, ['gw_id' => true]));
        $addDecimalColumns($table, $itemDecimalColumns);
    };
    $schema->modifyTableByUnquotedName('sales_flat_quote_item', static function (TableEditor $table) use ($addItemColumns): void {
        $addItemColumns($table);
    });
    $schema->modifyTableByUnquotedName('sales_flat_order_item', static function (TableEditor $table) use (
        $addItemColumns,
        $addDecimalColumns,
        $itemExtraDecimalColumns,
    ): void {
        $addItemColumns($table);
        $addDecimalColumns($table, $itemExtraDecimalColumns);
    });

    $addInvoiceColumns = static function (TableEditor $table) use ($addDecimalColumns, $invoiceDecimalColumns): void {
        $addDecimalColumns($table, $invoiceDecimalColumns);
    };
    $schema->modifyTableByUnquotedName('sales_flat_invoice', static function (TableEditor $table) use ($addInvoiceColumns): void {
        $addInvoiceColumns($table);
    });
    $schema->modifyTableByUnquotedName('sales_flat_creditmemo', static function (TableEditor $table) use ($addInvoiceColumns): void {
        $addInvoiceColumns($table);
    });
};
