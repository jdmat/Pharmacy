// Adds a search box to long tables
document.querySelectorAll('.table-wrap').forEach(wrap => {
    const rows = [...wrap.querySelectorAll('tr')].slice(1);
    if (rows.length < 6 || wrap.closest('form')) return;
    const box = document.createElement('input');
    box.type = 'search'; box.placeholder = 'Search this table...'; box.className = 'table-search';
    box.oninput = () => rows.forEach(r => r.hidden = !r.textContent.toLowerCase().includes(box.value.toLowerCase()));
    wrap.before(box);
});

// Dark mode, remembered in this browser
const themeButton = document.getElementById('theme');
const themeLabel = () => themeButton.querySelector('span').textContent =
    document.documentElement.classList.contains('dark') ? 'Light mode' : 'Dark mode';
themeButton.onclick = () => {
    const dark = document.documentElement.classList.toggle('dark');
    try { localStorage.setItem('pf_theme', dark ? 'dark' : 'light'); } catch (e) {}
    themeLabel();
};
themeLabel();
