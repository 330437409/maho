<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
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
    $schema->modifyTableByUnquotedName('admin_role', static function (TableEditor $table): void {
        $table->addColumn(Schema::column('gws_is_all', Types::SMALLINT, default: 1, comment: 'Yes/No Flag'));
        $table->addColumn(
            Schema::column('gws_websites', Types::STRING, length: 255, notNull: false, comment: 'Comma-separated Website Ids'),
        );
        $table->addColumn(
            Schema::column('gws_store_groups', Types::STRING, length: 255, notNull: false, comment: 'Comma-separated Store Groups Ids'),
        );
        $table->addColumn(
            Schema::column('gws_scope_mode', Types::STRING, length: 16, notNull: false, comment: 'Scope mode: all, website, store_group, store_view'),
        );
        $table->addColumn(
            Schema::column('gws_product_mode', Types::STRING, length: 16, notNull: false, comment: 'Product access mode: all, selected, own, role'),
        );
        $table->addColumn(
            Schema::column('gws_category_mode', Types::STRING, length: 16, notNull: false, comment: 'Category access mode: all, selected'),
        );
        $table->addColumn(
            Schema::column('gws_attribute_mode', Types::STRING, length: 16, notNull: false, comment: 'Product attribute access mode: all, selected'),
        );
        $table->addColumn(
            Schema::column('gws_cms_page_attribute_mode', Types::STRING, length: 16, notNull: false, comment: 'CMS page attribute access mode: all, selected'),
        );
        $table->addColumn(
            Schema::column('gws_blog_post_attribute_mode', Types::STRING, length: 16, notNull: false, comment: 'Blog post attribute access mode: all, selected'),
        );
        $table->addColumn(
            Schema::column('gws_blog_category_attribute_mode', Types::STRING, length: 16, notNull: false, comment: 'Blog category attribute access mode: all, selected'),
        );
        $table->addColumn(
            Schema::column('gws_limit_orders', Types::SMALLINT, default: 1, comment: 'Limit order access by role store scope'),
        );
        $table->addColumn(
            Schema::column('gws_limit_invoices', Types::SMALLINT, default: 1, comment: 'Limit invoice access by role store scope'),
        );
        $table->addColumn(
            Schema::column('gws_limit_shipments', Types::SMALLINT, default: 1, comment: 'Limit shipment access by role store scope'),
        );
        $table->addColumn(
            Schema::column('gws_limit_memos', Types::SMALLINT, default: 1, comment: 'Limit credit memo access by role store scope'),
        );
        $table->addColumn(
            Schema::column('gws_role_mode', Types::STRING, length: 16, notNull: false, comment: 'Admin role access mode: all, selected'),
        );
    });

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_admingws_role_storeview')
            ->addColumn(Schema::column('role_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('store_id', Types::SMALLINT, unsigned: true))
            ->addPrimaryKeyConstraint(
                PrimaryKeyConstraint::editor()->setUnquotedColumnNames('role_id', 'store_id')->create(),
            )
            ->addIndex(Index::editor()->setUnquotedColumnNames('store_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('role_id')
                    ->setUnquotedReferencedTableName('admin_role')
                    ->setUnquotedReferencedColumnNames('role_id')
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
            ->setComment('Admin Role To Store View Scope Linkage Table')
            ->create(),
    );

    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_admingws_role_allowed_role')
            ->addColumn(Schema::column('role_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('allowed_role_id', Types::INTEGER, unsigned: true))
            ->addPrimaryKeyConstraint(
                PrimaryKeyConstraint::editor()
                    ->setUnquotedColumnNames('role_id', 'allowed_role_id')
                    ->create(),
            )
            ->addIndex(Index::editor()->setUnquotedColumnNames('allowed_role_id'))
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('role_id')
                    ->setUnquotedReferencedTableName('admin_role')
                    ->setUnquotedReferencedColumnNames('role_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->addForeignKeyConstraint(
                ForeignKeyConstraint::editor()
                    ->setUnquotedReferencingColumnNames('allowed_role_id')
                    ->setUnquotedReferencedTableName('admin_role')
                    ->setUnquotedReferencedColumnNames('role_id')
                    ->setOnUpdateAction(ReferentialAction::CASCADE)
                    ->setOnDeleteAction(ReferentialAction::CASCADE)
                    ->create(),
            )
            ->setComment('Admin Role To Allowed Admin Roles Linkage Table')
            ->create(),
    );

    foreach ([
        'enterprise_admingws_role_product' => ['column' => 'product_id', 'type' => Types::INTEGER, 'comment' => 'Admin Role To Product Access Linkage Table'],
        'enterprise_admingws_role_category' => ['column' => 'category_id', 'type' => Types::INTEGER, 'comment' => 'Admin Role To Category Access Linkage Table'],
        'enterprise_admingws_role_attribute' => ['column' => 'attribute_id', 'type' => Types::INTEGER, 'comment' => 'Admin Role To Product Attribute Access Linkage Table'],
    ] as $tableName => $config) {
        $table = Table::editor()
            ->setUnquotedName($tableName)
            ->addColumn(Schema::column('role_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column($config['column'], $config['type'], unsigned: true));
        if ($tableName === 'enterprise_admingws_role_attribute') {
            $table->addColumn(
                Schema::column('entity_type', Types::STRING, length: 64, default: 'catalog_product', comment: 'EAV entity type code'),
            );
        }
        $schema->addTable(
            $table
                ->addPrimaryKeyConstraint(
                    PrimaryKeyConstraint::editor()
                        ->setUnquotedColumnNames('role_id', $config['column'])
                        ->create(),
                )
                ->addIndex(Index::editor()->setUnquotedColumnNames($config['column']))
                ->addForeignKeyConstraint(
                    ForeignKeyConstraint::editor()
                        ->setUnquotedReferencingColumnNames('role_id')
                        ->setUnquotedReferencedTableName('admin_role')
                        ->setUnquotedReferencedColumnNames('role_id')
                        ->setOnUpdateAction(ReferentialAction::CASCADE)
                        ->setOnDeleteAction(ReferentialAction::CASCADE)
                        ->create(),
                )
                ->setComment($config['comment'])
                ->create(),
        );
    }
};
