<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

use Doctrine\DBAL\Schema\DefaultExpression\CurrentTimestamp;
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
            ->setUnquotedName('enterprise_support_backup')
            ->addColumn(Schema::column('backup_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('name', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('status', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('last_update', Types::DATETIME_IMMUTABLE, default: new CurrentTimestamp()))
            ->addColumn(Schema::column('log', Types::TEXT, length: 65535, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('backup_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('status'))
            ->setComment('Support System Backups')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_support_backup_item')
            ->addColumn(Schema::column('item_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('status', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('type', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('size', Types::BIGINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('backup_id', Types::INTEGER, unsigned: true))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('item_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('status'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('type'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('backup_id')
                    ->setUnquotedReferencedTableName('enterprise_support_backup')
                    ->setUnquotedReferencedColumnNames('backup_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Support System Backup Items')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_support_sysreport')
            ->addColumn(Schema::column('report_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('created_at', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('client_host', Types::STRING, length: 255))
            ->addColumn(Schema::column('magento_version', Types::STRING, length: 25))
            ->addColumn(Schema::column('report_version', Types::STRING, length: 15))
            ->addColumn(Schema::column('report_types', Types::TEXT, length: 4096))
            ->addColumn(Schema::column('report_flags', Types::TEXT, length: 65535))
            ->addColumn(Schema::column('report_data', Types::TEXT, length: 1572864))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('report_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('report_version'))
            ->setComment('Support System Reports')
            ->create(),
    );
};
