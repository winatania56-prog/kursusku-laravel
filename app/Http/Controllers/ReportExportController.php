<?php

namespace App\Http\Controllers;

use App\Services\ReportData;
use App\Services\ReportPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReportExportController extends Controller
{
    public function export(Request $request, string $module, string $format, ReportData $reports, ReportPdf $pdf)
    {
        abort_unless(in_array($module, ['courses', 'participants', 'enrollments'], true), 404);
        abort_unless(in_array($format, ['csv', 'pdf'], true), 404);
        $records = $reports->query($module, $request)->get();
        $headers = $reports->headers($module);
        $filters = $reports->filterSummary($module, $request);
        $filename = $module.'-'.now()->format('Ymd-His').'.'.$format;

        if ($format === 'pdf') {
            $rows = $records->map(fn ($record) => $reports->row($module, $record))->all();
            return response($pdf->make('Laporan '.Str::headline($module).' KursusKu', $headers, $rows, $filters, $module), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        }

        return response()->streamDownload(function () use ($records, $reports, $module, $headers, $filters) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['LAPORAN KURSUSKU - '.Str::upper(Str::headline($module))]);
            fputcsv($output, ['Dibuat pada', now()->format('d/m/Y H:i:s')]);
            fputcsv($output, ['Jumlah data', $records->count()]);
            foreach ($filters as $label => $value) fputcsv($output, [$label, $value]);
            fputcsv($output, []);
            fputcsv($output, $headers);
            foreach ($records as $record) {
                $row = array_map(function ($value) {
                    $value = (string) ($value ?? '');
                    return preg_match('/^\s*[=+@-]/u', $value) ? "'".$value : $value;
                }, $reports->row($module, $record));
                fputcsv($output, $row);
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
