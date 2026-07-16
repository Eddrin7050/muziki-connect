<?php
require_once 'Database.php';
require_once 'Encryptor.php';

/**
 * Payment.php
 * Demonstrates: Polymorphism via interface (different payment methods
 * process transactions differently but share a common contract).
 */

interface PaymentMethodInterface
{
    public function processPayment(float $amount): string; // returns transaction reference
}

class MobileMoneyPayment implements PaymentMethodInterface
{
    public function processPayment(float $amount): string
    {
        // Simulate mobile money gateway call (M-Pesa, Tigo Pesa, Airtel Money, etc.)
        return 'MM-' . strtoupper(bin2hex(random_bytes(6)));
    }
}

class CardPayment implements PaymentMethodInterface
{
    public function processPayment(float $amount): string
    {
        // Simulate card gateway call
        return 'CARD-' . strtoupper(bin2hex(random_bytes(6)));
    }
}

class CashPayment implements PaymentMethodInterface
{
    public function processPayment(float $amount): string
    {
        return 'CASH-' . strtoupper(bin2hex(random_bytes(6)));
    }
}

/**
 * Payment
 * Records a payment for a booking, encrypting the transaction reference.
 */
class Payment
{
    private PDO $db;
    private Encryptor $encryptor;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
        $this->encryptor = new Encryptor();
    }

    public function recordPayment(int $bookingId, float $amount, string $methodName, PaymentMethodInterface $method): bool
    {
        // Polymorphic call - each payment method implements its own gateway logic
        $transactionRef = $method->processPayment($amount);
        $encrypted = $this->encryptor->encrypt($transactionRef);

        $stmt = $this->db->prepare(
            "INSERT INTO payments (booking_id, amount, payment_method, transaction_ref_encrypted, transaction_ref_iv)
             VALUES (:bid, :amount, :method, :ref, :iv)"
        );

        return $stmt->execute([
            'bid' => $bookingId,
            'amount' => $amount,
            'method' => $methodName,
            'ref' => $encrypted['cipher'],
            'iv' => $encrypted['iv'],
        ]);
    }
}
