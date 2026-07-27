<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\TinTuc;
use App\Models\ChiTietTinTuc;
use App\Models\BinhLuan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NewsController extends Controller
{
    // ==========================================
    // PUBLIC API
    // ==========================================

    public function index(Request $request)
    {
        $query = TinTuc::query()->orderBy('NGAYDANG', 'desc');

        if ($request->has('limit')) {
            return response()->json($query->limit($request->limit)->get());
        }

        return response()->json($query->paginate(9));
    }

    public function show($id)
    {
        $news = TinTuc::with('chitiets')->find($id);
        if (!$news) {
            return response()->json(['error' => 'Không tìm thấy tin tức'], 404);
        }
        return response()->json($news);
    }

    public function getComments($id)
    {
        $comments = BinhLuan::with(['khachhang' => function ($q) {
            $q->select('MAKH', 'HOTEN', 'USERNAME');
        }])->where('MATINTUC', $id)->orderBy('NGAYDANG', 'desc')->get();

        return response()->json($comments);
    }

    public function postComment(Request $request, $id)
    {
        $user = Auth::guard('api')->user();
        if (!$user) {
            return response()->json(['error' => 'Bạn cần đăng nhập để bình luận'], 401);
        }

        $khachhang = $user->khachhang;
        if (!$khachhang) {
            return response()->json(['error' => 'Chỉ khách hàng mới có thể bình luận'], 403);
        }

        $request->validate([
            'noidung' => 'required|string|max:500'
        ]);

        $comment = BinhLuan::create([
            'MAKH' => $khachhang->MAKH,
            'MATINTUC' => $id,
            'NOIDUNG' => $request->noidung,
            'NGAYDANG' => now()
        ]);

        return response()->json(['message' => 'Bình luận thành công', 'data' => $comment], 201);
    }

    // ==========================================
    // ADMIN API
    // ==========================================

    public function adminIndex(Request $request)
    {
        $query = TinTuc::query()->orderBy('created_at', 'desc');

        if ($request->has('search')) {
            $search = $request->search;
            $query->where('TIEUDE', 'like', "%{$search}%");
        }

        return response()->json($query->paginate(10));
    }

    public function store(Request $request)
    {
        $request->validate([
            'TIEUDE' => 'required|string|max:200',
            'MOTA' => 'nullable|string|max:1000',
            'HINHANH' => 'nullable|string|max:255',
            'chitiets' => 'nullable|array'
        ]);

        DB::beginTransaction();
        try {
            // Generate ID: TT001, TT002...
            $lastNews = TinTuc::orderBy('MATINTUC', 'desc')->first();
            $newId = 'TT001';
            if ($lastNews) {
                $num = intval(substr($lastNews->MATINTUC, 2)) + 1;
                $newId = 'TT' . str_pad($num, 3, '0', STR_PAD_LEFT);
            }

            $news = TinTuc::create([
                'MATINTUC' => $newId,
                'TIEUDE' => $request->TIEUDE,
                'MOTA' => $request->MOTA,
                'HINHANH' => $request->HINHANH,
                'NGAYDANG' => now()->toDateString()
            ]);

            if ($request->has('chitiets')) {
                foreach ($request->chitiets as $chitiet) {
                    ChiTietTinTuc::create([
                        'MATINTUC' => $newId,
                        'BOCUC' => $chitiet['BOCUC'] ?? 'paragraph',
                        'ARTICLE' => $chitiet['ARTICLE'] ?? '',
                        'HINHANH' => $chitiet['HINHANH'] ?? null,
                    ]);
                }
            }

            DB::commit();
            return response()->json(['message' => 'Thêm tin tức thành công', 'data' => $news], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Lỗi: ' . $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $news = TinTuc::find($id);
        if (!$news) {
            return response()->json(['error' => 'Không tìm thấy'], 404);
        }

        DB::beginTransaction();
        try {
            $news->update([
                'TIEUDE' => $request->TIEUDE ?? $news->TIEUDE,
                'MOTA' => $request->MOTA ?? $news->MOTA,
                'HINHANH' => $request->HINHANH ?? $news->HINHANH,
            ]);

            if ($request->has('chitiets')) {
                ChiTietTinTuc::where('MATINTUC', $id)->delete();
                foreach ($request->chitiets as $chitiet) {
                    ChiTietTinTuc::create([
                        'MATINTUC' => $id,
                        'BOCUC' => $chitiet['BOCUC'] ?? 'paragraph',
                        'ARTICLE' => $chitiet['ARTICLE'] ?? '',
                        'HINHANH' => $chitiet['HINHANH'] ?? null,
                    ]);
                }
            }

            DB::commit();
            return response()->json(['message' => 'Cập nhật thành công']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Lỗi: ' . $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        $news = TinTuc::find($id);
        if (!$news) {
            return response()->json(['error' => 'Không tìm thấy'], 404);
        }

        DB::beginTransaction();
        try {
            BinhLuan::where('MATINTUC', $id)->delete();
            ChiTietTinTuc::where('MATINTUC', $id)->delete();
            $news->delete();
            DB::commit();
            return response()->json(['message' => 'Xóa thành công']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Lỗi: ' . $e->getMessage()], 500);
        }
    }
}
