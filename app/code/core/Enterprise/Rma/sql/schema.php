<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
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
            ->setUnquotedName('enterprise_rma')
            ->addColumn(Schema::column('entity_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('status', Types::STRING, length: 32, notNull: false))
            ->addColumn(Schema::column('is_active', Types::SMALLINT, unsigned: true, default: 1))
            ->addColumn(Schema::column('increment_id', Types::STRING, length: 50, notNull: false))
            ->addColumn(Schema::column('date_requested', Types::DATETIME_IMMUTABLE, notNull: false, default: new CurrentTimestamp()))
            ->addColumn(Schema::column('order_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('order_increment_id', Types::STRING, length: 50, notNull: false))
            ->addColumn(Schema::column('store_id', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('customer_id', Types::INTEGER, unsigned: true, notNull: false))
            ->addColumn(Schema::column('customer_custom_email', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('protect_code', Types::STRING, length: 255, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('entity_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('status'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('is_active'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('increment_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('date_requested'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('order_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('order_increment_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('store_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('customer_id'))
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
                    ->setUnquotedReferencingColumnNames('store_id')
                    ->setUnquotedReferencedTableName('core_store')
                    ->setUnquotedReferencedColumnNames('store_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::SET_NULL)
                    ->create(),
            )
            ->setComment('RMA LIst')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_rma_grid')
            ->addColumn(Schema::column('entity_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('status', Types::STRING, length: 32, notNull: false))
            ->addColumn(Schema::column('increment_id', Types::STRING, length: 50, notNull: false))
            ->addColumn(Schema::column('date_requested', Types::DATETIME_IMMUTABLE, notNull: false, default: new CurrentTimestamp()))
            ->addColumn(Schema::column('order_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('order_increment_id', Types::STRING, length: 50, notNull: false))
            ->addColumn(Schema::column('order_date', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('store_id', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('customer_id', Types::INTEGER, unsigned: true, notNull: false))
            ->addColumn(Schema::column('customer_name', Types::STRING, length: 255, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('entity_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('status'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('increment_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('date_requested'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('order_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('order_increment_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('order_date'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('store_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('customer_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('customer_name'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('entity_id')
                    ->setUnquotedReferencedTableName('enterprise_rma')
                    ->setUnquotedReferencedColumnNames('entity_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('RMA Grid')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_rma_status_history')
            ->addColumn(Schema::column('entity_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('rma_entity_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('is_customer_notified', Types::INTEGER, notNull: false))
            ->addColumn(Schema::column('is_visible_on_front', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('comment', Types::TEXT, length: 65535, notNull: false))
            ->addColumn(Schema::column('status', Types::STRING, length: 32, notNull: false))
            ->addColumn(Schema::column('created_at', Types::DATETIME_IMMUTABLE, notNull: false, default: new CurrentTimestamp()))
            ->addColumn(Schema::column('is_admin', Types::SMALLINT, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('entity_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('rma_entity_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('created_at'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('rma_entity_id')
                    ->setUnquotedReferencedTableName('enterprise_rma')
                    ->setUnquotedReferencedColumnNames('entity_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('RMA status history enterprise_rma_status_history')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_rma_item_entity')
            ->addColumn(Schema::column('entity_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('entity_type_id', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('attribute_set_id', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('rma_entity_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('is_qty_decimal', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('qty_requested', Types::DECIMAL, precision: 12, scale: 4, default: '0.0000'))
            ->addColumn(Schema::column('qty_authorized', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('qty_approved', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('status', Types::STRING, length: 32, notNull: false))
            ->addColumn(Schema::column('order_item_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('product_name', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('product_sku', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('qty_returned', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('product_admin_name', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('product_admin_sku', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('product_options', Types::TEXT, length: 65535, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('entity_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('entity_type_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('rma_entity_id')
                    ->setUnquotedReferencedTableName('enterprise_rma')
                    ->setUnquotedReferencedColumnNames('entity_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('RMA Item Entity')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_rma_item_eav_attribute')
            ->addColumn(Schema::column('attribute_id', Types::SMALLINT, unsigned: true))
            ->addColumn(Schema::column('is_visible', Types::SMALLINT, unsigned: true, default: 1))
            ->addColumn(Schema::column('input_filter', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('multiline_count', Types::SMALLINT, unsigned: true, default: 1))
            ->addColumn(Schema::column('validate_rules', Types::TEXT, length: 65535, notNull: false))
            ->addColumn(Schema::column('is_system', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('sort_order', Types::INTEGER, unsigned: true, default: 0))
            ->addColumn(Schema::column('data_model', Types::STRING, length: 255, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('attribute_id')->create())
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('attribute_id')
                    ->setUnquotedReferencedTableName('eav_attribute')
                    ->setUnquotedReferencedColumnNames('attribute_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('RMA Item EAV Attribute')
            ->create(),
    );

    $valueTableDefinitions = [
        'enterprise_rma_item_entity_datetime' => [
            'value' => Schema::column('value', Types::DATETIME_IMMUTABLE),
            'compositeIndex' => true,
            'comment' => 'RMA Item Entity Datetime',
        ],
        'enterprise_rma_item_entity_decimal' => [
            'value' => Schema::column('value', Types::DECIMAL, precision: 12, scale: 4, default: '0.0000'),
            'compositeIndex' => true,
            'comment' => 'RMA Item Entity Decimal',
        ],
        'enterprise_rma_item_entity_int' => [
            'value' => Schema::column('value', Types::INTEGER, default: 0),
            'compositeIndex' => true,
            'comment' => 'RMA Item Entity Int',
        ],
        'enterprise_rma_item_entity_text' => [
            'value' => Schema::column('value', Types::TEXT, length: 65535),
            'compositeIndex' => false,
            'comment' => 'RMA Item Entity Text',
        ],
        'enterprise_rma_item_entity_varchar' => [
            'value' => Schema::column('value', Types::STRING, length: 255, notNull: false),
            'compositeIndex' => true,
            'comment' => 'RMA Item Entity Varchar',
        ],
    ];

    foreach ($valueTableDefinitions as $tableName => $definition) {
        $table = Table::editor()
            ->setUnquotedName($tableName)
            ->addColumn(Schema::column('value_id', Types::INTEGER, autoincrement: true))
            ->addColumn(Schema::column('entity_type_id', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('attribute_id', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('entity_id', Types::INTEGER, unsigned: true, default: 0))
            ->addColumn($definition['value'])
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('value_id')->create())
            ->addIndex(Index::editor()->setType(IndexType::UNIQUE)->setUnquotedColumnNames('entity_id', 'attribute_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('entity_type_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('attribute_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('entity_id'));

        if ($definition['compositeIndex']) {
            $table->addIndex(Index::editor()->setUnquotedColumnNames('entity_id', 'attribute_id', 'value'));
        }

        $table
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('attribute_id')
                    ->setUnquotedReferencedTableName('eav_attribute')
                    ->setUnquotedReferencedColumnNames('attribute_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('entity_id')
                    ->setUnquotedReferencedTableName('enterprise_rma_item_entity')
                    ->setUnquotedReferencedColumnNames('entity_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('entity_type_id')
                    ->setUnquotedReferencedTableName('eav_entity_type')
                    ->setUnquotedReferencedColumnNames('entity_type_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment($definition['comment']);

        $schema->addTable($table->create());
    }

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_rma_item_form_attribute')
            ->addColumn(Schema::column('form_code', Types::STRING, length: 32))
            ->addColumn(Schema::column('attribute_id', Types::SMALLINT, unsigned: true))
            ->addPrimaryKeyConstraint(
                PrimaryKeyConstraint::editor()->setUnquotedColumnNames('form_code', 'attribute_id')->create(),
            )
            ->addIndex(Index::editor()->setUnquotedColumnNames('attribute_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('attribute_id')
                    ->setUnquotedReferencedTableName('eav_attribute')
                    ->setUnquotedReferencedColumnNames('attribute_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('RMA Item Form Attribute')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_rma_item_eav_attribute_website')
            ->addColumn(Schema::column('attribute_id', Types::SMALLINT, unsigned: true))
            ->addColumn(Schema::column('website_id', Types::SMALLINT, unsigned: true))
            ->addColumn(Schema::column('is_visible', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('is_required', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('default_value', Types::TEXT, length: 65535, notNull: false))
            ->addColumn(Schema::column('multiline_count', Types::SMALLINT, unsigned: true, notNull: false))
            ->addPrimaryKeyConstraint(
                PrimaryKeyConstraint::editor()->setUnquotedColumnNames('attribute_id', 'website_id')->create(),
            )
            ->addIndex(Index::editor()->setUnquotedColumnNames('website_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('attribute_id')
                    ->setUnquotedReferencedTableName('eav_attribute')
                    ->setUnquotedReferencedColumnNames('attribute_id')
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
            ->setComment('Enterprise RMA Item Eav Attribute Website')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_rma_rma_shipping_label')
            ->addColumn(Schema::column('entity_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('rma_entity_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('shipping_label', Types::BLOB, length: 2097152, notNull: false))
            ->addColumn(Schema::column('packages', Types::TEXT, length: 20000, notNull: false))
            ->addColumn(Schema::column('track_number', Types::TEXT, length: 65535, notNull: false))
            ->addColumn(Schema::column('carrier_title', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('method_title', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('carrier_code', Types::STRING, length: 32, notNull: false))
            ->addColumn(Schema::column('method_code', Types::STRING, length: 32, notNull: false))
            ->addColumn(Schema::column('price', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('is_admin', Types::SMALLINT, length: 6, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('entity_id')->create())
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('rma_entity_id')
                    ->setUnquotedReferencedTableName('enterprise_rma')
                    ->setUnquotedReferencedColumnNames('entity_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('List of RMA Shipping Labels')
            ->create(),
    );

    $schema->modifyTableByUnquotedName('sales_flat_order_item', static function (TableEditor $table): void {
        $table->addColumn(
            Schema::column('qty_returned', Types::DECIMAL, precision: 12, scale: 4, default: '0.0000', comment: 'Qty of returned items'),
        );
    });
};
