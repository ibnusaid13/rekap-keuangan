import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

window.syncChartDefaults = () => {
    const isDark = document.documentElement.classList.contains('dark');
    Chart.defaults.color = isDark ? '#cbd5e1' : '#475569';
    Chart.defaults.borderColor = isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(148, 163, 184, 0.18)';

    Object.values(Chart.instances || {}).forEach((chart) => {
        if (chart.options?.scales?.x?.ticks) {
            chart.options.scales.x.ticks.color = Chart.defaults.color;
        }
        if (chart.options?.scales?.y?.ticks) {
            chart.options.scales.y.ticks.color = Chart.defaults.color;
        }
        if (chart.options?.scales?.y?.grid) {
            chart.options.scales.y.grid.color = Chart.defaults.borderColor;
        }
        if (chart.options?.scales?.x?.grid && chart.options.scales.x.grid.display !== false) {
            chart.options.scales.x.grid.color = Chart.defaults.borderColor;
        }
        if (chart.options?.plugins?.legend?.labels) {
            chart.options.plugins.legend.labels.color = Chart.defaults.color;
        }
        if (chart.config?.type === 'doughnut' && chart.data?.datasets?.[0]) {
            chart.data.datasets[0].borderColor = isDark ? '#0f172a' : '#ffffff';
        }
        if (chart.canvas?.id === 'predictionChart' && chart.data?.datasets?.[0]) {
            const actualColor = isDark ? '#f8fafc' : '#0f172a';
            chart.data.datasets[0].borderColor = actualColor;
            chart.data.datasets[0].backgroundColor = actualColor;
        }
        chart.update('none');
    });
};

window.syncChartDefaults();

window.toggleTheme = () => {
    const isDark = document.documentElement.classList.toggle('dark');
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
    window.syncChartDefaults();
    window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark: isDark } }));
    return isDark;
};

Alpine.start();
