<?php

namespace App\Http\Controllers\Setting;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\PemdaRequest;
use App\Models\Setting\Pemda;
use Illuminate\Support\Facades\Storage;

class SettingPemdaController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('setting-pemda.index', ['pemda' => Pemda::orderBy('updated_at', 'desc')->first()]);
    }

    public function createOrUpdate(PemdaRequest $pemdaRequest)
    {

        try {
            //code...
            $attr = $pemdaRequest->except(['_token']);
            if ($pemdaRequest->hasFile('s_logo')) {
                $files = $pemdaRequest->file('s_logo');
                $destinationPath = 'upload/logo-pemda';
                $file = Storage::putFile(
                    $destinationPath,
                    $files
                );
                // $files->move($destinationPath, $files->getClientOriginalName());
                // $attr['s_logo'] = $destinationPath . $files->getClientOriginalName();
                $attr['s_logo'] = $file;
            }

            if ($attr['s_idpemda'] == null) {
                Pemda::create($attr);
                session()->flash('success', 'Data pemda berhasil di simpan.');
            } else {
                Pemda::where('s_idpemda', $attr['s_idpemda'])->update($attr);
                session()->flash('success', 'Data pemda berhasil di update.');
            }
        } catch (\Throwable $th) {
            session()->flash('error', $th->getMessage());
        }

        return redirect('setting-pemda');
    }
}
