<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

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
            ->setUnquotedName('enterprise_invitation')
            ->addColumn(Schema::column('invitation_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('customer_id', Types::INTEGER, unsigned: true, notNull: false))
            ->addColumn(Schema::column('invitation_date', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('email', Types::STRING, length: 255, notNull: false))
            ->addColumn(Schema::column('referral_id', Types::INTEGER, unsigned: true, notNull: false))
            ->addColumn(Schema::column('protection_code', Types::STRING, length: 32, notNull: false))
            ->addColumn(Schema::column('signup_date', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('store_id', Types::SMALLINT, unsigned: true))
            ->addColumn(Schema::column('group_id', Types::SMALLINT, unsigned: true, notNull: false))
            ->addColumn(Schema::column('message', Types::TEXT, length: 65535, notNull: false))
            ->addColumn(Schema::column('status', Types::STRING, length: 8, default: 'new'))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('invitation_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('customer_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('referral_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('store_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('group_id'))
            ->setComment('Enterprise Invitation')
            ->create(),
    );
    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_invitation_status_history')
            ->addColumn(Schema::column('history_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('invitation_id', Types::INTEGER, unsigned: true))
            ->addColumn(Schema::column('invitation_date', Types::DATETIME_IMMUTABLE, notNull: false))
            ->addColumn(Schema::column('status', Types::STRING, length: 8, default: 'new'))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('history_id')->create())
            ->addIndex(Index::editor()->setUnquotedColumnNames('invitation_id'))
            ->setComment('Enterprise Invitation Status History')
            ->create(),
    );
    $schema->addTable(
        Table::editor()
            ->setUnquotedName('enterprise_invitation_track')
            ->addColumn(Schema::column('track_id', Types::INTEGER, unsigned: true, autoincrement: true))
            ->addColumn(Schema::column('inviter_id', Types::INTEGER, unsigned: true, default: 0))
            ->addColumn(Schema::column('referral_id', Types::INTEGER, unsigned: true, default: 0))
            ->addPrimaryKeyConstraint(PrimaryKeyConstraint::editor()->setUnquotedColumnNames('track_id')->create())
            ->addIndex(Index::editor()->setType(IndexType::UNIQUE)->setUnquotedColumnNames('inviter_id', 'referral_id'))
            ->addIndex(Index::editor()->setUnquotedColumnNames('referral_id'))
            ->setComment('Enterprise Invitation Track')
            ->create(),
    );
};
