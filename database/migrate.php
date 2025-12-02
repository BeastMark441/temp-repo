<?php

try {
    $db = new PDO("sqlite:" . __DIR__ . "/diary.sqlite");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Применяем миграции
    $migrations = glob(__DIR__ . "/migrations/*.sql");
    sort($migrations); // Сортируем файлы по имени
    
    foreach ($migrations as $migration) {
        $sql = file_get_contents($migration);
        $db->exec($sql);
        echo "Применена миграция: " . basename($migration) . PHP_EOL;
    }
    
    echo "Все миграции успешно применены!" . PHP_EOL;
    
} catch (PDOException $e) {
    echo "Ошибка при применении миграций: " . $e->getMessage() . PHP_EOL;
    exit(1);
} 