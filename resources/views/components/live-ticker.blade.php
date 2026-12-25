<script>
(function () {
    const WEATHER_CACHE_KEY = 'ae_weather_loc_v1';

    function weatherIcon(code) {
        if (code === 0) return '☀️';
        if (code <= 3) return '⛅';
        if (code <= 48) return '🌫️';
        if (code <= 67) return '🌧️';
        if (code <= 77) return '❄️';
        if (code <= 82) return '🌦️';
        return '⛈️';
    }

    async function fetchWeatherForCoords(lat, lon, city) {
        try {
            const res = await fetch(`https://api.open-meteo.com/v1/forecast?latitude=${lat}&longitude=${lon}&current=temperature_2m,weather_code`);
            const data = await res.json();
            const temp = Math.round(data?.current?.temperature_2m);
            const code = Number(data?.current?.weather_code ?? 0);
            if (!Number.isNaN(temp)) {
                document.getElementById('weather-icon').textContent = weatherIcon(code);
                document.getElementById('weather-city').textContent = city || 'Local';
                document.getElementById('weather-temp').textContent = `${temp}°C`;
                document.getElementById('weather-skeleton')?.classList.add('hidden');
                document.getElementById('weather-content')?.classList.remove('hidden');
                document.getElementById('weather-content')?.classList.add('flex');
            }
        } catch (e) {
            document.getElementById('weather-skeleton')?.classList.add('hidden');
            document.getElementById('weather-content')?.classList.remove('hidden');
            document.getElementById('weather-content')?.classList.add('flex');
        }
    }

    async function resolveIpLocation() {
        try {
            const res = await fetch('https://ipwho.is/');
            const data = await res.json();
            if (data && data.success !== false && data.latitude && data.longitude) {
                const loc = { lat: data.latitude, lon: data.longitude, city: data.city || 'New Delhi' };
                localStorage.setItem(WEATHER_CACHE_KEY, JSON.stringify(loc));
                return loc;
            }
        } catch (e) {}
        return { lat: 28.6139, lon: 77.2090, city: 'New Delhi' };
    }

    async function loadWeather() {
        const cached = localStorage.getItem(WEATHER_CACHE_KEY);
        if (cached) {
            try {
                const loc = JSON.parse(cached);
                if (loc.lat && loc.lon) {
                    await fetchWeatherForCoords(loc.lat, loc.lon, loc.city);
                    return;
                }
            } catch (e) {}
        }

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                async (pos) => {
                    const lat = pos.coords.latitude;
                    const lon = pos.coords.longitude;
                    let city = 'Local';
                    try {
                        const geo = await fetch(`https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=${lat}&longitude=${lon}&localityLanguage=en`);
                        const geoData = await geo.json();
                        city = geoData.city || geoData.locality || geoData.principalSubdivision || 'Local';
                    } catch (e) {}
                    localStorage.setItem(WEATHER_CACHE_KEY, JSON.stringify({ lat, lon, city }));
                    await fetchWeatherForCoords(lat, lon, city);
                },
                async () => {
                    const loc = await resolveIpLocation();
                    await fetchWeatherForCoords(loc.lat, loc.lon, loc.city);
                },
                { timeout: 5000 }
            );
        } else {
            const loc = await resolveIpLocation();
            await fetchWeatherForCoords(loc.lat, loc.lon, loc.city);
        }
    }

    function renderIndex(valId, chgId, price, changePct) {
        const valEl = document.getElementById(valId);
        const chgEl = document.getElementById(chgId);
        if (!valEl || !chgEl) return;
        valEl.textContent = Number(price).toLocaleString('en-IN', { maximumFractionDigits: 2 });
        const pct = Number(changePct);
        const positive = pct >= 0;
        chgEl.textContent = `${positive ? '▲' : '▼'} ${Math.abs(pct).toFixed(2)}%`;
        chgEl.className = `font-semibold ${positive ? 'text-emerald-700' : 'text-[#b91c1c]'}`;
    }

    async function loadMarkets() {
        try {
            const res = await fetch('{{ route('api.market-ticker') }}');
            const data = await res.json();
            if (data?.sensex) renderIndex('sensex-val', 'sensex-chg', data.sensex.price, data.sensex.changePct);
            if (data?.nifty) renderIndex('nifty-val', 'nifty-chg', data.nifty.price, data.nifty.changePct);
        } catch (e) {
            renderIndex('sensex-val', 'sensex-chg', 78472.87, 0.34);
            renderIndex('nifty-val', 'nifty-chg', 23727.65, 0.28);
        }
    }

    async function loadForex() {
        try {
            const res = await fetch('https://open.er-api.com/v6/latest/USD');
            const data = await res.json();
            const inr = data?.rates?.INR;
            if (inr) {
                document.getElementById('usd-inr-val').textContent = `= ₹${Number(inr).toFixed(2)}`;
                return;
            }
        } catch (e) {}
        document.getElementById('usd-inr-val').textContent = '= ₹85.20';
    }

    function refreshAll() {
        loadWeather();
        loadMarkets();
        loadForex();
    }

    refreshAll();
    setInterval(refreshAll, 60000);
})();
</script>
