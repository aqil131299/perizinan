<?php

namespace App\Helpers;

use CURLFile;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Support\Facades\Log;

class EsignBsreHelper
{
    private $http;
    private $url;
    private $nik;
    private $username;
    private $password;

    public function __construct($username = null, $password = null)
    {
        if (!$username)
            $this->username = env('TTE_USERNAME', 'esign');

        if (!$password)
            $this->password = env('TTE_PASSWORD', 'wrjcgX6526A2dCYSAV6u');

        $this->url = env('TTE_URL', 'http://41.216.186.63/');
        $this->http = new Client();
    }

    public function setNIK($nik)
    {
        $this->nik = $nik;

        return $this;
    }

    public function signInvisible($nik, $passphrase, $file, $fileName)
    {
        $response = $this->http->attach(
            'file',
            $file,
            $fileName
        )
            ->post($this->url . 'api/sign/pdf', [
                'nik' => $nik,
                'passphrase' => $passphrase,
                'tampilan' => 'invisible',
            ]);

        return new ESignBSreResponse($response);
    }

    public function signVisible($nik, $passphrase, $file, $fileName)
    {
        $auth = base64_encode($this->username . ':' . $this->password);
        $headers = [
            'Authorization' => 'Basic ' . $auth,
        ];

        $options = [
            'multipart' => [
                [
                    'name' => 'file',
                    'contents' => Utils::tryFopen(public_path('/surat-izin/preview/') . $file, 'r'),
                    'filename' => $fileName
                ],
                [
                    'name' => 'imageTTD',
                    'contents' => Utils::tryFopen(public_path() . '/surat-izin/tte_anto_wicak.jpeg', 'r'),
                    'filename' => public_path() . '/surat-izin/tte_anto_wicak.jpeg'
                ],
                [
                    'name' => 'nik',
                    'contents' => $nik
                ],
                [
                    'name' => 'passphrase',
                    'contents' => $passphrase
                ],
                [
                    'name' => 'tampilan',
                    'contents' => 'visible'
                ],
                [
                    'name' => 'image',
                    'contents' => 'true'
                ],
                // [
                //     'name' => 'linkQR',
                //     'contents' => 'http://myperizinan.tanahbumbukab.go.id/'
                // ],
                [
                    'name' => 'width',
                    'contents' => '200'
                ],
                [
                    'name' => 'height',
                    'contents' => '100'
                ],
                [
                    'name' => 'tag_koordinat',
                    'contents' => '#'
                ]
            ],
            // 'verify' => false,
            'sink' => public_path('/surat-izin/terbit/') . substr($file, 0, -4) . '_signed.pdf'
        ];

        try {
            $request = new Request('POST', $this->url . 'api/sign/pdf', $headers);
            $res = $this->http->sendAsync($request, $options)->wait();
            Log::channel('esign')->info(['message' => 'Esign berhasil', 'statusCode' => 200]);
            return ['success' => $res->getBody()];
        } catch (\GuzzleHttp\Exception\ClientException $e) {
            $error['error'] = $e->getMessage();
            if ($e->hasResponse()) {
                $error['response'] = $e->getResponse();
            }
            $error['request'] = $e->getRequest();
            Log::channel('esign')->info($error);
            return $error;
        } catch (\GuzzleHttp\Exception\RequestException $se) {
            $error['error'] = $se->getMessage();
            $error['request'] = $se->getRequest();
            Log::channel('esign')->info($error);
            return $error;
        } catch (\Exception $e) {
            Log::channel('esign')->info($e);
            return $e;
        }
    }

    public function signVerification($file, $fileName)
    {
        $auth = base64_encode($this->username . ':' . $this->password);
        $headers = [
            'Accept' => 'application/json',
            'Authorization' => 'Basic ' . $auth
        ];

        $options = [
            'multipart' => [
                [
                    'name' => 'signed_file',
                    'contents' => Utils::tryFopen($file, 'r'),
                    'filename' => $fileName,
                    'headers'  => [
                        'Content-Type' => '<Content-type header>'
                    ]
                ]
            ],
            'verify' => false,
        ];
        $http = new Client();
        $request = new Request('POST', $this->url . 'api/sign/verify', $headers);
        $res = $http->send($request, $options);
        return $res->getBody();
    }

    public function pingEsignServer()
    {
        $ch = curl_init($this->url . 'api/sign/pdf');
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $data = curl_exec($ch);
        $health = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'health' => $health,
            'httpresult' => $data,
        ];
    }
}
