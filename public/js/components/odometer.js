const charts = new Map();

function readChartData(canvas, key) {
    try {
        return JSON.parse(canvas.dataset[key] ?? '[]');
    } catch (error) {
        console.error(`Dados inválidos para o gráfico de quilometragem (${key}).`, error);
        return [];
    }
}

function formatKilometers(value) {
    return `${Number(value).toLocaleString('pt-BR')} km`;
}

function initializeOdometerCharts() {
    charts.forEach((chart, canvas) => {
        if (!canvas.isConnected) {
            chart.destroy();
            charts.delete(canvas);
        }
    });

    const canvases = document.querySelectorAll('[data-odometer-chart]');
    if (!canvases.length || !window.Chart) return;

    canvases.forEach((canvas) => {
        const labels = readChartData(canvas, 'labels');
        const values = readChartData(canvas, 'values');
        if (labels.length < 2 || values.length < 2) return;

        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#d6cfce' : '#686868';
        const gridColor = isDark ? 'rgba(255, 255, 255, .09)' : 'rgba(23, 23, 23, .08)';

        charts.get(canvas)?.destroy();
        charts.set(canvas, new window.Chart(canvas, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Quilometragem',
                    data: values,
                    backgroundColor: 'rgba(223, 33, 29, .12)',
                    borderColor: '#df211d',
                    borderWidth: 3,
                    pointBackgroundColor: '#df211d',
                    pointBorderColor: isDark ? '#202020' : '#fff',
                    pointBorderWidth: 2,
                    pointRadius: values.length > 40 ? 2 : 4,
                    pointHoverRadius: 6,
                    tension: .25,
                    fill: true,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'nearest', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => ` ${formatKilometers(context.raw)}`,
                        },
                    },
                },
                scales: {
                    x: {
                        ticks: { color: textColor, maxRotation: 0, autoSkip: true, maxTicksLimit: 8 },
                        grid: { display: false },
                    },
                    y: {
                        beginAtZero: false,
                        ticks: {
                            color: textColor,
                            callback: (value) => Number(value).toLocaleString('pt-BR'),
                        },
                        grid: { color: gridColor },
                    },
                },
            },
        }));
    });
}

document.addEventListener('DOMContentLoaded', initializeOdometerCharts);
document.addEventListener('livewire:navigated', initializeOdometerCharts);

new MutationObserver(initializeOdometerCharts).observe(document.documentElement, {
    attributes: true,
    attributeFilter: ['class'],
});
