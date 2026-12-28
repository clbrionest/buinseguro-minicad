<?php

namespace App\Console\Commands;

use App\Mail\ScheduledReportMail;
use App\Models\AuditLog;
use App\Models\ScheduledReport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class RunScheduledReportsCommand extends Command
{
    protected $signature = 'cad:run-scheduled-reports {--report= : ID específico de reporte a ejecutar} {--force : Ejecuta sin validar horario}';

    protected $description = 'Ejecuta y envía por correo los reportes programados de Buin Seguro MiniCAD que correspondan al horario actual.';

    public function handle(): int
    {
        $reportId = $this->option('report');
        $force = (bool) $this->option('force');

        $query = ScheduledReport::query();
        if ($reportId) {
            $query->where('id', (int) $reportId);
        } else {
            $query->where('is_active', true)->where('frequency', '!=', 'manual');
        }

        $reports = $query->get();
        $sentCount = 0;

        foreach ($reports as $report) {
            if (! $force && ! $report->isDueAt()) {
                continue;
            }

            $recipients = array_values(array_filter(
                is_array($report->recipients) ? $report->recipients : [],
                fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL)
            ));

            if (empty($recipients)) {
                $report->update(['last_status' => 'Sin destinatarios válidos']);

                continue;
            }

            try {
                $data = $report->compileReportData();
                Mail::to($recipients)->send(new ScheduledReportMail($report, $data));

                $report->update([
                    'last_run_at' => now(),
                    'last_status' => 'Enviado ('.count($recipients).' dest.)',
                ]);

                AuditLog::record(
                    'scheduled_report.sent',
                    'Reportes Programados',
                    "Envío automático del reporte '{$report->name}' a ".count($recipients).' destinatario(s).',
                    $report,
                    [
                        'recipients_count' => count($recipients),
                        'procedures_count' => $data['procedures']->count(),
                        'range' => "{$data['startDate']}..{$data['endDate']}",
                    ]
                );

                $sentCount++;
                $this->info("Reporte #{$report->id} ({$report->name}) enviado.");
            } catch (\Throwable $e) {
                $report->update([
                    'last_status' => 'Error: '.mb_substr($e->getMessage(), 0, 90),
                ]);

                $this->error("Error enviando reporte #{$report->id}: {$e->getMessage()}");
            }
        }

        $this->info("Proceso completado. Reportes enviados: {$sentCount}.");

        return self::SUCCESS;
    }
}
