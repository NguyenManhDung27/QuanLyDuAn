@extends('layouts.app')

@section('title', 'Lập đơn bán – Soul Wine')

@section('content')
<div style="max-width: 1200px; margin: 0 auto;">

  <div style="margin-bottom: 24px;">
    <div style="font-size: 13px; color: #6B5559; margin-bottom: 4px;">
      <a href="{{ route('kinh-doanh.don-ban.index') }}" style="color: #8B1E2D; text-decoration: none;">Đơn hàng bán</a>
      &nbsp;/&nbsp; <strong style="color: #241417;">Lập đơn bán mới</strong>
    </div>
    <h1 style="font-size: 26px; font-weight: 700; color: #241417; margin: 0;">Lập đơn bán mới</h1>
  </div>

  @if(session('error'))
    <div style="padding: 12px 18px; border-radius: 8px; background: #FDE8E8; border: 1px solid #F8B4B4; color: #9B1C1C; font-size: 14px; margin-bottom: 16px;">{{ session('error') }}</div>
  @endif
  @if($errors->any())
    <div style="padding: 12px 18px; border-radius: 8px; background: #FDE8E8; border: 1px solid #F8B4B4; color: #9B1C1C; font-size: 14px; margin-bottom: 16px;">
      @foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
    </div>
  @endif

  <form method="POST" action="{{ route('kinh-doanh.don-ban.store') }}" id="don-ban-form">
    @csrf

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">

      {{-- Kho xuất --}}
      <div style="background: #fff; border: 1px solid #EDE0DC; border-radius: 10px; padding: 20px;">
        <h2 style="font-size: 15px; font-weight: 700; color: #5E1320; margin: 0 0 16px;">Thông tin đơn hàng</h2>

        <div style="display: flex; flex-direction: column; gap: 12px;">
          <div>
            <label style="display: block; font-size: 13px; font-weight: 600; color: #241417; margin-bottom: 4px;">Kho xuất *</label>
            <select name="ma_kho" id="ma_kho" style="width: 100%; height: 40px; padding: 0 10px; border-radius: 6px; border: 1px solid #D6C8C5; font: inherit; font-size: 14px; background: #fff;" onchange="loadTonKhaDung(this.value)">
              @foreach($khos as $kho)
                <option value="{{ $kho->Ma_kho }}" @selected(($kho->Ma_kho === $maKho) || old('ma_kho') === $kho->Ma_kho)>{{ $kho->Ten_kho }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label style="display: block; font-size: 13px; font-weight: 600; color: #241417; margin-bottom: 4px;">Khách hàng *</label>
            <select name="ma_khach_hang" id="ma_khach_hang" style="width: 100%; height: 40px; padding: 0 10px; border-radius: 6px; border: 1px solid #D6C8C5; font: inherit; font-size: 14px; background: #fff;" onchange="fillNguoiNhan(this)">
              <option value="">— Chọn khách hàng —</option>
              @foreach($khachHangs as $kh)
                <option value="{{ $kh->Ma_khach_hang }}"
                  data-ten="{{ $kh->Ten_khach_hang }}"
                  data-sdt="{{ $kh->So_dien_thoai ?? '' }}"
                  data-dc="{{ $kh->Dia_chi ?? '' }}"
                  @selected(old('ma_khach_hang') === $kh->Ma_khach_hang)>
                  {{ $kh->Ten_khach_hang }} – {{ $kh->Ma_khach_hang }}
                </option>
              @endforeach
            </select>
          </div>
        </div>
      </div>

      {{-- Thông tin giao hàng --}}
      <div style="background: #fff; border: 1px solid #EDE0DC; border-radius: 10px; padding: 20px;">
        <h2 style="font-size: 15px; font-weight: 700; color: #5E1320; margin: 0 0 16px;">Thông tin giao hàng</h2>

        <div style="display: flex; flex-direction: column; gap: 12px;">
          <div>
            <label style="display: block; font-size: 13px; font-weight: 600; color: #241417; margin-bottom: 4px;">Tên người nhận *</label>
            <input type="text" name="ten_nguoi_nhan" id="ten_nguoi_nhan" value="{{ old('ten_nguoi_nhan') }}" placeholder="Họ và tên người nhận"
              style="width: 100%; height: 40px; padding: 0 10px; border-radius: 6px; border: 1px solid #D6C8C5; font: inherit; font-size: 14px; box-sizing: border-box;">
          </div>
          <div>
            <label style="display: block; font-size: 13px; font-weight: 600; color: #241417; margin-bottom: 4px;">SĐT người nhận *</label>
            <input type="tel" name="sdt_nguoi_nhan" id="sdt_nguoi_nhan" inputmode="numeric" maxlength="11" oninput="this.value=this.value.replace(/[^0-9]/g,'')" value="{{ old('sdt_nguoi_nhan') }}" placeholder="VD: 0901234567"
              style="width: 100%; height: 40px; padding: 0 10px; border-radius: 6px; border: 1px solid #D6C8C5; font: inherit; font-size: 14px; box-sizing: border-box;">
          </div>
          <div>
            <label style="display: block; font-size: 13px; font-weight: 600; color: #241417; margin-bottom: 4px;">Địa chỉ giao hàng *</label>
            <input type="text" name="dia_chi_giao_hang" id="dia_chi_giao_hang" value="{{ old('dia_chi_giao_hang') }}" placeholder="Địa chỉ giao"
              style="width: 100%; height: 40px; padding: 0 10px; border-radius: 6px; border: 1px solid #D6C8C5; font: inherit; font-size: 14px; box-sizing: border-box;">
          </div>
        </div>
      </div>
    </div>

    {{-- Danh sách sản phẩm (Search-to-Add chuẩn Sapo/KiotViet) --}}
    <div style="background: #fff; border: 1px solid #EDE0DC; border-radius: 10px; padding: 20px; margin-bottom: 20px;">
      <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px;">
        <h2 style="font-size: 15px; font-weight: 700; color: #5E1320; margin: 0;">Sản phẩm đặt mua</h2>
        <span style="font-size: 12px; color: #6B5559;">Gõ tên hoặc mã rượu để tìm kiếm (vẫn hiển thị cả sản phẩm hết hàng để tiện tra cứu)</span>
      </div>

      {{-- Ô tìm kiếm xổ xuống --}}
      <div style="position: relative; margin-bottom: 16px;" id="sp-search-box">
        <div style="position: relative;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#8C787B" stroke-width="2" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); pointer-events: none;">
            <circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line>
          </svg>
          <input type="text" id="sp-search-input" autocomplete="off"
            placeholder="Tìm sản phẩm theo mã hoặc tên (VD: SP0001, Château, Amarone...)"
            style="width: 100%; height: 42px; padding: 0 14px 0 38px; border-radius: 8px; border: 1px solid #DCCAC6; font: inherit; font-size: 14px; background: #FDFAF8; outline: none; box-sizing: border-box;"
            onfocus="this.style.borderColor='#8B1E2D'; this.style.background='#FFFFFF'; openProductDropdown();"
            oninput="renderProductDropdown();">
        </div>

        <div id="sp-search-dropdown"
          style="display: none; position: absolute; left: 0; right: 0; top: calc(100% + 4px); max-height: 320px; overflow-y: auto; background: #FFFFFF; border: 1px solid #DCCAC6; border-radius: 10px; box-shadow: 0 12px 28px rgba(36, 20, 23, 0.14); z-index: 50;">
        </div>
      </div>

      <div style="overflow-x: auto;">
        <table style="width: 100%; min-width: 820px; border-collapse: collapse; font-size: 14px;" id="items-table">
          <thead>
            <tr style="background: #F8F0EE;">
              <th style="padding: 10px 12px; font-weight: 600; color: #5E1320; text-align: left;">Sản phẩm</th>
              <th style="padding: 10px 12px; font-weight: 600; color: #5E1320; text-align: center; width: 90px;">Tồn KD</th>
              <th style="padding: 10px 12px; font-weight: 600; color: #5E1320; text-align: right; width: 125px;">Giá niêm yết</th>
              <th style="padding: 10px 12px; font-weight: 600; color: #5E1320; text-align: center; width: 90px;">CK (%)</th>
              <th style="padding: 10px 12px; font-weight: 600; color: #5E1320; text-align: right; width: 125px;">Đơn giá bán</th>
              <th style="padding: 10px 12px; font-weight: 600; color: #5E1320; text-align: center; width: 90px;">SL</th>
              <th style="padding: 10px 12px; font-weight: 600; color: #5E1320; text-align: right; width: 140px;">Thành tiền</th>
              <th style="padding: 10px 12px; font-weight: 600; color: #5E1320; text-align: center; width: 52px;">Xóa</th>
            </tr>
          </thead>
          <tbody id="items-body">
            <tr id="empty-items-row">
              <td colspan="8" style="padding: 28px 16px; text-align: center; color: #6B5559; font-size: 13px;">
                Chưa có sản phẩm nào trong đơn. Hãy tìm và chọn sản phẩm ở ô phía trên để thêm vào đơn.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    {{-- Tổng kết --}}
    <div style="background: #fff; border: 1px solid #EDE0DC; border-radius: 10px; padding: 20px; display: flex; justify-content: flex-end;">
      <div style="min-width: 300px;">
        <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 24px; padding: 6px 0; font-size: 16px; font-weight: 700; color: #241417;">
          <span>Tổng tiền hàng</span>
          <span id="tong-tien" style="font-size: 18px; color: #8B1E2D;">0 đ</span>
        </div>

        <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 16px;">
          <a href="{{ route('kinh-doanh.don-ban.index') }}" style="height: 40px; padding: 0 20px; border-radius: 8px; border: 1px solid #D6C8C5; background: #fff; color: #6B5559; font: inherit; font-size: 14px; text-decoration: none; display: inline-flex; align-items: center;">Hủy</a>
          <button type="submit" style="height: 40px; padding: 0 24px; border-radius: 8px; border: 0; background: #8B1E2D; color: #fff; font: inherit; font-size: 14px; font-weight: 700; cursor: pointer;" onmouseover="this.style.background='#6E1423';" onmouseout="this.style.background='#8B1E2D';">
            Xác nhận đơn hàng
          </button>
        </div>
      </div>
    </div>

  </form>
</div>

@php
  $productsJson = $sanPhams->map(function ($sp) {
    return [
      'ma' => $sp->Ma_san_pham,
      'ten' => $sp->Ten_san_pham,
      'dung_tich' => $sp->Dung_tich,
      'nien_vu' => $sp->Nien_vu,
      'gia' => $sp->Gia_niem_yet !== null ? (float) $sp->Gia_niem_yet : null,
    ];
  })->values();
@endphp

<script>
const fmtVND = (n) => Number(n || 0).toLocaleString('vi-VN') + ' đ';

const ALL_PRODUCTS = @json($productsJson);

let TON_MAP = @json($tonKhaDung);
let rowIdxCounter = 0;

function escapeHtml(str) {
  return String(str ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}

function openProductDropdown() {
  renderProductDropdown();
  document.getElementById('sp-search-dropdown').style.display = 'block';
}

function closeProductDropdown() {
  document.getElementById('sp-search-dropdown').style.display = 'none';
}

function renderProductDropdown() {
  const q = (document.getElementById('sp-search-input').value || '').trim().toLowerCase();
  const dd = document.getElementById('sp-search-dropdown');

  const matched = ALL_PRODUCTS.filter(p => {
    if (!q) return true;
    return p.ma.toLowerCase().includes(q) || p.ten.toLowerCase().includes(q);
  }).sort((a, b) => {
    const aAvail = (a.gia !== null && (TON_MAP[a.ma] ?? 0) > 0) ? 1 : 0;
    const bAvail = (b.gia !== null && (TON_MAP[b.ma] ?? 0) > 0) ? 1 : 0;
    return bAvail - aAvail;
  }).slice(0, 30);

  if (matched.length === 0) {
    dd.innerHTML = '<div style="padding: 16px; text-align: center; color: #6B5559; font-size: 13px;">Không tìm thấy sản phẩm phù hợp.</div>';
    dd.style.display = 'block';
    return;
  }

  dd.innerHTML = matched.map(p => {
    const ton = parseInt(TON_MAP[p.ma] ?? 0);
    const coGia = p.gia !== null && p.gia > 0;
    const canPick = coGia && ton > 0;
    const meta = [p.ma, p.dung_tich ? p.dung_tich + ' ml' : null, p.nien_vu].filter(Boolean).join(' · ');

    const priceHtml = coGia
      ? `<span style="font-weight: 600; color: #241417;">${fmtVND(p.gia)}</span>`
      : `<span style="font-size: 11px; font-weight: 600; padding: 2px 7px; border-radius: 4px; background: #FDE8E8; color: #9B1C1C;">Chưa có giá</span>`;

    const tonHtml = ton > 0
      ? `<span style="font-size: 12px; font-weight: 600; color: #03543F;">Tồn KD: ${ton}</span>`
      : `<span style="font-size: 12px; font-weight: 600; color: #9B1C1C;">Tồn KD: 0 · Hết hàng</span>`;

    return `
      <div ${canPick ? `onclick="addProductToOrder('${escapeHtml(p.ma)}')"` : ''}
           style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 14px; border-bottom: 1px solid #F3EAE7; cursor: ${canPick ? 'pointer' : 'not-allowed'}; opacity: ${canPick ? '1' : '0.58'}; transition: background 0.12s;"
           ${canPick ? `onmouseover="this.style.background='#FAF5F3'" onmouseout="this.style.background='#FFFFFF'"` : ''}>
        <div>
          <div style="font-size: 14px; font-weight: 600; color: #241417;">${escapeHtml(p.ten)}</div>
          <div style="font-size: 12px; color: #6B5559;">${escapeHtml(meta)}</div>
        </div>
        <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 2px; flex-shrink: 0;">
          ${priceHtml}
          ${tonHtml}
        </div>
      </div>
    `;
  }).join('');
  dd.style.display = 'block';
}

function addProductToOrder(maSp, presetSl, presetCk) {
  const prod = ALL_PRODUCTS.find(p => p.ma === maSp);
  if (!prod || prod.gia === null) return;

  const tbody = document.getElementById('items-body');
  const existingRow = tbody.querySelector(`tr[data-ma="${maSp}"]`);
  if (existingRow) {
    const slInput = existingRow.querySelector('input[name*="so_luong"]');
    const ton = parseInt(TON_MAP[maSp] ?? 0);
    const nextVal = Math.min(ton, parseInt(slInput.value || 0) + 1);
    slInput.value = nextVal > 0 ? nextVal : 1;
    recalcRow(existingRow);
    existingRow.style.background = '#FDF6F4';
    setTimeout(() => existingRow.style.background = '', 450);
    closeProductDropdown();
    document.getElementById('sp-search-input').value = '';
    return;
  }

  const emptyRow = document.getElementById('empty-items-row');
  if (emptyRow) emptyRow.remove();

  const ton = parseInt(TON_MAP[maSp] ?? 0);
  const idx = rowIdxCounter++;
  const slVal = presetSl !== undefined ? presetSl : 1;
  const ckVal = presetCk !== undefined ? presetCk : 0;
  const meta = [prod.ma, prod.dung_tich ? prod.dung_tich + ' ml' : null, prod.nien_vu].filter(Boolean).join(' · ');

  const tr = document.createElement('tr');
  tr.style.borderTop = '1px solid #F3EAE7';
  tr.dataset.ma = prod.ma;
  tr.dataset.gia = prod.gia;
  tr.dataset.ton = ton;

  tr.innerHTML = `
    <td style="padding: 10px 12px;">
      <input type="hidden" name="items[${idx}][ma_san_pham]" value="${escapeHtml(prod.ma)}">
      <div style="font-weight: 600; color: #241417;">${escapeHtml(prod.ten)}</div>
      <div style="font-size: 12px; color: #6B5559;">${escapeHtml(meta)}</div>
    </td>
    <td style="padding: 10px 12px; text-align: center;">
      <span class="ton-kha-dung" style="font-weight: 600; color: ${ton > 0 ? '#03543F' : '#9B1C1C'};">${ton}</span>
    </td>
    <td style="padding: 10px 12px; text-align: right; color: #6B5559;">${fmtVND(prod.gia)}</td>
    <td style="padding: 10px 12px; text-align: center;">
      <input type="number" name="items[${idx}][chiet_khau]" value="${ckVal}" min="0" max="100" step="0.01"
        style="width: 70px; height: 34px; padding: 0 6px; border-radius: 6px; border: 1px solid #D6C8C5; font: inherit; font-size: 13px; text-align: center;"
        oninput="recalcRow(this.closest('tr'))">
    </td>
    <td style="padding: 10px 12px; text-align: right;">
      <span class="don-gia-ban" style="font-weight: 600; color: #241417;">${fmtVND(prod.gia)}</span>
    </td>
    <td style="padding: 10px 12px; text-align: center;">
      <input type="number" name="items[${idx}][so_luong]" value="${slVal}" min="1" max="${ton}"
        style="width: 70px; height: 34px; padding: 0 6px; border-radius: 6px; border: 1px solid #D6C8C5; font: inherit; font-size: 13px; text-align: center;"
        oninput="recalcRow(this.closest('tr'))">
    </td>
    <td style="padding: 10px 12px; text-align: right;">
      <span class="thanh-tien" style="font-weight: 600; color: #8B1E2D;">0 đ</span>
    </td>
    <td style="padding: 10px 12px; text-align: center;">
      <button type="button" onclick="removeOrderRow(this.closest('tr'))" title="Xóa sản phẩm"
        style="width: 28px; height: 28px; border-radius: 6px; border: 1px solid #EADFDC; background: #FFFFFF; color: #9B1C1C; font-weight: 700; cursor: pointer;">×</button>
    </td>
  `;

  tbody.appendChild(tr);
  recalcRow(tr);
  closeProductDropdown();
  document.getElementById('sp-search-input').value = '';
}

function removeOrderRow(tr) {
  tr.remove();
  const tbody = document.getElementById('items-body');
  if (tbody.querySelectorAll('tr[data-ma]').length === 0) {
    tbody.innerHTML = '<tr id="empty-items-row"><td colspan="8" style="padding: 28px 16px; text-align: center; color: #6B5559; font-size: 13px;">Chưa có sản phẩm nào trong đơn. Hãy tìm và chọn sản phẩm ở ô phía trên để thêm vào đơn.</td></tr>';
  }
  recalcTotal();
}

function recalcRow(tr) {
  const gia = parseInt(tr.dataset.gia || 0);
  const ckInput = tr.querySelector('input[name*="chiet_khau"]');
  const slInput = tr.querySelector('input[name*="so_luong"]');
  const donGiaEl = tr.querySelector('.don-gia-ban');
  const thanhTienEl = tr.querySelector('.thanh-tien');

  if (!gia || !slInput) return;

  const ck = parseFloat(ckInput?.value || 0);
  const sl = parseInt(slInput.value || 0);
  const donGia = Math.round(gia * (1 - ck / 100));

  if (donGiaEl) donGiaEl.textContent = fmtVND(donGia);
  if (thanhTienEl) thanhTienEl.textContent = fmtVND(sl * donGia);

  const ton = parseInt(tr.dataset.ton || 0);
  slInput.style.borderColor = sl > ton ? '#E53E3E' : '#D6C8C5';

  recalcTotal();
}

function recalcTotal() {
  let total = 0;
  document.querySelectorAll('#items-body tr[data-ma]').forEach(tr => {
    const gia = parseInt(tr.dataset.gia || 0);
    const ckInput = tr.querySelector('input[name*="chiet_khau"]');
    const slInput = tr.querySelector('input[name*="so_luong"]');
    if (!gia || !slInput) return;
    const ck = parseFloat(ckInput?.value || 0);
    const sl = parseInt(slInput.value || 0);
    const donGia = Math.round(gia * (1 - ck / 100));
    total += sl * donGia;
  });
  document.getElementById('tong-tien').textContent = fmtVND(total);
}

function fillNguoiNhan(sel) {
  const opt = sel.selectedOptions[0];
  document.getElementById('ten_nguoi_nhan').value = opt.dataset.ten || '';
  document.getElementById('sdt_nguoi_nhan').value = opt.dataset.sdt || '';
  document.getElementById('dia_chi_giao_hang').value = opt.dataset.dc || '';
}

function loadTonKhaDung(maKho) {
  fetch('{{ route('kinh-doanh.don-ban.ton-kha-dung') }}?ma_kho=' + maKho)
    .then(r => r.json())
    .then(data => {
      TON_MAP = data || {};
      document.querySelectorAll('#items-body tr[data-ma]').forEach(tr => {
        const ma = tr.dataset.ma;
        const ton = parseInt(TON_MAP[ma] ?? 0);
        tr.dataset.ton = ton;
        const tonEl = tr.querySelector('.ton-kha-dung');
        if (tonEl) {
          tonEl.textContent = ton;
          tonEl.style.color = ton > 0 ? '#03543F' : '#9B1C1C';
        }
        const slInput = tr.querySelector('input[name*="so_luong"]');
        if (slInput) {
          slInput.max = ton;
          recalcRow(tr);
        }
      });
      if (document.getElementById('sp-search-dropdown').style.display === 'block') {
        renderProductDropdown();
      }
    });
}

document.addEventListener('click', function(e) {
  const box = document.getElementById('sp-search-box');
  if (box && !box.contains(e.target)) {
    closeProductDropdown();
  }
});

// Khôi phục lại các dòng đã nhập nếu có lỗi validation trả về
(function() {
  const oldItems = @json(old('items', []));
  if (Array.isArray(oldItems) && oldItems.length > 0) {
    oldItems.forEach(it => {
      const sl = parseInt(it.so_luong || 0);
      if (it.ma_san_pham && sl > 0) {
        addProductToOrder(it.ma_san_pham, sl, parseFloat(it.chiet_khau || 0));
      }
    });
  }
})();
</script>
@endsection

