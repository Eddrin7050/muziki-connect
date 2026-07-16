<?php
require_once 'Database.php';
require_once 'Encryptor.php';

/**
 * User.php (abstract)
 * Base class for all account types.
 * Demonstrates: Abstraction, Inheritance, Encapsulation
 */

abstract class User
{
    protected int $userId;
    protected string $fullName;
    protected string $email;
    protected string $role;
    protected PDO $db;
    private Encryptor $encryptor;

    public function __construct(string $fullName, string $email, string $role)
    {
        $this->fullName = $fullName;
        $this->email = $email;
        $this->role = $role;
        $this->db = Database::getInstance()->getConnection();
        $this->encryptor = new Encryptor();
    }

    // Abstract method - every subclass must define its own dashboard view
    abstract public function getDashboardData(): array;

    /**
     * Registers a new user, encrypting the phone number before storage.
     */
    public function register(string $phone, string $password): bool
    {
        $encrypted = $this->encryptor->encrypt($phone);
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $this->db->prepare(
            "INSERT INTO users (full_name, email, phone_encrypted, phone_iv, password_hash, role)
             VALUES (:name, :email, :phone, :iv, :pass, :role)"
        );

        $result = $stmt->execute([
            'name' => $this->fullName,
            'email' => $this->email,
            'phone' => $encrypted['cipher'],
            'iv' => $encrypted['iv'],
            'pass' => $passwordHash,
            'role' => $this->role,
        ]);

        if ($result) {
            $this->userId = (int) $this->db->lastInsertId();
        }

        return $result;
    }

    /**
     * Returns the decrypted phone number.
     * Should only be called after verifying the requester is
     * authorized (self, or admin) via a session-based check.
     */
    public function getDecryptedPhone(string $encryptedPhone, string $iv): string
    {
        return $this->encryptor->decrypt($encryptedPhone, $iv);
    }

    public function getFullName(): string
    {
        return $this->fullName;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }
}
