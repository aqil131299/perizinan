<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\UserRequest;
use App\Models\User;
use App\Models\Dropdown\Roles;
use App\Models\Setting\Kecamatan;
use App\Models\Setting\Kelurahan;
use App\Models\Setting\Opd;
use App\Models\Setting\Pejabat;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Ramsey\Uuid\Uuid;
use ZipArchive;

class SettingUserController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $submit = 'Create';
        $user = new User();
        return view('setting-user.index', compact('submit', 'user'));
    }

    public function tambah()
    {
        $submit = 'Create';
        $user = new User();
        $roles = Roles::orderBy('id', 'asc')->get();
        $pejabat = Pejabat::orderBy('id')->get();
        $opd = Opd::orderBy('id')->get();
        $kecamatan = Kecamatan::orderBy('id')->get();
        return view('setting-user.tambah', compact('submit', 'user', 'roles', 'pejabat', 'opd', 'kecamatan'));
    }

    public function store(UserRequest $request)
    {
        $attr = $request->validated();
        try {
            $cekuser = User::where('username', request('username'))->first();
            if (empty($cekuser)) {
                $attr['uuid'] = Uuid::uuid4()->getHex();
                $attr['password'] = Hash::make($attr['password']);
                $user = User::create($attr);
                $user->syncRoles($attr['s_idrole']);

                session()->flash('success', 'Data Berhasil disimpan.');
            } else {
                session()->flash('info', 'Username Sudah Terdaftar.');
            }
        } catch (\Exception $ex) {
            report($ex);
            session()->flash('error', $ex->getMessage());
        }
        return redirect()->route('setting-user');
    }

    public function edit(User $user, string $uuid)
    {
        return view('setting-user.edit', [
            'user' => $user::where('uuid', $uuid)->first(),
            'roles' => Roles::orderBy('id', 'asc')->get(),
            'pejabat' => Pejabat::orderBy('id')->get(),
            'opd' => Opd::orderBy('id')->get(),
            'submit' => 'Update',
            'kecamatan' => Kecamatan::orderBy('id')->get()
        ]);
    }

    public function update(UserRequest $request, string $uuid)
    {
        $attr = $request->validated();
        $user = User::where('uuid', $uuid)->first();

        try {
            if (!is_null($attr['password'])) {
                $attr['password'] = Hash::make($attr['password']);
            } else {
                unset($attr['password']);
            }

            $user->update($attr);
            $user->syncRoles($attr['s_idrole']);

            session()->flash('success', 'Data Berhasil diupdate.');
        } catch (\Exception $ex) {
            report($ex);
            session()->flash('error', 'Data gagal diupdate.');
        }
        return redirect()->route('setting-user');
    }

    public function datagrid(Request $request)
    {
        $response = (new User())->select(
            'users.id',
            'users.uuid',
            'users.name',
            'users.username',
            'users.email',
            'users.created_at',
            'roles.name as namaroles'
        )->leftJoin('roles', 'roles.id', '=', 'users.s_idrole');
        if (!empty($request['sorting'])) {
            $response = $response->orderBy($request['sorting']['key'], $request['sorting']['order']);
        } else {
            $response = $response->orderBy('id');
        }

        if ($request['filter']['name'] != null) {
            $response = $response->where('users.name', 'ilike', "%" . $request['filter']['name'] . "%");
        }
        if ($request['filter']['username'] != null) {
            $response = $response->where('users.username', 'ilike', "%" . $request['filter']['username'] . "%");
        }
        if ($request['filter']['email'] != null) {
            $response = $response->where('users.email', 'ilike', "%" . $request['filter']['email'] . "%");
        }
        if ($request['filter']['created_at'] != null) {
            $date = explode(' - ', $request['filter']['created_at']);
            $startDate = date('Y-m-d', strtotime($date[0]));
            $endDate = date('Y-m-d', strtotime($date[1] . "+1day")); // karena di db pakai date time maka tambah 1 hari
            $response = $response->whereBetween('created_at', [$startDate, $endDate]);
        }
        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];
        foreach ($response as $v) {
            $dataArr[] = [
                'name' => $v['name'],
                'username' => $v['username'],
                'email' => $v['email'],
                'role' => $v['namaroles'],
                'created_at' => date('d-m-Y', strtotime($v['created_at'])),
                'actionList' => [
                    [
                        'actionName' => 'edit',
                        'actionUrl' => '/setting-user/edit/' . $v['uuid'] . '',
                        'actionActive' => true
                    ],
                    [
                        'actionName' => 'delete',
                        'actionUrl' => 'javascript:showDeleteDialog(' . $v['id'] . ')',
                        'actionActive' => true
                    ]
                ]
            ];
        }
        $response = [
            'data' => [
                'content' => $dataArr,
                'number' => $response->currentPage() - 1,
                'size' => $response->perPage(),
                'first' => $response->onFirstPage(),
                'last' => $response->lastPage() == $response->currentPage() ? true : false,
                'totalPages' => $response->lastPage(),
                'numberOfElements' => $response->count(),
                'totalElements' => $response->total()
            ]
        ];
        return response()->json(
            $response,
            200,
            ['Content-Type' => 'application/json;charset=UTF-8', 'Charset' => 'utf-8'],
            JSON_UNESCAPED_UNICODE
        );
    }

    public function detail(Request $request)
    {
        $role = User::where('id', '=', $request->query('id'))->get();
        return response()->json(
            $role,
            200,
            ['Content-Type' => 'application/json;charset=UTF-8', 'Charset' => 'utf-8'],
            JSON_UNESCAPED_UNICODE
        );
    }

    public function delete(Request $request)
    {
        User::where('id', '=', $request->query('id'))->delete();
    }

    public function generateUserDesa()
    {
        try {
            $kelurahan = Kelurahan::get();
            foreach ($kelurahan as $key => $value) {
                $username = strtolower(str_replace(' ', '_', $value->s_nama_kelurahan));
                $data = [
                    'uuid' => Uuid::uuid4()->getHex(),
                    'name' => 'LURAH ' . $value->s_nama_kelurahan,
                    'username' => $username,
                    'email' => $username. '@mail.com',
                    'password' => Hash::make('rahasia'),
                    's_idrole' => 10,
                    's_idkelurahan' => $value->id,
                ];

                User::create($data);
            }
            echo 'Berhasil';
        } catch (\Throwable $th) {
            echo 'Gagal';
        }
    }
}
