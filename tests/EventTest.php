<?php

namespace Tests;

use PHPUnit\Framework\TestCase;
use App\Models\Event;

class EventTest extends TestCase
{
    private Event $event;
    
    protected function setUp(): void
    {
        $this->event = new Event();
    }
    
    public function testCreateEvent()
    {
        $data = [
            'title' => 'Тестовое мероприятие',
            'description' => 'Описание тестового мероприятия',
            'date' => '2024-03-20',
            'start_time' => '14:00',
            'duration' => 60,
            'location' => 'Тестовое место'
        ];
        
        $eventId = $this->event->create($data);
        $this->assertIsInt($eventId);
        $this->assertGreaterThan(0, $eventId);
    }
    
    public function testCheckOverlap()
    {
        // Создаем первое мероприятие
        $this->event->create([
            'title' => 'Мероприятие 1',
            'date' => '2024-03-20',
            'start_time' => '14:00',
            'duration' => 60,
            'location' => 'Место 1'
        ]);
        
        // Проверяем пересечение
        $hasOverlap = $this->event->checkOverlap('2024-03-20', '14:30', 60);
        $this->assertTrue($hasOverlap);
        
        // Проверяем отсутствие пересечения
        $hasOverlap = $this->event->checkOverlap('2024-03-20', '16:00', 60);
        $this->assertFalse($hasOverlap);
    }
    
    public function testGetUpcoming()
    {
        $events = $this->event->getUpcoming();
        $this->assertIsArray($events);
    }
    
    public function testGetByDate()
    {
        $date = date('Y-m-d');
        $events = $this->event->getByDate($date);
        $this->assertIsArray($events);
    }
    
    public function testUpdatePastEvents()
    {
        $this->event->create([
            'title' => 'Прошедшее мероприятие',
            'date' => date('Y-m-d', strtotime('-1 day')),
            'start_time' => '14:00',
            'duration' => 60,
            'location' => 'Место'
        ]);
        
        $this->event->updatePastEvents();
        
        // Проверяем, что мероприятие помечено как завершенное
        $events = $this->event->getByDate(date('Y-m-d', strtotime('-1 day')));
        $this->assertEmpty($events);
    }
} 