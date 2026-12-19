<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

use Doctrine\DBAL\Schema\SchemaEditor;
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
    });
};
