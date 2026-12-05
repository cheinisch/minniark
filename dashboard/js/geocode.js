// Fills in missing photo countries in the background; they show up in the menu on the next page load
window.addEventListener('load', async () => {
    for (let batch = 0; batch < 20; batch++) {
        const response = await fetch('backend_api/geocode_countries.php', { method: 'POST' });
        if (!response.ok) return;
        const result = await response.json();
        if (!result.remaining) return;
    }
});
