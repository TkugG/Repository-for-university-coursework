<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\EventDispatcher;
use App\Core\Request;
use App\Core\Response;
use App\Enums\TicketPriority;
use App\Repositories\TicketRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\CommentRepository;
use App\Repositories\StatusLogRepository;
use App\Repositories\RatingRepository;
use App\Repositories\TicketPartsRepository;
use App\Repositories\RepairLogRepository;
use App\Services\TicketStatusService;
use App\Services\FileUploadService;
use DomainException;

class TicketController
{
    private TicketRepository $ticketRepo;
    private CategoryRepository $categoryRepo;
    private CommentRepository $commentRepo;
    private StatusLogRepository $logRepo;
    private RatingRepository $ratingRepo;
    private TicketPartsRepository $ticketPartsRepo;
    private RepairLogRepository $repairLogRepo;
    private TicketStatusService $statusService;
    private FileUploadService $uploadService;

    public function __construct()
    {
        $this->ticketRepo = new TicketRepository();
        $this->categoryRepo = new CategoryRepository();
        $this->commentRepo = new CommentRepository();
        $this->logRepo = new StatusLogRepository();
        $this->ratingRepo = new RatingRepository();
        $this->ticketPartsRepo = new TicketPartsRepository();
        $this->repairLogRepo = new RepairLogRepository();
        $this->statusService = new TicketStatusService();
        $this->uploadService = new FileUploadService();
    }

    public function index(Request $request): void
    {
        $user = Auth::user();
        $tickets = $this->ticketRepo->findByUser($user['id']);
        $counts = $this->ticketRepo->getStatusCounts(userId: $user['id']);

        Response::view('user/dashboard', [
            'title' => 'แดชบอร์ดงานแจ้งซ่อม - OpsDeck Helpdesk',
            'pageHeading' => 'งานแจ้งซ่อมของฉัน',
            'user' => $user,
            'tickets' => $tickets,
            'counts' => $counts,
            'flash' => Response::getFlash(),
        ]);
    }

    public function create(Request $request): void
    {
        $categories = $this->categoryRepo->all();

        Response::view('user/create', [
            'title' => 'เปิดใบแจ้งซ่อมใหม่ - OpsDeck Helpdesk',
            'pageHeading' => 'เปิดใบแจ้งซ่อมใหม่',
            'user' => Auth::user(),
            'categories' => $categories,
            'flash' => Response::getFlash(),
        ]);
    }

    public function store(Request $request): void
    {
        $user = Auth::user();
        $title = trim((string) $request->input('title', ''));
        $categoryId = (int) $request->input('category_id', 0);
        $location = trim((string) $request->input('location', ''));
        $priority = (string) $request->input('priority', 'normal');
        $description = trim((string) $request->input('description', ''));

        if (mb_strlen($title, 'UTF-8') < 3 || mb_strlen($title, 'UTF-8') > 255) {
            Response::setFlash('error', 'หัวข้อปัญหาต้องมีความยาว 3–255 ตัวอักษร');
            Response::redirect('/tickets/create');
        }
        if (mb_strlen($location, 'UTF-8') < 2 || mb_strlen($location, 'UTF-8') > 255) {
            Response::setFlash('error', 'สถานที่ต้องมีความยาว 2–255 ตัวอักษร');
            Response::redirect('/tickets/create');
        }
        if (mb_strlen($description, 'UTF-8') < 5 || mb_strlen($description, 'UTF-8') > 5000) {
            Response::setFlash('error', 'รายละเอียดอาการต้องมีความยาว 5–5,000 ตัวอักษร');
            Response::redirect('/tickets/create');
        }
        if (!TicketPriority::tryFrom($priority)) {
            Response::setFlash('error', 'ระดับความเร่งด่วนไม่ถูกต้อง');
            Response::redirect('/tickets/create');
        }
        if ($categoryId <= 0 || !$this->categoryRepo->find($categoryId)) {
            Response::setFlash('error', 'หมวดหมู่งานซ่อมไม่ถูกต้อง');
            Response::redirect('/tickets/create');
        }

        try {
            $imagePath = null;
            if ($file = $request->file('attachment')) {
                $imagePath = $this->uploadService->upload($file);
            }

            $ticketId = $this->ticketRepo->create([
                'user_id' => $user['id'],
                'category_id' => $categoryId,
                'title' => $title,
                'location' => $location,
                'description' => $description,
                'priority' => $priority,
                'status' => 'pending_approval',
            ]);

            $this->logRepo->create([
                'ticket_id' => $ticketId,
                'changed_by' => $user['id'],
                'from_status' => 'none',
                'to_status' => 'pending_approval',
                'note' => "ผู้แจ้งเปิดใบงาน (สถานที่: {$location})",
            ]);

            if ($imagePath) {
                $this->commentRepo->create([
                    'ticket_id' => $ticketId,
                    'user_id' => $user['id'],
                    'body' => 'แนบรูปภาพ/เอกสารประกอบการแจ้งซ่อม',
                    'image_path' => $imagePath,
                ]);
            }

            $ticketData = $this->ticketRepo->find($ticketId);
            EventDispatcher::getInstance()->dispatch('ticket.created', [
                'ticket' => $ticketData,
            ]);

            Response::setFlash('success', "เปิดใบแจ้งซ่อม #{$ticketId} เรียบร้อยแล้ว");
            Response::redirect("/tickets/{$ticketId}");
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
            Response::redirect('/tickets/create');
        } catch (\Throwable $e) {
            error_log('Ticket store error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถบันทึกใบแจ้งซ่อมได้ กรุณาลองใหม่อีกครั้ง');
            Response::redirect('/tickets/create');
        }
    }

    public function edit(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $ticket = $this->ticketRepo->find($ticketId);
        $user = Auth::user();

        if (!$ticket || !$this->statusService->canViewTicket($ticket, $user)) {
            Response::setFlash('error', 'ไม่พบใบงานหรือคุณไม่มีสิทธิ์แก้ไข');
            Response::redirect('/dashboard');
        }

        if ($ticket['status'] !== 'pending_approval') {
            Response::setFlash('warning', 'สามารถแก้ไขได้เฉพาะใบงานที่ยังอยู่ในสถานะ "รออนุมัติ" เท่านั้น');
            Response::redirect("/tickets/{$ticketId}");
        }

        Response::view('user/edit', [
            'title' => "แก้ไขใบงาน #{$ticketId} - OpsDeck Helpdesk",
            'pageHeading' => "แก้ไขใบงาน #{$ticketId}",
            'user' => $user,
            'ticket' => $ticket,
            'categories' => $this->categoryRepo->all(),
            'flash' => Response::getFlash(),
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $ticket = $this->ticketRepo->find($ticketId);
        $user = Auth::user();

        if (!$ticket || ($user['role'] !== 'admin' && (int) $ticket['user_id'] !== (int) $user['id'])) {
            Response::setFlash('error', 'คุณไม่มีสิทธิ์แก้ไขใบงานนี้');
            Response::redirect('/dashboard');
        }

        if ($ticket['status'] !== 'pending_approval') {
            Response::setFlash('warning', 'ไม่สามารถแก้ไขได้ เนื่องจากใบงานผ่านการพิจารณาแล้ว');
            Response::redirect("/tickets/{$ticketId}");
        }

        $title = trim((string) $request->input('title', ''));
        $categoryId = (int) $request->input('category_id', 0);
        $location = trim((string) $request->input('location', ''));
        $priority = (string) $request->input('priority', 'normal');
        $description = trim((string) $request->input('description', ''));

        if (mb_strlen($title, 'UTF-8') < 3 || mb_strlen($title, 'UTF-8') > 255
            || mb_strlen($location, 'UTF-8') < 2 || mb_strlen($location, 'UTF-8') > 255
            || mb_strlen($description, 'UTF-8') < 5 || mb_strlen($description, 'UTF-8') > 5000
            || !TicketPriority::tryFrom($priority)
            || $categoryId <= 0 || !$this->categoryRepo->find($categoryId)) {
            Response::setFlash('error', 'กรุณาตรวจสอบความถูกต้องของข้อมูลที่แก้ไขทั้งหมด');
            Response::redirect("/tickets/{$ticketId}/edit");
        }

        try {
            $this->ticketRepo->update($ticketId, [
                'category_id' => $categoryId,
                'title' => $title,
                'location' => $location,
                'priority' => $priority,
                'description' => $description,
            ]);

            $this->logRepo->create([
                'ticket_id' => $ticketId,
                'changed_by' => $user['id'],
                'from_status' => $ticket['status'],
                'to_status' => $ticket['status'],
                'note' => 'ผู้แจ้งแก้ไขรายละเอียดใบงาน',
            ]);

            Response::setFlash('success', "บันทึกการแก้ไขใบงาน #{$ticketId} เรียบร้อยแล้ว");
            Response::redirect("/tickets/{$ticketId}");
        } catch (\Throwable $e) {
            error_log('Ticket update error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถแก้ไขใบงานได้ กรุณาลองใหม่อีกครั้ง');
            Response::redirect("/tickets/{$ticketId}/edit");
        }
    }

    public function show(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $ticket = $this->ticketRepo->find($ticketId);

        if (!$ticket) {
            Response::setFlash('error', 'ไม่พบข้อมูลใบงาน');
            Response::redirect('/dashboard');
        }

        $user = Auth::user();
        if (!$this->statusService->canViewTicket($ticket, $user)) {
            Response::setFlash('error', 'คุณไม่มีสิทธิ์เข้าดูใบงานของผู้อื่น');
            $fallback = match ($user['role']) {
                'admin' => '/admin/dashboard',
                'technician' => '/technician/dashboard',
                default => '/dashboard',
            };
            Response::redirect($fallback);
        }

        $comments = $this->commentRepo->findByTicket($ticketId);
        $logs = $this->logRepo->findByTicket($ticketId);
        $rating = $this->ratingRepo->findByTicket($ticketId);
        $partsUsed = $this->ticketPartsRepo->findByTicket($ticketId);
        $repairLog = $this->repairLogRepo->findByTicket($ticketId);

        Response::view('user/show', [
            'title' => "ใบงาน #{$ticketId} - OpsDeck Helpdesk",
            'pageHeading' => "รายละเอียดใบงาน #{$ticketId}",
            'user' => $user,
            'ticket' => $ticket,
            'comments' => $comments,
            'logs' => $logs,
            'rating' => $rating,
            'partsUsed' => $partsUsed,
            'repairLog' => $repairLog,
            'flash' => Response::getFlash(),
        ]);
    }

    public function cancel(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $reason = trim((string) $request->input('reason', ''));
        $user = Auth::user();

        if ($reason === '') {
            Response::setFlash('error', 'กรุณาระบุเหตุผลในการยกเลิกคำขอ');
            Response::redirect("/tickets/{$ticketId}");
        }

        try {
            $this->statusService->cancelTicket($ticketId, $reason, $user);
            Response::setFlash('warning', 'ยกเลิกใบแจ้งซ่อมเรียบร้อยแล้ว');
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('Ticket cancel error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถยกเลิกใบงานได้ กรุณาลองใหม่อีกครั้ง');
        }

        Response::redirect("/tickets/{$ticketId}");
    }

    public function addComment(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $user = Auth::user();
        $ticket = $this->ticketRepo->find($ticketId);

        if (!$ticket || !$this->statusService->canCommentOnTicket($ticket, $user)) {
            Response::setFlash('error', 'คุณไม่มีสิทธิ์แสดงความคิดเห็นในใบงานนี้');
            Response::redirect('/dashboard');
        }

        $body = trim((string) $request->input('body', ''));

        if ($body === '' && !$request->file('image')) {
            Response::setFlash('error', 'กรุณากรอกข้อความหรือแนบรูปภาพ');
            Response::redirect("/tickets/{$ticketId}");
        }

        try {
            $imagePath = null;
            if ($file = $request->file('image')) {
                $imagePath = $this->uploadService->upload($file);
            }

            $this->commentRepo->create([
                'ticket_id' => $ticketId,
                'user_id' => $user['id'],
                'body' => $body !== '' ? $body : 'แนบรูปภาพเพิ่มเติม',
                'image_path' => $imagePath,
            ]);

            Response::setFlash('success', 'ส่งข้อความเรียบร้อยแล้ว');
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('Comment error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถส่งข้อความได้ กรุณาลองใหม่อีกครั้ง');
        }

        Response::redirect("/tickets/{$ticketId}");
    }

    public function confirmAndRate(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $user = Auth::user();
        $score = (int) $request->input('score', 5);
        $feedback = trim((string) $request->input('feedback', ''));

        if ($score < 1 || $score > 5) {
            Response::setFlash('error', 'คะแนนความพึงพอใจต้องอยู่ระหว่าง 1 ถึง 5 ดาว');
            Response::redirect("/tickets/{$ticketId}");
        }

        try {
            $this->statusService->transition(
                ticketId: $ticketId,
                newStatusStr: 'closed',
                actor: $user,
                note: 'ผู้แจ้งยืนยันผลการตรวจรับและประเมินผลงานเรียบร้อย',
                ratingData: ['score' => $score, 'feedback' => $feedback]
            );

            Response::setFlash('success', 'บันทึกการยืนยันปิดงานและคะแนนความพึงพอใจเรียบร้อยแล้ว');
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('Confirm error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถปิดงานได้ กรุณาลองใหม่อีกครั้ง');
        }

        Response::redirect("/tickets/{$ticketId}");
    }

    public function reject(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $user = Auth::user();
        $reason = trim((string) $request->input('reason', ''));

        if ($reason === '') {
            Response::setFlash('error', 'กรุณาระบุเหตุผลที่ปฏิเสธผลการซ่อม');
            Response::redirect("/tickets/{$ticketId}");
        }

        try {
            $this->statusService->transition(
                ticketId: $ticketId,
                newStatusStr: 'in_progress',
                actor: $user,
                note: "ผู้แจ้งระบุว่าปัญหายังไม่หาย: {$reason}"
            );

            Response::setFlash('warning', 'ส่งใบงานกลับให้ช่างดำเนินการตรวจสอบต่อแล้ว');
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('Reject error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถส่งกลับใบงานได้ กรุณาลองใหม่อีกครั้ง');
        }

        Response::redirect("/tickets/{$ticketId}");
    }
}
