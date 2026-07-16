<?php
require_once 'Database.php';

/**
 * Booking.php
 * Demonstrates: Encapsulation, single-responsibility class design
 */

class Booking
{
    private ?int $bookingId = null;
    private int $studentId;
    private int $instructorId;
    private int $instrumentId;
    private string $sessionDate;
    private string $status = 'pending';
    private PDO $db;

    public function __construct(int $studentId, int $instructorId, int $instrumentId, string $sessionDate)
    {
        $this->studentId = $studentId;
        $this->instructorId = $instructorId;
        $this->instrumentId = $instrumentId;
        $this->sessionDate = $sessionDate;
        $this->db = Database::getInstance()->getConnection();
    }

    public function save(): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO bookings (student_id, instructor_id, instrument_id, session_date, status)
             VALUES (:sid, :iid, :inst_id, :date, :status)"
        );

        $result = $stmt->execute([
            'sid' => $this->studentId,
            'iid' => $this->instructorId,
            'inst_id' => $this->instrumentId,
            'date' => $this->sessionDate,
            'status' => $this->status,
        ]);

        if ($result) {
            $this->bookingId = (int) $this->db->lastInsertId();
        }

        return $result;
    }

    public function updateStatus(string $newStatus): bool
    {
        $allowed = ['pending', 'confirmed', 'completed', 'cancelled'];
        if (!in_array($newStatus, $allowed, true)) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE bookings SET status = :status WHERE booking_id = :id"
        );
        $result = $stmt->execute(['status' => $newStatus, 'id' => $this->bookingId]);

        if ($result) {
            $this->status = $newStatus;
        }

        return $result;
    }

    public function getBookingId(): ?int
    {
        return $this->bookingId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }
}
