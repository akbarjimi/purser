<?php

declare(strict_types=1);

namespace Akbarjimi\Purser\Repositories;

use Akbarjimi\Purser\Models\ExcelRowError;
use Illuminate\Support\Collection;

final class ExcelRowErrorRepository
{
    /**
     * @param  array<string, array<int, string>>  $errors  Validation errors keyed by field.
     */
    public function createMany(int $rowId, array $errors): void
    {
        $now = now();
        $existing = ExcelRowError::query()
            ->where('excel_row_id', $rowId)
            ->where('error_type', 'validation')
            ->get(['field', 'message'])
            ->mapWithKeys(static fn (ExcelRowError $error): array => [
                json_encode([$error->field, $error->message], JSON_THROW_ON_ERROR) => true,
            ])
            ->all();

        $records = [];
        foreach ($errors as $field => $messages) {
            foreach ((array) $messages as $message) {
                $field = is_string($field) ? $field : null;
                $message = (string) $message;
                $signature = json_encode([$field, $message], JSON_THROW_ON_ERROR);

                if (isset($existing[$signature])) {
                    continue;
                }

                $existing[$signature] = true;
                $records[] = [
                    'excel_row_id' => $rowId,
                    'field' => $field,
                    'error_type' => 'validation',
                    'error_code' => null,
                    'message' => $message,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($records !== []) {
            ExcelRowError::insert($records);
        }
    }

    public function create(int $rowId, string $type, string $message): void
    {
        $exists = ExcelRowError::query()
            ->where('excel_row_id', $rowId)
            ->where('error_type', $type)
            ->whereNull('field')
            ->where('message', $message)
            ->exists();

        if ($exists) {
            return;
        }

        ExcelRowError::create([
            'excel_row_id' => $rowId,
            'field' => null,
            'error_type' => $type,
            'error_code' => null,
            'message' => $message,
        ]);
    }

    public function getByFile(int $fileId): Collection
    {
        return ExcelRowError::query()
            ->whereHas('excelRow.excelSheet', fn ($q) => $q->where('excel_file_id', $fileId))
            ->get();
    }
}
