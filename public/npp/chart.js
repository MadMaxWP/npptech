(function () {
    var element = document.getElementById('chart');
    var chart = null;
    var points = null;

    function color(name) {
        return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    }

    // don't draw a line through weeks without data
    function addGaps(data) {
        var result = [];
        data.forEach(function (point, i) {
            var last = i && Date.parse(data[i - 1].x);
            if (last && Date.parse(point.x) - last > 7 * 864e5) {
                result.push({ x: new Date(last + 864e5).toISOString().slice(0, 10), y: null });
            }
            result.push(point);
        });
        return result;
    }

    function draw() {
        if (chart) {
            chart.destroy();
        }
        element.textContent = '';
        chart = new ApexCharts(element, {
            chart: {
                type: 'line',
                height: 420,
                background: 'transparent',
                foreColor: color('--color-subtle'),
                fontFamily: 'inherit',
                animations: { enabled: false }
            },
            theme: { mode: document.documentElement.dataset.theme },
            colors: [color('--color-progressive')],
            stroke: { width: 2 },
            grid: { borderColor: color('--border-color-subtle') },
            series: [{ name: element.dataset.label, data: points }],
            xaxis: { type: 'datetime' },
            yaxis: {
                labels: {
                    formatter: function (value) {
                        return value === null ? '' : Math.round(value).toLocaleString('en');
                    }
                }
            },
            tooltip: { x: { format: 'd MMM yyyy' } }
        });
        chart.render();
    }

    fetch(element.dataset.url).then(function (response) {
        if (!response.ok) {
            throw new Error(response.status);
        }
        return response.json();
    }).then(function (data) {
        if (!data.length) {
            element.textContent = 'No data for this period.';
            return;
        }
        points = addGaps(data);
        draw();
        document.addEventListener('themechange', draw);
    }).catch(function () {
        element.textContent = 'Could not load the data. Please try again in a few minutes.';
    });
})();
