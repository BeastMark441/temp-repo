<?php

namespace App\Models;

use PDO;
use DateTime;
use Exception;

class Event {
    private PDO $db;
    
    public function __construct(?PDO $db = null) {
        if ($db) {
            $this->db = $db;
        } else {
            $this->db = new PDO("sqlite:" . __DIR__ . "/../../database/diary.sqlite");
            $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }
    }
    
    public function create(array $data): int {
        $sql = "INSERT INTO events (title, description, date, start_time, duration, location) 
                VALUES (:title, :description, :date, :start_time, :duration, :location)";
                
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':title' => $data['title'],
            ':description' => $data['description'] ?? '',
            ':date' => $data['date'],
            ':start_time' => $data['start_time'],
            ':duration' => $data['duration'],
            ':location' => $data['location']
        ]);
        
        return $this->db->lastInsertId();
    }
    
    public function getUpcoming(): array {
        $sql = "SELECT * FROM events 
                WHERE date >= DATE('now') 
                AND status = 'active'
                ORDER BY date, start_time
                LIMIT 10";
                
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getByDate(string $date): array {
        $sql = "SELECT * FROM events 
                WHERE date = :date 
                AND status = 'active'
                ORDER BY start_time";
                
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':date' => $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function checkOverlap(string $date, string $start_time, int $duration): bool {
        $end_time = date('H:i', strtotime($start_time) + $duration * 60);
        
        $sql = "SELECT COUNT(*) FROM events 
                WHERE date = :date 
                AND status = 'active'
                AND (
                    (time(:start_time) BETWEEN start_time AND time(datetime(start_time, '+' || duration || ' minutes')))
                    OR 
                    (time(:end_time) BETWEEN start_time AND time(datetime(start_time, '+' || duration || ' minutes')))
                    OR
                    (start_time BETWEEN :start_time AND :end_time)
                )";
                
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':date' => $date,
            ':start_time' => $start_time,
            ':end_time' => $end_time
        ]);
        
        return $stmt->fetchColumn() > 0;
    }
    
    public function updatePastEvents(): void {
        $sql = "UPDATE events 
                SET status = 'completed' 
                WHERE date < DATE('now') 
                AND status = 'active'";
                
        $this->db->exec($sql);
    }
    
    public function getById(int $id): ?array {
        $sql = "SELECT * FROM events WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result ?: null;
    }
    
    public function update(int $id, array $data): bool {
        // Проверяем, существует ли мероприятие
        if (!$this->getById($id)) {
            return false;
        }
        
        // Проверяем пересечение с другими мероприятиями
        if (isset($data['date']) && isset($data['start_time']) && isset($data['duration'])) {
            $sql = "SELECT COUNT(*) FROM events 
                    WHERE date = :date 
                    AND status = 'active'
                    AND id != :id
                    AND (
                        (start_time <= :start_time AND datetime(start_time, '+' || duration || ' minutes') > :start_time)
                        OR 
                        (start_time < datetime(:start_time, '+' || :duration || ' minutes') AND start_time >= :start_time)
                    )";
                    
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':date' => $data['date'],
                ':start_time' => $data['start_time'],
                ':duration' => $data['duration']
            ]);
            
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Обнаружено пересечение с другим мероприятием');
            }
        }
        
        // Формируем SQL запрос для обновления
        $updateFields = [];
        $params = [':id' => $id];
        
        foreach ($data as $field => $value) {
            if (in_array($field, ['title', 'description', 'date', 'start_time', 'duration', 'location', 'status'])) {
                $updateFields[] = "$field = :$field";
                $params[":$field"] = $value;
            }
        }
        
        if (empty($updateFields)) {
            return false;
        }
        
        $sql = "UPDATE events SET " . implode(', ', $updateFields) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($params);
    }
    
    public function delete(int $id): bool {
        // Проверяем, существует ли мероприятие
        if (!$this->getById($id)) {
            return false;
        }
        
        $sql = "DELETE FROM events WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute([':id' => $id]);
    }
    
    public function softDelete(int $id): bool {
        return $this->update($id, ['status' => 'cancelled']);
    }
} 