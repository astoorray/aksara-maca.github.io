<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Model;

final class LoanSetting extends Model
{
    protected string $table = 'loan_settings';
    protected array $fillable = ['setting_key', 'setting_value'];

    public function days(string $key = 'loan_days', ?int $fallback = null): int
    {
        if ($fallback === null) {
            $fallback = (int) Config::get('loan.days', 7);
        }
        $value = $this->run('SELECT setting_value FROM loan_settings WHERE setting_key = ? LIMIT 1', [$key])->fetchColumn();
        $days = $value === false ? $fallback : (int) $value;
        return max(1, min(365, $days));
    }

    public function setDays(string $key, int $days): void
    {
        $this->run(
            'INSERT INTO loan_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
            [$key, (string) $days]
        );
    }

    public function setPolicy(int $loanDays, int $maxExtensionDays, int $maxExtensionsPerLoan): void
    {
        $this->db->beginTransaction();
        try {
            $this->setDays('loan_days', $loanDays);
            $this->setDays('max_extension_days', $maxExtensionDays);
            $this->setDays('max_extensions_per_loan', $maxExtensionsPerLoan);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function rules(): array
    {
        return $this->run('SELECT * FROM loan_rules ORDER BY FIELD(member_type,\'umum\',\'mahasiswa\',\'dosen\',\'tenaga_kependidikan\')')->fetchAll();
    }

    public function rule(string $memberType): array
    {
        $row = $this->run('SELECT * FROM loan_rules WHERE member_type = ? LIMIT 1', [$memberType])->fetch();
        if ($row) {
            return $row;
        }
        $finePerDay = $this->run(
            'SELECT setting_value FROM loan_settings WHERE setting_key = ? LIMIT 1',
            ['fine_per_day']
        )->fetchColumn();
        return [
            'member_type' => 'umum',
            'loan_days' => $this->days('loan_days', 7),
            'max_active_loans' => $this->days('max_active_loans', 3),
            'max_extensions' => $this->days('max_extensions_per_loan', 1),
            'max_extension_days' => $this->days('max_extension_days', 14),
            'fine_enabled' => (int) $this->days('fine_enabled', 1),
            'fine_per_day' => $finePerDay === false
                ? (float) Config::get('loan.fine_per_day', 500)
                : max(0.0, (float) $finePerDay),
            'grace_days' => $this->days('overdue_grace_days', 0),
            'can_reserve' => 1,
            'block_on_overdue' => (int) $this->days('block_on_overdue', 1),
        ];
    }

    public function saveRule(string $memberType, array $rule): void
    {
        $this->run(
            'INSERT INTO loan_rules (member_type,loan_days,max_active_loans,max_extensions,max_extension_days,fine_enabled,fine_per_day,grace_days,can_reserve,block_on_overdue)
             VALUES (?,?,?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE loan_days=VALUES(loan_days),max_active_loans=VALUES(max_active_loans),max_extensions=VALUES(max_extensions),max_extension_days=VALUES(max_extension_days),fine_enabled=VALUES(fine_enabled),fine_per_day=VALUES(fine_per_day),grace_days=VALUES(grace_days),can_reserve=VALUES(can_reserve),block_on_overdue=VALUES(block_on_overdue)',
            [
                $memberType,
                (int) $rule['loan_days'],
                (int) $rule['max_active_loans'],
                (int) $rule['max_extensions'],
                (int) $rule['max_extension_days'],
                (int) $rule['fine_enabled'],
                (float) $rule['fine_per_day'],
                (int) $rule['grace_days'],
                (int) $rule['can_reserve'],
                (int) $rule['block_on_overdue'],
            ]
        );
    }
}
