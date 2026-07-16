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

    /**
     * Overrides User::register(). First creates the base users row
     * (via parent), then creates the matching instructors row so the
     * instructor is actually bookable, and links their chosen instruments.
     */
    public function register(string $phone, string $password, array $instrumentIds = []): bool
    {
        if (!parent::register($phone, $password)) {
            return false;
        }

        $stmt = $this->db->prepare(
            "INSERT INTO instructors (user_id, bio, experience_years, hourly_rate)
             VALUES (:uid, :bio, :exp, :rate)"
        );
        $result = $stmt->execute([
            'uid' => $this->getUserId(),
            'bio' => $this->bio,
            'exp' => $this->experienceYears,
            'rate' => $this->hourlyRate,
        ]);

        if (!$result) {
            return false;
        }

        $instructorId = (int) $this->db->lastInsertId();

        foreach ($instrumentIds as $instrumentId) {
            $this->addInstrument($instructorId, (int) $instrumentId);
        }

        return true;
    }

    public function addInstrument(int $instructorId, int $instrumentId): bool
    {
        $stmt = $this->db->prepare(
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
