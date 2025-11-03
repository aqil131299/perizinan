<?php

namespace App\Http\Traits;

use App\Library\BsreSignCli;
use App\Models\Setting\PosisiEsign;

/**
 * Trait Sign Perizinan
 */
trait SignIzin
{
    public function signPermohonan($data, $permohonan)
    {
        $lokasiSign = PosisiEsign::where('s_jenisperizinan_id', $permohonan['jenisperizinan']['id'])->get()->toArray();

        foreach ($lokasiSign as $key => $el) {
            $pdfSigner =  new BsreSignCli;

            $pdfSigner->readCertificateFromFile(
                public_path() . "/bsre-pdf-sign-cli/example/cert/development.p12",
                'bintang123'
            );
            $pdfSigner->setDocument(public_path($data['lokasi_file'] . $data['nama_file']));

            $pdfSigner->setCertificationLevel(3);
            $pdfSigner->setLocation('Jakarta');

            if ($key === array_key_last($lokasiSign)) {
                if ($key !== 0) {
                    $pdfSigner->setDocument(public_path('surat-izin/terbit/' . $data['nama_file']));
                }
                $pdfSigner->setSuffixFileName('_signed');
                $pdfSigner->addmultipleSign();
            } else {
                $pdfSigner->setSuffixFileName('');
            }

            $pdfSigner->setDirectory(
                'surat-izin/terbit',
                true
            );

            $pdfSigner->setAppearance(
                $position = array(
                    'llx' => $el['llx_esign'],
                    'lly' => $el['lly_esign'],
                    'urx' => $el['urx_esign'],
                    'ury' => $el['ury_esign']
                ),
                $page = $el['page_esign'],
                public_path() . '/bsre-pdf-sign-cli/example/spesimen/ttd.jpeg'
            );

            if (!$pdfSigner->sign())
                dd($pdfSigner->getError());
        }
    }
}
