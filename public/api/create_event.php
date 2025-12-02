<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Models\Event;

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Метод не поддерживается');
    }

    $required = ['title', 'date', 'start_time', 'duration', 'location'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("Поле {$field} обязательно для заполнения");
        }
    }

    $event = new Event();
    
    // Проверка на пересечение с другими мероприятиями
    if ($event->checkOverlap($_POST['date'], $_POST['start_time'], (int)$_POST['duration'])) {
        throw new Exception('Обнаружено пересечение с другим мероприятием в это время');
    }
    
    $eventId = $event->create([
        'title' => $_POST['title'],
        'description' => $_POST['description'] ?? '',
        'date' => $_POST['date'],
        'start_time' => $_POST['start_time'],
        'duration' => (int)$_POST['duration'],
        'location' => $_POST['location']
    ]);
    
    echo json_encode([
        'success' => true,
        'id' => $eventId
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} 