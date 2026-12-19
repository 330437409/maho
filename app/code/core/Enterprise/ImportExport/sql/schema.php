<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\SchemaEditor;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Maho\Db\Schema;

return function (SchemaEditor $schema): void {
    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_scheduled_operations')
            ->addColumn(Schema::column('id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('name', Types::STRING, length: 255))
            ->addColumn(Schema::column('operation_type', Types::STRING, length: 50))
            ->addColumn(Schema::column('entity_type', Types::STRING, length: 50))
            ->addColumn(Schema::column('behavior', Types::STRING, length: 15, notNull: false))
            ->addColumn(Schema::column('start_time', Types::STRING, length: 10))
            ->addColumn(Schema::column('freq', Types::STRING, length: 1))
            ->addColumn(Schema::column('force_import', Types::SMALLINT, default: 0))
            ->addColumn(Schema::column('file_info', Types::TEXT, length: 65535, notNull: false))
            ->addColumn(Schema::column('details', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('entity_attributes', Types::TEXT, length: 65535, notNull: false))
            ->addColumn(Schema::column('status', Types::SMALLINT))
            ->addColumn(Schema::column('is_success', Types::SMALLINT, default: 2))
            ->addColumn(Schema::column('last_run_date', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('email_receiver', Types::STRING, length: 150))
            ->addColumn(Schema::column('email_sender', Types::STRING, length: 150))
            ->addColumn(Schema::column('email_template', Types::STRING, length: 250))
            ->addColumn(Schema::column('email_copy', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('email_copy_method', Types::STRING, length: 10))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('operation_type'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('status'))
            ->setComment('Scheduled Import/Export Table')
            ->create(),
    );
};
