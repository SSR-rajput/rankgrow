<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\LogoUploader;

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

    /**
     * UPI checkout details configured by the admin (may be incomplete).
     * 'qr_missing' is true when a QR path is saved but the image file is
     * no longer on disk (for example after a redeploy on ephemeral
     * hosting wiped the uploads folder) — the admin must re-upload it.
     */
    public static function upi(): array
    {
        $qrPath = self::get('upi_qr_path');
        return [
            'qr_path' => $qrPath,
            'qr_missing' => !empty($qrPath) && !LogoUploader::exists($qrPath),
            'upi_id' => self::get('upi_id'),
            'payee_name' => self::get('upi_payee_name'),
        ];
    }

    /** UPI checkout is usable only with a QR image on disk and a UPI ID. */
    public static function upiConfigured(): bool
    {
        $upi = self::upi();
        return !empty($upi['qr_path']) && !$upi['qr_missing'] && !empty($upi['upi_id']);
    }
}
