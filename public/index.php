<?php
require_once __DIR__ . '/../vendor/autoload.php';

use App\Controllers\EventController;
use App\Models\Event;

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Определяем, является ли запрос API-запросом
$isApiRequest = strpos($uri, '/events') === 0;

if ($isApiRequest) {
    header('Content-Type: application/json');
} else {
    // Для не-API запросов отдаём HTML
    if ($uri === '/' || $uri === '') {
        include __DIR__ . '/index.html';
        exit;
    }
}

$eventModel = new Event();
$eventController = new EventController();

// Автоматическое обновление статуса прошедших мероприятий
$eventModel->updatePastEvents();

// Извлекаем ID из URL для методов, требующих его
$id = null;
if (preg_match('/\/events\/(\d+)/', $uri, $matches)) {
    $id = (int)$matches[1];
}

try {
    switch (true) {
        // Получение мероприятия по ID
        case $method === 'GET' && $id !== null:
            echo json_encode($eventController->get($id));
            break;
            
        // Обновление мероприятия
        case $method === 'PUT' && $id !== null:
            echo json_encode($eventController->update($id));
            break;
            
        // Удаление мероприятия
        case $method === 'DELETE' && $id !== null:
            $soft = $_GET['soft'] ?? true;
            echo json_encode($eventController->delete($id, $soft));
            break;
            
        // Существующие маршруты...
        case $method === 'GET' && $uri === '/events/upcoming':
            echo json_encode(['success' => true, 'data' => $eventModel->getUpcoming()]);
            break;
            
        case $method === 'GET' && preg_match('/\/events\/date\/(\d{4}-\d{2}-\d{2})/', $uri, $matches):
            echo json_encode(['success' => true, 'data' => $eventModel->getByDate($matches[1])]);
            break;
            
        case $method === 'POST' && $uri === '/events':
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$data) {
                throw new Exception('Неверный формат данных');
            }
            
            if ($eventModel->checkOverlap($data['date'], $data['start_time'], $data['duration'])) {
                throw new Exception('Обнаружено пересечение с другим мероприятием');
            }
            
            $id = $eventModel->create($data);
            echo json_encode(['success' => true, 'id' => $id]);
            break;
            
        default:
            if (!$isApiRequest) {
                // Для не-API запросов отдаём 404 страницу
                http_response_code(404);
                echo '<h1>404 - Страница не найдена</h1>';
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Маршрут не найден']);
            }
    }
} catch (Exception $e) {
    if ($isApiRequest) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    } else {
        http_response_code(500);
        echo '<h1>500 - Внутренняя ошибка сервера</h1>';
        echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
    }
} 