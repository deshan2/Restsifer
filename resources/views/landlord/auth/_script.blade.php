<script>
(function () {
    document.querySelectorAll('[data-lauth-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-lauth-toggle'));
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        });
    });

    var pw = document.querySelector('[data-lauth-strength]');
    var bar = document.querySelector('.lauth-strength');
    var label = document.querySelector('.lauth-strength-label');
    if (pw && bar) {
        var words = ['Too short', 'Weak', 'Fair', 'Good', 'Strong'];
        pw.addEventListener('input', function () {
            var v = pw.value, s = 0;
            if (v.length >= 8) s++;
            if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++;
            if (/\d/.test(v)) s++;
            if (/[^A-Za-z0-9]/.test(v)) s++;
            if (!v) { bar.removeAttribute('data-level'); if (label) label.textContent = ''; return; }
            bar.setAttribute('data-level', s);
            if (label) label.textContent = words[s];
        });
    }

    document.querySelectorAll('.lauth-form').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('.lauth-submit');
            if (btn) { btn.disabled = true; btn.querySelector('span').textContent = 'Please wait...'; }
        });
    });
})();
</script>