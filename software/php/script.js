let config = null;
let refreshTimer;

function formatTimestamp(timestamp)
{
    if (!timestamp)
    {
        return "--";
    }

    const value = String(timestamp);
    const dateTime = value.match(/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2}:\d{2})/);

    return dateTime
        ? `${dateTime[1]} ${dateTime[2]}`
        : value.replace(/\.\d+(?=Z|[+-]\d{2}(?::?\d{2})?$|$)/, "").replace("T", " ");
}

async function loadConfig()
{
    try
    {
        const response =
            await fetch(
                "settings/get_config.php",
                { cache: "no-store" }
            );

        if (!response.ok)
        {
            throw new Error("Instellingen ophalen mislukt");
        }

        config =
            await response.json();
    }
    catch(error)
    {
        console.log(error);
    }
}

async function updateData()
{
    try
    {
        const response =
            await fetch("data/latest.php");

        if (!response.ok)
        {
            throw new Error("Metingen ophalen mislukt");
        }

        const data =
            await response.json();

        const arrows = { "-1": " ↓", "0": " →", "1": " ↑" };
        for (const key of ["co2", "temperature", "humidity", "pressure"])
        {
            const element = document.getElementById(key);
            element.innerText = (data[key] ?? "--") + (arrows[data[`${key}_trend`]] ?? "");
            element.title = "Trend t.o.v. 30 minuten geleden";
        }
        document.getElementById("light")
            .innerText = data.light ?? "--";
        document.getElementById("presence")
            .innerText = data.presence === null || data.presence === undefined
                ? "--"
                : Number(data.presence) === 1 ? "Aanwezig" : "Afwezig";
        document.getElementById(
            "lastUpdate"
        ).innerText =
            formatTimestamp(data.timestamp);
        const deviceStatus = document.getElementById("deviceStatus");
        const status = data.device_status ?? "unknown";
        deviceStatus.innerText = status === "online"
            ? "Online"
            : status === "offline" ? "Offline" : "Onbekend";
        deviceStatus.className = `value device-status ${status}`;
        deviceStatus.title = data.seconds_since_update === null
            ? "Nog geen meting ontvangen"
            : `Laatste meting ${data.seconds_since_update} seconden geleden`;
        updateStatus(data.co2);
        if (data.co2_spike)
        {
            const status = document.getElementById("statusText");
            status.innerText += " - CO₂ stijgt snel!";
            status.className = "danger";
        }
    }
    catch(error)
    {
        console.log(error);
    }
}

function updateStatus(co2)
{
    const status =
        document.getElementById("statusText");

    if (co2 === null)
    {
        status.innerText = "Wachten op meting";
        status.className = "warning";
        return;
    }

    const thresholds = config ?? { co2_good_max: 800, co2_warning_max: 1200 };

    if(co2 < thresholds.co2_good_max)
    {
        status.innerText =
            "Uitstekende luchtkwaliteit";

        status.className =
            "good";
    }
    else if(co2 < thresholds.co2_warning_max)
    {
        status.innerText =
            "Ventilatie aanbevolen";

        status.className =
            "warning";
    }
    else
    {
        status.innerText =
            "Slechte luchtkwaliteit";

        status.className =
            "danger";
    }
}

// Externe API: buitentemperatuur in Hasselt (Open-Meteo, geen sleutel nodig).
async function updateOutdoorTemperature()
{
    const element = document.getElementById("outdoorTemperature");

    try
    {
        const response = await fetch(
            "https://api.open-meteo.com/v1/forecast?latitude=50.93&longitude=5.34&current=temperature_2m"
        );

        if (!response.ok)
        {
            throw new Error("Open-Meteo niet bereikbaar");
        }

        const data = await response.json();
        const temperature = data?.current?.temperature_2m;

        element.innerText = typeof temperature === "number"
            ? temperature.toFixed(1)
            : "--";
    }
    catch(error)
    {
        console.log(error);
        element.innerText = "--";
    }
}

(async () =>
{
    updateOutdoorTemperature();
    setInterval(updateOutdoorTemperature, 10 * 60 * 1000);

    await loadConfig();

    updateData();

    scheduleDashboardRefresh();
})();

function scheduleDashboardRefresh()
{
    const refreshSeconds = Number(config?.refresh_interval ?? 5);
    const delay = Math.min(Math.max(refreshSeconds, 1), 300) * 1000;

    clearTimeout(refreshTimer);
    refreshTimer = setTimeout(async () =>
    {
        await loadConfig();
        await updateData();
        scheduleDashboardRefresh();
    }, delay);
}