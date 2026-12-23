// runs in the head, so the colors don't flash
(function () {
    var root = document.documentElement;
    var css = document.getElementById('dark-css');
    var saved = null;

    function set(theme) {
        root.dataset.theme = theme;
        css.media = theme === 'dark' ? 'all' : 'not all';
    }

    try {
        saved = localStorage.getItem('npp-theme');
    } catch (e) {}
    set(saved || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'));

    document.addEventListener('DOMContentLoaded', function () {
        var button = document.getElementById('theme-toggle');

        function label() {
            var dark = root.dataset.theme === 'dark';
            button.title = dark ? 'Light mode' : 'Dark mode';
            button.setAttribute('aria-label', button.title);
            var icon = button.querySelector('img');
            icon.src = icon.src.replace(/[a-z]+\.svg$/, dark ? 'bright.svg' : 'moon.svg');
        }

        label();
        button.addEventListener('click', function () {
            set(root.dataset.theme === 'dark' ? 'light' : 'dark');
            try {
                localStorage.setItem('npp-theme', root.dataset.theme);
            } catch (e) {}
            label();
            document.dispatchEvent(new Event('themechange'));
        });
    });
})();
