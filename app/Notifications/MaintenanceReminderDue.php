<?php

namespace App\Notifications;

use App\Models\MaintenanceReminder;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;

class MaintenanceReminderDue extends Notification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(public MaintenanceReminder $reminder) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $vehicle = $this->reminder->vehicle;
        $vehicleName = $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model;
        $dueDate = $this->reminder->due_date?->format('d/m/Y') ?? 'Não informada';
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $actionUrl = $appHost && ! in_array($appHost, ['localhost', '127.0.0.1', '::1'], true)
            ? route('vehicles.maintenance-reminders.index', $vehicle)
            : null;

        return (new MailMessage)
            ->subject('Lembrete de manutenção — MeuMotor')
            ->view([
                'emails.maintenance-reminder',
                'emails.maintenance-reminder-text',
            ], [
                'userName' => $notifiable->name,
                'maintenanceTitle' => $this->reminder->title,
                'vehicleName' => $vehicleName,
                'dueDate' => $dueDate,
                'dueOdometerKm' => $this->reminder->due_odometer_km,
                'actionUrl' => $actionUrl,
            ])
            ->withSymfonyMessage(function (Email $message): void {
                $logo = DataPart::fromPath(
                    public_path('images/minha-logo.png'),
                    'meumotor-logo.png',
                    'image/png',
                )
                    ->asInline()
                    ->setContentId('meumotor-logo@meumotor.local');

                $message->addPart($logo);
            });
    }
}
