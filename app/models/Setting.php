<?php
declare(strict_types=1);

namespace App\Models;

/** Site settings stored in the database (Phase 4: UPI QR checkout). */
final class Setting
{
    public static function get(string $key, ?string $default = null): ?string
    {
        $row = Database::selectOne(
            'SELECT setting_value FROM settings WHERE setting_key = :key LIMIT 1',
            ['key' => $key]
        );
        return $row === null ? $default : $row['setting_value'];
    }

    public static function set(string $key, ?string $value): void
    {
        Database::execute(
            'INSERT INTO settings (setting_key, setting_value)
             VALUES (:key, :value)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
            ['key' => $key, 'value' => $value]
        );
    }

    public static function delete(string $key): void
    {
        Database::execute('DELETE FROM settings WHERE setting_key = :key', ['key' => $key]);
    }

    /** UPI checkout details configured by the admin (may be incomplete). */
    public static function upi(): array
    {
        return [
            'qr_path' => self::get('upi_qr_path'),
            'upi_id' => self::get('upi_id'),
            'payee_name' => self::get('upi_payee_name'),
        ];
    }

    /** UPI checkout is usable only with a QR image and a UPI ID. */
    public static function upiConfigured(): bool
    {
        $upi = self::upi();
        return !empty($upi['qr_path']) && !empty($upi['upi_id']);
    }
}
