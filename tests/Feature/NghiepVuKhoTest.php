<?php

namespace Tests\Feature;

use App\Models\ChiTietDonDatHang;
use App\Models\ChiTietPhieuNhap;
use App\Models\ChiTietPhieuXuat;
use App\Models\DonDatHang;
use App\Models\DonHangBan;
use App\Models\KhachHang;
use App\Models\Kho;
use App\Models\Lo;
use App\Models\NguoiDung;
use App\Models\NhaCungCap;
use App\Models\PhieuKiemKe;
use App\Models\PhieuNhapKho;
use App\Models\PhieuXuatKho;
use App\Models\SanPham;
use App\Models\VaiTro;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Chạy lại số liệu của 08-kich-ban-dau-cuoi.md và các quy tắc BR liên quan đến tồn kho.
 */
class NghiepVuKhoTest extends TestCase
{
    use RefreshDatabase;

    private array $u = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['QUAN_TRI' => 'Quản trị', 'QL_KHO' => 'Quản lý kho', 'NV_KHO' => 'Nhân viên kho', 'KE_TOAN' => 'Kế toán', 'KINH_DOANH' => 'Kinh doanh'] as $ma => $ten) {
            VaiTro::create(['Ma_vai_tro' => $ma, 'Ten_vai_tro' => $ten]);
        }
        Kho::create(['Ma_kho' => 'HN', 'Ten_kho' => 'Kho Hà Nội', 'Dia_chi' => 'Hà Nội']);
        Kho::create(['Ma_kho' => 'HCM', 'Ten_kho' => 'Kho TP.HCM', 'Dia_chi' => 'TP.HCM']);

        foreach ([
            'qlkho' => ['QL_KHO', 'HN'], 'nvkho' => ['NV_KHO', 'HN'], 'nvhcm' => ['NV_KHO', 'HCM'],
            'kinhdoanh' => ['KINH_DOANH', null],
        ] as $ten => [$vaiTro, $kho]) {
            $this->u[$ten] = (new NguoiDung)->forceFill([
                'Ma_nguoi_dung' => 'ND_' . $ten, 'Ten_dang_nhap' => $ten, 'Mat_khau' => 'matkhau123',
                'Ho_ten' => $ten, 'Email' => "{$ten}@example.com", 'Ma_vai_tro' => $vaiTro, 'Ma_kho' => $kho,
                'Phai_doi_mat_khau' => false,
            ]);
            $this->u[$ten]->save();
        }

        SanPham::create(['Ma_san_pham' => 'SP001', 'Ten_san_pham' => 'Château Dupont Rouge', 'Nien_vu' => 2018, 'Loai_vang' => 'Đỏ',
            'Quoc_gia' => 'Pháp', 'Nha_san_xuat' => 'Dupont', 'Dung_tich' => 750, 'Gia_niem_yet' => 1200000, 'Gia_von_binh_quan' => 800000]);
        SanPham::create(['Ma_san_pham' => 'SP002', 'Ten_san_pham' => 'Chablis Blanc', 'Loai_vang' => 'Trắng',
            'Quoc_gia' => 'Pháp', 'Nha_san_xuat' => 'Chablis', 'Dung_tich' => 750, 'Gia_niem_yet' => 650000, 'Gia_von_binh_quan' => 0]);
        NhaCungCap::create(['Ma_ncc' => 'NCC01', 'Ten_ncc' => 'Vignobles Dupont', 'Quoc_gia' => 'Pháp']);
        KhachHang::create(['Ma_khach_hang' => 'KH01', 'Ten_khach_hang' => 'Nhà hàng Sen Tây Hồ', 'Loai_khach_hang' => 'Doanh nghiệp', 'So_dien_thoai' => '0900000001']);

        // Tồn đầu kỳ: L2201 = 10 chai SP001 tại HN
        Lo::create(['Ma_lo' => 'L2201', 'Ma_san_pham' => 'SP001', 'Ma_lo_ncc' => 'LOT-FR-2201']);
        DB::table('Ton_kho')->insert(['Ma_kho' => 'HN', 'Ma_lo' => 'L2201', 'Ton_thuc' => 10, 'Ngay_nhap_dau_tien' => '2026-01-15 08:00:00']);
    }

    public function test_tron_kich_ban_ton_kho_va_gia_von_khop_bang_doi_chieu(): void
    {
        // KB1 — nhập hai đợt
        $don = $this->donDatHang(['SP001' => [100, 900000], 'SP002' => [60, 500000]]);
        $this->nhapNcc($don, ['L2301' => ['SP001', 58, 2], 'M2301' => ['SP002', 60, 0]]);
        $this->assertGiaVon('885294.12', 'SP001');
        $this->assertGiaVon('500000.00', 'SP002');
        $this->assertSame('Nhận một phần', $don->fresh()->Trang_thai);

        $this->nhapNcc($don, ['L2305' => ['SP001', 30, 0]]);
        $this->assertGiaVon('889795.92', 'SP001');
        $this->assertTon(['L2201' => 10, 'L2301' => 58, 'L2305' => 30]);

        // KB2 — bán 24 chai chiết khấu 5%, FIFO lấy L2201 rồi L2301, xuất kho
        $px1 = $this->banHang(24, 5);
        $this->assertNull($px1->Trang_thai_hoan_hang);
        $this->assertSame(['L2201' => 10, 'L2301' => 14], $this->phanBo($px1));
        $this->assertSame(1140000, (int) DB::table('Chi_tiet_don_ban')->value('Don_gia_ban'));
        $this->xuatKho($px1)->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->assertSame('889795.92', number_format((float) ChiTietPhieuXuat::where('Ma_phieu_xuat', $px1->Ma_phieu_xuat)->value('Gia_von_xuat'), 2, '.', ''));
        $this->assertTon(['L2201' => 0, 'L2301' => 44, 'L2305' => 30]);

        // KB3 — đổi lô 6 chai hỏng từ L2301 sang L2305, rồi xuất
        $px2 = $this->banHang(20);
        $this->doiLo($px2, 'L2301', 6, ['L2305' => 6])->assertSessionMissing('error');
        $this->assertTon(['L2301' => 38, 'L2305' => 30]);
        $this->assertSame(6, (int) ChiTietPhieuXuat::where('Ma_phieu_xuat', $px2->Ma_phieu_xuat)->sum('So_luong_hong'));
        $this->xuatKho($px2)->assertSessionMissing('error');
        $this->assertTon(['L2301' => 24, 'L2305' => 24]);

        // KB4/KB5 — giữ hết 48 chai rồi đổi lô: không còn lô thay thế khả dụng
        $px3 = $this->banHang(48);
        $this->doiLo($px3, 'L2301', 5, ['L2305' => 5])->assertSessionHas('error', 'Không còn lô nào đủ hàng. Liên hệ Kinh doanh để hủy đơn.');
        $this->assertTon(['L2301' => 24, 'L2305' => 24]);

        // KB4 — kiểm kê: người đếm không tự duyệt (BR08), duyệt ghi đè tồn
        $pkk = StockService::taoPhieuKiemKe($this->u['qlkho'], 'HN', ['L2301', 'L2305', 'M2301']);
        StockService::luuDemKiemKe($pkk, $this->u['nvkho'], [
            'L2301' => ['So_luong_thuc_te' => 19, 'Ly_do_chenh_lech' => 'Nghi thất lạc'],
            'L2305' => ['So_luong_thuc_te' => 24], 'M2301' => ['So_luong_thuc_te' => 60],
        ], true);
        $this->assertSame('Chờ duyệt', $pkk->fresh()->Trang_thai);
        $this->assertThrowsMessage('Người đếm không được duyệt phiếu kiểm kê.', fn () => StockService::duyetKiemKe($pkk->fresh(), $this->u['nvkho']));
        StockService::duyetKiemKe($pkk->fresh(), $this->u['qlkho']);
        $this->assertTon(['L2301' => 19, 'L2305' => 24]);
        $this->assertSame('889795.92', number_format((float) DB::table('Chi_tiet_kiem_ke')->where('Ma_lo', 'L2301')->value('Gia_von_dieu_chinh'), 2, '.', ''));

        // KB5 — hủy đơn thiếu tồn
        $this->actingAs($this->u['kinhdoanh'])
            ->post("/kinh-doanh/don-ban/{$px3->Ma_don_hang_ban}/huy", ['ly_do_huy' => 'Kho không đủ hàng sau kiểm kê'])
            ->assertSessionMissing('error');
        $this->assertSame('Đã hủy', $px3->fresh()->Trang_thai_giao_hang);

        // KB6 — khách trả 6 chai L2301 của PX đầu tiên; trả quá số đã xuất bị chặn (BR15)
        StockService::capNhatKetQuaGiao($px1->fresh(), $this->u['nvkho'], 'Giao thành công');
        $traQua = $this->phieuTraHang($px1, ['L2301' => 15]);
        $this->assertThrowsMessage('Số lượng nhập lại của lô L2301 vượt số đã xuất (14 chai).', fn () => StockService::nhapKho($traQua));
        $traQua->chiTiets()->delete();
        $traQua->delete();

        StockService::nhapKho($this->phieuTraHang($px1, ['L2301' => 6]));
        $this->assertTon(['L2301' => 25, 'L2305' => 24]);
        $this->assertGiaVon('889795.92', 'SP001');
        $this->assertSame('Đã nhập lại kho', $px1->fresh()->Trang_thai_hoan_hang);
    }

    public function test_br02_nhap_vuot_so_con_lai_bi_chan_va_khong_doi_ton(): void
    {
        $don = $this->donDatHang(['SP001' => [100, 900000]]);
        $phieu = $this->phieuNhapNcc($don, ['L2301' => ['SP001', 99, 2]]);

        $this->assertThrowsMessage('Số lượng nhập của Château Dupont Rouge vượt số còn lại của đơn (100 chai).', fn () => StockService::nhapKho($phieu));
        $this->assertSame('Đang cập nhật', $phieu->fresh()->Trang_thai);
        $this->assertSame(0, (int) DB::table('Ton_kho')->where('Ma_lo', 'L2301')->value('Ton_thuc'));
    }

    public function test_xac_nhan_nhap_hai_lan_chi_cong_ton_mot_lan(): void
    {
        $don = $this->donDatHang(['SP001' => [100, 900000]]);
        $phieu = $this->phieuNhapNcc($don, ['L2301' => ['SP001', 10, 0]]);
        $banCu = $phieu->replicate()->forceFill(['Ma_phieu_nhap' => $phieu->Ma_phieu_nhap]); // bản đọc trước khi người kia xác nhận

        StockService::nhapKho($phieu);
        $this->assertThrowsMessage(StockService::MSG_DA_XU_LY, fn () => StockService::nhapKho($banCu));
        $this->assertTon(['L2301' => 10]);
    }

    public function test_chung_tu_kho_khac_tra_ve_403(): void
    {
        $don = $this->donDatHang(['SP001' => [100, 900000]]);
        $this->nhapNcc($don, ['L2301' => ['SP001', 10, 0]]);
        $px = $this->banHang(5);

        $this->actingAs($this->u['nvhcm'])->get("/nv-kho/phieu-xuat/{$px->Ma_phieu_xuat}")->assertForbidden();
        $this->actingAs($this->u['nvhcm'])->get('/nv-kho/phieu-xuat/PX-KHONG-CO')->assertNotFound();
        $this->actingAs($this->u['nvkho'])->get("/nv-kho/phieu-xuat/{$px->Ma_phieu_xuat}")->assertOk();
    }

    public function test_khach_chua_dang_nhap_duoc_chuyen_ve_dang_nhap(): void
    {
        $this->get('/')->assertRedirect('/dang-nhap');
    }

    // ---------------------------------------------------------------- helpers

    private function donDatHang(array $dong): DonDatHang
    {
        $don = DonDatHang::create([
            'Ma_don_dat_hang' => 'DDH-2026-0001', 'Ma_ncc' => 'NCC01', 'Ma_kho' => 'HN', 'Ma_nguoi_lap' => 'ND_qlkho',
            'Ngay_lap' => '2026-08-18', 'Ngay_du_kien_nhan_du' => '2026-08-30', 'Trang_thai' => 'Đã gửi NCC',
        ]);
        foreach ($dong as $maSp => [$sl, $gia]) {
            ChiTietDonDatHang::create(['Ma_don_dat_hang' => $don->Ma_don_dat_hang, 'Ma_san_pham' => $maSp, 'So_luong_dat' => $sl, 'Don_gia_mua' => $gia]);
        }

        return $don;
    }

    private function phieuNhapNcc(DonDatHang $don, array $dong): PhieuNhapKho
    {
        $phieu = PhieuNhapKho::create([
            'Ma_phieu_nhap' => 'PN-' . (PhieuNhapKho::count() + 1), 'Ma_kho' => 'HN', 'Loai_nhap' => 'Nhập từ NCC',
            'Ma_don_dat_hang' => $don->Ma_don_dat_hang, 'Ma_nguoi_lap' => 'ND_nvkho', 'Ngay_lap' => '2026-08-28',
        ]);
        foreach ($dong as $maLo => [$maSp, $nhap, $haoHut]) {
            Lo::firstOrCreate(['Ma_lo' => $maLo], ['Ma_san_pham' => $maSp, 'Ma_lo_ncc' => "NCC-{$maLo}"]);
            ChiTietPhieuNhap::create(['Ma_phieu_nhap' => $phieu->Ma_phieu_nhap, 'Ma_lo' => $maLo,
                'So_luong_nhap' => $nhap, 'So_luong_hao_hut' => $haoHut, 'Ly_do_hao_hut' => $haoHut ? 'Vỡ' : null]);
        }

        return $phieu;
    }

    private function nhapNcc(DonDatHang $don, array $dong): void
    {
        StockService::nhapKho($this->phieuNhapNcc($don, $dong));
    }

    private function phieuTraHang(PhieuXuatKho $px, array $dong): PhieuNhapKho
    {
        $phieu = PhieuNhapKho::create([
            'Ma_phieu_nhap' => 'PN-T' . (PhieuNhapKho::count() + 1), 'Ma_kho' => 'HN', 'Loai_nhap' => 'Khách trả hàng',
            'Ma_phieu_xuat' => $px->Ma_phieu_xuat, 'Ma_nguoi_lap' => 'ND_nvkho', 'Ngay_lap' => '2026-10-05', 'Ly_do_tra_hang' => 'Đặt nhầm',
        ]);
        foreach ($dong as $maLo => $sl) {
            ChiTietPhieuNhap::create(['Ma_phieu_nhap' => $phieu->Ma_phieu_nhap, 'Ma_lo' => $maLo, 'So_luong_nhap' => $sl]);
        }

        return $phieu;
    }

    private function banHang(int $soLuong, int $chietKhau = 0): PhieuXuatKho
    {
        $truoc = DonHangBan::count();
        $this->actingAs($this->u['kinhdoanh'])->post('/kinh-doanh/don-ban', [
            'ma_khach_hang' => 'KH01', 'ma_kho' => 'HN', 'ten_nguoi_nhan' => 'Người nhận',
            'sdt_nguoi_nhan' => '0900000001', 'dia_chi_giao_hang' => 'Hà Nội',
            'items' => [['ma_san_pham' => 'SP001', 'so_luong' => $soLuong, 'chiet_khau' => $chietKhau]],
        ])->assertSessionMissing('error');
        $this->assertSame($truoc + 1, DonHangBan::count());

        return PhieuXuatKho::orderByDesc('Ma_phieu_xuat')->first();
    }

    private function xuatKho(PhieuXuatKho $px)
    {
        return $this->actingAs($this->u['nvkho'])->post("/nv-kho/phieu-xuat/{$px->Ma_phieu_xuat}/xuat-kho", [
            'don_vi_van_chuyen' => 'GHN', 'ma_van_don' => 'GHN' . $px->Ma_phieu_xuat,
        ]);
    }

    private function doiLo(PhieuXuatKho $px, string $loGoc, int $soLuong, array $thayThe)
    {
        return $this->actingAs($this->u['nvkho'])->post("/nv-kho/phieu-xuat/{$px->Ma_phieu_xuat}/doi-lo", [
            'ma_lo_phan_bo' => $loGoc, 'ma_lo_thuc_xuat' => $loGoc, 'so_luong_doi' => $soLuong,
            'ly_do_doi_lo' => 'Hỏng hoặc vỡ', 'so_luong_hong' => $soLuong,
            'replacements' => collect($thayThe)->map(fn ($sl, $lo) => ['ma_lo' => $lo, 'so_luong' => $sl])->values()->all(),
        ]);
    }

    private function phanBo(PhieuXuatKho $px): array
    {
        return ChiTietPhieuXuat::where('Ma_phieu_xuat', $px->Ma_phieu_xuat)->orderBy('Ma_lo_phan_bo')
            ->pluck('So_luong', 'Ma_lo_phan_bo')->map(fn ($v) => (int) $v)->all();
    }

    private function assertTon(array $mong): void
    {
        foreach ($mong as $lo => $sl) {
            $this->assertSame($sl, (int) DB::table('Ton_kho')->where('Ma_kho', 'HN')->where('Ma_lo', $lo)->value('Ton_thuc'), "Tồn lô {$lo}");
        }
    }

    private function assertGiaVon(string $mong, string $maSp): void
    {
        $this->assertSame($mong, number_format((float) SanPham::whereKey($maSp)->value('Gia_von_binh_quan'), 2, '.', ''));
    }

    private function assertThrowsMessage(string $message, callable $fn): void
    {
        try {
            $fn();
        } catch (\Exception $e) {
            $this->assertSame($message, $e->getMessage());
            return;
        }
        $this->fail("Không có lỗi: {$message}");
    }
}
