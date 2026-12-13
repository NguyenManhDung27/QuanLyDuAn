<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
            if ($e->getStatusCode() === 419) {
                return redirect()->back()
                    ->withInput($request->except('Mat_khau', 'password'))
                    ->with('error', 'Phiên làm việc đã hết hạn, vui lòng thử lại.');
            }
        });

        // Controller lọc chứng từ theo kho của người dùng nên kho khác ra 404; tài liệu yêu cầu 403 (06 §5.2)
        $exceptions->map(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            $request = request();
            $maKhoNguoiDung = $request->user()?->Ma_kho;
            $ma = $request->route('ma') ?? $request->route('ma_don');
            $banGhi = $maKhoNguoiDung && $ma ? $e->getModel()::find($ma) : null;
            $maKhoChungTu = $banGhi?->Ma_kho ?? $banGhi?->donHangBan?->Ma_kho;

            return $maKhoChungTu && $maKhoChungTu !== $maKhoNguoiDung
                ? new \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException('Chứng từ này thuộc kho khác.', $e)
                : $e;
        });
    })->create();
