<?php

namespace App\Observers;

use App\Models\Permohonan\Permohonan;
use App\Models\Setting\JenisPerizinan;
use App\Models\User;
use App\Notifications\PendaftaranNotification;

class PermohonanObserver
{
    public $afterCommit = true;
    /**
     * Handle the Permohonan "created" event.
     *
     * @param  \App\Models\Permohonan  $permohonan
     * @return void
     */
    public function created(Permohonan $permohonan)
    {
        $pemohon = $permohonan->t_iduser_permohonan;
        $jenisPerizinan = JenisPerizinan::where('id', $permohonan->t_idperizinan)->first();
        $users = new User;
        $users = $jenisPerizinan->s_rekomendasi == 1 ?
            $users->whereNull('s_idopd')
            ->orWhere('s_idopd', $jenisPerizinan->s_idopd)->whereIn('s_idrole', [2, 7]) :
            $users->whereIn('s_idrole', [2]);
        foreach ($users as $user) {
            $user->notify(new PendaftaranNotification($permohonan, $pemohon));
        }
    }

    /**
     * Handle the Permohonan "updated" event.
     *
     * @param  \App\Models\Permohonan  $permohonan
     * @return void
     */
    public function updated(Permohonan $permohonan)
    {
        $pemohon = $permohonan->t_iduser_permohonan;
        $jenisPerizinan = JenisPerizinan::where('id', $permohonan->t_idperizinan)->first();
        $users = new User;
        $users = $jenisPerizinan->s_rekomendasi == 1 ?
            $users->whereNull('s_idopd')
            ->orWhere('s_idopd', $jenisPerizinan->s_idopd)->whereIn('s_idrole', [2, 7]) :
            $users->whereIn('s_idrole', [2]);
        foreach ($users as $user) {
            $user->notify(new PendaftaranNotification($permohonan, $pemohon));
        }
    }

    /**
     * Handle the Permohonan "deleted" event.
     *
     * @param  \App\Models\Permohonan  $permohonan
     * @return void
     */
    public function deleted(Permohonan $permohonan)
    {
        //
    }

    /**
     * Handle the Permohonan "restored" event.
     *
     * @param  \App\Models\Permohonan  $permohonan
     * @return void
     */
    public function restored(Permohonan $permohonan)
    {
        //
    }

    /**
     * Handle the Permohonan "force deleted" event.
     *
     * @param  \App\Models\Permohonan  $permohonan
     * @return void
     */
    public function forceDeleted(Permohonan $permohonan)
    {
        //
    }
}
