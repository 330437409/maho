<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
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
            ->setUnquotedName('enterprise_catalogevent_event')
            ->addColumn(Schema::column('event_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('category_id', Types::INTEGER, unsigned: true, notNull: false))
            ->addColumn(Schema::column('date_start', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('date_end', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('display_state', Types::SMALLINT, unsigned: true, notNull: false, default: 0))
            ->addColumn(Schema::column('sort_order', Types::INTEGER, unsigned: true, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('event_id')->create())
            ->addIndex(Index::editor()->setType(IndexType::UNIQUE)->setUnquotedColumnNames('category_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('date_start', 'date_end'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('category_id')
                    ->setUnquotedReferencedTableName('catalog_category_entity')
                    ->setUnquotedReferencedColumnNames('entity_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Enterprise CatalogEvent Event')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_catalogevent_event_image')
            ->addColumn(Schema::column('event_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('store_id', Types::SMALLINT, unsigned: true))
            ->addColumn(Schema::column('image', Types::STRING, length: 255))
            ->addPrimaryKeyConstraint(
                PrimaryKeyConstraint::editor()->setUnquotedColumnNames('event_id', 'store_id')->create(),
            )
            ->addIndex(Index::editor()->setUnquotedColumnNames('store_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('event_id')
                    ->setUnquotedReferencedTableName('enterprise_catalogevent_event')
                    ->setUnquotedReferencedColumnNames('event_id')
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
            ->setComment('Enterprise CatalogEvent Event Image')
            ->create(),
    );
};
