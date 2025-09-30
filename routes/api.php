<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

// default endpoint API: http://belajar_API/api/

// Product Controller
// menampung semua logika dan perintah yang diarahkan
// dari endpoint url disini (api.php)
use App\Http\Controllers\ProductController;

/**
 * API Resource untuk model Product
 */
// 1. Ambil semua data produk beserta pemiliknya (user)
// action url = [NamaController::class, 'method']
Route::get('/products/semuanya', [ProductController::class, 'index']);
// 2. Cari produk tersedia berdasarkan nama
Route::get('/products/cari', [ProductController::class, 'search']);
// Untuk Menambah product
Route::post('/products/tambah', [ProductController::class, 'store']);
// Untuk Mengubah product
Route::put('/products/ubah/{id}', [ProductController::class, 'update']);
// Untuk Menghapus data
Route::delete('/products/hapus/{id}', [ProductController::class, 'destroy']);
// Untuk Menampilkan data
Route::get('/products/tampilkan/{id}', [ProductController::class, 'show']);




// route ambil semua data user
// method: GET
Route::get('/users', function() {
    // panggil semua data user dan simpan dalam variabel $users
    //method with() digunakan untuk mengikutsertakan relasi 
    //relasi yang disebutkan sesuai dengan nama method pada model
    $users = User::query()->with('products')->get();
    // convert kedalam format JSON
    $json_users = json_encode($users);
    // berikan data (response) json ke aplikasi yang meminta (request)
    return $json_users;
});

// route cari user berdasarkan id
// method: GET
Route::get('/user/find', function(Request $request){
    //cari user
    //$user = User::find($request->id);
    //cari user dengan relasi
    $user = User::query()
                ->where('id',$request->id)
                ->with('products')
                ->get();
    return json_encode($user);
});

// route cari user berdasarkan kemiripan nama atau email
// method: GET
Route::get('/user/search', function(Request $request){
    // cari user berdasarkan string nama
    $users = User::where('name', 'like', '%' . $request->nama.'%')
            ->orWhere('email', 'like', '%'.$request->nama.'%')
            ->get();
    // SELECT * FROM users
    return json_encode($users);
});

// Registrasi User
// Parameter name, email, phone, password
// Password harus di hash sebelum disimpan ke tabel
Route::post('/register', function (Request $r){
    try{
        // Validasi data
        $validated = $r->validate([
            // params 
            'nama'     => 'required|max:255',
            'surel'    => 'required|email|unique:users,email',
            'telp'     => 'required|unique:users,phone',
            'sandi'    => 'required|min:6'
        ]);
        // tambahkan data untuk baru
        $new_user = User::query()->create([
            'name'  => $r->nama,
            'email' => $r->surel,
            'phone' => $r->telp,
            'password' => Hash::make($r->sandi)  
        ]);
        // return data user
        return response()->json($new_user);

    } catch (ValidationException $e) {
        return $e->validator->errors();
    }
});


// Ubah Data User
// parameter nama, surel, telp, sandi
// method PUT' atau 'PATCH'
// Data user yang akan diubah dicari berdasarkan id yang dikirim
// Pada contoh ini, id akan langsung diasosiasikan ke model User
Route::put('/user/edit/{user}', function (Request $r, User $user) {
    try {
        // Validasi ubah data
        $validated = $r->validate([
                'nama'     => 'max:255',
                'surel'    => 'email|unique:users,email,'.$user->id,
                'telp'     => 'unique:users,phone,'.$user->id,
                'sandi'    => 'min:6'
            ]);

            //------------ cara yang sederhana
            // $user->update([
            //     'name'      => $r->nama ?? $user->name,
            //     'email'     => $r->surel ?? $user->email,
            //     'phone'     => $r->telp ?? $user->phone,
            //     'password'  => $r->sandi
            //                     ? Hash::make($r->sandi)
            //                     : $user->password
            // ]);

            //---------------- cara yang kompleks
            // salin data yang diterima ke variabel baru
            $data = $r->all();
            // jika ada data password pada array $data
            if (array_key_exists('sandi', $data)) {
                // replace isi sandi dengan hasil Hash sandi
                $data['sandi'] = Hash::make($data['sandi']);
            }
            // ubah data user
            $user->update([
                'name' => $data['nama'] ?? $user->name,
                'email' => $data['surel'] ?? $user->email,
                'phone' => $data['telp'] ?? $user->phone,
                'password' => $data['sandi'] ?? $user->password
            ]);
            //------------------ berakhirnya cara yang kompleks
            // kembalikan data user yang sudah diubah beserta pesan sukses
            return response()->json([
                'pesan' => 'Sukses diubah!', 'user' => $user,
            ]);

        } catch (ValidationException $e) {
            return $e->validator->errors();
    }
});

Route::delete('/user/delete', function (Request $r){
    // Temukan user berdasarkan id yang dikirim
    $user = User::find($r->id);
    // respon jika user tidak ditemukan
    if (! $user)
        return response()->json([
            'pesan' => 'Gagal! User tidak ditemukan.'
        ]);

    // hapus data user jika ada
    $user->delete();
    return response()->json([
        'pesan'=> 'Sukses! User berhasil dihapus.'
    ]);
});




// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');
