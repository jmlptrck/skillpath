import './study';
import './glossary';
import './interview';

function openEditor() {
    const root = document.querySelector('[data-coding]');
    if (root) import('./coding').then(({ mount }) => mount(root)).catch(()=>{
        root.inert=false;
        root.querySelector('[data-error]').textContent='Editor failed to load. Reload the page or rebuild your local frontend assets.';
    });
}
document.addEventListener('livewire:navigated', openEditor);
openEditor();
import { ArcElement, BarController, BarElement, CategoryScale, Chart, DoughnutController, Legend, LinearScale, Tooltip } from 'chart.js';

Chart.register(ArcElement, DoughnutController, Tooltip, BarController, BarElement, CategoryScale, LinearScale, Legend);

function showProgress() {
    for (const element of document.querySelectorAll('canvas[data-report]')) {
        if (Chart.getChart(element)) continue;
        const rows = JSON.parse(element.dataset.report);
        const scores = rows[0]?.score !== undefined;
        new Chart(element, {
            type: 'bar',
            data: {
                labels: rows.map(row => row.label),
                datasets: scores ? [
                    { label: 'Score (%)', data: rows.map(row => row.score), backgroundColor: '#8564ee' },
                ] : [
                    { label: 'Minutes', data: rows.map(row => row.minutes), backgroundColor: '#7060ed' },
                    ...(rows[0]?.xp === undefined ? [] : [
                        { label: 'XP', data: rows.map(row => row.xp), backgroundColor: '#18af99', yAxisID: 'points' },
                    ]),
                ],
            },
            options: {
                maintainAspectRatio: false,
                animation: !matchMedia('(prefers-reduced-motion: reduce)').matches,
                color: '#8996ae',
                elements: { bar: { borderRadius: 6, maxBarThickness: 32 } },
                scales: {
                    x: { ticks: { color: '#8996ae' }, grid: { display: false } },
                    y: { beginAtZero: true, suggestedMax: scores ? 100 : 1, ticks: { color: '#8996ae' }, grid: { color: '#8392ba26' } },
                    ...(scores || rows[0]?.xp === undefined ? {} : { points: { beginAtZero: true, position: 'right', ticks: { color: '#18af99' }, grid: { display: false } } }),
                },
            },
        });
    }
    const canvas = document.querySelector('canvas[data-progress]');
    if (!canvas || Chart.getChart(canvas)) return;

    const completed = Number(canvas.dataset.progress);
    const total = Number(canvas.dataset.total);

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: ['Completed lessons', 'Remaining lessons'],
            datasets: [{
                data: [completed, total - completed],
                backgroundColor: ['#7254f5', 'rgba(148, 152, 205, .2)'],
                borderWidth: 0,
                hoverOffset: 4,
            }],
        },
        options: {
            cutout: '80%',
            plugins: { legend: { display: false } },
            animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 650 },
        },
    });
}

document.addEventListener('livewire:navigating', () => {
    document.querySelectorAll('canvas[data-progress], canvas[data-report]').forEach(canvas => Chart.getChart(canvas)?.destroy());
});
document.addEventListener('livewire:navigated', showProgress);
showProgress();

import './finals';
document.addEventListener('livewire:navigating',()=>document.body.classList.remove('focus-reading'));
