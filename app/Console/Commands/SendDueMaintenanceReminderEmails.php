<?php

namespace App\Console\Commands;

use App\Models\MaintenanceReminder;
use App\Notifications\MaintenanceReminderDue;
use Illuminate\Console\Command;
use Throwable;

class SendDueMaintenanceReminderEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'maintenance-reminders:send-due';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Envia e-mails de lembretes de manutenção com data prevista vencida ou para hoje';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $today = now('America/Sao_Paulo')->toDateString();
        $sent = 0;
        $failed = 0;

        MaintenanceReminder::query()
            ->with(['vehicle.user'])
            ->whereNull('completed_at')
            ->whereNull('notified_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $today)
            ->chunkById(100, function ($reminders) use (&$sent, &$failed): void {
                foreach ($reminders as $reminder) {
                    $user = $reminder->vehicle?->user;

                    if (! $user) {
                        $this->error("O lembrete {$reminder->id} não possui um usuário associado.");
                        $failed++;

                        continue;
                    }

                    try {
                        $user->notify(new MaintenanceReminderDue($reminder));

                        $reminder->forceFill([
                            'notified_at' => now('America/Sao_Paulo'),
                        ])->save();

                        $sent++;
                    } catch (Throwable $exception) {
                        report($exception);
                        $this->error("Falha ao enviar o e-mail do lembrete {$reminder->id}; ele poderá ser tentado novamente.");
                        $failed++;
                    }
                }
            });

        $this->info("E-mails enviados: {$sent}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
