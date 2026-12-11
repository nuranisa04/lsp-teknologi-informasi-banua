<?php

namespace App\Console\Commands;

use App\Models\CrmNotification;
use App\Models\FollowUp;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('app:notify-due-follow-ups')]
#[Description('Notify administrators about due CRM follow-ups')]
class NotifyDueFollowUps extends Command
{
    public function handle(): int
    {
        $dueFollowUps = FollowUp::query()
            ->where('status_follow_up', 'Terjadwal')
            ->where('tanggal_follow_up', '<=', now())
            ->get();

        $administrators = User::query()
            ->whereHas('role', static fn ($query) => $query->where('nama_role', 'Admin LSP'))
            ->where('status', 'aktif')
            ->get();

        foreach ($dueFollowUps as $followUp) {
            DB::transaction(function () use ($administrators, $followUp): void {
                foreach ($administrators as $administrator) {
                    $notificationType = 'follow_up_due:'.$followUp->id_follow_up;

                    CrmNotification::query()->firstOrCreate(
                        [
                            'id_user' => $administrator->id_user,
                            'jenis_notifikasi' => $notificationType,
                        ],
                        [
                            'judul' => 'Jadwal follow-up telah tiba',
                            'pesan' => "Follow-up untuk {$followUp->mitra()->value('nama_mitra')} telah jatuh tempo.",
                            'status_baca' => false,
                            'tanggal_notifikasi' => now(),
                        ]
                    );
                }

                $followUp->update(['status_follow_up' => 'Terlewat']);
            });
        }

        $this->info("Notifikasi dibuat untuk {$dueFollowUps->count()} follow-up.");

        return self::SUCCESS;
    }
}
