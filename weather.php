<section class="panel weather" aria-labelledby="weather-heading">
    <div class="panel-head">
        <h2 id="weather-heading">Current weather</h2>
        <p>Search for a city to see its current temperature.</p>
    </div>
    <form class="search weather-search" id="weather-form">
        <label class="sr-only" for="weather-city">City</label>
        <input id="weather-city" name="city" placeholder="Enter a city" minlength="2" maxlength="100" required>
        <button type="submit">Check weather</button>
    </form>
    <p class="weather-result" id="weather-result" role="status" aria-live="polite">Weather data provided by Open-Meteo.</p>
    <noscript><p class="weather-result">Enable JavaScript to check the weather.</p></noscript>
</section>
<script src="weather.js" defer></script>