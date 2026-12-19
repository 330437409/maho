<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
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
            ->setUnquotedName('enterprise_banner')
            ->addColumn(Schema::column('banner_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('name', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('is_enabled', Types::INTEGER))
            ->addColumn(Schema::column('types', Types::STRING, length: 255, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('banner_id')->create())
            ->setComment('Enterprise Banner')
            ->create(),
    );
    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_banner_content')
            ->addColumn(Schema::column('banner_id', Types::INTEGER, unsigned: true, default: 0))
            ->addColumn(Schema::column('store_id', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('banner_content', Types::TEXT, length: 2097152, notNull: false))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('banner_id', 'store_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('banner_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('store_id'))
            ->setComment('Enterprise Banner Content')
            ->create(),
    );
    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_banner_customersegment')
            ->addColumn(Schema::column('banner_id', Types::INTEGER, unsigned: true, default: 0))
            ->addColumn(Schema::column('segment_id', Types::INTEGER, unsigned: true, default: 0))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('banner_id', 'segment_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('banner_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('segment_id'))
            ->setComment('Enterprise Banner Customersegment')
            ->create(),
    );
    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_banner_catalogrule')
            ->addColumn(Schema::column('banner_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('rule_id', Types::INTEGER, unsigned: true))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('banner_id', 'rule_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('banner_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('rule_id'))
            ->setComment('Enterprise Banner Catalogrule')
            ->create(),
    );
    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_banner_salesrule')
            ->addColumn(Schema::column('banner_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('rule_id', Types::INTEGER, unsigned: true))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('banner_id', 'rule_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('banner_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('rule_id'))
            ->setComment('Enterprise Banner Salesrule')
            ->create(),
    );
};
