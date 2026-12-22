const charts = new Map();

function parseData(element, attribute) {
    try {
        return JSON.parse(element.dataset[attribute] ?? '[]');
    } catch (error) {
        console.error(`Dados inválidos para o gráfico (${attribute}).`, error);
        return [];
    }
}

function initializeDashboardCharts() {
    charts.forEach((chart, canvas) => {
        if (!canvas.isConnected) {
            chart.destroy();
            charts.delete(canvas);
        }
    });

    const canvases = document.querySelectorAll('[data-dashboard-chart]');
    if (!canvases.length || !window.Chart) return;

    canvases.forEach((canvas) => {
        const chartType = canvas.dataset.dashboardChart;
        const labels = parseData(canvas, 'labels');
        const values = parseData(canvas, 'values');
        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#d6cfce' : '#686868';
        const gridColor = isDark ? 'rgba(255, 255, 255, .09)' : 'rgba(23, 23, 23, .08)';

        charts.get(canvas)?.destroy();

        const options = chartType === 'monthly'
            ? {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => ` R$ ${Number(context.raw).toLocaleString('pt-BR', { minimumFractionDigits: 2 })}`,
                        },
                    },
                },
                scales: {
                    x: { ticks: { color: textColor }, grid: { display: false } },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: textColor,
                            callback: (value) => `R$ ${Number(value).toLocaleString('pt-BR')}`,
                        },
                        grid: { color: gridColor },
                    },
                },
            }
            : {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: textColor, padding: 18, usePointStyle: true },
                    },
                    tooltip: {
                        callbacks: {
                            label: (context) => ` ${context.label}: R$ ${Number(context.raw).toLocaleString('pt-BR', { minimumFractionDigits: 2 })}`,
                        },
                    },
                },
            };

        const data = chartType === 'monthly'
            ? {
                labels,
                datasets: [{
                    data: values,
                    backgroundColor: 'rgba(223, 33, 29, .12)',
                    borderColor: '#df211d',
                    borderWidth: 3,
                    pointBackgroundColor: '#df211d',
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    tension: .35,
                    fill: true,
                }],
            }
            : {
                labels,
                datasets: [{
                    data: values,
                    backgroundColor: ['#df211d', '#f27642', '#e4a328', '#6d8f73', '#5883a6', '#9274a8', '#d06b8c', '#9b9693'],
                    borderColor: isDark ? '#282323' : '#fff',
                    borderWidth: 3,
                }],
            };

        charts.set(canvas, new window.Chart(canvas, {
            type: chartType === 'monthly' ? 'line' : 'doughnut',
            data,
            options,
        }));
    });
}

document.addEventListener('DOMContentLoaded', initializeDashboardCharts);
document.addEventListener('livewire:navigated', initializeDashboardCharts);

new MutationObserver(initializeDashboardCharts).observe(document.documentElement, {
    attributes: true,
    attributeFilter: ['class'],
});
