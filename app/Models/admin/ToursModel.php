<?php

namespace App\Models\admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;

class ToursModel extends Model
{
    use HasFactory;

    protected $table = 'tbl_tours';

    public function getAllTours()
    {
        return DB::table($this->table)
            ->orderBy('tourId', 'DESC')
            ->get();
    }

    public function createTours($data)
    {
        return DB::table($this->table)->insertGetId($data);
    }

    public function uploadImages($data)
    {
        return DB::table('tbl_images')->insert($data);
    }

    // public function uploadTempImages($data)
    // {
    //     return DB::table('tbl_temp_images')->insert($data);
    // }

    public function addTimeLine($data)
    {
        return DB::table('tbl_timeline')->insert($data);
    }

    public function updateTour($tourId,$data){
        $updated = DB::table($this->table)
        ->where('tourId',$tourId)
        ->update($data);

        return $updated;
    }
    public function deleteTour($tourId)
    {
        try {
            return DB::transaction(function () use ($tourId) {
                // Lấy danh sách ảnh để xóa file trên disk trước khi xóa record
                $images = DB::table('tbl_images')
                    ->where('tourId', $tourId)
                    ->get(['imageURL']);

                foreach ($images as $img) {
                    if (!empty($img->imageURL)) {
                        $path = public_path('admin/assets/images/gallery-tours/' . $img->imageURL);
                        if (File::exists($path)) {
                            // Thử xóa file, log nếu thất bại nhưng không chặn quy trình xóa DB
                            try { File::delete($path); } catch (\Throwable $e) { Log::warning('Delete image file failed: '.$path.' - '.$e->getMessage()); }
                        }
                    }
                }

                // Xóa dữ liệu liên quan (nếu không có bản ghi, delete() trả 0 vẫn coi là hợp lệ)
                DB::table('tbl_timeline')->where('tourId', $tourId)->delete();
                DB::table('tbl_images')->where('tourId', $tourId)->delete();

                // Xóa tour cha
                $deleted = DB::table($this->table)->where('tourId', $tourId)->delete();

                if ($deleted) {
                    return ['success' => true, 'message' => 'Tour đã được xóa thành công.'];
                }

                return ['success' => false, 'message' => 'Không tìm thấy tour để xóa hoặc xóa thất bại.'];
            });
        } catch (\Throwable $e) {
            Log::error('Delete tour failed: '.$e->getMessage(), ['tourId' => $tourId]);
            return ['success' => false, 'message' => 'Không thể xóa do ràng buộc dữ liệu hoặc lỗi hệ thống.'];
        }
    }

    public function getTour($tourId){
        return DB::table($this->table)->where('tourId', $tourId)->first();
    }

    public function getImages($tourId){
        return DB::table('tbl_images')->where('tourId', $tourId)->get();
    }

    public function getTimeLine($tourId){
        return DB::table('tbl_timeline')->where('tourId', $tourId)->get();
    }

    public function deleteData($tourId, $tbl){
        return DB::table($tbl)->where('tourId', $tourId)->delete();
    }

}
