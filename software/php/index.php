<?php

require_once __DIR__ . '/settings/web_auth.php';
require_once __DIR__ . '/settings/nav.php';
web_auth_require();
$webAuthCsrfToken = web_auth_csrf_token();
?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b1020">
    <title>Smart Air Clock</title>
    <link rel="stylesheet" href="stylesheet.css?v=<?= filemtime(__DIR__ . '/stylesheet.css'); ?>">
</head>

<body data-air="good">
    <?php render_nav('index.php', '', $webAuthCsrfToken); ?>

    <main class="page">
        <h1 class="sr-only">Dashboard</h1>

        <div class="dash">

            <section class="glass tile tile-clock" aria-label="Klok">
                <p class="eyebrow" id="clockGreeting">&nbsp;</p>
                <div>
                    <p class="clock-time num" aria-live="off">
                        <span id="clockHours">--</span><span class="clock-colon">:</span><span id="clockMinutes">--</span><span class="clock-seconds" id="clockSeconds">--</span>
                    </p>
                    <p class="clock-date" id="clockDate"></p>
                </div>
            </section>

            <section class="glass tile tile-aq" aria-labelledby="aqTitle">
                <div class="tile-head">
                    <h2 class="eyebrow" id="aqTitle">Luchtkwaliteit</h2>
                </div>

                <div class="aq-gauge">
                    <svg viewBox="0 0 120 120" aria-hidden="true">
                        <circle class="aq-track" cx="60" cy="60" r="50" pathLength="100" stroke-dasharray="75 100" />
                        <circle class="aq-arc" id="aqArc" cx="60" cy="60" r="50" pathLength="100" stroke-dasharray="75 100" stroke-dashoffset="75" />
                    </svg>
                    <div class="aq-readout">
                        <span class="aq-value num" id="co2">--</span>
                        <span class="aq-unit">ppm CO₂ <span id="co2Trend"></span></span>
                    </div>
                </div>

                <p class="aq-label" id="aqLabel" role="status">Wachten op meting</p>
                <p class="aq-advice" id="aqAdvice"></p>
                <p class="aq-alert" id="aqAlert" hidden>CO₂ stijgt snel. Zet een raam open.</p>

                <div aria-hidden="true">
                    <div class="aq-scale" id="aqScale">
                        <span style="color: var(--aq-excellent)"></span>
                        <span style="color: var(--aq-good)"></span>
                        <span style="color: var(--aq-moderate)"></span>
                        <span style="color: var(--aq-poor)"></span>
                        <span style="color: var(--aq-danger)"></span>
                    </div>
                    <div class="aq-scale-labels"><span>Uitstekend</span><span>Gevaarlijk</span></div>
                </div>
            </section>

            <section class="glass glass-lift tile tile-climate" aria-labelledby="climateTitle">
                <div class="tile-head">
                    <h2 class="eyebrow" id="climateTitle">Binnenklimaat</h2>
                </div>
                <div class="climate-main">
                    <div>
                        <div class="metric-xl num"><span id="temperature">--</span><span class="metric-unit">°C</span></div>
                        <div class="metric-label">Temperatuur <span class="trend" id="temperatureTrend"></span></div>
                    </div>
                    <div>
                        <div class="metric-lg num"><span id="humidity">--</span><span class="metric-unit">%</span></div>
                        <div class="metric-label">Vochtigheid <span class="trend" id="humidityTrend"></span></div>
                    </div>
                </div>
                <div class="climate-foot">
                    <span>Luchtdruk</span>
                    <span><span class="num" id="pressure">--</span> hPa <span class="trend" id="pressureTrend"></span></span>
                </div>
            </section>

            <section class="glass glass-lift tile tile-room" aria-labelledby="roomTitle">
                <div class="tile-head">
                    <h2 class="eyebrow" id="roomTitle">Licht</h2>
                </div>
                <div class="metric-lg num"><span id="lightPercent">--</span><span class="metric-unit">%</span></div>
                <div class="light-bar" aria-hidden="true"><span id="lightBar"></span></div>
                <div class="metric-label" id="lightLabel">Sensorwaarde --</div>

                <div class="presence">
                    <span class="dot" id="presenceDot"></span>
                    <span id="presence">Aanwezigheid onbekend</span>
                </div>
            </section>

            <section class="glass glass-lift tile tile-trend" aria-labelledby="trendTitle">
                <div class="tile-head">
                    <h2 class="eyebrow" id="trendTitle">Afgelopen 24 uur</h2>
                    <div class="segmented" role="group" aria-label="Grafiek kiezen">
                        <button type="button" data-metric="co2" aria-pressed="true">CO₂</button>
                        <button type="button" data-metric="temperature" aria-pressed="false">Temp.</button>
                        <button type="button" data-metric="humidity" aria-pressed="false">Vocht</button>
                    </div>
                </div>
                <div class="trend-chart">
                    <canvas id="trendChart" role="img" aria-label="Verloop van de afgelopen 24 uur"></canvas>
                </div>
            </section>

            <section class="glass glass-lift tile tile-weather" aria-labelledby="weatherTitle">
                <div class="tile-head">
                    <h2 class="eyebrow" id="weatherTitle">Buiten</h2>
                    <span class="trend">Open-Meteo</span>
                </div>
                <div class="weather-now">
                    <div class="metric-xl num"><span id="outdoorTemperature">--</span><span class="metric-unit">°C</span></div>
                    <div class="weather-desc">
                        <div id="weatherDesc">--</div>
                        <div class="trend" id="weatherWind"></div>
                    </div>
                </div>
                <div class="forecast" id="forecast" aria-hidden="true"></div>
                <p class="forecast-caption" id="forecastCaption">Neerslagkans komende 12 uur</p>
            </section>

            <section class="glass glass-lift tile tile-stats" aria-labelledby="statsTitle">
                <div class="tile-head">
                    <h2 class="eyebrow" id="statsTitle">Vandaag in cijfers</h2>
                    <span class="trend">laatste 24 uur</span>
                </div>
                <div class="stats">
                    <div>
                        <div class="stat-value num" id="statCleanAir">--</div>
                        <div class="stat-label">in gezonde lucht</div>
                    </div>
                    <div>
                        <div class="stat-value num" id="statCo2Peak">--</div>
                        <div class="stat-label">hoogste CO₂ (ppm)</div>
                    </div>
                    <div>
                        <div class="stat-value num" id="statTempRange">--</div>
                        <div class="stat-label">temperatuur min–max</div>
                    </div>
                    <div>
                        <div class="stat-value num" id="statPresence">--</div>
                        <div class="stat-label">iemand aanwezig</div>
                    </div>
                </div>
            </section>

            <section class="glass glass-lift tile tile-device" aria-labelledby="deviceTitle">
                <div class="tile-head">
                    <h2 class="eyebrow" id="deviceTitle">Apparaat</h2>
                </div>
                <div class="device-state">
                    <span class="dot" id="deviceDot"></span>
                    <span id="deviceStatus">Onbekend</span>
                </div>
                <p class="device-meta" id="lastUpdate">Nog geen meting ontvangen</p>
            </section>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script src="script.js?v=<?= filemtime(__DIR__ . '/script.js'); ?>"></script>
</body>

</html>
