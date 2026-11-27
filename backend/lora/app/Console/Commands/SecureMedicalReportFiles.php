<?php

namespace App\Console\Commands;

use App\Models\MedicalReport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class SecureMedicalReportFiles extends Command
{
    protected $signature = 'medical-reports:secure-storage';

    protected $description = 'Move existing medical reports from public storage to private storage';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('reports');
        $moved = 0;
        $failed = 0;

        MedicalReport::withTrashed()->chunkById(100, function ($reports) use ($public, $private, &$moved, &$failed) {
            foreach ($reports as $report) {
                $path = $report->file_path;

                if ($private->exists($path)) {
                    if ($public->exists($path) && ! $public->delete($path)) {
                        $this->warn("تعذر حذف النسخة العامة من التقرير رقم {$report->id}.");
                        $failed++;
                    }

                    continue;
                }

                if (! $public->exists($path)) {
                    $this->warn("ملف التقرير رقم {$report->id} غير موجود على أي قرص.");
                    $failed++;

                    continue;
                }

                $contents = $public->get($path);
                if (! is_string($contents) || ! $private->put($path, $contents)) {
                    $this->warn("تعذر نقل ملف التقرير رقم {$report->id} إلى التخزين الخاص.");
                    $failed++;

                    continue;
                }

                if (! $public->delete($path)) {
                    $this->warn("نُقلت نسخة التقرير رقم {$report->id} لكن تعذر حذف النسخة العامة.");
                    $failed++;

                    continue;
                }

                $moved++;
            }
        });

        $this->info("تم نقل {$moved} ملف تقرير إلى التخزين الخاص.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
