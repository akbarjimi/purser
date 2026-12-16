<?php

declare(strict_types=1);

use Akbarjimi\Purser\Models\ExcelSheet;
use Akbarjimi\Purser\Services\TransformService;

it('maps the shipped sample sheet config to the reader column keys', function () {
    $sheetConfig = require __DIR__.'/../../../src/config/purser-sheets.php';
    $sheetConfig['Sheet1']['transformer'] = null;

    config(['excel-importer-sheets' => $sheetConfig]);

    $sheet = new ExcelSheet;
    $sheet->name = 'Sheet1';

    $mapped = app(TransformService::class)->apply([
        'A' => 'Alice',
        'B' => 'alice@example.com',
        'C' => 21,
    ], $sheet);

    expect($mapped)->toBe([
        'name' => 'Alice',
        'email' => 'alice@example.com',
        'age' => 21,
    ]);
});
