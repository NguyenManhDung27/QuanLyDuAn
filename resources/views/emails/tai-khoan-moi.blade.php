<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <title>Thông tin tài khoản Soul Wine</title>
</head>
<body style="margin: 0; padding: 24px; background: #FAF5F3; font-family: Arial, Helvetica, sans-serif; color: #241417;">
  <div style="max-width: 560px; margin: 0 auto; background: #FFFFFF; border: 1px solid #EADFDC; border-radius: 12px; overflow: hidden;">
    <div style="background: #4A0E1A; padding: 20px 28px; color: #FFFFFF;">
      <div style="font-size: 20px; font-weight: 700; letter-spacing: 0.04em;">SOUL WINE</div>
      <div style="font-size: 12px; color: #E6CFCB; margin-top: 2px;">Hệ thống quản lý kho rượu vang</div>
    </div>

    <div style="padding: 28px; font-size: 14px; line-height: 1.6;">
      <p style="margin: 0 0 14px 0;">Xin chào <strong>{{ $user->Ho_ten }}</strong>,</p>
      <p style="margin: 0 0 18px 0;">
        Tài khoản truy cập hệ thống quản lý kho <strong>Soul Wine</strong> của bạn đã được khởi tạo với thông tin dưới đây:
      </p>

      <div style="background: #FAF5F3; border: 1px solid #EADFDC; border-radius: 8px; padding: 16px 18px; margin-bottom: 18px;">
        <div style="margin-bottom: 8px;">
          <span style="color: #6B5559;">Mã người dùng:</span>
          <strong style="color: #241417;">{{ $user->Ma_nguoi_dung }}</strong>
        </div>
        <div style="margin-bottom: 8px;">
          <span style="color: #6B5559;">Tên đăng nhập:</span>
          <strong style="color: #8B1E2D;">{{ $user->Ten_dang_nhap }}</strong>
        </div>
        <div>
          <span style="color: #6B5559;">Mật khẩu tạm thời:</span>
          <strong style="color: #8B1E2D; font-family: monospace; font-size: 15px;">{{ $tempPassword }}</strong>
        </div>
      </div>

      <p style="margin: 0 0 20px 0; font-size: 13px; color: #6B5559;">
        * Lưu ý: Vì lý do bảo mật, hệ thống sẽ yêu cầu bạn <strong>đổi mật khẩu ngay trong lần đăng nhập đầu tiên</strong>.
      </p>

      <div style="text-align: center; margin: 22px 0 8px 0;">
        <a href="{{ route('login') }}" style="display: inline-block; padding: 12px 26px; background: #8B1E2D; color: #FFFFFF; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 14px;">
          Đăng nhập hệ thống
        </a>
      </div>
    </div>

    <div style="padding: 14px 28px; background: #FAF6F5; border-top: 1px solid #EADFDC; font-size: 12px; color: #8C787B; text-align: center;">
      Email này được gửi tự động từ hệ thống Soul Wine. Vui lòng không chia sẻ mật khẩu cho người khác.
    </div>
  </div>
</body>
</html>

