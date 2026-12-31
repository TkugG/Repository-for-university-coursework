<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Enums\UserRole;
use App\Repositories\TicketRepository;
use App\Repositories\UserRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\RatingRepository;
use App\Repositories\SparePartRepository;
use App\Repositories\TicketPartsRepository;
use App\Services\TicketStatusService;
use DomainException;

class AdminController
{
    private TicketRepository $ticketRepo;
    private UserRepository $userRepo;
    private CategoryRepository $categoryRepo;
    private RatingRepository $ratingRepo;
    private SparePartRepository $sparePartRepo;
    private TicketPartsRepository $ticketPartsRepo;
    private TicketStatusService $statusService;

    public function __construct()
    {
        $this->ticketRepo = new TicketRepository();
        $this->userRepo = new UserRepository();
        $this->categoryRepo = new CategoryRepository();
        $this->ratingRepo = new RatingRepository();
        $this->sparePartRepo = new SparePartRepository();
        $this->ticketPartsRepo = new TicketPartsRepository();
        $this->statusService = new TicketStatusService();
    }

    public function dashboard(Request $request): void
    {
        $counts = $this->ticketRepo->getStatusCounts();
        $mttrHours = $this->ticketRepo->getAverageResolutionTimeHours();
        $avgRating = $this->ratingRepo->getAverageScore();
        $slaRate = $this->ticketRepo->getSlaComplianceRate();
        $categoryDistribution = $this->ticketRepo->getCategoryDistribution();
        $technicianPerformance = $this->ticketRepo->getTechnicianPerformance();
        $overdueTickets = $this->ticketRepo->search(['sla_filter' => 'overdue', 'limit' => 5]);
        $pendingPartsCount = count($this->ticketPartsRepo->getPendingRequests());

        Response::view('admin/dashboard', [
            'title' => 'ภาพรวมระบบและ SLA - OpsDeck Helpdesk',
            'pageHeading' => 'ภาพรวมระบบและ SLA',
            'useCharts' => true,
            'user' => Auth::user(),
            'counts' => $counts,
            'mttrHours' => $mttrHours,
            'avgRating' => $avgRating,
            'slaRate' => $slaRate,
            'categoryDist' => $categoryDistribution,
            'techPerf' => $technicianPerformance,
            'overdueTickets' => $overdueTickets,
            'pendingPartsCount' => $pendingPartsCount,
            'flash' => Response::getFlash(),
        ]);
    }

    public function tickets(Request $request): void
    {
        $filters = [
            'status' => $request->input('status'),
            'priority' => $request->input('priority'),
            'technician_id' => $request->input('technician_id'),
            'category_id' => $request->input('category_id'),
            'sla_filter' => $request->input('sla_filter'),
            'keyword' => $request->input('keyword'),
        ];

        $tickets = $this->ticketRepo->search($filters);
        $technicians = $this->userRepo->getTechnicians();
        $categories = $this->categoryRepo->all();
        $counts = $this->ticketRepo->getStatusCounts();
        $unassignedCount = count($this->ticketRepo->search(['technician_id' => 'unassigned']));

        Response::view('admin/tickets', [
            'title' => 'จัดการใบงานทั้งหมด - OpsDeck Helpdesk',
            'pageHeading' => 'จ่ายงานและติดตามใบซ่อม',
            'user' => Auth::user(),
            'tickets' => $tickets,
            'technicians' => $technicians,
            'categories' => $categories,
            'filters' => $filters,
            'counts' => $counts,
            'unassignedCount' => $unassignedCount,
            'flash' => Response::getFlash(),
        ]);
    }

    public function approveTicket(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $admin = Auth::user();

        try {
            $this->statusService->approveTicket($ticketId, $admin);
            Response::setFlash('success', "อนุมัติรับเรื่องใบแจ้งซ่อม #{$ticketId} เรียบร้อยแล้ว");
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('approveTicket error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถอนุมัติใบงานได้');
        }

        Response::redirect('/admin/tickets');
    }

    public function rejectTicket(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $reason = trim((string) $request->input('reason', ''));
        $admin = Auth::user();

        if ($reason === '') {
            Response::setFlash('error', 'กรุณาระบุเหตุผลในการไม่อนุมัติคำขอ');
            Response::redirect('/admin/tickets');
        }

        try {
            $this->statusService->transition($ticketId, 'cancelled', $admin, "หัวหน้างานไม่อนุมัติคำขอ: {$reason}");
            Response::setFlash('warning', "ปฏิเสธคำขอใบแจ้งซ่อม #{$ticketId} เรียบร้อยแล้ว");
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('rejectTicket error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถปฏิเสธใบงานได้');
        }

        Response::redirect('/admin/tickets');
    }

    public function assignTicket(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $technicianId = (int) $request->input('technician_id', 0);
        $priority = (string) $request->input('priority', '');
        $note = trim((string) $request->input('note', ''));
        $admin = Auth::user();

        if ($technicianId <= 0) {
            Response::setFlash('error', 'กรุณาเลือกช่างเทคนิค');
            Response::redirect('/admin/tickets');
        }

        try {
            $this->statusService->assignTechnician(
                $ticketId,
                $technicianId,
                $admin,
                $priority !== '' ? $priority : null,
                $note !== '' ? $note : null
            );
            Response::setFlash('success', "จ่ายงานใบซ่อม #{$ticketId} ให้ช่างเทคนิคเรียบร้อยแล้ว");
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('assignTicket error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถมอบหมายช่างได้');
        }

        Response::redirect('/admin/tickets');
    }

    public function inventory(Request $request): void
    {
        $parts = $this->sparePartRepo->all();

        Response::view('admin/inventory', [
            'title' => 'คลังอะไหล่และอุปกรณ์ - OpsDeck Helpdesk',
            'pageHeading' => 'คลังอะไหล่และอุปกรณ์',
            'user' => Auth::user(),
            'parts' => $parts,
            'flash' => Response::getFlash(),
        ]);
    }

    public function storePart(Request $request): void
    {
        $code = trim((string) $request->input('part_code', ''));
        $name = trim((string) $request->input('name', ''));
        $stockRaw = $request->input('stock_quantity', '');
        $priceRaw = $request->input('unit_price', '');

        if (mb_strlen($code, 'UTF-8') < 2 || mb_strlen($code, 'UTF-8') > 50 || mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 150) {
            Response::setFlash('error', 'รหัสอะไหล่ (2–50 ตัว) และชื่ออะไหล่ (2–150 ตัว) ไม่ถูกต้อง');
            Response::redirect('/admin/inventory');
        }

        $stock = (int) $stockRaw;
        $price = (float) $priceRaw;
        if (!is_numeric($stockRaw) || $stock < 0 || !is_numeric($priceRaw) || $price < 0) {
            Response::setFlash('error', 'จำนวนคงเหลือและราคาต่อหน่วยต้องไม่เป็นค่าติดลบ');
            Response::redirect('/admin/inventory');
        }

        try {
            $this->sparePartRepo->create([
                'part_code' => $code,
                'name' => $name,
                'stock_quantity' => $stock,
                'unit_price' => $price,
            ]);
            Response::setFlash('success', "เพิ่มอะไหล่ '{$name}' เข้าคลังเรียบร้อยแล้ว");
        } catch (\Throwable $e) {
            error_log('storePart error: ' . $e->getMessage());
            Response::setFlash('error', 'รหัสอะไหล่ซ้ำ หรือข้อมูลไม่ถูกต้อง');
        }

        Response::redirect('/admin/inventory');
    }

    public function updatePart(Request $request, string $id): void
    {
        $partId = (int) $id;
        $code = trim((string) $request->input('part_code', ''));
        $name = trim((string) $request->input('name', ''));
        $stockRaw = $request->input('stock_quantity', '');
        $priceRaw = $request->input('unit_price', '');

        if (mb_strlen($code, 'UTF-8') < 2 || mb_strlen($code, 'UTF-8') > 50 || mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 150) {
            Response::setFlash('error', 'รหัสและชื่ออะไหล่ไม่ถูกต้อง');
            Response::redirect('/admin/inventory');
        }

        $stock = (int) $stockRaw;
        $price = (float) $priceRaw;
        if (!is_numeric($stockRaw) || $stock < 0 || !is_numeric($priceRaw) || $price < 0) {
            Response::setFlash('error', 'จำนวนคงเหลือและราคาต่อหน่วยต้องไม่เป็นค่าติดลบ');
            Response::redirect('/admin/inventory');
        }

        try {
            $this->sparePartRepo->update($partId, [
                'part_code' => $code,
                'name' => $name,
                'stock_quantity' => $stock,
                'unit_price' => $price,
            ]);
            Response::setFlash('success', 'บันทึกข้อมูลอะไหล่เรียบร้อยแล้ว');
        } catch (\Throwable $e) {
            error_log('updatePart error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถบันทึกข้อมูลอะไหล่ได้ (รหัสอาจซ้ำ)');
        }

        Response::redirect('/admin/inventory');
    }

    public function deletePart(Request $request, string $id): void
    {
        $partId = (int) $id;
        try {
            $this->sparePartRepo->delete($partId);
            Response::setFlash('success', 'ลบรายการอะไหล่เรียบร้อยแล้ว');
        } catch (\Throwable) {
            Response::setFlash('error', 'ไม่สามารถลบได้เนื่องจากมีประวัติการเบิกใช้งานในใบงาน');
        }
        Response::redirect('/admin/inventory');
    }

    public function partsRequests(Request $request): void
    {
        $requests = $this->ticketPartsRepo->getPendingRequests();

        Response::view('admin/parts-requests', [
            'title' => 'อนุมัติการเบิกอะไหล่ - OpsDeck Helpdesk',
            'pageHeading' => 'อนุมัติการเบิกอะไหล่',
            'user' => Auth::user(),
            'requests' => $requests,
            'flash' => Response::getFlash(),
        ]);
    }

    public function approvePartRequest(Request $request, string $id): void
    {
        $requestId = (int) $id;
        $admin = Auth::user();

        try {
            $this->statusService->approvePartRequest($requestId, $admin);
            Response::setFlash('success', 'อนุมัติการเบิกอะไหล่และตัดสต็อกเรียบร้อยแล้ว');
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('approvePartRequest error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถอนุมัติการเบิกอะไหล่ได้');
        }

        Response::redirect('/admin/parts-requests');
    }

    public function rejectPartRequest(Request $request, string $id): void
    {
        $requestId = (int) $id;
        $reason = trim((string) $request->input('reason', ''));
        $admin = Auth::user();

        try {
            $this->statusService->rejectPartRequest($requestId, $reason !== '' ? $reason : 'หัวหน้างานไม่อนุมัติ', $admin);
            Response::setFlash('warning', 'ปฏิเสธคำขอเบิกอะไหล่เรียบร้อยแล้ว');
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('rejectPartRequest error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถปฏิเสธคำขอเบิกอะไหล่ได้');
        }

        Response::redirect('/admin/parts-requests');
    }

    public function users(Request $request): void
    {
        $users = $this->userRepo->all();

        Response::view('admin/users', [
            'title' => 'จัดการผู้ใช้งาน - OpsDeck Helpdesk',
            'pageHeading' => 'จัดการผู้ใช้งาน',
            'user' => Auth::user(),
            'users' => $users,
            'flash' => Response::getFlash(),
        ]);
    }

    public function storeUser(Request $request): void
    {
        $name = trim((string) $request->input('name', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $role = (string) $request->input('role', 'user');

        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 150) {
            Response::setFlash('error', 'ชื่อ-นามสกุลต้องมีความยาว 2–150 ตัวอักษร');
            Response::redirect('/admin/users');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::setFlash('error', 'รูปแบบอีเมลไม่ถูกต้อง');
            Response::redirect('/admin/users');
        }
        if (strlen($password) < 8) {
            Response::setFlash('error', 'รหัสผ่านต้องมีความยาวอย่างน้อย 8 ตัวอักษร');
            Response::redirect('/admin/users');
        }
        if (!UserRole::tryFrom($role)) {
            Response::setFlash('error', 'บทบาทผู้ใช้งานไม่ถูกต้อง');
            Response::redirect('/admin/users');
        }
        if ($this->userRepo->findByEmail($email)) {
            Response::setFlash('error', 'อีเมลนี้มีอยู่ในระบบแล้ว');
            Response::redirect('/admin/users');
        }

        $this->userRepo->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
        ]);

        Response::setFlash('success', "เพิ่มผู้ใช้งาน {$name} สำเร็จ");
        Response::redirect('/admin/users');
    }

    public function updateUser(Request $request, string $id): void
    {
        $userId = (int) $id;
        $name = trim((string) $request->input('name', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        $role = (string) $request->input('role', 'user');
        $password = (string) $request->input('password', '');

        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 150) {
            Response::setFlash('error', 'ชื่อ-นามสกุลต้องมีความยาว 2–150 ตัวอักษร');
            Response::redirect('/admin/users');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::setFlash('error', 'รูปแบบอีเมลไม่ถูกต้อง');
            Response::redirect('/admin/users');
        }
        if (!UserRole::tryFrom($role)) {
            Response::setFlash('error', 'บทบาทผู้ใช้งานไม่ถูกต้อง');
            Response::redirect('/admin/users');
        }
        if ($password !== '' && strlen($password) < 8) {
            Response::setFlash('error', 'รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 8 ตัวอักษร');
            Response::redirect('/admin/users');
        }
        if ($userId === (int) Auth::id() && $role !== 'admin') {
            Response::setFlash('error', 'ไม่สามารถลดสิทธิ์บัญชีผู้ดูแลระบบของตนเองได้');
            Response::redirect('/admin/users');
        }

        $existingByEmail = $this->userRepo->findByEmail($email);
        if ($existingByEmail && (int) $existingByEmail['id'] !== $userId) {
            Response::setFlash('error', 'อีเมลนี้ถูกใช้งานโดยบัญชีอื่นแล้ว');
            Response::redirect('/admin/users');
        }

        $data = ['name' => $name, 'email' => $email, 'role' => $role];
        if ($password !== '') {
            $data['password'] = $password;
        }

        $this->userRepo->update($userId, $data);
        Response::setFlash('success', 'บันทึกการแก้ไขข้อมูลผู้ใช้งานเรียบร้อยแล้ว');
        Response::redirect('/admin/users');
    }

    public function deleteUser(Request $request, string $id): void
    {
        $userId = (int) $id;
        if ($userId === (int) Auth::id()) {
            Response::setFlash('error', 'ไม่สามารถลบบัญชีของตนเองที่กำลังเข้าสู่ระบบอยู่ได้');
            Response::redirect('/admin/users');
        }

        $this->userRepo->delete($userId);
        Response::setFlash('success', 'ลบผู้ใช้งานเรียบร้อยแล้ว');
        Response::redirect('/admin/users');
    }

    public function categories(Request $request): void
    {
        $categories = $this->categoryRepo->all();

        Response::view('admin/categories', [
            'title' => 'จัดการหมวดหมู่ - OpsDeck Helpdesk',
            'pageHeading' => 'จัดการหมวดหมู่ปัญหา',
            'user' => Auth::user(),
            'categories' => $categories,
            'flash' => Response::getFlash(),
        ]);
    }

    public function storeCategory(Request $request): void
    {
        $name = trim((string) $request->input('name', ''));
        $desc = trim((string) $request->input('description', ''));

        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 150) {
            Response::setFlash('error', 'ชื่อหมวดหมู่ต้องมีความยาว 2–150 ตัวอักษร');
            Response::redirect('/admin/categories');
        }

        $this->categoryRepo->create(['name' => $name, 'description' => $desc]);
        Response::setFlash('success', "เพิ่มหมวดหมู่ '{$name}' เรียบร้อยแล้ว");
        Response::redirect('/admin/categories');
    }

    public function updateCategory(Request $request, string $id): void
    {
        $categoryId = (int) $id;
        $name = trim((string) $request->input('name', ''));
        $desc = trim((string) $request->input('description', ''));

        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 150) {
            Response::setFlash('error', 'ชื่อหมวดหมู่ต้องมีความยาว 2–150 ตัวอักษร');
            Response::redirect('/admin/categories');
        }

        $this->categoryRepo->update($categoryId, ['name' => $name, 'description' => $desc]);
        Response::setFlash('success', 'บันทึกการแก้ไขหมวดหมู่เรียบร้อยแล้ว');
        Response::redirect('/admin/categories');
    }

    public function deleteCategory(Request $request, string $id): void
    {
        $categoryId = (int) $id;
        try {
            $this->categoryRepo->delete($categoryId);
            Response::setFlash('success', 'ลบหมวดหมู่เรียบร้อยแล้ว');
        } catch (\Throwable) {
            Response::setFlash('error', 'ไม่สามารถลบหมวดหมู่นี้ได้เนื่องจากมีใบงานผูกอยู่');
        }
        Response::redirect('/admin/categories');
    }

    /**
     * Read-only Email Notification Audit Log viewer
     */
    public function mailLogs(Request $request): void
    {
        $logFile = dirname(__DIR__, 2) . '/storage/logs/email.log';
        $entries = [];

        if (is_file($logFile)) {
            $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            $lines = array_slice(array_reverse($lines), 0, 100);
            foreach ($lines as $line) {
                $entries[] = $line;
            }
        }

        Response::view('admin/mail-logs', [
            'title' => 'ประวัติการส่งอีเมล - OpsDeck Helpdesk',
            'pageHeading' => 'ประวัติการแจ้งเตือนอีเมล',
            'user' => Auth::user(),
            'entries' => $entries,
            'flash' => Response::getFlash(),
        ]);
    }
}
