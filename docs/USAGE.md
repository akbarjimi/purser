# Step by step usage

This guide assumes a Laravel application, a database connection, and one Excel
reader driver. The package stores import state in your database and uses Laravel
queues to process files.

## 1. Install the package and a reader

```bash
composer require akbarjimi/purser:^1.0.1
composer require maatwebsite/excel
```

For large workbooks, install OpenSpout instead of or alongside the default
PhpSpreadsheet reader:

```bash
composer require openspout/openspout
```

## 2. Publish package configuration and tables

```bash
php artisan vendor:publish --tag=purser
php artisan vendor:publish --tag=purser-sheets
php artisan migrate
```

This publishes `config/purser.php` and `config/purser-sheets.php`. At runtime,
the package retains the `excel-importer` and `excel-importer-sheets` config
keys for compatibility with existing applications. Choose a queue connection
in `.env`; for example, `QUEUE_CONNECTION=database`, then run
`php artisan queue:work` in a supervised process.

## 3. Configure the sheet mapping

The sheet key must match the worksheet tab name. Map the reader's column keys
(`A`, `B`, `C`, and so on) to the field names your application uses:

```php
return [
    'Users' => [
        'mapping' => [
            'name' => 'A',
            'email' => 'B',
            'age' => 'C',
        ],
        'validation' => [
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'age' => 'required|integer|min:18',
        ],
    ],
];
```

The first spreadsheet row is interpreted according to the selected driver's
normal row behavior; this package does not infer field names from headers.
Confirm your mapping against a representative workbook before importing a
large file.

## 4. Create an import handler

The handler receives only rows that passed validation. Keep it safe to retry:
use a stable unique key and `updateOrCreate`, `upsert`, or another idempotent
write strategy.

```php
<?php

declare(strict_types=1);

namespace App\Imports;

use Akbarjimi\Purser\Contracts\ImportHandler;
use Akbarjimi\Purser\DTOs\ValidatedRow;
use App\Models\User;

final class UserImportHandler implements ImportHandler
{
    public function handle(int $fileId, iterable $rows): void
    {
        foreach ($rows as $row) {
            assert($row instanceof ValidatedRow);

            User::updateOrCreate(
                ['email' => $row->data['email']],
                ['name' => $row->data['name'], 'age' => $row->data['age']],
            );
        }
    }
}
```

## 5. Store and dispatch the workbook

Validate uploads in your application, store them on a configured Laravel disk,
then pass the disk-relative path to the importer:

```php
use Akbarjimi\Purser\Services\ImportManager;
use App\Imports\UserImportHandler;

$path = $request->file('workbook')->store('imports');

$file = app(ImportManager::class)
    ->import($path, disk: 'local')
    ->withHandler(UserImportHandler::class)
    ->withMeta(['uploaded_by' => $request->user()->id])
    ->dispatch();
```

`dispatch()` returns the created `ExcelFile`. The import continues through
queued pipeline stages. Return the file ID to the caller so your application
can show progress.

## 6. Track progress and errors

```bash
php artisan excel:status FILE_ID
```

Use `ErrorReportService` to paginate row errors, export them to JSON, or create
a spreadsheet report. Invalid rows are recorded and excluded from the handler;
they do not by themselves stop the whole import.

## 7. Retry and close out

After correcting a transient cause, retry eligible failed chunks:

```bash
php artisan excel:retry FILE_ID
```

Check status again and reconcile rejected rows using the report. See
[`error-recovery.md`](error-recovery.md) and [`console-commands.md`](console-commands.md)
for details. Never retry non-idempotent handler writes without first checking
what the earlier attempt committed.

## Using AI while developing

AI assistants can help draft mappings, validation rules, handlers, and
integration tests. Give the assistant the relevant package docs and a small,
synthetic workbook example. Ask it to preserve the `ImportHandler` contract and
to avoid inventing package APIs. Review generated changes, run your application's
checks, and do not provide production spreadsheets, credentials, or personal
data to an AI service. This workflow works with DeepSeek and ChatGPT-6 Luna;
the package itself has no model provider dependency.
