Olá, {{ $userName }}!

Você tem um lembrete de manutenção para acompanhar.

Manutenção: {{ $maintenanceTitle }}
Veículo: {{ $vehicleName }}
Data prevista: {{ $dueDate }}
@if ($dueOdometerKm !== null)
Quilometragem prevista: {{ number_format($dueOdometerKm, 0, ',', '.') }} km
@endif

@if ($actionUrl)
Veja os lembretes do veículo: {{ $actionUrl }}
@endif

Você recebeu este e-mail porque há um lembrete de manutenção associado à sua conta MeuMotor.
© {{ now()->year }} MeuMotor
