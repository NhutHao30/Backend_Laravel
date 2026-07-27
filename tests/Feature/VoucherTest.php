<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\KhuyenMai;

class VoucherTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Cần gọi API setup-vouchers vì table khuyenmai được tạo động qua route này, không có file migration chuẩn
        $this->getJson('/api/setup-vouchers');
    }

    /**
     * Test apply valid voucher
     */
    public function test_can_apply_valid_voucher()
    {
        // Tạo một voucher hợp lệ
        KhuyenMai::create([
            'MA_VOUCHER' => 'TESTVOUCHER',
            'TEN_VOUCHER' => 'Voucher Test 10%',
            'LOAI_GIAM' => 'PHAN_TRAM',
            'GIA_TRI' => 10,
            'DON_TOI_THIEU' => 100000,
            'GIAM_TOI_DA' => 50000,
            'SO_LUONG_GIOI_HAN' => 100,
            'SO_LUONG_DA_DUNG' => 0,
            'NGAY_BAT_DAU' => now()->subDay(),
            'NGAY_KET_THUC' => now()->addDays(10),
            'TRANG_THAI' => true
        ]);

        $response = $this->postJson('/api/vouchers/apply', [
            'voucher_code' => 'TESTVOUCHER',
            'total_amount' => 200000
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'voucher_code' => 'TESTVOUCHER',
                     'discount_amount' => 20000 // 10% of 200,000
                 ]);
    }

    /**
     * Test apply voucher below minimum amount
     */
    public function test_cannot_apply_voucher_below_minimum_amount()
    {
        KhuyenMai::create([
            'MA_VOUCHER' => 'TESTVOUCHER2',
            'TEN_VOUCHER' => 'Voucher Test 50K',
            'LOAI_GIAM' => 'TIEN_MAT',
            'GIA_TRI' => 50000,
            'DON_TOI_THIEU' => 300000,
            'SO_LUONG_GIOI_HAN' => 100,
            'SO_LUONG_DA_DUNG' => 0,
            'NGAY_BAT_DAU' => now()->subDay(),
            'NGAY_KET_THUC' => now()->addDays(10),
            'TRANG_THAI' => true
        ]);

        $response = $this->postJson('/api/vouchers/apply', [
            'voucher_code' => 'TESTVOUCHER2',
            'total_amount' => 200000 // Below 300000
        ]);

        $response->assertStatus(400)
                 ->assertJson([
                     'error' => 'Đơn hàng chưa đạt giá trị tối thiểu để áp dụng mã này'
                 ]);
    }
    
    /**
     * Test apply expired voucher
     */
    public function test_cannot_apply_expired_voucher()
    {
        KhuyenMai::create([
            'MA_VOUCHER' => 'EXPIRED',
            'TEN_VOUCHER' => 'Voucher Hết Hạn',
            'LOAI_GIAM' => 'TIEN_MAT',
            'GIA_TRI' => 10000,
            'DON_TOI_THIEU' => 0,
            'SO_LUONG_GIOI_HAN' => 100,
            'SO_LUONG_DA_DUNG' => 0,
            'NGAY_BAT_DAU' => now()->subDays(10),
            'NGAY_KET_THUC' => now()->subDays(1), // Expired
            'TRANG_THAI' => true
        ]);

        $response = $this->postJson('/api/vouchers/apply', [
            'voucher_code' => 'EXPIRED',
            'total_amount' => 200000
        ]);

        $response->assertStatus(400)
                 ->assertJson([
                     'error' => 'Mã giảm giá đã hết hạn'
                 ]);
    }
}
