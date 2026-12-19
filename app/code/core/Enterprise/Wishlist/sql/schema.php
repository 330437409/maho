<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\SchemaEditor;
use Doctrine\DBAL\Schema\TableEditor;
use Doctrine\DBAL\Types\Types;
use Maho\Db\Schema;

return function (SchemaEditor $schema): void {
    $schema->modifyTableByUnquotedName('wishlist', static function (TableEditor $table): void {
        $table->addColumn(Schema::column('name', Types::STRING, length: 255, notNull: false));
        $table->addColumn(Schema::column('visibility', Types::SMALLINT, notNull: false, default: 0));

        // A customer may own several wishlists.
        $table->setIndexes(
            Index::editor()->setUnquotedColumnNames('shared'),
            Index::editor()->setUnquotedColumnNames('customer_id'),
        );
    });
};
