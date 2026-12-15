<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Model;
use App\Models\Member;

final class MemberController extends CrudController
{
    private ?Member $member = null;

    private function member(): Member { return $this->member ??= new Member(); }
    protected function model(): Model { return $this->member(); }
    protected function resource(): string { return 'members'; }
    protected function singular(): string { return 'anggota'; }
    protected function title(): string { return 'Kelola anggota'; }
    protected function labels(): array
    {
        return ['member_code' => 'Kode anggota', 'name' => 'Nama', 'email' => 'Email', 'phone' => 'Telepon', 'joined_at' => 'Tanggal bergabung'];
    }

    protected function rules(?int $id): array
    {
        return [
            'member_code' => 'required|max:20',
            'name'        => 'required|max:100',
            'email'       => 'email|max:120',
            'phone'       => 'max:25',
            'address'     => 'max:255',
            'status'      => 'required|in:aktif,nonaktif',
            'joined_at'   => 'required|date',
        ];
    }

    protected function extraValidation(array $in, ?int $id): array
    {
        $err = [];
        if (($in['member_code'] ?? '') !== '' && $this->member()->codeExists($in['member_code'], $id)) {
            $err['member_code'] = 'Kode anggota sudah dipakai.';
        }
        if (($in['phone'] ?? '') !== '' && !preg_match('/^[0-9+\-\s()]{6,25}$/', $in['phone'])) {
            $err['phone'] = 'Nomor telepon tidak valid.';
        }
        return $err;
    }

    protected function prepare(array $in, ?int $id): array
    {
        $nul = static fn(string $v) => $v !== '' ? $v : null;
        return [
            'member_code' => $in['member_code'],
            'name'        => $in['name'],
            'email'       => $nul($in['email']),
            'phone'       => $nul($in['phone']),
            'address'     => $nul($in['address']),
            'status'      => $in['status'],
            'joined_at'   => date('Y-m-d', strtotime($in['joined_at'])),
        ];
    }

    protected function rows(string $q): array
    {
        return $this->member()->search($q);
    }

    protected function formData(?array $record = null): array
    {
        return ['nextCode' => $this->member()->nextCode()];
    }

    protected function deleteBlocker(int $id): ?string
    {
        return $this->member()->hasLoans($id) ? 'Anggota memiliki riwayat peminjaman. Ubah statusnya menjadi nonaktif saja.' : null;
    }
}
