<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

use Doctrine\DBAL\Schema\ForeignKeyConstraint;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\SchemaEditor;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Maho\Db\Schema;

return function (SchemaEditor $schema): void {
    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_giftregistry_type')
            ->addColumn(Schema::column('type_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('code', Types::STRING, length: 15, notNull: false))
            ->addColumn(Schema::column('meta_xml', Types::BLOB, length: 65535, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('type_id')->create())
            ->setComment('Enterprise Gift Registry Type Table')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_giftregistry_info')
            ->addColumn(Schema::column('type_id', Types::INTEGER, unsigned: true, default: 0))
            ->addColumn(Schema::column('store_id', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('label', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('is_listed', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('sort_order', Types::SMALLINT, unsigned: true, notNull: false))
            ->addPrimaryKeyConstraint(
                PrimaryKeyConstraint::editor()->setUnquotedColumnNames('type_id', 'store_id')->create(),
            )
            ->addIndex(Index::editor()->setUnquotedColumnNames('store_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('type_id')
                    ->setUnquotedReferencedTableName('enterprise_giftregistry_type')
                    ->setUnquotedReferencedColumnNames('type_id')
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
            ->setComment('Enterprise Gift Registry Info Table')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_giftregistry_label')
            ->addColumn(Schema::column('type_id', Types::INTEGER, unsigned: true, default: 0))
            ->addColumn(Schema::column('attribute_code', Types::STRING, length: 32))
            ->addColumn(Schema::column('store_id', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('option_code', Types::STRING, length: 32))
            ->addColumn(Schema::column('label', Types::STRING, length: 255, notNull: false))
            ->addPrimaryKeyConstraint(
                PrimaryKeyConstraint::editor()
                    ->setUnquotedColumnNames('type_id', 'attribute_code', 'store_id', 'option_code')
                    ->create(),
            )
            ->addIndex(Index::editor()->setUnquotedColumnNames('type_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('store_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('type_id')
                    ->setUnquotedReferencedTableName('enterprise_giftregistry_type')
                    ->setUnquotedReferencedColumnNames('type_id')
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
            ->setComment('Enterprise Gift Registry Label Table')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_giftregistry_entity')
            ->addColumn(Schema::column('entity_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('type_id', Types::INTEGER, unsigned: true, default: 0))
            ->addColumn(Schema::column('customer_id', Types::INTEGER, unsigned: true, default: 0))
            ->addColumn(Schema::column('website_id', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('is_public', Types::SMALLINT, unsigned: true, default: 1))
            ->addColumn(Schema::column('url_key', Types::STRING, length: 100, notNull: false))
            ->addColumn(Schema::column('title', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('message', Types::TEXT, length: 65535))
            ->addColumn(Schema::column('shipping_address', Types::BLOB, length: 65535, notNull: false))
            ->addColumn(Schema::column('custom_values', Types::TEXT, length: 65535, notNull: false))
            ->addColumn(Schema::column('is_active', Types::SMALLINT, default: 0))
            ->addColumn(Schema::column('created_at', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('entity_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('customer_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('website_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('type_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('type_id')
                    ->setUnquotedReferencedTableName('enterprise_giftregistry_type')
                    ->setUnquotedReferencedColumnNames('type_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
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
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('website_id')
                    ->setUnquotedReferencedTableName('core_website')
                    ->setUnquotedReferencedColumnNames('website_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Enterprise Gift Registry Entity Table')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_giftregistry_item')
            ->addColumn(Schema::column('item_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('entity_id', Types::INTEGER, unsigned: true, default: 0))
            ->addColumn(Schema::column('product_id', Types::INTEGER, unsigned: true, default: 0))
            ->addColumn(Schema::column('qty', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('qty_fulfilled', Types::DECIMAL, precision: 12, scale: 4, notNull: false))
            ->addColumn(Schema::column('note', Types::TEXT, length: 65535, notNull: false))
            ->addColumn(Schema::column('added_at', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('custom_options', Types::TEXT, length: 65535, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('item_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('entity_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('product_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('entity_id')
                    ->setUnquotedReferencedTableName('enterprise_giftregistry_entity')
                    ->setUnquotedReferencedColumnNames('entity_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('product_id')
                    ->setUnquotedReferencedTableName('catalog_product_entity')
                    ->setUnquotedReferencedColumnNames('entity_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Enterprise Gift Registry Item Table')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_giftregistry_person')
            ->addColumn(Schema::column('person_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('entity_id', Types::INTEGER, unsigned: true, default: 0))
            ->addColumn(Schema::column('firstname', Types::STRING, length: 100, notNull: false))
            ->addColumn(Schema::column('lastname', Types::STRING, length: 100, notNull: false))
            ->addColumn(Schema::column('email', Types::STRING, length: 150, notNull: false))
            ->addColumn(Schema::column('role', Types::STRING, length: 32, notNull: false))
            ->addColumn(Schema::column('custom_values', Types::TEXT, length: 65535))
            ->addColumn(Schema::column('middlename', Types::TEXT, length: 65535, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('person_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('entity_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('entity_id')
                    ->setUnquotedReferencedTableName('enterprise_giftregistry_entity')
                    ->setUnquotedReferencedColumnNames('entity_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Enterprise Gift Registry Person Table')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_giftregistry_data')
            ->addColumn(Schema::column('entity_id', Types::INTEGER, unsigned: true, default: 0))
            ->addColumn(Schema::column('event_date', Types::DATE_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('event_country', Types::STRING, length: 3, notNull: false))
            ->addColumn(Schema::column('event_country_region', Types::INTEGER, notNull: false))
            ->addColumn(Schema::column('event_country_region_text', Types::STRING, length: 30, notNull: false))
            ->addColumn(Schema::column('event_location', Types::STRING, length: 255, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('entity_id')->create())
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('entity_id')
                    ->setUnquotedReferencedTableName('enterprise_giftregistry_entity')
                    ->setUnquotedReferencedColumnNames('entity_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Enterprise Gift Registry Data Table')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_giftregistry_item_option')
            ->addColumn(Schema::column('option_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('item_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('product_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('code', Types::STRING, length: 255))
            ->addColumn(Schema::column('value', Types::TEXT, length: 65535))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('option_id')->create())
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('item_id')
                    ->setUnquotedReferencedTableName('enterprise_giftregistry_item')
                    ->setUnquotedReferencedColumnNames('item_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Enterprise Gift Registry Item Option Table')
            ->create(),
    );
};
