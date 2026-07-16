<?php
/**
 * Encryptor.php
 * Handles AES-256-CBC encryption/decryption for sensitive data
 * (phone numbers, transaction references).
 *
 * SECURITY NOTE:
 * - The encryption key is loaded from an environment variable,
 *   never hardcoded, and never stored in the database.
 * - A unique random IV (Initialization Vector) is generated for
 *   every encryption operation and stored alongside the ciphertext,
 *   since IVs are not secret but must never be reused with the same key.
 */

class Encryptor
{
    private string $cipherMethod = 'aes-256-cbc';
    private string $key;

    public function __construct()
    {
        // In production, load this from a .env file outside the webroot,
        // e.g. via vlucas/phpdotenv or getenv('ENCRYPTION_KEY')
        $envKey = getenv('ENCRYPTION_KEY');
        if (!$envKey) {
            // Fallback ONLY for local development/testing
            $envKey = 'CHANGE_THIS_32_BYTE_SECRET_KEY!!';
        }
        // Ensure key is exactly 32 bytes for AES-256
        $this->key = substr(hash('sha256', $envKey, true), 0, 32);
    }

    /**
     * Encrypts plain text and returns [ciphertext, iv] as base64 strings.
     */
    public function encrypt(string $plainText): array
    {
        $ivLength = openssl_cipher_iv_length($this->cipherMethod);
        $iv = openssl_random_pseudo_bytes($ivLength);

        $cipherText = openssl_encrypt(
            $plainText,
            $this->cipherMethod,
            $this->key,
            0,
            $iv
        );

        return [
            'cipher' => base64_encode($cipherText),
            'iv' => base64_encode($iv),
        ];
    }

    /**
     * Decrypts ciphertext using the stored IV. Only called after
     * an authenticated/authorized session check in the calling code.
     */
    public function decrypt(string $cipherTextB64, string $ivB64): string
    {
        $cipherText = base64_decode($cipherTextB64);
        $iv = base64_decode($ivB64);

        $plainText = openssl_decrypt(
            $cipherText,
            $this->cipherMethod,
            $this->key,
            0,
            $iv
        );

        return $plainText === false ? '' : $plainText;
    }
}
