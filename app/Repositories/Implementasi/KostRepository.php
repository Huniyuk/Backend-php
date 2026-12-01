<?php

        namespace App\Repositories\Implementasi;


        use App\Models\Kost;
        use App\Models\Fasilitas;
        use App\Models\FasilitasKost;
        use App\Models\Kategori;
        use App\Models\KategoriKost;
        use App\Models\KostUser;
        use App\Models\OwnerKost;
        use App\Models\User;
        use App\Repositories\Contracts\KostRepositoryInterface;
        use App\Repositories\KategoriRepository;


        class KostRepository implements KostRepositoryInterface {


            protected $kategoriRepository;
            public function __construct(KategoriRepository $kategoriRepository) {

                $this->kategoriRepository = $kategoriRepository;

            } 

            public function create_kost(array $data, $user_id) {

                $data_fasilitas = !empty($data['nama_fasilitas']) ? Fasilitas::where('nama_fasilitas', $data['nama_fasilitas'])->first() : null;
                $data_kategori = !empty($data['nama_kategori']) ? Kategori::where('nama_kategori', $data['nama_kategori'])->first() : null;
                $kategoriId = $data['kategori_id'] ?? $data_kategori?->kategori_id ?? null;

                $getinput = [
                    'user_id' => $data['user_id'] ?? auth()->id(),
                    'nama_kost' => $data['nama_kost'],
                    'jumlah_kamar' => $data['jumlah_kamar'],
                    'status_kamar' => $data['status_kamar'],
                    'alamat' => $data['alamat'] ?? null,
                    'harga' => $data['harga'] ?? null,
                    'biaya_listrik_air' => $data['biaya_listrik_air'] ?? 0,
                    'biaya_kebersihan_keamanan' => $data['biaya_kebersihan_keamanan'] ?? 0,
                    'diskon_persen' => $data['diskon_persen'] ?? 0,
                    'diskon_nominal' => $data['diskon_nominal'] ?? 0,
                    'kapasitas_per_kamar' => $data['kapasitas_per_kamar'] ?? 1,
                    'deskripsi' => $data['deskripsi'] ?? null,
                    'status_verifikasi' => $data['status_verifikasi'] ?? 'pending',
                    'catatan_admin' => $data['catatan_admin'] ?? null,
                    'foto_kost' => $data['foto_kost'] ?? null,
                    'kategori_id' => $kategoriId,
                    'sisa_kamar' => $data['sisa_kamar'] ?? null,
                ];


                $data_kost = Kost::create($getinput);


                $inputOwner = [

                    'user_id' => $user_id,
                    'kost_id' => $data_kost->kost_id

                ];

                if ($data_fasilitas) {
                    $inputFasilitas = [
                        'kost_id' => $data_kost->kost_id,
                        'fasilitas_id' => $data_fasilitas->fasilitas_id,
                    ];
                    FasilitasKost::create($inputFasilitas);
                }

                if ($kategoriId) {
                    $inputKategori = [
                        'kategori_id' => $kategoriId,
                        'kost_id' => $data_kost->kost_id,
                    ];
                    KategoriKost::create($inputKategori);
                }

                
                OwnerKost::create($inputOwner);

                return $data_kost;
            }

            public function view_all() {

                return Kost::with(['kategori', 'fasilitas'])->get();

            }

            public function view_kost($id) {

                return Kost::with(['kategori', 'fasilitas', 'user'])->findOrFail($id);

            }

            public function update_kost(array $data) {
                $id = $data['kost_id'] ?? $data['id'] ?? null;
                $kost = $id ? Kost::find($id) : null;
                if (!$kost) {
                    $kost = Kost::first();
                }

                if (!$kost) {
                    return null;
                }

                $updateData = array_filter([
                    'nama_kost' => $data['nama_kost'] ?? null,
                    'jumlah_kamar' => $data['jumlah_kamar'] ?? null,
                    'status_kamar' => $data['status_kamar'] ?? null,
                    'alamat' => $data['alamat'] ?? null,
                    'harga' => $data['harga'] ?? null,
                    'biaya_listrik_air' => $data['biaya_listrik_air'] ?? null,
                    'biaya_kebersihan_keamanan' => $data['biaya_kebersihan_keamanan'] ?? null,
                    'diskon_persen' => $data['diskon_persen'] ?? null,
                    'diskon_nominal' => $data['diskon_nominal'] ?? null,
                    'kapasitas_per_kamar' => $data['kapasitas_per_kamar'] ?? null,
                    'deskripsi' => $data['deskripsi'] ?? null,
                    'status_verifikasi' => $data['status_verifikasi'] ?? null,
                    'catatan_admin' => $data['catatan_admin'] ?? null,
                    'foto_kost' => $data['foto_kost'] ?? null,
                    'kategori_id' => $data['kategori_id'] ?? null,
                    'sisa_kamar' => $data['sisa_kamar'] ?? null,
                ], fn($val) => !is_null($val));

                $kost->update($updateData);

                return $kost->fresh();
            }

            public function delete_kost($id) {

                $data_kost = Kost::find($id);

                return $data_kost ? $data_kost->delete() : false;

            }

            public function filter(array $data) {

                return Kost::query()
                

                ->when($data['harga_min'] ?? null, function ($query,$harga_min) {

                    $query->where('harga', '>=' , $harga_min);
                })

                ->when($data['harga_max'] ?? null, function ($query,$harga_max) {
                    $query->where('harga' , '<=' , $harga_max);
                })

                ->when($data['nama_kategori'] ?? null, function ($query, $kategori) {

                    $query->whereHas('kategori',function ($q) use ($kategori) {
                        $q->where('nama_kategori', 'LIKE', "%{$kategori}");
                    });
                })

                ->when($data['alamat'] ?? null, function ($query,$alamat) {

                    $query->where('alamat', 'LIKE', "%{$alamat}");
                })

                ->with('kategori')
                ->paginate(10);



            }


            public function viewDetailKost($id) {

                $data_kost = Kost::where('kost_id',$id)->first();

                return $data_kost;


            }

            public function verifikasi($id, $status) {

                $data_kost = Kost::where('kost_id',$id)->first();
                
                if (!$data_kost) {
                        return null;
                }

                $update_kost = [

                    'status_verifikasi' => $status

                ];

                $data_kost->update($update_kost);

                return $data_kost;


            }


            public function rent($id_kost, $id_user, array $data) {


                $data_kost = Kost::where('kost_id',$id_kost)->first();


                $getinput = [

                    'user_id' => $id_user,
                    'kost_id' => $id_kost,
                    'tanggal_masuk' => $data['tanggal_masuk'],
                    'durasi_bulan' => $data['durasi_bulan'],
                    'tanggal_keluar' => $data['tanggal_keluar'],
                    'total_harga' => $data_kost->harga,
                    'status' => 'pending'

                ];


                return KostUser::create($getinput);


            }

            public function viewRentUser($id) {

                return KostUser::where('user_id',$id)->whereIn('status',['pending','disetujui'])->get();


            }

            public function updateRent($id_kost, array $data) {

                $data_kost = KostUser::where('kost_id',$id_kost)->first();

                $data_kost->update([
                    'status' => $data['status'],
                    'alasan_penolakan' => $data['alasan_penolakan']
                ]);


                return $data_kost;


            }

            public function viewReservasi() {

                
                return KostUser::with(['user', 'kost'])->get();


            }

            public function filterReservarsi(array $data) {


            return KostUser::query()

            ->when($data['status'] ?? null, function ($query,$status) {

                    $query->where('status', 'LIKE',"%{$status}%");
                })

                ->get();

            }



        }







    ?>
