<?php
require_once 'User.php';
require_once 'Booking.php';

/**
 * Student.php
 * Demonstrates: Inheritance, Polymorphism, Composition (uses Booking)
 */

class Student extends User
{
    public function __construct(string $fullName, string $email)
    {
        parent::__construct($fullName, $email, 'student');
    }

    // Polymorphic override - different dashboard shape than Instructor
    public function getDashboardData(): array
    {
        return [
            'role' => 'student',
            'my_bookings' => $this->getMyBookings(),
        ];
    }

    public function bookSession(int $studentId, int $instructorId, int $instrumentId, string $sessionDate): Booking
    {
        $booking = new Booking($studentId, $instructorId, $instrumentId, $sessionDate);
        $booking->save();
        return $booking;
    }

    private function getMyBookings(): array
    {
        // Query bookings table where student_id = this student
        return [];
    }
}
