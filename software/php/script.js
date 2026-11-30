/*
 * Dashboard: klok, live metingen, dagstatistiek, 24-uursgrafiek en buitenweer.
 * Elke bron heeft een eigen ververs-ritme; fouten laten de vorige waarde staan.
 */
let config = { co2_good_max: 800, co2_warning_max: 1200, refresh_interval: 5 };
let refreshTimer;
let history24h = [];
let trendChart = null;
let trendMetric = "co2";

const $ = id => document.getElementById(id);

// ================= Klok =================

const dateFormat = new Intl.DateTimeFormat("nl-BE", { weekday: "long", day: "numeric", month: "long" });

function greeting(hour)
{
    if (hour < 6) return "Goedenacht";
    if (hour < 12) return "Goedemorgen";
    if (hour < 18) return "Goedemiddag";
    return "Goedenavond";
}

function tickClock()
{
    const now = new Date();
    const pad = value => String(value).padStart(2, "0");

    $("clockHours").textContent = pad(now.getHours());
    $("clockMinutes").textContent = pad(now.getMinutes());
    $("clockSeconds").textContent = pad(now.getSeconds());
    $("clockDate").textContent = dateFormat.format(now);
    $("clockGreeting").textContent = greeting(now.getHours());

    // Volgende tik precies op de seconde, zodat de klok niet verloopt.
    setTimeout(tickClock, 1000 - now.getMilliseconds());
}

// ================= Hulpfuncties =================

// Telt een getal vloeiend naar de nieuwe waarde en laat het kort oplichten.
function setNumber(element, value, decimals = 0)
{
    if (value === null || value === undefined || Number.isNaN(Number(value)))
    {
        element.textContent = "--";
        element.dataset.value = "";
        return;
    }

    const target = Number(value);
    const start = element.dataset.value === "" || element.dataset.value === undefined
        ? target
        : Number(element.dataset.value);
    element.dataset.value = String(target);

    if (start === target)
    {
        element.textContent = target.toFixed(decimals);
        return;
    }

    element.classList.remove("changed");
    void element.offsetWidth;   // animatie opnieuw starten
    element.classList.add("changed");

    const begin = performance.now();
    const duration = 600;

    function frame(now)
    {
        const progress = Math.min((now - begin) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        element.textContent = (start + (target - start) * eased).toFixed(decimals);

        if (progress < 1)
        {
            requestAnimationFrame(frame);
        }
    }

    requestAnimationFrame(frame);
}

const TREND_ARROWS = { "-1": "↓", "0": "→", "1": "↑" };

function setTrend(id, trend)
{
    const element = $(id);
    element.textContent = TREND_ARROWS[trend] ?? "";
    element.title = trend === null || trend === undefined ? "" : "Trend t.o.v. 30 minuten geleden";
}

async function getJson(url, options)
{
    const response = await fetch(url, options);

    if (!response.ok)
    {
        throw new Error(`${url}: HTTP ${response.status}`);
    }

    return response.json();
}

// ================= Luchtkwaliteit =================

// Vijf niveaus. "Goed" en "matig" volgen de CO₂-grenzen uit de instellingen;
// de andere grenzen liggen op vaste afstand daarvan.
function airLevel(co2)
{
    const good = Number(config.co2_good_max);
    const warning = Number(config.co2_warning_max);

    if (co2 < Math.min(600, good)) return { key: "excellent", index: 0, label: "Uitstekend", advice: "De lucht is fris." };
    if (co2 < good) return { key: "good", index: 1, label: "Goed", advice: "Geen actie nodig." };
    if (co2 < warning) return { key: "moderate", index: 2, label: "Matig", advice: "Ventileren wordt aanbevolen." };
    if (co2 < warning + 400) return { key: "poor", index: 3, label: "Slecht", advice: "Zet een raam open." };
    return { key: "danger", index: 4, label: "Ongezond", advice: "Ventileer nu meteen." };
}

function renderAir(co2, spike)
{
    const label = $("aqLabel");
    const scale = [...$("aqScale").children];

    if (co2 === null || co2 === undefined)
    {
        label.textContent = "Wachten op meting";
        $("aqAdvice").textContent = "";
        $("aqArc").style.strokeDashoffset = 75;
        scale.forEach(segment => segment.classList.remove("active"));
        return;
    }

    const level = airLevel(Number(co2));
    const changed = document.body.dataset.air !== level.key;
    document.body.dataset.air = level.key;

    if (changed && trendChart)
    {
        renderTrend();   // grafiek in de nieuwe accentkleur
    }
    label.textContent = level.label;
    $("aqAdvice").textContent = level.advice;
    $("aqAlert").hidden = !spike;

    // Boog: 400 ppm (buitenlucht) = leeg, 2000 ppm = vol. 75 = lengte van de boog.
    const fraction = Math.min(Math.max((Number(co2) - 400) / 1600, 0.02), 1);
    $("aqArc").style.strokeDashoffset = 75 * (1 - fraction);

    scale.forEach((segment, index) => segment.classList.toggle("active", index === level.index));
}

// ================= Live meting =================

function timeAgo(seconds)
{
    if (seconds < 60) return `${seconds} s geleden`;
    if (seconds < 3600) return `${Math.round(seconds / 60)} min geleden`;
    if (seconds < 86400) return `${Math.round(seconds / 3600)} uur geleden`;
    return `${Math.round(seconds / 86400)} dagen geleden`;
}

async function updateLatest()
{
    try
    {
        const data = await getJson("data/latest.php", { cache: "no-store" });

        setNumber($("co2"), data.co2);
        setNumber($("temperature"), data.temperature, 1);
        setNumber($("humidity"), data.humidity, 0);
        setNumber($("pressure"), data.pressure, 0);
        setTrend("co2Trend", data.co2_trend);
        setTrend("temperatureTrend", data.temperature_trend);
        setTrend("humidityTrend", data.humidity_trend);
        setTrend("pressureTrend", data.pressure_trend);
        renderAir(data.co2, data.co2_spike);

        // Licht: ruwe ADC 0–4095, hoger = helderder.
        if (data.light === null || data.light === undefined)
        {
            setNumber($("lightPercent"), null);
            $("lightBar").style.width = "0";
            $("lightLabel").textContent = "Sensorwaarde --";
        }
        else
        {
            const percent = Math.round(Number(data.light) / 4095 * 100);
            setNumber($("lightPercent"), percent);
            $("lightBar").style.width = `${percent}%`;
            $("lightLabel").textContent = `Sensorwaarde ${data.light} / 4095`;
        }

        const present = data.presence === null || data.presence === undefined
            ? null
            : Number(data.presence) === 1;
        $("presence").textContent = present === null
            ? "Aanwezigheid onbekend"
            : present ? "Iemand aanwezig" : "Niemand aanwezig";
        $("presenceDot").className = present === null ? "dot" : present ? "dot on" : "dot";

        const status = data.device_status ?? "unknown";
        $("deviceStatus").textContent = { online: "Online", offline: "Offline" }[status] ?? "Onbekend";
        $("deviceDot").className = status === "online" ? "dot on" : status === "offline" ? "dot off" : "dot";
        $("lastUpdate").textContent = data.seconds_since_update === null
            ? "Nog geen meting ontvangen"
            : `Laatste meting ${timeAgo(data.seconds_since_update)}`;
    }
    catch (error)
    {
        console.error(error);
        $("deviceStatus").textContent = "Geen verbinding";
        $("deviceDot").className = "dot off";
    }
}

// ================= 24 uur: statistiek en grafiek =================

const TREND_SERIES = {
    co2: { label: "CO₂ (ppm)", decimals: 0 },
    temperature: { label: "Temperatuur (°C)", decimals: 1 },
    humidity: { label: "Vochtigheid (%)", decimals: 0 }
};

function renderStats()
{
    const rows = history24h;

    if (!rows.length)
    {
        ["statCleanAir", "statCo2Peak", "statTempRange", "statPresence"]
            .forEach(id => { $(id).textContent = "--"; });
        return;
    }

    const co2 = rows.map(row => Number(row.co2));
    const temps = rows.map(row => Number(row.temperature));
    const clean = co2.filter(value => value < Number(config.co2_good_max)).length;
    const present = rows.filter(row => Number(row.presence) === 1).length;

    $("statCleanAir").textContent = `${Math.round(clean / rows.length * 100)}%`;
    $("statCo2Peak").textContent = Math.round(Math.max(...co2));
    $("statTempRange").textContent = `${Math.min(...temps).toFixed(1)}–${Math.max(...temps).toFixed(1)}°`;
    $("statPresence").textContent = `${Math.round(present / rows.length * 100)}%`;
}

function renderTrend()
{
    if (typeof Chart === "undefined")
    {
        return;   // Chart.js niet geladen (offline CDN): rest van het dashboard werkt door.
    }

    const series = TREND_SERIES[trendMetric];
    // Vaste hexkleur van het huidige niveau (niet --aq zelf: die zit mogelijk midden in een overgang).
    const accent = getComputedStyle(document.documentElement)
        .getPropertyValue(`--aq-${document.body.dataset.air}`).trim() || "#22d3ee";
    const muted = "rgba(226, 232, 250, 0.45)";
    const canvas = $("trendChart");
    const gradient = canvas.getContext("2d").createLinearGradient(0, 0, 0, canvas.clientHeight || 220);
    gradient.addColorStop(0, `${accent}4d`);   // hex + alpha 0x4d = 30%
    gradient.addColorStop(1, `${accent}00`);

    const data = {
        labels: history24h.map(row => String(row.timestamp).slice(11, 16)),
        datasets: [{
            label: series.label,
            data: history24h.map(row => Number(row[trendMetric])),
            borderColor: accent,
            backgroundColor: gradient,
            borderWidth: 2,
            fill: true,
            tension: 0.35,
            cubicInterpolationMode: "monotone",
            pointRadius: 0,
            pointHoverRadius: 4,
            pointHitRadius: 10
        }]
    };

    if (trendChart)
    {
        trendChart.data = data;
        trendChart.update();
        return;
    }

    Chart.defaults.font.family = "Inter, -apple-system, 'Segoe UI', sans-serif";

    trendChart = new Chart(canvas, {
        type: "line",
        data,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 250 },
            interaction: { intersect: false, mode: "index" },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: "rgba(14, 20, 38, 0.92)",
                    borderColor: "rgba(255, 255, 255, 0.1)",
                    borderWidth: 1,
                    padding: 10,
                    displayColors: false,
                    callbacks: {
                        label: item => `${item.parsed.y.toFixed(TREND_SERIES[trendMetric].decimals)} ${TREND_SERIES[trendMetric].label.match(/\((.+)\)/)[1]}`
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: { color: muted, maxTicksLimit: 6, maxRotation: 0 }
                },
                y: {
                    grid: { color: "rgba(255, 255, 255, 0.05)" },
                    border: { display: false },
                    ticks: { color: muted, maxTicksLimit: 4 }
                }
            }
        }
    });
}

async function updateHistory()
{
    try
    {
        history24h = await getJson("data/history.php?range=day", { cache: "no-store" });
    }
    catch (error)
    {
        console.error(error);
    }

    renderStats();
    renderTrend();
}

document.querySelectorAll(".segmented button").forEach(button =>
{
    button.addEventListener("click", () =>
    {
        trendMetric = button.dataset.metric;
        document.querySelectorAll(".segmented button").forEach(other =>
            other.setAttribute("aria-pressed", String(other === button))
        );
        renderTrend();
    });
});

// ================= Buitenweer (Open-Meteo, geen sleutel nodig) =================

const WEATHER_CODES = [
    [0, "Helder"], [1, "Overwegend helder"], [2, "Half bewolkt"], [3, "Bewolkt"],
    [48, "Mist"], [57, "Motregen"], [67, "Regen"], [77, "Sneeuw"],
    [82, "Regenbuien"], [86, "Sneeuwbuien"], [99, "Onweer"]
];

function weatherText(code)
{
    const match = WEATHER_CODES.find(([max]) => code <= max);
    return match ? match[1] : "--";
}

async function updateWeather()
{
    try
    {
        const data = await getJson(
            "https://api.open-meteo.com/v1/forecast?latitude=50.93&longitude=5.34"
            + "&current=temperature_2m,weather_code,wind_speed_10m"
            + "&hourly=precipitation_probability&forecast_hours=12&timezone=Europe%2FBrussels"
        );

        setNumber($("outdoorTemperature"), data.current?.temperature_2m, 1);
        $("weatherDesc").textContent = weatherText(data.current?.weather_code);
        $("weatherWind").textContent = typeof data.current?.wind_speed_10m === "number"
            ? `Wind ${Math.round(data.current.wind_speed_10m)} km/u`
            : "";

        const hours = data.hourly?.time ?? [];
        const chances = data.hourly?.precipitation_probability ?? [];
        const forecast = $("forecast");
        forecast.replaceChildren(...hours.slice(0, 12).map((time, index) =>
        {
            const bar = document.createElement("div");
            bar.className = "forecast-bar";
            bar.title = `${time.slice(11, 16)}: ${chances[index] ?? 0}% kans op neerslag`;

            const fill = document.createElement("span");
            fill.style.height = `${Math.max(chances[index] ?? 0, 3)}%`;

            const label = document.createElement("small");
            label.textContent = index % 3 === 0 ? time.slice(11, 13) : "";

            bar.append(fill, label);
            return bar;
        }));

        const peak = Math.max(0, ...chances.slice(0, 12).map(Number));
        $("forecastCaption").textContent = peak < 20
            ? "Droog de komende 12 uur"
            : `Tot ${peak}% kans op neerslag komende 12 uur`;
    }
    catch (error)
    {
        console.error(error);
        $("weatherDesc").textContent = "Weer niet beschikbaar";
    }
}

// ================= Ophalen en verversen =================

async function loadConfig()
{
    try
    {
        config = { ...config, ...await getJson("settings/get_config.php", { cache: "no-store" }) };
    }
    catch (error)
    {
        console.error(error);
    }
}

function scheduleRefresh()
{
    const seconds = Math.min(Math.max(Number(config.refresh_interval) || 5, 1), 300);

    clearTimeout(refreshTimer);
    refreshTimer = setTimeout(async () =>
    {
        await loadConfig();
        await updateLatest();
        scheduleRefresh();
    }, seconds * 1000);
}

tickClock();
updateWeather();
setInterval(updateWeather, 10 * 60 * 1000);

(async () =>
{
    await loadConfig();
    await updateLatest();
    await updateHistory();
    setInterval(updateHistory, 5 * 60 * 1000);
    scheduleRefresh();
})();
