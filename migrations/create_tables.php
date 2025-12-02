<?php

$dbPath = __DIR__ . '/../database/diary.sqlite';
$pdo = new PDO("sqlite:$dbPath");

// Включаем режим исключений для PDO
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Создаем таблицу для мероприятий
$pdo->exec("CREATE TABLE IF NOT EXISTS events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    description TEXT,
    date DATE NOT NULL,
    start_time TIME NOT NULL,
    duration INTEGER NOT NULL, -- продолжительность в минутах
    location TEXT NOT NULL,
    status TEXT DEFAULT 'active' CHECK(status IN ('active', 'completed', 'postponed')),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

echo "База данных успешно создана!\n"; 