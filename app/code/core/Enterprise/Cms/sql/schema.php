<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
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
            ->setUnquotedName('enterprise_cms_hierarchy_node')
            ->addColumn(Schema::column('node_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('parent_node_id', Types::INTEGER, unsigned: true, notNull: false))
            ->addColumn(Schema::column('page_id', Types::SMALLINT, notNull: false))
            ->addColumn(Schema::column('identifier', Types::STRING, length: 100, notNull: false))
            ->addColumn(Schema::column('label', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('level', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('sort_order', Types::INTEGER, default: 0))
            ->addColumn(Schema::column('request_url', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('xpath', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('scope', Types::STRING, length: 8, default: 'default'))
            ->addColumn(Schema::column('scope_id', Types::INTEGER, unsigned: true, default: 0))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('node_id')->create())
            ->addIndex(
                Index::editor()
                    ->setType(IndexType::UNIQUE)
                    ->setUnquotedColumnNames('request_url', 'scope', 'scope_id'),
            )
            ->addIndex(Index::editor()->setUnquotedColumnNames('parent_node_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('page_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('page_id')
                    ->setUnquotedReferencedTableName('cms_page')
                    ->setUnquotedReferencedColumnNames('page_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('parent_node_id')
                    ->setUnquotedReferencedTableName('enterprise_cms_hierarchy_node')
                    ->setUnquotedReferencedColumnNames('node_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Enterprise Cms Hierarchy Node')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_cms_hierarchy_metadata')
            ->addColumn(Schema::column('node_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('meta_first_last', Types::SMALLINT, default: 0))
            ->addColumn(Schema::column('meta_next_previous', Types::SMALLINT, default: 0))
            ->addColumn(Schema::column('meta_chapter', Types::SMALLINT, default: 0))
            ->addColumn(Schema::column('meta_section', Types::SMALLINT, default: 0))
            ->addColumn(Schema::column('meta_cs_enabled', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('pager_visibility', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('pager_frame', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('pager_jump', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('menu_visibility', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('menu_excluded', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('menu_layout', Types::STRING, length: 50, notNull: false))
            ->addColumn(Schema::column('menu_brief', Types::SMALLINT, unsigned: true, default: 0))
            ->addColumn(Schema::column('menu_levels_down', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('menu_ordered', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('menu_list_type', Types::STRING, length: 50, notNull: false))
            ->addColumn(Schema::column('top_menu_visibility', Types::SMALLINT, unsigned: true, notNull: false, default: null))
            ->addColumn(Schema::column('top_menu_excluded', Types::SMALLINT, unsigned: true, notNull: false, default: null))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('node_id')->create())
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('node_id')
                    ->setUnquotedReferencedTableName('enterprise_cms_hierarchy_node')
                    ->setUnquotedReferencedColumnNames('node_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Enterprise Cms Hierarchy Metadata')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_cms_hierarchy_lock')
            ->addColumn(Schema::column('lock_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('user_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('user_name', Types::STRING, length: 50, notNull: false))
            ->addColumn(Schema::column('session_id', Types::STRING, length: 50, notNull: false))
            ->addColumn(Schema::column('started_at', Types::INTEGER, unsigned: true))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('lock_id')->create())
            ->setComment('Enterprise Cms Hierarchy Lock')
            ->create(),
    );

    $schema->modifyTableByUnquotedName('cms_page', static function (TableEditor $table): void {
        $table->addColumn(Schema::column('website_root', Types::SMALLINT, unsigned: true, default: 1));
    });
};
