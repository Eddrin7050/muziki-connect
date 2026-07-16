<?php
require_once 'User.php';

/**
 * Instructor.php
 * Demonstrates: Inheritance (extends User), Polymorphism (overrides getDashboardData)
 */

class Instructor extends User
{
    private string $bio;
    private int $experienceYears;
    private float $hourlyRate;

    public function __construct(string $fullName, string $email, string $bio, int $experienceYears, float $hourlyRate)
    {
        parent::__construct($fullName, $email, 'instructor');
        $this->bio = $bio;
        $this->experienceYears = $experienceYears;
        $this->hourlyRate = $hourlyRate;
    }

    // Polymorphic override - instructor's dashboard differs from student's
    public function getDashboardData(): array
    {
        return [
            'role' => 'instructor',
            'upcoming_bookings' => $this->getUpcomingBookings(),
            'total_earnings' => $this->getTotalEarnings(),
        ];
    }

    public function addInstrument(int $instructorId, int $instrumentId): bool
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare(
            "INSERT INTO instructor_instruments (instructor_id, instrument_id) VALUES (:iid, :inst_id)"
        );
        return $stmt->execute(['iid' => $instructorId, 'inst_id' => $instrumentId]);
    }

    private function getUpcomingBookings(): array
    {
        // Query bookings where status = 'confirmed' and session_date >= NOW()
        return [];
    }

    private function getTotalEarnings(): float
    {
        // Sum payments linked to this instructor's completed bookings
        return 0.0;
    }

    public function getHourlyRate(): float
    {
        return $this->hourlyRate;
    }
}
