-- Databaseschema voor de Smart Air Clock (PostgreSQL).
-- Eenmalig uitvoeren op een nieuwe database, bv.:
--   psql "$DATABASE_URL" -f software/php/schema.sql
-- Bestaande tabellen worden niet aangepast (IF NOT EXISTS).

CREATE TABLE IF NOT EXISTS measurements (
    id          BIGSERIAL PRIMARY KEY,
    temperature DOUBLE PRECISION NOT NULL,   -- °C
    humidity    DOUBLE PRECISION NOT NULL,   -- %
    pressure    DOUBLE PRECISION NOT NULL,   -- hPa
    co2         INTEGER          NOT NULL,   -- ppm
    light       INTEGER,                     -- ADC 0..4095
    presence    SMALLINT,                    -- 0 of 1
    timestamp   TIMESTAMPTZ      NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Dashboard en historiek zoeken altijd op tijd.
CREATE INDEX IF NOT EXISTS measurements_timestamp_idx
    ON measurements (timestamp);

CREATE TABLE IF NOT EXISTS alarms (
    id        SERIAL PRIMARY KEY,
    hour      SMALLINT NOT NULL CHECK (hour BETWEEN 0 AND 23),
    minute    SMALLINT NOT NULL CHECK (minute BETWEEN 0 AND 59),
    enabled   BOOLEAN  NOT NULL DEFAULT TRUE,
    "soundID" SMALLINT NOT NULL DEFAULT 1
);
