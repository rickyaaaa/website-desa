import { ArcElement, Chart, PieController, Tooltip } from 'chart.js';

Chart.register(ArcElement, PieController, Tooltip);

const sliceLabels = {
    id: 'budgetSliceLabels',
    afterDatasetsDraw(chart) {
        const context = chart.ctx;
        const slices = chart.getDatasetMeta(0).data;
        const values = chart.data.datasets[0].data;
        const size = Math.max(12, Math.min(20, Math.round(chart.width / 28)));
        context.save();
        context.font = `650 ${size}px system-ui`;
        context.textAlign = 'center';
        context.textBaseline = 'middle';

        slices.forEach((slice, index) => {
            if (chart.width < 390 && values[index] < 8) return;
            const { x, y } = slice.getCenterPoint();
            const label = `${values[index]}%`;
            const width = context.measureText(label).width + 10;
            context.fillStyle = '#fefefe';
            context.beginPath();
            context.roundRect(x - width / 2, y - size / 2 - 2, width, size + 4, 4);
            context.fill();
            context.fillStyle = '#0c1f28';
            context.fillText(label, x, y);
        });
        context.restore();
    },
};

export function renderBudgetChart(container) {
    const slices = JSON.parse(container.dataset.budgetChart).reverse();

    new Chart(container.querySelector('canvas'), {
        type: 'pie',
        data: {
            labels: slices.map(slice => slice.label),
            datasets: [{
                data: slices.map(slice => slice.persen),
                backgroundColor: slices.map(slice => slice.warna),
                borderWidth: 0,
                hoverBorderWidth: 2,
                hoverBorderColor: '#fff',
            }],
        },
        options: {
            animation: false,
            maintainAspectRatio: false,
            plugins: {
                tooltip: { callbacks: { label: item => `${item.label}: ${item.formattedValue}%` } },
            },
        },
        plugins: [sliceLabels],
    });

    container.querySelector('[data-chart-status]').hidden = true;
}
