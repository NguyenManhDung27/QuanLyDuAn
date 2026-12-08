<?php

namespace App\Mail;

use App\Models\NguoiDung;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TaiKhoanMoiMail extends Mailable
{
    use Queueable, SerializesModels;

    public NguoiDung $user;
    public string $tempPassword;

    /**
     * Khởi tạo email cấp tài khoản mới kèm mật khẩu tạm.
     */
    public function __construct(NguoiDung $user, string $tempPassword)
    {
        $this->user = $user;
        $this->tempPassword = $tempPassword;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[Soul Wine] Thông tin tài khoản đăng nhập hệ thống',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.tai-khoan-moi',
        );
    }
}

