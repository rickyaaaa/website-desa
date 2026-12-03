import { ArcElement, BarController, BarElement, CategoryScale, Chart, LinearScale, PieController, Tooltip } from 'chart.js';

Chart.register(ArcElement, BarController, BarElement, CategoryScale, LinearScale, PieController, Tooltip);

export function drawStatistics(section, values) {
    for (const canvas of section.querySelectorAll('canvas[data-fields]')) {
        const fields = JSON.parse(canvas.dataset.fields);
        const data = Object.keys(fields).map(key => Number(values[key]));
        const type = canvas.dataset.chartType || 'bar';
        const indexAxis = canvas.dataset.chartAxis || 'y';
        const colors = ['#1d73a9', '#bd5b12', '#367238', '#b83130', '#9362b7'];

        new Chart(canvas, {
            type,
            data: { labels: Object.values(fields), datasets: [{ data, backgroundColor: colors }] },
            options: {
                maintainAspectRatio: false, animation: false,
                ...(type === 'bar' ? { indexAxis, scales: { [indexAxis === 'y' ? 'x' : 'y']: { beginAtZero: true, ticks: { precision: 0 } } } } : {}),
            },
        });
    }
}
