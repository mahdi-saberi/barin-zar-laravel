(() => {
    const toggle = document.querySelector('#analytics-auto-refresh');
    if (!toggle) return;
    let timer;
    function change() {
        clearInterval(timer);
        try { sessionStorage.setItem('barin-analytics-refresh', toggle.checked ? '1' : '0'); } catch (_) {}
        if (toggle.checked) timer = setInterval(() => {
            if (!document.hidden) location.reload();
        }, 30000);
    }
    try { toggle.checked = sessionStorage.getItem('barin-analytics-refresh') === '1'; } catch (_) {}
    toggle.addEventListener('change', change);
    change();
})();
