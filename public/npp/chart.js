(function () {
    var DAY = 864e5;
    var element = document.getElementById('chart');
    var note = document.getElementById('note');
    var view = element.dataset.view;
    var series = JSON.parse(element.dataset.series);
    var charts = [];
    // apexcharts hides these two on touch screens, but leaves a hole
    var touch = 'ontouchstart' in window;
    var phone = matchMedia('(max-width: 40rem)');

    function color(name) {
        return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    }

    // don't draw a line through weeks without data
    function addGaps(data) {
        var result = [];
        data.forEach(function (point, i) {
            var last = i && Date.parse(data[i - 1].x);
            if (last && Date.parse(point.x) - last > 7 * DAY) {
                result.push({ x: new Date(last + DAY).toISOString().slice(0, 10), y: null });
            }
            result.push(point);
        });
        return result;
    }

    // average of the day and the 6 days before it, if most of them have data
    function average(data) {
        return data.map(function (point, i) {
            var days = data.slice(Math.max(0, i - 6), i + 1).filter(function (other) {
                return Date.parse(point.x) - Date.parse(other.x) < 7 * DAY;
            });
            var sum = days.reduce(function (total, day) {
                return total + Number(day.y);
            }, 0);
            return { x: point.x, y: days.length < 4 ? null : Math.round(sum / days.length) };
        });
    }

    function max(data) {
        return Math.max.apply(null, data.map(function (point) {
            return Number(point.y);
        }));
    }

    function monthName(date) {
        return new Date(date).toLocaleString('en', { month: 'short', year: 'numeric', timeZone: 'UTC' });
    }

    function shortMonth(date) {
        return monthName(date).replace(/ 20/, " '");
    }

    function dayName(date, year) {
        return new Date(date).toLocaleString('en-GB', {
            day: 'numeric',
            month: 'short',
            year: year ? 'numeric' : undefined,
            timeZone: 'UTC'
        }).replace('Sept', 'Sep');
    }

    // apexcharts shows few dates for long periods, and too many on a phone for short ones.
    // for these use dates with the same space between them
    function dateAxis(range, small) {
        var days = (range[1] - range[0]) / DAY;
        if (days < 500 && !(small && days < 150)) {
            return {
                type: 'datetime',
                min: range[0],
                max: range[1],
                // short names, so more of them fit
                labels: { datetimeFormatter: small ? { year: 'yyyy', month: 'MMM', day: 'd MMM' } : {} }
            };
        }
        var fit = Math.floor((element.clientWidth - 80) / (small ? 48 : 80));
        return {
            type: 'numeric',
            min: range[0],
            max: range[1],
            tickAmount: Math.max(2, Math.min(fit, 12, Math.floor(days))),
            labels: {
                rotate: 0,
                formatter: function (value) {
                    return days < 500 ? dayName(Number(value)) : shortMonth(Number(value));
                }
            }
        };
    }

    function monthNotes() {
        var now = new Date().toISOString().slice(0, 7);
        var texts = [];
        var many = series.length > 1;
        series.forEach(function (item) {
            var missing = item.data.filter(function (month) {
                var date = new Date(month.x);
                var days = new Date(Date.UTC(date.getUTCFullYear(), date.getUTCMonth() + 1, 0)).getUTCDate();
                return month.x.slice(0, 7) !== now && month.days < days;
            }).map(function (month) {
                return monthName(month.x);
            });
            if (missing.length) {
                texts.push((many ? item.label + ': some' : 'Some') + ' days are missing in ' + missing.join(', ') + '.');
            }
        });
        texts.unshift('This month is not over yet.');
        return texts.join(' ');
    }

    // one chart, or one below the other if the numbers are too far apart
    function panels() {
        if (series.length < 2) {
            return [series];
        }
        var a = max(series[0].data);
        var b = max(series[1].data);
        return Math.max(a, b) > 5 * Math.min(a, b) ? [[series[0]], [series[1]]] : [series];
    }

    function lines(items) {
        var result = [];
        items.forEach(function (item) {
            if (item.average) {
                if (series.length === 1) {
                    result.push({ name: 'Daily', data: addGaps(item.data), color: color('--border-color-base'), width: 1 });
                }
                result.push({
                    name: series.length === 1 ? '7-day average' : item.label + ', 7-day average',
                    data: addGaps(average(item.data)),
                    color: item.color,
                    width: 2.5
                });
            } else {
                result.push({ name: item.label, data: view === 'month' ? item.data : addGaps(item.data), color: item.color, width: 2 });
            }
        });
        return result;
    }

    function options(items, id, height, range) {
        var drawn = lines(items);
        var month = view === 'month';
        // names of all months don't fit on a small screen
        var months = items[0].data.map(function (point) { return point.x; });
        var small = phone.matches;
        var year = months.length > 13;
        var step = Math.ceil(months.length * (small ? (year ? 44 : 26) : 65) / Math.max(200, element.clientWidth - 80));
        return {
            chart: {
                id: id,
                group: 'npp',
                type: month ? 'bar' : 'line',
                height: height,
                background: 'transparent',
                foreColor: color('--color-subtle'),
                fontFamily: 'inherit',
                animations: { enabled: false },
                // on a phone they take too much space, and zooming gets in the way of scrolling
                toolbar: { show: !small, tools: { zoom: !touch, pan: !touch } },
                zoom: { enabled: !small }
            },
            theme: { mode: document.documentElement.dataset.theme },
            colors: drawn.map(function (line) { return line.color; }),
            stroke: { width: month ? 0 : drawn.map(function (line) { return line.width; }) },
            dataLabels: { enabled: false },
            grid: {
                borderColor: color('--border-color-subtle'),
                padding: small ? { left: 12, right: 14 } : {},
                xaxis: { lines: { show: !month } }
            },
            legend: { show: false },
            series: drawn.map(function (line) {
                return {
                    name: line.name,
                    data: month ? line.data : line.data.map(function (point) {
                        return { x: Date.parse(point.x), y: point.y };
                    })
                };
            }),
            xaxis: month
                ? {
                    type: 'category',
                    labels: {
                        rotate: 0,
                        formatter: function (value) {
                            return months.indexOf(value) % step ? '' : (small ? shortMonth(value).slice(0, year ? undefined : 3) : monthName(value));
                        }
                    }
                }
                : dateAxis(range, small),
            yaxis: {
                min: month ? 0 : undefined,
                forceNiceScale: month,
                labels: {
                    minWidth: small ? 36 : 50,
                    formatter: function (value) {
                        return value === null || value === undefined ? '' : Math.round(value).toLocaleString('en');
                    }
                }
            },
            tooltip: month ? {
                shared: true,
                intersect: false,
                x: {
                    formatter: function (value, info) {
                        return monthName(months[info.dataPointIndex]);
                    }
                }
            } : {
                shared: true,
                x: {
                    formatter: function (value) {
                        return dayName(value, true);
                    }
                }
            }
        };
    }

    // the one of apexcharts goes under the zoom buttons if the names are long
    function legend(drawn) {
        var list = document.createElement('ul');
        list.className = 'npp-legend';
        drawn.forEach(function (line) {
            var item = document.createElement('li');
            var mark = document.createElement('span');
            mark.style.background = line.color;
            item.append(mark, line.name);
            list.appendChild(item);
        });
        return list;
    }

    function draw() {
        var parts = panels();
        var dates = [];
        charts.forEach(function (chart) {
            chart.destroy();
        });
        element.textContent = '';
        series.forEach(function (item, i) {
            item.color = color(i ? '--color-warning' : '--color-progressive');
            item.data.forEach(function (point) {
                dates.push(Date.parse(point.x));
            });
        });
        var range = [Math.min.apply(null, dates), Math.max.apply(null, dates)];
        charts = parts.map(function (items, i) {
            var box = document.createElement('div');
            if (parts.length > 1) {
                var title = document.createElement('p');
                title.className = 'npp-panel-title';
                title.textContent = items[0].label;
                element.appendChild(title);
            } else if (lines(items).length > 1) {
                element.appendChild(legend(lines(items)));
            }
            element.appendChild(box);
            var chart = new ApexCharts(box, options(items, 'npp' + i, phone.matches ? (parts.length > 1 ? 220 : 300) : (parts.length > 1 ? 260 : 420), range));
            chart.render();
            return chart;
        });
    }

    ['with', 'type'].forEach(function (id) {
        document.getElementById(id).addEventListener('change', function () {
            this.form.submit();
        });
    });

    Promise.all(series.map(function (item) {
        return fetch(item.url).then(function (response) {
            if (!response.ok) {
                throw new Error(response.status);
            }
            return response.json();
        }).then(function (data) {
            item.data = data;
        });
    })).then(function () {
        var empty = series.filter(function (item) { return !item.data.length; });
        series = series.filter(function (item) { return item.data.length; });
        if (!series.length) {
            element.textContent = 'No data for this period.';
            return;
        }
        var text = empty.map(function (item) { return 'No data for ' + item.label + ' in this period.'; });
        if (view === 'month') {
            // a month in the middle can be missing in one of them, the bars need the same months
            var months = {};
            series.forEach(function (item) {
                item.data.forEach(function (month) { months[month.x] = true; });
            });
            text.push(monthNotes());
            series.forEach(function (item) {
                var known = {};
                item.data.forEach(function (month) { known[month.x] = month; });
                item.data = Object.keys(months).sort().map(function (x) { return known[x] || { x: x, y: null }; });
            });
        }
        note.textContent = text.join(' ');
        note.hidden = !text.length;
        draw();
        document.addEventListener('themechange', draw);
        phone.addEventListener('change', draw);
    }).catch(function () {
        element.textContent = 'Could not load the data. Please try again in a few minutes.';
    });
})();
