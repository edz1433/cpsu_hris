{{-- Skeleton loaders: styles + helpers for lists that are filled by JavaScript. --}}
<link rel="stylesheet" href="{{ asset('template/dist/css/skeleton.css') }}?v={{ @filemtime(public_path('template/dist/css/skeleton.css')) }}">
<script>
    window.hrisSkeleton = {
        /**
         * Placeholder table rows. Rows carry "no-records" so list counters ignore them.
         * rows(10, 6, { person: 1 }) -> 6 rows of 10 cells, a photo + name in cell 1.
         */
        rows: function (cols, count, opts) {
            opts = opts || {};
            var widths = ['70%', '45%', '85%', '55%', '65%', '40%', '75%'];
            var html = '';
            for (var r = 0; r < (count || 6); r++) {
                html += '<tr class="sk-row no-records">';
                for (var c = 0; c < cols; c++) {
                    if (r === 0 && c === 0) {
                        html += '<td><span class="sr-only" role="status">Loading...</span><span class="sk sk-line" style="width:' + widths[0] + '"></span></td>';
                    } else if (c === opts.person) {
                        html += '<td><div class="sk-person"><span class="sk sk-circle"></span><div>'
                            + '<span class="sk sk-line" style="width:' + (60 + (r * 7) % 30) + '%"></span>'
                            + '<span class="sk sk-line is-tiny" style="width:40%"></span></div></div></td>';
                    } else {
                        html += '<td><span class="sk sk-line" style="width:' + widths[(r + c) % widths.length] + '"></span></td>';
                    }
                }
                html += '</tr>';
            }
            return html;
        }
    };
</script>
