const charts = new Map();
const categoryColors = ['#df211d', '#f27642', '#e4a328', '#6d8f73', '#5883a6', '#9274a8', '#d06b8c', '#9b9693'];

function initializeFuelFields() {
    document.querySelectorAll('[data-expense-category]').forEach((categorySelect) => {
        if (categorySelect.dataset.fuelFieldsInitialized) return;

        const form = categorySelect.closest('form');
        const fuelFields = form?.querySelectorAll('[data-fuel-fields]') ?? [];
        const fullTankCheckbox = form?.querySelector('[data-full-tank]');
        const litersInput = form?.querySelector('[name="liters"]');
        const odometerInput = form?.querySelector('[name="odometer_km"]');

        const updateFuelFields = () => {
            const isFuel = categorySelect.value === 'fuel';
            fuelFields.forEach((field) => { field.hidden = !isFuel; });

            if (!isFuel && fullTankCheckbox) fullTankCheckbox.checked = false;

            const requiresReading = isFuel && Boolean(fullTankCheckbox?.checked);
            if (litersInput) litersInput.required = requiresReading;
            if (odometerInput) odometerInput.required = requiresReading;
        };

        categorySelect.dataset.fuelFieldsInitialized = 'true';
        categorySelect.addEventListener('change', updateFuelFields);
        fullTankCheckbox?.addEventListener('change', updateFuelFields);
        updateFuelFields();
    });
}

function readChartData(canvas, key) {
    try {
        return JSON.parse(canvas.dataset[key] ?? '[]');
    } catch (error) {
        console.error(`Dados inválidos para o gráfico de despesas (${key}).`, error);
        return [];
    }
}

function formatCurrency(value) {
    return `R$ ${Number(value).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function initializeExpenseCharts() {
    initializeFuelFields();

    charts.forEach((chart, canvas) => {
        if (!canvas.isConnected) {
            chart.destroy();
            charts.delete(canvas);
        }
    });

    const canvases = document.querySelectorAll('[data-expense-chart]');
    const fuelCanvases = document.querySelectorAll('[data-fuel-consumption-chart]');
    if ((!canvases.length && !fuelCanvases.length) || !window.Chart) return;

    fuelCanvases.forEach((canvas) => {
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
                    label: 'Consumo',
                    data: values,
                    backgroundColor: 'rgba(223, 33, 29, .12)',
                    borderColor: '#df211d',
                    borderWidth: 3,
                    pointBackgroundColor: '#df211d',
                    pointBorderColor: isDark ? '#202020' : '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    tension: .3,
                    fill: true,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => ` ${Number(context.raw).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} km/L`,
                        },
                    },
                },
                scales: {
                    x: {
                        ticks: { color: textColor, maxRotation: 0, autoSkip: true, maxTicksLimit: 7 },
                        grid: { display: false },
                    },
                    y: {
                        beginAtZero: false,
                        ticks: {
                            color: textColor,
                            callback: (value) => `${Number(value).toLocaleString('pt-BR')} km/L`,
                        },
                        grid: { color: gridColor },
                    },
                },
            },
        }));
    });

    canvases.forEach((canvas) => {
        const chartType = canvas.dataset.expenseChart;
        const labels = readChartData(canvas, 'labels');
        const details = readChartData(canvas, 'details');
        const values = readChartData(canvas, 'values');
        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#d6cfce' : '#686868';
        const gridColor = isDark ? 'rgba(255, 255, 255, .09)' : 'rgba(23, 23, 23, .08)';
        const isTopExpense = chartType === 'top-expenses';
        const isVehicleSpend = chartType === 'vehicle-spend';
        const isDoughnut = isVehicleSpend;

        charts.get(canvas)?.destroy();

        const options = {
            responsive: true,
            maintainAspectRatio: false,
            ...(isDoughnut ? { cutout: '62%' } : {}),
            plugins: {
                legend: isDoughnut
                    ? { position: 'bottom', labels: { color: textColor, padding: 14, usePointStyle: true } }
                    : { display: false },
                tooltip: {
                    callbacks: {
                        label: (context) => isTopExpense
                            ? ` ${details[context.dataIndex] ?? 0} ${Number(details[context.dataIndex]) === 1 ? 'lançamento' : 'lançamentos'} · ${formatCurrency(context.raw)}`
                            : ` ${context.label}: ${formatCurrency(context.raw)}`,
                    },
                },
            },
            ...(isDoughnut ? {} : {
                indexAxis: 'y',
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            color: textColor,
                            callback: (value) => `R$ ${Number(value).toLocaleString('pt-BR')}`,
                        },
                        grid: { color: gridColor },
                    },
                    y: { ticks: { color: textColor }, grid: { display: false } },
                },
            }),
        };

        charts.set(canvas, new window.Chart(canvas, {
            type: isDoughnut ? 'doughnut' : 'bar',
            data: {
                labels,
                datasets: [{
                    data: values,
                    backgroundColor: isTopExpense ? '#df211d' : categoryColors,
                    borderColor: isDark ? '#282323' : '#fff',
                    borderWidth: isDoughnut ? 3 : 1,
                    ...(!isDoughnut ? {
                        borderRadius: 5,
                        borderSkipped: false,
                        maxBarThickness: 32,
                    } : {}),
                }],
            },
            options,
        }));
    });
}

document.addEventListener('DOMContentLoaded', initializeExpenseCharts);
document.addEventListener('livewire:navigated', initializeExpenseCharts);

new MutationObserver(initializeExpenseCharts).observe(document.documentElement, {
    attributes: true,
    attributeFilter: ['class'],
});
