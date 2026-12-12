@extends('layouts.app')

@section('title', 'Quản lý khách hàng – Soul Wine')

@section('content')
<div style="display: flex; flex-direction: column; gap: 20px;">
  {{-- Header: Breadcrumb & Title & Nút Thêm mới --}}
  <div style="display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px;">
    <div>
      <div style="font-size: 13px; color: #6B5559; margin-bottom: 4px;">
        <span>Danh mục</span> &nbsp;/&nbsp; <strong style="color: #241417;">Khách hàng</strong>
      </div>
      <h1 style="font-size: 26px; font-weight: 700; color: #241417; margin: 0;">Khách hàng</h1>
    </div>

    <a href="{{ route('kinh-doanh.khach-hang.index') }}" style="display: inline-flex; align-items: center; gap: 8px; height: 40px; padding: 0 16px; border-radius: 8px; border: 0; background: #8B1E2D; color: #FFFFFF; font: inherit; font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer; box-shadow: 0 1px 2px rgba(0,0,0,0.08); transition: background 0.15s ease;" onmouseover="this.style.background='#6E1423';" onmouseout="this.style.background='#8B1E2D';">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
      <span>Thêm khách hàng</span>
    </a>
  </div>

  {{-- Thông báo Alerts --}}
  @if(session('success'))
    <div style="padding: 12px 18px; border-radius: 8px; background: #DEF7EC; border: 1px solid #BCF0DA; color: #03543F; font-size: 14px;">
      {{ session('success') }}
    </div>
  @endif

  @if(session('error'))
    <div style="padding: 12px 18px; border-radius: 8px; background: #FDE8E8; border: 1px solid #F8B4B4; color: #9B1C1C; font-size: 14px;">
      {{ session('error') }}
    </div>
  @endif

  @if($errors->any())
    <div style="padding: 14px 18px; border-radius: 8px; background: #FDE8E8; border: 1px solid #F8B4B4; color: #9B1C1C; font-size: 14px;">
      <ul style="margin: 0; padding-left: 20px;">
        @foreach($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  {{-- Thanh tìm kiếm & bộ lọc --}}
  <form method="GET" action="{{ route('kinh-doanh.khach-hang.index') }}" style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px;">
    <label style="display: flex; flex-direction: column; gap: 6px; font-size: 13px; font-weight: 500; flex: 2 1 240px;">
      Tìm kiếm
      <input type="search" name="search" value="{{ request('search') }}" placeholder="Mã, tên, SĐT, mã số thuế" style="height: 42px; padding: 0 12px; border-radius: 8px; border: 1px solid #DCCAC6; font: inherit; font-size: 14px; color: #241417; background: #FFFFFF;">
    </label>

    <label style="display: flex; flex-direction: column; gap: 6px; font-size: 13px; font-weight: 500; flex: 1 1 150px;">
      Loại
      <select name="loai_khach_hang" style="height: 42px; padding: 0 12px; border-radius: 8px; border: 1px solid #DCCAC6; font: inherit; font-size: 14px; color: #241417; background: #FFFFFF;">
        <option value="Tất cả">Tất cả</option>
        <option value="Cá nhân" {{ request('loai_khach_hang') == 'Cá nhân' ? 'selected' : '' }}>Cá nhân</option>
        <option value="Doanh nghiệp" {{ request('loai_khach_hang') == 'Doanh nghiệp' ? 'selected' : '' }}>Doanh nghiệp</option>
      </select>
    </label>

    <label style="display: flex; flex-direction: column; gap: 6px; font-size: 13px; font-weight: 500; flex: 1 1 160px;">
      Trạng thái
      <select name="trang_thai" style="height: 42px; padding: 0 12px; border-radius: 8px; border: 1px solid #DCCAC6; font: inherit; font-size: 14px; color: #241417; background: #FFFFFF;">
        <option value="Tất cả">Tất cả</option>
        <option value="Đang giao dịch" {{ request('trang_thai') == 'Đang giao dịch' ? 'selected' : '' }}>Đang giao dịch</option>
        <option value="Ngừng giao dịch" {{ request('trang_thai') == 'Ngừng giao dịch' ? 'selected' : '' }}>Ngừng giao dịch</option>
      </select>
    </label>

    <button type="submit" style="height: 42px; padding: 0 18px; border-radius: 8px; border: 1px solid #8B1E2D; background: #FFFFFF; color: #8B1E2D; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer;">Lọc</button>
    <a href="{{ route('kinh-doanh.khach-hang.index') }}" style="display: inline-flex; align-items: center; height: 42px; padding: 0 14px; border-radius: 8px; border: 1px solid #DCCAC6; background: #FFFFFF; color: #6B5559; font: inherit; font-size: 14px; text-decoration: none;">Đặt lại</a>
  </form>

  {{-- Bố cục 2 cột: Bảng danh sách (trái) + Form Thêm/Sửa (phải) --}}
  <div style="display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-start;">
    {{-- Cột Trái: Bảng danh sách --}}
    <div style="flex: 3 1 520px; min-width: 0; border-radius: 12px; background: #FFFFFF; border: 1px solid #EADFDC; overflow: hidden;">
      <div style="overflow-x: auto;">
        <table style="width: 100%; min-width: 620px; border-collapse: collapse; font-size: 14px; text-align: left;">
          <thead>
            <tr style="background: #F6ECEA; color: #5E1320; border-bottom: 1px solid #EADFDC;">
              <th style="padding: 12px 16px; font-weight: 600;">Mã KH</th>
              <th style="padding: 12px 16px; font-weight: 600;">Tên khách hàng</th>
              <th style="padding: 12px 16px; font-weight: 600;">Loại</th>
              <th style="padding: 12px 16px; font-weight: 600;">Điện thoại</th>
              <th style="padding: 12px 16px; font-weight: 600;">Trạng thái</th>
            </tr>
          </thead>
          <tbody>
            @forelse($khachHangs as $kh)
              @php
                $isSelected = $selectedKh && $selectedKh->Ma_khach_hang === $kh->Ma_khach_hang;
              @endphp
              <tr onclick="window.location='{{ route('kinh-doanh.khach-hang.index', array_merge(request()->query(), ['ma' => $kh->Ma_khach_hang])) }}';"
                  style="border-top: 1px solid #F0E6E3; cursor: pointer; transition: background 0.15s ease; {{ $isSelected ? 'background: #FAF0EE;' : '' }}"
                  onmouseover="if(!{{ $isSelected ? 1 : 0 }}) this.style.background='#FAF5F3';"
                  onmouseout="if(!{{ $isSelected ? 1 : 0 }}) this.style.background='transparent';">
                <td style="padding: 12px 16px; font-weight: 600; color: #8B1E2D; font-family: monospace;">{{ $kh->Ma_khach_hang }}</td>
                <td style="padding: 12px 16px; font-weight: 500; color: #241417;">
                  {{ $kh->Ten_khach_hang }}
                  @if($isSelected)
                    <span style="font-size: 11px; color: #8B1E2D; font-weight: 600; margin-left: 4px;">● đang chọn</span>
                  @endif
                </td>
                <td style="padding: 12px 16px; color: #6B5559;">
                  <span style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 12px; background: #F6ECEA; color: #5E1320;">
                    {{ $kh->Loai_khach_hang }}
                  </span>
                </td>
                <td style="padding: 12px 16px; color: #6B5559;">{{ $kh->So_dien_thoai }}</td>
                <td style="padding: 12px 16px;">
                  @if($kh->Trang_thai === 'Đang giao dịch')
                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 6px; font-size: 12px; font-weight: 600; background: #DEF7EC; color: #03543F;">
                      Đang giao dịch
                    </span>
                  @else
                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 6px; font-size: 12px; font-weight: 600; background: #F3F4F6; color: #6B7280;">
                      Ngừng giao dịch
                    </span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" style="padding: 30px; text-align: center; color: #6B5559;">Không tìm thấy khách hàng nào.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      {{-- Phân trang --}}
      @if($khachHangs->hasPages())
        <div style="padding: 14px 18px; border-top: 1px solid #EADFDC;">
          {{ $khachHangs->links() }}
        </div>
      @endif
    </div>

    {{-- Cột Phải: Form Thêm / Sửa Khách Hàng --}}
    <div style="flex: 2 1 340px; display: flex; flex-direction: column; gap: 14px; padding: 22px; border-radius: 12px; background: #FFFFFF; border: 1px solid #EADFDC;">
      <div style="display: flex; align-items: center; justify-content: space-between;">
        <h2 style="margin: 0; font-size: 18px; font-weight: 700; color: #241417;">
          {{ $selectedKh ? 'Chỉnh sửa khách hàng' : 'Thêm khách hàng mới' }}
        </h2>
        @if($selectedKh)
          <a href="{{ route('kinh-doanh.khach-hang.index') }}" style="font-size: 13px; color: #8B1E2D; text-decoration: none; font-weight: 500;">+ Tạo mới</a>
        @endif
      </div>

      <form method="POST" action="{{ $selectedKh ? route('kinh-doanh.khach-hang.update', $selectedKh->Ma_khach_hang) : route('kinh-doanh.khach-hang.store') }}" style="display: flex; flex-direction: column; gap: 14px;">
        @csrf
        @if($selectedKh)
          @method('PUT')
        @endif

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px;">
          <label style="display: flex; flex-direction: column; gap: 5px; font-size: 13px; font-weight: 500;">
            Mã khách hàng
            <input type="text" value="{{ $selectedKh ? $selectedKh->Ma_khach_hang : $nextCode }}" readonly style="height: 40px; padding: 0 12px; border-radius: 8px; border: 1px solid #DCCAC6; font: inherit; font-size: 14px; background: #F6F1EF; color: #6B5559; font-family: monospace;">
          </label>

          <label style="display: flex; flex-direction: column; gap: 5px; font-size: 13px; font-weight: 500;">
            Trạng thái *
            <select name="Trang_thai" required style="height: 40px; padding: 0 12px; border-radius: 8px; border: 1px solid #DCCAC6; font: inherit; font-size: 14px; color: #241417; background: #FFFFFF;">
              <option value="Đang giao dịch" {{ old('Trang_thai', $selectedKh?->Trang_thai) === 'Đang giao dịch' ? 'selected' : '' }}>Đang giao dịch</option>
              <option value="Ngừng giao dịch" {{ old('Trang_thai', $selectedKh?->Trang_thai) === 'Ngừng giao dịch' ? 'selected' : '' }}>Ngừng giao dịch</option>
            </select>
          </label>
        </div>

        <label style="display: flex; flex-direction: column; gap: 5px; font-size: 13px; font-weight: 500;">
          Tên khách hàng *
          <input type="text" name="Ten_khach_hang" value="{{ old('Ten_khach_hang', $selectedKh?->Ten_khach_hang) }}" required placeholder="Họ tên hoặc tên công ty" style="height: 40px; padding: 0 12px; border-radius: 8px; border: 1px solid #DCCAC6; font: inherit; font-size: 14px; color: #241417; background: #FFFFFF;">
        </label>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px;">
          <label style="display: flex; flex-direction: column; gap: 5px; font-size: 13px; font-weight: 500;">
            Loại khách hàng *
            <select name="Loai_khach_hang" required style="height: 40px; padding: 0 12px; border-radius: 8px; border: 1px solid #DCCAC6; font: inherit; font-size: 14px; color: #241417; background: #FFFFFF;">
              <option value="Cá nhân" {{ old('Loai_khach_hang', $selectedKh?->Loai_khach_hang) === 'Cá nhân' ? 'selected' : '' }}>Cá nhân</option>
              <option value="Doanh nghiệp" {{ old('Loai_khach_hang', $selectedKh?->Loai_khach_hang) === 'Doanh nghiệp' ? 'selected' : '' }}>Doanh nghiệp</option>
            </select>
          </label>

          <label style="display: flex; flex-direction: column; gap: 5px; font-size: 13px; font-weight: 500;">
            Mã số thuế
            <input type="text" name="Ma_so_thue" value="{{ old('Ma_so_thue', $selectedKh?->Ma_so_thue) }}" placeholder="Mã số thuế (nếu có)" style="height: 40px; padding: 0 12px; border-radius: 8px; border: 1px solid #DCCAC6; font: inherit; font-size: 14px; color: #241417; background: #FFFFFF;">
          </label>

          <label style="display: flex; flex-direction: column; gap: 5px; font-size: 13px; font-weight: 500;">
            Số điện thoại *
            <input type="tel" name="So_dien_thoai" inputmode="numeric" maxlength="11" oninput="this.value=this.value.replace(/[^0-9]/g,'')" value="{{ old('So_dien_thoai', $selectedKh?->So_dien_thoai) }}" required placeholder="VD: 0901234567 (10–11 số)" style="height: 40px; padding: 0 12px; border-radius: 8px; border: 1px solid #DCCAC6; font: inherit; font-size: 14px; color: #241417; background: #FFFFFF;">
          </label>

          <label style="display: flex; flex-direction: column; gap: 5px; font-size: 13px; font-weight: 500;">
            Email
            <input type="email" name="Email" value="{{ old('Email', $selectedKh?->Email) }}" placeholder="Email liên hệ" style="height: 40px; padding: 0 12px; border-radius: 8px; border: 1px solid #DCCAC6; font: inherit; font-size: 14px; color: #241417; background: #FFFFFF;">
          </label>
        </div>

        <label style="display: flex; flex-direction: column; gap: 5px; font-size: 13px; font-weight: 500;">
          Địa chỉ
          <input type="text" name="Dia_chi" value="{{ old('Dia_chi', $selectedKh?->Dia_chi) }}" placeholder="Dùng làm địa chỉ giao hàng mặc định" style="height: 40px; padding: 0 12px; border-radius: 8px; border: 1px solid #DCCAC6; font: inherit; font-size: 14px; color: #241417; background: #FFFFFF;">
        </label>

        <span style="font-size: 12px; color: #6B5559; line-height: 1.4;">
          Khách Ngừng giao dịch không chọn được khi lập đơn mới. Chỉ xóa được khi khách chưa có đơn hàng nào.
        </span>

        <div style="display: flex; flex-wrap: wrap; justify-content: flex-end; align-items: center; gap: 10px; margin-top: 6px;">
          @if($selectedKh)
            <button type="button" onclick="swConfirmById('delete-kh-form', 'Bạn có chắc chắn muốn xóa khách hàng {{ $selectedKh->Ma_khach_hang }} không?');" style="height: 40px; padding: 0 16px; border-radius: 8px; border: 0; background: #FDE8E8; color: #9B1C1C; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; margin-right: auto;">
              Xóa
            </button>
          @endif

          <a href="{{ route('kinh-doanh.khach-hang.index') }}" style="display: inline-flex; align-items: center; height: 40px; padding: 0 18px; border-radius: 8px; border: 1px solid #DCCAC6; background: #FFFFFF; color: #241417; font: inherit; font-size: 14px; text-decoration: none;">
            Hủy bỏ
          </a>

          <button type="submit" style="height: 40px; padding: 0 20px; border-radius: 8px; border: 0; background: #8B1E2D; color: #FFFFFF; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer;">
            Lưu
          </button>
        </div>
      </form>

      @if($selectedKh)
        <form id="delete-kh-form" action="{{ route('kinh-doanh.khach-hang.destroy', $selectedKh->Ma_khach_hang) }}" method="POST" style="display: none;">
          @csrf
          @method('DELETE')
        </form>
      @endif
    </div>
  </div>
</div>
@endsection

