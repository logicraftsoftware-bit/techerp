<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\Response;

class ListExport
{
    public static function customers(Builder $query, string $format, string $title): Response
    {
        return self::download($query, $format, $title,
            ['Customer ID', 'Customer', 'Company', 'Entry', 'Referral', 'Mobile', 'Email', 'City', 'State', 'Contacts', 'Machines', 'Status'],
            fn ($c) => [
                $c->customer_code, $c->customer_name, $c->company_name, strtoupper($c->entry_type),
                trim(ucfirst($c->refer_type).' '.$c->referredBy?->name), $c->mobile, $c->email,
                $c->city, $c->state, $c->contacts_count, $c->machines_count, ucfirst($c->status),
            ]);
    }

    public static function requests(Builder $query, string $format, string $title): Response
    {
        return self::download($query, $format, $title,
            ['Request', 'Created', 'Customer', 'Mobile', 'Subject', 'Service', 'Machine', 'Technicians', 'Assignments', 'Preferred', 'Priority', 'Status'],
            fn ($r) => [
                $r->request_code, $r->created_at?->format('Y-m-d H:i'), $r->customer?->customer_name, $r->customer?->mobile,
                $r->subject, Str::headline($r->service_type), $r->machine?->machine_name ?? $r->product_name,
                $r->workAssignments->pluck('technician')->filter()->unique('id')
                    ->map(fn ($t) => $t->name.' ('.$t->employee_code.')')->implode(', '),
                $r->work_assignments_count, trim($r->preferred_date?->format('Y-m-d').' '.$r->preferred_time),
                ucfirst($r->priority), Str::headline($r->status),
            ]);
    }

    public static function assignments(Builder $query, string $format, string $title): Response
    {
        return self::download($query, $format, $title,
            ['Work ID', 'Request', 'Customer', 'Machine', 'Technician', 'Role', 'Date', 'Start', 'End', 'Location', 'Priority', 'Status'],
            fn ($a) => [
                $a->assignment_code, $a->serviceRequest->request_code, $a->serviceRequest->customer?->customer_name,
                $a->serviceRequest->machine?->machine_name ?? $a->serviceRequest->product_name,
                $a->technician->name.' ('.$a->technician->employee_code.')', ucfirst($a->assignment_role),
                $a->scheduled_date->format('Y-m-d'), $a->start_time, $a->end_time, $a->service_address,
                ucfirst($a->priority), Str::headline($a->status),
            ]);
    }

    private static function download(Builder $query, string $format, string $title, array $headers, callable $map): Response
    {
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 422);
        $filename = Str::slug($title).'.'.$format;
        $rows = $query->orderBy('id')->lazy(500)->map($map);

        if ($format === 'pdf') {
            return Pdf::loadView('exports.list', compact('title', 'headers', 'rows'))
                ->setPaper('a4', 'landscape')->download($filename);
        }

        return response()->streamDownload(function () use ($headers, $rows) {
            $options = new Options;
            $options->DEFAULT_COLUMN_WIDTH = 22;
            $writer = new Writer($options);
            $writer->openToFile('php://output');
            try {
                $writer->addRow(Row::fromValues($headers, (new Style)->setFontBold()));
                foreach ($rows as $row) {
                    // Keep phone numbers, codes and formula-like user input as literal text.
                    $writer->addRow(new Row(array_map(fn ($value) => is_int($value)
                        ? Cell::fromValue($value)
                        : new StringCell((string) $value, null), $row)));
                }
            } finally {
                $writer->close();
            }
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
