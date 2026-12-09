{{--
    Theme: first thing in <head>, before any stylesheet, so the saved theme is
    set before the page paints (no flash of the wrong theme).
    Light is the default; dark only when the user chose it (localStorage).
--}}
<script>
    (function () {
        var theme = 'light';
        try {
            if (localStorage.getItem('hris-theme') === 'dark') {
                theme = 'dark';
            }
        } catch (e) {}
        document.documentElement.setAttribute('data-theme', theme);
    })();
</script>
