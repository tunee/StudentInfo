(function () {
    const form = document.getElementById('weather-form');
    const city = document.getElementById('weather-city');
    const result = document.getElementById('weather-result');
    let requestNumber = 0;

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        const name = city.value.trim();
        const currentRequest = ++requestNumber;
        if (name.length < 2) {
            result.textContent = 'Enter at least two characters for the city.';
            return;
        }
        result.textContent = 'Checking weather...';
        try {
            const search = new URL('https://geocoding-api.open-meteo.com/v1/search');
            search.search = new URLSearchParams({ name: name, count: '1', language: 'en', format: 'json' });
            const locationResponse = await fetch(search);
            if (!locationResponse.ok) throw new Error('Location request failed');
            const locations = await locationResponse.json();
            if (currentRequest !== requestNumber) return;
            if (!locations.results || !locations.results.length) {
                result.textContent = 'No matching city found. Try another name.';
                return;
            }
            const location = locations.results[0];
            const forecast = new URL('https://api.open-meteo.com/v1/forecast');
            forecast.search = new URLSearchParams({ latitude: location.latitude, longitude: location.longitude, current: 'temperature_2m', timezone: 'auto' });
            const weatherResponse = await fetch(forecast);
            if (!weatherResponse.ok) throw new Error('Weather request failed');
            const weather = await weatherResponse.json();
            if (currentRequest !== requestNumber) return;
            if (!weather.current || typeof weather.current.temperature_2m !== 'number') throw new Error('Weather data unavailable');
            const place = [location.name, location.admin1, location.country].filter(Boolean).join(', ');
            result.textContent = place + ': ' + weather.current.temperature_2m + ' °C';
        } catch (error) {
            if (currentRequest === requestNumber) result.textContent = 'Weather is unavailable right now. Please try again.';
        }
    });
}());