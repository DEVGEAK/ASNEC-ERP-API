<?php

namespace Asnec\Crm\App\Services;

use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\Opportunite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CrmCodeGenerator
{
    public function lead(?Carbon $date = null): string
    {
        return $this->generate(
            model: new Lead(),
            column: 'code_lead_sys',
            prefix: 'LED',
            date: $date
        );
    }

    public function opportunite(?Carbon $date = null): string
    {
        return $this->generate(
            model: new Opportunite(),
            column: 'code_opportunite',
            prefix: 'OPP',
            date: $date
        );
    }

    private function generate(Model $model, string $column, string $prefix, ?Carbon $date = null): string
    {
        return DB::transaction(function () use ($model, $column, $prefix, $date) {
            $currentDate = $date ? $date->copy() : now();
            $year = $currentDate->format('Y');
            $month = $currentDate->format('m');

            $query = $model->newQuery();

            if (in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
                $query = $query->withTrashed();
            }

            $yearPattern = sprintf('%s-%s-%%', $prefix, $year);
            $sequenceExpr = sprintf('MAX(CAST(RIGHT(%s, 5) AS UNSIGNED))', $column);

            $lastNumber = (int) ($query
                ->where($column, 'like', $yearPattern)
                ->lockForUpdate()
                ->selectRaw("{$sequenceExpr} as max_sequence")
                ->value('max_sequence') ?? 0);

            $nextNumber = $lastNumber + 1;

            return sprintf('%s-%s-%s-%05d', $prefix, $year, $month, $nextNumber);
        });
    }
}
