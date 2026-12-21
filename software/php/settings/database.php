<?php

function database_connection(): PDO
{
    $connection = new PDO(
        sprintf(
            "pgsql:host=%s;port=%s;dbname=%s",
            getenv("DB_HOST"),
            getenv("DB_PORT"),
            getenv("DB_NAME")
        ),
        getenv("DB_USER"),
        getenv("DB_PASSWORD"),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]
    );

    // De database draait in UTC; zonder dit tonen de grafieken UTC-tijd (1 uur te vroeg).
    $connection->exec("SET TIME ZONE 'Europe/Brussels'");

    return $connection;
}