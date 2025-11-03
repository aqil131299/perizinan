<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\KswpdRequest;
use App\Models\Setting\Kswpd;
use Illuminate\Http\Request;

class SettingKspwdController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('setting-kswpd.index', [
            'kswpd' => Kswpd::orderBy('updated_at', 'desc')->first()
        ]);
    }

    public function createOrUpdate(KswpdRequest $kswpdRequest)
    {
        try {
            $attr = $kswpdRequest->except(['_token']);

            if (empty($attr['id'])) {
                Kswpd::create($attr);
                session()->flash('success', 'Data berhasil disimpan.');
            } else {
                Kswpd::where('id', $attr['id'])->update($attr);
                session()->flash('success', 'Data berhasil diupdate.');
            }
        } catch (\Throwable $th) {

            session()->flash('success', $th->getMessage());
        }

        return redirect('setting-kswpd');
    }
}
