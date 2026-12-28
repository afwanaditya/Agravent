import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

const BAR_COLOR = '#0d9488';
const BAR_HOVER_COLOR = '#0f766e';
const TEXT_COLOR = '#292524';
const MUTED_COLOR = '#57534e';

const fitText = (ctx, text, maxWidth) => {
    if (ctx.measureText(text).width <= maxWidth) {
        return text;
    }

    let length = text.length;

    while (length > 1 && ctx.measureText(`${text.slice(0, length)}…`).width > maxWidth) {
        length -= 1;
    }

    return `${text.slice(0, length).trimEnd()}…`;
};

/**
 * Menulis nama event di atas batang dan nilainya di ujung batang. Nilai null
 * tidak punya batang dan ditulis "Belum Tersedia" di garis dasar.
 */
const rowLabels = {
    id: 'rowLabels',
    afterDatasetsDraw(chart, args, { rows }) {
        const { ctx, scales, width } = chart;
        const { family, size } = Chart.defaults.font;

        ctx.save();
        ctx.textBaseline = 'middle';
        rows.forEach((row, index) => {
            const isMissing = row.value === null;
            const y = scales.y.getPixelForValue(index);

            ctx.font = `${size}px ${family}`;
            ctx.fillStyle = TEXT_COLOR;
            ctx.fillText(fitText(ctx, row.event, width), 0, y - 18);

            ctx.font = `${isMissing ? 'italic' : '600'} ${size}px ${family}`;
            ctx.fillStyle = isMissing ? MUTED_COLOR : TEXT_COLOR;
            ctx.fillText(row.label, isMissing ? 0 : scales.x.getPixelForValue(row.value) + 8, y);
        });
        ctx.restore();
    },
};

const labelWidth = (rows) => {
    const context = document.createElement('canvas').getContext('2d');
    context.font = `600 ${Chart.defaults.font.size}px ${Chart.defaults.font.family}`;

    return Math.ceil(Math.max(...rows.map((row) => context.measureText(row.label).width))) + 12;
};

const drawChart = (canvas) => {
    const rows = JSON.parse(canvas.dataset.grafik);

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: rows.map((row) => row.event),
            datasets: [{
                data: rows.map((row) => row.value),
                backgroundColor: BAR_COLOR,
                hoverBackgroundColor: BAR_HOVER_COLOR,
                borderRadius: 4,
                maxBarThickness: 16,
            }],
        },
        options: {
            indexAxis: 'y',
            animation: false,
            maintainAspectRatio: false,
            layout: { padding: { right: labelWidth(rows) } },
            scales: {
                x: { display: false, min: 0, max: canvas.dataset.maksimum ? Number(canvas.dataset.maksimum) : undefined },
                y: { display: false },
            },
            plugins: {
                rowLabels: { rows },
                tooltip: {
                    displayColors: false,
                    callbacks: { label: (item) => rows[item.dataIndex].label },
                },
            },
        },
        plugins: [rowLabels],
    });
};

const canvases = document.querySelectorAll('[data-grafik]');

if (canvases.length > 0) {
    document.fonts.ready.then(() => {
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        Chart.defaults.font.size = 13;
        canvases.forEach(drawChart);
    });
}
