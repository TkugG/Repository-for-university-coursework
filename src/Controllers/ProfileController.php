<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\UserRepository;

class ProfileController
{
    private UserRepository $userRepo;

    public function __construct()
    {
        $this->userRepo = new UserRepository();
    }

    public function index(Request $request): void
    {
        $authUser = Auth::user();
        $userRecord = $this->userRepo->find($authUser['id']);

        Response::view('profile/index', [
            'title' => 'โปรไฟล์และการตั้งค่าบัญชี - OpsDeck Helpdesk',
            'pageHeading' => 'โปรไฟล์และรหัสผ่าน',
            'user' => $authUser,
            'profile' => $userRecord ?? $authUser,
            'flash' => Response::getFlash(),
        ]);
    }

    public function updateProfile(Request $request): void
    {
        $authUser = Auth::user();
        $name = trim((string) $request->input('name', ''));

        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 150) {
            Response::setFlash('error', 'ชื่อ-นามสกุลต้องมีความยาว 2–150 ตัวอักษร');
            Response::redirect('/profile');
        }

        $this->userRepo->update($authUser['id'], ['name' => $name]);
        $_SESSION['user_name'] = $name;

        Response::setFlash('success', 'บันทึกข้อมูลโปรไฟล์เรียบร้อยแล้ว');
        Response::redirect('/profile');
    }

    public function updatePassword(Request $request): void
    {
        $authUser = Auth::user();
        $currentPassword = (string) $request->input('current_password', '');
        $newPassword = (string) $request->input('new_password', '');
        $confirmPassword = (string) $request->input('new_password_confirmation', '');

        $fullUser = $this->userRepo->findByEmail($authUser['email']);
        if (!$fullUser || !password_verify($currentPassword, $fullUser['password_hash'])) {
            Response::setFlash('error', 'รหัสผ่านปัจจุบันไม่ถูกต้อง');
            Response::redirect('/profile');
        }

        if (strlen($newPassword) < 8) {
            Response::setFlash('error', 'รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 8 ตัวอักษร');
            Response::redirect('/profile');
        }

        if ($newPassword !== $confirmPassword) {
            Response::setFlash('error', 'รหัสผ่านใหม่และการยืนยันไม่ตรงกัน');
            Response::redirect('/profile');
        }

        $this->userRepo->update($authUser['id'], ['password' => $newPassword]);
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        Response::setFlash('success', 'เปลี่ยนรหัสผ่านเรียบร้อยแล้ว');
        Response::redirect('/profile');
    }
}
