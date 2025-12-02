<?php

namespace Tests\Models;

use PHPUnit\Framework\TestCase;
use App\Models\Event;
use PDO;

class EventTest extends TestCase
{
    private Event $event;
    private PDO $db;
    
    protected function setUp(): void
    {
        // Создаем тестовую базу данных в памяти
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Применяем схему базы данных
        $schema = file_get_contents(__DIR__ . '/../../database/schema.sql');
        $this->db->exec($schema);
        
        // Создаем экземпляр Event с тестовой базой данных
        $this->event = new Event($this->db);
    }
    
    public function testCreate()
    {
        $data = [
            'title' => 'Тестовое мероприятие',
            'description' => 'Описание',
            'date' => '2025-06-01',
            'start_time' => '10:00',
            'duration' => 60,
            'location' => 'Тестовая локация'
        ];
        
        $id = $this->event->create($data);
        $this->assertIsInt($id);
        $this->assertGreaterThan(0, $id);
        
        // Проверяем, что мероприятие действительно создано
        $created = $this->event->getById($id);
        $this->assertNotNull($created);
        $this->assertEquals($data['title'], $created['title']);
    }
    
    public function testUpdate()
    {
        // Создаем тестовое мероприятие
        $data = [
            'title' => 'Исходное название',
            'description' => 'Описание',
            'date' => '2025-06-01',
            'start_time' => '10:00',
            'duration' => 60,
            'location' => 'Локация'
        ];
        
        $id = $this->event->create($data);
        
        // Обновляем мероприятие
        $updateData = [
            'title' => 'Новое название',
            'duration' => 120
        ];
        
        $result = $this->event->update($id, $updateData);
        $this->assertTrue($result);
        
        // Проверяем обновленные данные
        $updated = $this->event->getById($id);
        $this->assertEquals($updateData['title'], $updated['title']);
        $this->assertEquals($updateData['duration'], $updated['duration']);
    }
    
    public function testDelete()
    {
        // Создаем тестовое мероприятие
        $data = [
            'title' => 'Для удаления',
            'description' => 'Описание',
            'date' => '2025-06-01',
            'start_time' => '10:00',
            'duration' => 60,
            'location' => 'Локация'
        ];
        
        $id = $this->event->create($data);
        
        // Удаляем мероприятие
        $result = $this->event->delete($id);
        $this->assertTrue($result);
        
        // Проверяем, что мероприятие удалено
        $deleted = $this->event->getById($id);
        $this->assertNull($deleted);
    }
    
    public function testSoftDelete()
    {
        // Создаем тестовое мероприятие
        $data = [
            'title' => 'Для мягкого удаления',
            'description' => 'Описание',
            'date' => '2025-06-01',
            'start_time' => '10:00',
            'duration' => 60,
            'location' => 'Локация'
        ];
        
        $id = $this->event->create($data);
        
        // Выполняем мягкое удаление
        $result = $this->event->softDelete($id);
        $this->assertTrue($result);
        
        // Проверяем, что статус изменился на 'cancelled'
        $event = $this->event->getById($id);
        $this->assertEquals('cancelled', $event['status']);
    }
    
    public function testCheckOverlap()
    {
        // Создаем первое мероприятие
        $data1 = [
            'title' => 'Мероприятие 1',
            'description' => 'Описание',
            'date' => '2025-06-01',
            'start_time' => '10:00',
            'duration' => 60,
            'location' => 'Локация'
        ];
        
        $this->event->create($data1);
        
        // Проверяем пересечение в то же время
        $hasOverlap = $this->event->checkOverlap('2025-06-01', '10:00', 30);
        $this->assertTrue($hasOverlap);
        
        // Проверяем отсутствие пересечения в другое время
        $hasOverlap = $this->event->checkOverlap('2025-06-01', '12:00', 30);
        $this->assertFalse($hasOverlap);
    }
    
    public function testGetUpcoming()
    {
        // Очищаем таблицу перед тестом
        $this->db->exec("DELETE FROM events");
        
        // Создаем тестовые мероприятия
        $data1 = [
            'title' => 'Будущее мероприятие',
            'description' => 'Описание',
            'date' => date('Y-m-d', strtotime('+1 day')),
            'start_time' => '10:00',
            'duration' => 60,
            'location' => 'Локация'
        ];
        
        $data2 = [
            'title' => 'Прошедшее мероприятие',
            'description' => 'Описание',
            'date' => date('Y-m-d', strtotime('-1 day')),
            'start_time' => '10:00',
            'duration' => 60,
            'location' => 'Локация'
        ];
        
        $this->event->create($data1);
        $this->event->create($data2);
        
        // Обновляем статус прошедших мероприятий
        $this->event->updatePastEvents();
        
        // Получаем предстоящие мероприятия
        $upcoming = $this->event->getUpcoming();
        
        $this->assertCount(1, $upcoming);
        $this->assertEquals('Будущее мероприятие', $upcoming[0]['title']);
    }
} 