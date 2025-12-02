<?php

namespace App\Controllers;

use App\Models\Event;
use Exception;

class EventController {
    private Event $eventModel;
    
    public function __construct() {
        $this->eventModel = new Event();
    }
    
    public function update(int $id): array {
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$data) {
                return ['success' => false, 'error' => 'Неверный формат данных'];
            }
            
            if ($this->eventModel->update($id, $data)) {
                return ['success' => true, 'message' => 'Мероприятие успешно обновлено'];
            }
            
            return ['success' => false, 'error' => 'Мероприятие не найдено'];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    public function delete(int $id, bool $soft = true): array {
        try {
            $result = $soft ? 
                $this->eventModel->softDelete($id) : 
                $this->eventModel->delete($id);
            
            if ($result) {
                return [
                    'success' => true, 
                    'message' => $soft ? 'Мероприятие отменено' : 'Мероприятие удалено'
                ];
            }
            
            return ['success' => false, 'error' => 'Мероприятие не найдено'];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    public function get(int $id): array {
        try {
            $event = $this->eventModel->getById($id);
            
            if ($event) {
                return ['success' => true, 'data' => $event];
            }
            
            return ['success' => false, 'error' => 'Мероприятие не найдено'];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
} 