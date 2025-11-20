<?php

namespace App\Http\Controllers\clients;

use App\Http\Controllers\Controller;
use App\Models\clients\Login;
use Exception;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

class LoginGoogleController extends Controller
{
    protected $user;

    public function __construct()
    {
        $this->user = new Login();
    }

    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            // Lấy thông tin người dùng từ Google. Dùng stateless nếu phiên không lưu state.
            $googleUser = Socialite::driver('google')->user();

            if (!$googleUser || !$googleUser->getId()) {
                return redirect('/login')->with('error', 'Không lấy được thông tin từ Google');
            }

            $existingUser = $this->user->checkUserExistGoogle($googleUser->getId());

            if ($existingUser) {
                session()->put('username', $existingUser->username);
                return redirect()->intended('/');
            }

            // Chuẩn hoá dữ liệu để lưu
            $dataGoogle = [
                'google_id' => $googleUser->getId(),
                'fullName' => $googleUser->getName(),
                'username' => 'google_' . rand(1000, 9999),
                'password' => bcrypt('12345678'), // Nên yêu cầu đổi mật khẩu sau khi đăng nhập lần đầu
                'email' => $googleUser->getEmail(),
                'isActive' => 'y'
            ];

            // Kiểm tra có cột google_id trong bảng hay chưa để tránh lỗi SQL
            // Nếu lỗi xảy ra do thiếu cột, hãy tạo migration thêm trường google_id.
            $this->user->registerAcount($dataGoogle);

            $newUser = $this->user->checkUserExistGoogle($googleUser->getId());
            if ($newUser) {
                session()->put('username', $newUser->username);
                return redirect()->intended('/');
            }

            return redirect()->back()->with('error', 'Có lỗi xảy ra trong quá trình tạo tài khoản Google');
        } catch (Exception $e) {
            // Ghi log để dễ debug
            report($e);
            return redirect('/login')->with('error', 'Lỗi đăng nhập Google: ' . $e->getMessage());
        }
    }
}
