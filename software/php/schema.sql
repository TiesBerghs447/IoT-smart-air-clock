-- Databaseschema voor de Smart Air Clock (PostgreSQL).
-- Eenmalig uitvoeren op een nieuwe database, bv.:
--   psql "$DATABASE_URL" -f software/php/schema.sql
-- Bestaande tabellen worden niet aangepast (IF NOT EXISTS).

-- Nodig om wachtwoorden met bcrypt te hashen vanuit SQL (gebruikers aanmaken).
CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- Metingen worden als Belgische lokale tijd bewaard (zie measurements.timestamp).
-- Geldt voor nieuwe verbindingen met deze database.
DO $$ BEGIN
    EXECUTE format('ALTER DATABASE %I SET timezone = %L', current_database(), 'Europe/Brussels');
END $$;

CREATE TABLE IF NOT EXISTS measurements (
    id          BIGSERIAL PRIMARY KEY,
    temperature DOUBLE PRECISION NOT NULL,   -- °C
    humidity    DOUBLE PRECISION NOT NULL,   -- %
    pressure    DOUBLE PRECISION NOT NULL,   -- hPa
    co2         INTEGER          NOT NULL,   -- ppm
    light       INTEGER,                     -- ADC 0..4095
    presence    SMALLINT,                    -- 0 of 1
    -- Lokale tijd (Europe/Brussels) zonder tijdzone, zoals in de database op Render.
    -- history.php houdt hier rekening mee bij het groeperen per tijdvak.
    timestamp   TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP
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

-- Gebruikers van het dashboard (login.php, account.php).
-- password_hash: bcrypt, te controleren met PHP password_verify().
-- 5 foute logins na elkaar = account 15 minuten geblokkeerd.
CREATE TABLE IF NOT EXISTS users (
    id              SERIAL PRIMARY KEY,
    username        TEXT        NOT NULL UNIQUE,
    password_hash   TEXT        NOT NULL,
    role            TEXT        NOT NULL DEFAULT 'viewer'
                                CHECK (role IN ('admin', 'viewer')),
    failed_attempts INTEGER     NOT NULL DEFAULT 0,
    locked_until    TIMESTAMPTZ
);
