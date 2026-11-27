<?php

namespace App\Services;

use App\Exceptions\MedicalReportOcrException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class MedicalReportOcrService
{
    public function extract(UploadedFile $file): string
    {
        $filePath = $file->getRealPath();
        if ($filePath === false) {
            throw new MedicalReportOcrException('تعذر فتح الملف المرفوع لقراءته.', 422);
        }

        if (strtolower($file->getClientOriginalExtension()) !== 'pdf') {
            return trim($this->runOcr($filePath));
        }

        return trim($this->extractPdfText($filePath));
    }

    private function extractPdfText(string $filePath): string
    {
        $pageInfo = $this->runCommand(
            [config('services.medical_report_ocr.pdfinfo_binary'), $filePath],
            'تعذر قراءة ملف PDF. تحقق من سلامة الملف وتثبيت أدوات Poppler.',
        );

        if (! preg_match('/^Pages:\s+(\d+)\s*$/mi', $pageInfo, $matches)) {
            throw new MedicalReportOcrException('تعذر تحديد عدد صفحات ملف PDF.', 422);
        }

        $pageCount = (int) $matches[1];
        $maxPages = (int) config('services.medical_report_ocr.max_pdf_pages');
        if ($pageCount < 1 || $pageCount > $maxPages) {
            throw new MedicalReportOcrException(
                "يجب ألا يتجاوز ملف PDF عدد {$maxPages} صفحة ليتمكن النظام من قراءته.",
                422,
            );
        }

        $directory = $this->createTemporaryDirectory();

        try {
            $prefix = $directory.DIRECTORY_SEPARATOR.'page';
            $this->runCommand([
                config('services.medical_report_ocr.pdftoppm_binary'),
                '-f', '1',
                '-l', (string) $pageCount,
                '-r', '180',
                '-png',
                $filePath,
                $prefix,
            ], 'تعذر تحويل صفحات PDF إلى صور. تحقق من تثبيت Poppler.');

            $pages = glob($prefix.'-*.png');
            if ($pages === false || count($pages) !== $pageCount) {
                throw new MedicalReportOcrException('تعذر تجهيز صفحات PDF لقراءتها.', 422);
            }

            natsort($pages);
            $text = [];
            foreach ($pages as $page) {
                $text[] = $this->runOcr($page);
            }

            return implode("\n\n", $text);
        } finally {
            foreach (glob($directory.DIRECTORY_SEPARATOR.'*') ?: [] as $temporaryFile) {
                if (is_file($temporaryFile) && ! unlink($temporaryFile)) {
                    throw new MedicalReportOcrException('تعذر تنظيف الملفات المؤقتة بعد قراءة التقرير.');
                }
            }

            if (! rmdir($directory)) {
                throw new MedicalReportOcrException('تعذر تنظيف الملفات المؤقتة بعد قراءة التقرير.');
            }
        }
    }

    private function runOcr(string $filePath): string
    {
        return $this->runCommand([
            config('services.medical_report_ocr.tesseract_binary'),
            $filePath,
            'stdout',
            '-l',
            config('services.medical_report_ocr.languages'),
            '--psm',
            '3',
        ], 'تعذر استخراج النص من الملف. تحقق من تثبيت Tesseract وبيانات اللغتين العربية والإنجليزية.');
    }

    private function runCommand(array $command, string $failureMessage): string
    {
        $process = new Process($command);
        $process->setTimeout((int) config('services.medical_report_ocr.timeout'));

        try {
            $process->mustRun();
        } catch (ProcessFailedException|ProcessTimedOutException $exception) {
            Log::warning('Medical report OCR command failed.', [
                'exception' => $exception::class,
                'exit_code' => $process->getExitCode(),
            ]);
            throw new MedicalReportOcrException($failureMessage, 503, $exception);
        }

        return $process->getOutput();
    }

    private function createTemporaryDirectory(): string
    {
        $temporaryFile = tempnam(sys_get_temp_dir(), 'lora-medical-report-');
        if ($temporaryFile === false || ! unlink($temporaryFile) || ! mkdir($temporaryFile)) {
            throw new MedicalReportOcrException('تعذر إنشاء مساحة مؤقتة لمعالجة ملف PDF.');
        }

        return $temporaryFile;
    }
}
