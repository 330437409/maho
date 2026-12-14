<?php

/**
 * China administrative regions and the address fields that select them.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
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
            ->setUnquotedName('directory_cn_region')
            ->addColumn(Schema::column('region_node_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('parent_id', Types::INTEGER, unsigned: true, notNull: false))
            ->addColumn(Schema::column('region_id', Types::INTEGER, unsigned: true, notNull: false, comment: 'Core directory region of a level 1 province'))
            ->addColumn(Schema::column('level', Types::SMALLINT, unsigned: true, comment: '1 province, 2 prefecture, 3 county, 4 township'))
            ->addColumn(Schema::column('adcode', Types::STRING, length: 12, comment: 'National administrative division code'))
            ->addColumn(Schema::column('name', Types::STRING, length: 255))
            ->addColumn(Schema::column('short_name', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('status', Types::SMALLINT, unsigned: true, default: 1))
            ->addColumn(Schema::column('sort_order', Types::INTEGER, default: 0))
            ->addColumn(Schema::column('created_at', Types::DATETIME_IMMUTABLE, default: new CurrentTimestamp()))
            ->addColumn(Schema::column('updated_at', Types::DATETIME_IMMUTABLE, default: new CurrentTimestamp()))
            ->addPrimaryKeyConstraint(
                PrimaryKeyConstraint::editor()
                    ->setUnquotedColumnNames('region_node_id')
                    ->create(),
            )
            ->addIndex(
                Index::editor()
                    ->setType(IndexType::UNIQUE)
                    ->setUnquotedColumnNames('adcode'),
            )
            ->addIndex(Index::editor()->setUnquotedColumnNames('parent_id', 'status', 'sort_order'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('level'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('region_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('parent_id')
                    ->setUnquotedReferencedTableName('directory_cn_region')
                    ->setUnquotedReferencedColumnNames('region_node_id')
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('China administrative region tree')
            ->create(),
    );

    $schema->modifyTableByUnquotedName('sales_flat_quote_address', static function (TableEditor $address): void {
        $address->addColumn(Schema::column('district', Types::STRING, length: 255, notNull: false));
        $address->addColumn(Schema::column('town', Types::STRING, length: 255, notNull: false));
        $address->addColumn(Schema::column('cn_region_id', Types::INTEGER, unsigned: true, notNull: false));
        $address->addIndex(Index::editor()->setUnquotedColumnNames('cn_region_id'));
    });

    $schema->modifyTableByUnquotedName('sales_flat_order_address', static function (TableEditor $address): void {
        $address->addColumn(Schema::column('district', Types::STRING, length: 255, notNull: false));
        $address->addColumn(Schema::column('town', Types::STRING, length: 255, notNull: false));
        $address->addColumn(Schema::column('cn_region_id', Types::INTEGER, unsigned: true, notNull: false));
        $address->addIndex(Index::editor()->setUnquotedColumnNames('cn_region_id'));
    });
};
