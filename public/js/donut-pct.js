/* Plugin kecil untuk Chart.js: tampilkan persentase langsung di irisan donut
   dan di legenda, sehingga tidak perlu hover. Dipakai: plugins: [DonutPct] */
(function () {
    function pct(ds, i) {
        var total = ds.data.reduce(function (a, b) { return a + (+b || 0); }, 0);
        return total ? (ds.data[i] / total * 100) : 0;
    }
    window.DonutPct = {
        id: 'donutPct',
        afterDatasetsDraw: function (chart) {
            var ctx = chart.ctx, meta = chart.getDatasetMeta(0), ds = chart.data.datasets[0];
            ctx.save();
            ctx.font = '600 12px system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            meta.data.forEach(function (arc, i) {
                var p = pct(ds, i);
                if (p < 4 || arc.hidden) return;           // irisan terlalu kecil: cukup di legenda
                var pos = arc.tooltipPosition();
                ctx.lineWidth = 3;
                ctx.strokeStyle = 'rgba(0,0,0,.35)';
                ctx.fillStyle = '#fff';
                var t = p.toFixed(p < 10 ? 1 : 0) + '%';
                ctx.strokeText(t, pos.x, pos.y);
                ctx.fillText(t, pos.x, pos.y);
            });
            ctx.restore();
        }
    };
    /* legenda berisi "Label · 42%" */
    window.donutLegendLabels = function (chart) {
        var ds = chart.data.datasets[0];
        return chart.data.labels.map(function (l, i) {
            return { text: l + ' · ' + pct(ds, i).toFixed(1) + '%', fillStyle: ds.backgroundColor[i],
                     strokeStyle: ds.backgroundColor[i], hidden: !chart.getDataVisibility(i), index: i };
        });
    };
})();
