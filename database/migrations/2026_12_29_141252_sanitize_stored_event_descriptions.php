<?php

use App\Concerns\SanitizesHtml;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    use SanitizesHtml;

    /**
     * Descriptions stored before the HTML sanitizer was introduced can still contain unsafe
     * attributes. The query builder is used so that soft deleted rows are included and
     * timestamps stay the same. This cannot be reversed: the removed markup is not kept.
     */
    public function up(): void
    {
        $this->sanitizeColumn('events', 'description');
        $this->sanitizeColumn('event_templates', 'event_description');
    }

    private function sanitizeColumn(string $table, string $column): void
    {
        DB::table($table)
            ->select(['id', $column])
            ->where($column, 'like', '%<%')
            ->chunkById(500, function (Collection $rows) use ($table, $column): void {
                foreach ($rows as $row) {
                    $sanitized = $this->sanitizeHtml($row->{$column});

                    if ($sanitized !== $row->{$column}) {
                        DB::table($table)->where('id', $row->id)->update([$column => $sanitized]);
                    }
                }
            });
    }
};
