<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 */

declare(strict_types=1);

use Tests\MahoBackendTestCase;

uses(MahoBackendTestCase::class);

function enterpriseTemplatesRoot(): string
{
    return dirname(__DIR__, 4);
}

it('sends admin export filter requests as XMLHttpRequest', function () {
    $template = (string) file_get_contents(
        enterpriseTemplatesRoot() . '/app/design/adminhtml/default/default/template/importexport/export/form/before.phtml',
    );

    expect($template)->toContain("'X-Requested-With': 'XMLHttpRequest'");
});

it('uses the JSON helper for page cache dashboard tabs', function () {
    $template = (string) file_get_contents(
        enterpriseTemplatesRoot() . '/app/design/adminhtml/default/default/template/enterprise/pagecache/tabs.phtml',
    );

    expect($template)->toContain('getAllShadowTabsJson()')
        ->and($template)->not->toContain('getAllShadowTabs()');
});

it('does not redeclare the top-level role user input constant in permission templates', function (string $templatePath) {
    $template = (string) file_get_contents(enterpriseTemplatesRoot() . $templatePath);

    expect(preg_match_all('/^    const roleUserInput\b/m', $template))->toBe(1);
})->with([
    'admin permissions' => ['/app/design/adminhtml/default/default/template/permissions/role_users_grid_js.phtml'],
    'api permissions' => ['/app/design/adminhtml/default/default/template/api/role_users_grid_js.phtml'],
]);

it('loads tree assets on catalog event, CMS hierarchy and reminder pages', function () {
    $root = enterpriseTemplatesRoot();
    $catalogEvent = (string) file_get_contents(
        $root . '/app/design/adminhtml/default/default/layout/enterprise/catalogevent.xml',
    );
    $cms = (string) file_get_contents(
        $root . '/app/design/adminhtml/default/default/layout/enterprise/cms.xml',
    );
    $reminder = (string) file_get_contents(
        $root . '/app/design/adminhtml/default/default/layout/enterprise/reminder.xml',
    );
    $support = (string) file_get_contents(
        $root . '/app/design/adminhtml/default/default/layout/enterprise/support.xml',
    );

    expect($catalogEvent)->toContain('<name>maho-tree.js</name>')
        ->and($catalogEvent)->toContain('<name>sortable.min.js</name>')
        ->and($cms)->toContain('<name>maho-tree.js</name>')
        ->and($cms)->toContain('<name>sortable.min.js</name>')
        ->and($reminder)->toContain('adminhtml_reminder_new')
        ->and($reminder)->toContain('mage/adminhtml/wysiwyg/widget.js')
        ->and($support)->toContain(
            '<block type="enterprise_support/adminhtml_sysreport_create" name="sysreport.new.form.container" output="toHtml"/>',
        );
});

it('loads existing loading assets in gift registry, RMA and gift wrapping templates', function () {
    $root = enterpriseTemplatesRoot();
    $templates = [
        '/app/design/frontend/base/default/template/giftregistry/search/form.phtml',
        '/app/design/frontend/base/default/template/rma/return/view.phtml',
        '/app/design/frontend/base/default/template/giftwrapping/checkout/options.phtml',
    ];
    foreach ($templates as $templatePath) {
        $template = (string) file_get_contents($root . $templatePath);
        expect($template)->toContain('images/loading.svg')
            ->and($template)->not->toContain('opc-ajax-loader.gif')
            ->and($template)->not->toContain('spacer.gif');
    }
    expect(is_file($root . '/public/skin/frontend/base/default/images/loading.svg'))->toBeTrue();
});

it('defines frontend RMA route layout handles and the corrected shipping label table', function () {
    $root = enterpriseTemplatesRoot();
    $rmaLayout = (string) file_get_contents($root . '/app/design/frontend/base/default/layout/rma.xml');
    $rmaSchema = (string) file_get_contents($root . '/app/code/core/Enterprise/Rma/sql/schema.php');

    expect($rmaLayout)->toContain('<rma_return_view><update handle="enterprise_rma_return_view"/></rma_return_view>')
        ->and($rmaLayout)->toContain('<rma_guest_view><update handle="enterprise_rma_guest_view"/></rma_guest_view>')
        ->and($rmaSchema)->toContain("'enterprise_rma_shipping_label'")
        ->and($rmaSchema)->not->toContain("'enterprise_rma_rma_shipping_label'");
});

it('persists one-step gift wrapping and gift message option changes', function () {
    $root = enterpriseTemplatesRoot();
    $layout = (string) file_get_contents($root . '/app/design/frontend/base/default/layout/giftwrapping.xml');
    $template = (string) file_get_contents(
        $root . '/app/design/frontend/base/default/template/giftwrapping/checkout/options.phtml',
    );

    expect($layout)->toContain('<checkout_onepage_index_onestep>')
        ->and($template)->toContain("document.getElementById('onestep-checkout')")
        ->and($template)->toContain('window.checkout.saveShippingMethod()');
});

it('uses inline SVG arrows for the support system report headers', function () {
    $css = (string) file_get_contents(
        enterpriseTemplatesRoot() . '/public/skin/adminhtml/default/default/support/base.css',
    );

    expect($css)->toContain('data:image/svg+xml')
        ->and($css)->not->toContain('entry_edit_head_arrow_down.gif')
        ->and($css)->not->toContain('entry_edit_head_arrow_up.gif');
});
