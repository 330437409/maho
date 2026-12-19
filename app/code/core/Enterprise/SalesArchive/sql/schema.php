<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

use Doctrine\DBAL\Schema\ForeignKeyConstraint;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\Index\IndexType;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\SchemaEditor;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Maho\Db\Schema;

return function (SchemaEditor $schema): void {
    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_sales_order_grid_archive')
            ->addColumn(Schema::column('entity_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('status', Types::STRING, length: 32, notNull: false))
            ->addColumn(Schema::column('store_id', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('store_name', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('customer_id', Types::INTEGER, unsigned: true, notNull: false))
            ->addColumn(Schema::column('base_grand_total', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('base_total_paid', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('grand_total', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('total_paid', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('increment_id', Types::STRING, length: 50, notNull: false))
            ->addColumn(Schema::column('base_currency_code', Types::STRING, length: 3, notNull: false))
            ->addColumn(Schema::column('order_currency_code', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('shipping_name', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('billing_name', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('created_at', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('updated_at', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('entity_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('status'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('store_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('base_grand_total'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('base_total_paid'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('grand_total'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('total_paid'))
            ->addIndex(Index::editor()->setType(IndexType::UNIQUE)->setUnquotedColumnNames('increment_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('shipping_name'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('billing_name'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('created_at'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('customer_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('updated_at'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('customer_id')
                    ->setUnquotedReferencedTableName('customer_entity')
                    ->setUnquotedReferencedColumnNames('entity_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::SET_NULL)
                    ->create(),
            )
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('entity_id')
                    ->setUnquotedReferencedTableName('sales_flat_order')
                    ->setUnquotedReferencedColumnNames('entity_id')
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
            ->setComment('Enterprise Sales Order Grid Archive')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_sales_invoice_grid_archive')
            ->addColumn(Schema::column('entity_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('store_id', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('base_grand_total', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('grand_total', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('order_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('state', Types::INTEGER, notNull: false))
            ->addColumn(Schema::column('store_currency_code', Types::STRING, length: 3, notNull: false))
            ->addColumn(Schema::column('order_currency_code', Types::STRING, length: 3, notNull: false))
            ->addColumn(Schema::column('base_currency_code', Types::STRING, length: 3, notNull: false))
            ->addColumn(Schema::column('global_currency_code', Types::STRING, length: 3, notNull: false))
            ->addColumn(Schema::column('increment_id', Types::STRING, length: 50, notNull: false))
            ->addColumn(Schema::column('order_increment_id', Types::STRING, length: 50, notNull: false))
            ->addColumn(Schema::column('created_at', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('order_created_at', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('billing_name', Types::STRING, length: 255, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('entity_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('store_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('grand_total'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('order_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('state'))
            ->addIndex(Index::editor()->setType(IndexType::UNIQUE)->setUnquotedColumnNames('increment_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('order_increment_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('created_at'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('order_created_at'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('billing_name'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('entity_id')
                    ->setUnquotedReferencedTableName('sales_flat_invoice')
                    ->setUnquotedReferencedColumnNames('entity_id')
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
            ->setComment('Enterprise Sales Invoice Grid Archive')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_sales_creditmemo_grid_archive')
            ->addColumn(Schema::column('entity_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('store_id', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('store_to_order_rate', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('base_to_order_rate', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('grand_total', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('store_to_base_rate', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('base_to_global_rate', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('base_grand_total', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('order_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('creditmemo_status', Types::INTEGER, notNull: false))
            ->addColumn(Schema::column('state', Types::INTEGER, notNull: false))
            ->addColumn(Schema::column('invoice_id', Types::INTEGER, notNull: false))
            ->addColumn(Schema::column('store_currency_code', Types::STRING, length: 3, notNull: false))
            ->addColumn(Schema::column('order_currency_code', Types::STRING, length: 3, notNull: false))
            ->addColumn(Schema::column('base_currency_code', Types::STRING, length: 3, notNull: false))
            ->addColumn(Schema::column('global_currency_code', Types::STRING, length: 3, notNull: false))
            ->addColumn(Schema::column('increment_id', Types::STRING, length: 50, notNull: false))
            ->addColumn(Schema::column('order_increment_id', Types::STRING, length: 50, notNull: false))
            ->addColumn(Schema::column('created_at', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('order_created_at', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('billing_name', Types::STRING, length: 255, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('entity_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('store_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('grand_total'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('base_grand_total'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('order_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('creditmemo_status'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('state'))
            ->addIndex(Index::editor()->setType(IndexType::UNIQUE)->setUnquotedColumnNames('increment_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('order_increment_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('created_at'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('order_created_at'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('billing_name'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('entity_id')
                    ->setUnquotedReferencedTableName('sales_flat_creditmemo')
                    ->setUnquotedReferencedColumnNames('entity_id')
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
            ->setComment('Enterprise Sales Creditmemo Grid Archive')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_sales_shipment_grid_archive')
            ->addColumn(Schema::column('entity_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('store_id', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('total_qty', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('order_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('shipment_status', Types::INTEGER, notNull: false))
            ->addColumn(Schema::column('increment_id', Types::STRING, length: 50, notNull: false))
            ->addColumn(Schema::column('order_increment_id', Types::STRING, length: 50, notNull: false))
            ->addColumn(Schema::column('created_at', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('order_created_at', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('shipping_name', Types::STRING, length: 255, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('entity_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('store_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('total_qty'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('order_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('shipment_status'))
            ->addIndex(Index::editor()->setType(IndexType::UNIQUE)->setUnquotedColumnNames('increment_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('order_increment_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('created_at'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('order_created_at'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('shipping_name'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('entity_id')
                    ->setUnquotedReferencedTableName('sales_flat_shipment')
                    ->setUnquotedReferencedColumnNames('entity_id')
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
            ->setComment('Enterprise Sales Shipment Grid Archive')
            ->create(),
    );
};
