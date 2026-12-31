<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\TicketRepository;
use App\Repositories\CommentRepository;
use App\Repositories\StatusLogRepository;
use App\Repositories\SparePartRepository;
use App\Repositories\TicketPartsRepository;
use App\Repositories\RepairLogRepository;
use App\Services\TicketStatusService;
use App\Services\FileUploadService;
use DomainException;

class TechnicianController
{
    private TicketRepository $ticketRepo;
    private CommentRepository $commentRepo;
    private StatusLogRepository $logRepo;
    private SparePartRepository $sparePartRepo;
    private TicketPartsRepository $ticketPartsRepo;
    private RepairLogRepository $repairLogRepo;
    private TicketStatusService $statusService;
    private FileUploadService $uploadService;

    public function __construct()
    {
        $this->ticketRepo = new TicketRepository();
        $this->commentRepo = new CommentRepository();
        $this->logRepo = new StatusLogRepository();
        $this->sparePartRepo = new SparePartRepository();
        $this->ticketPartsRepo = new TicketPartsRepository();
        $this->repairLogRepo = new RepairLogRepository();
        $this->statusService = new TicketStatusService();
        $this->uploadService = new FileUploadService();
    }

    /**
     * Enforce technician assignment authorization (admin bypasses for supervision).
     */
    private function findAuthorizedJob(int $ticketId, array $user): array
    {
        $ticket = $this->ticketRepo->find($ticketId);
        if (!$ticket) {
            Response::setFlash('error', 'ไม่พบข้อมูลงานซ่อมที่ระบุ');
            Response::redirect('/technician/dashboard');
        }

        if ($user['role'] !== 'admin' && (empty($ticket['technician_id']) || (int) $ticket['technician_id'] !== (int) $user['id'])) {
            Response::setFlash('error', 'คุณไม่มีสิทธิ์จัดการใบงานที่ไม่ได้มอบหมายให้คุณ');
            Response::redirect('/technician/dashboard');
        }

        return $ticket;
    }

    public function dashboard(Request $request): void
    {
        $user = Auth::user();
        $assignedJobs = $this->ticketRepo->findByTechnician($user['id']);
        $counts = $this->ticketRepo->getStatusCounts(techId: $user['id']);

        Response::view('technician/dashboard', [
            'title' => 'คิวงานซ่อมบำรุง - OpsDeck Helpdesk',
            'pageHeading' => 'คิวงานช่างเทคนิค',
            'user' => $user,
            'jobs' => $assignedJobs,
            'counts' => $counts,
            'flash' => Response::getFlash(),
        ]);
    }

    public function jobDetail(Request $request, string $id): void
    {
        $user = Auth::user();
        $ticketId = (int) $id;
        $ticket = $this->findAuthorizedJob($ticketId, $user);

        $comments = $this->commentRepo->findByTicket($ticketId);
        $logs = $this->logRepo->findByTicket($ticketId);
        $spareParts = $this->sparePartRepo->all();
        $partsUsed = $this->ticketPartsRepo->findByTicket($ticketId);
        $repairLog = $this->repairLogRepo->findByTicket($ticketId);

        Response::view('technician/job-detail', [
            'title' => "จัดการงานซ่อม #{$ticketId} - OpsDeck Helpdesk",
            'pageHeading' => "ปฏิบัติงานใบซ่อม #{$ticketId}",
            'user' => $user,
            'ticket' => $ticket,
            'comments' => $comments,
            'logs' => $logs,
            'spareParts' => $spareParts,
            'partsUsed' => $partsUsed,
            'repairLog' => $repairLog,
            'flash' => Response::getFlash(),
        ]);
    }

    public function startEnRoute(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $user = Auth::user();
        $this->findAuthorizedJob($ticketId, $user);

        try {
            $this->statusService->transition($ticketId, 'en_route', $user, 'ช่างเริ่มเดินทางไปยังหน้างาน');
            Response::setFlash('info', 'อัปเดตสถานะเป็น "กำลังเดินทาง" เรียบร้อยแล้ว');
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('startEnRoute error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถอัปเดตสถานะได้');
        }

        Response::redirect("/technician/jobs/{$ticketId}");
    }

    public function startRepair(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $user = Auth::user();
        $this->findAuthorizedJob($ticketId, $user);

        try {
            $this->statusService->transition($ticketId, 'in_progress', $user, 'ช่างถึงหน้างานและเริ่มดำเนินการตรวจสอบ/ซ่อมแซม');
            Response::setFlash('success', 'อัปเดตสถานะเป็น "กำลังดำเนินการซ่อม" เรียบร้อยแล้ว');
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('startRepair error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถอัปเดตสถานะได้');
        }

        Response::redirect("/technician/jobs/{$ticketId}");
    }

    public function waitingParts(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $user = Auth::user();
        $this->findAuthorizedJob($ticketId, $user);
        $note = trim((string) $request->input('note', ''));

        try {
            $this->statusService->transition($ticketId, 'waiting_parts', $user, $note !== '' ? $note : 'อยู่ระหว่างรอการจัดหาหรือเบิกอะไหล่เพิ่มเติม');
            Response::setFlash('warning', 'ปรับสถานะเป็น "รออะไหล่" เรียบร้อยแล้ว');
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('waitingParts error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถอัปเดตสถานะได้');
        }

        Response::redirect("/technician/jobs/{$ticketId}");
    }

    public function requestPart(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $user = Auth::user();
        $ticket = $this->findAuthorizedJob($ticketId, $user);

        if (!in_array($ticket['status'], ['in_progress', 'waiting_parts'], true)) {
            Response::setFlash('error', 'สามารถขอเบิกอะไหล่ได้เฉพาะขณะที่กำลังซ่อมหรือรออะไหล่เท่านั้น');
            Response::redirect("/technician/jobs/{$ticketId}");
        }

        $partId = (int) $request->input('part_id', 0);
        $quantity = (int) $request->input('quantity', 0);

        if ($partId <= 0 || $quantity <= 0 || $quantity > 1000) {
            Response::setFlash('error', 'กรุณาเลือกรายการอะไหล่และระบุจำนวนระหว่าง 1–1,000 ชิ้น');
            Response::redirect("/technician/jobs/{$ticketId}");
        }

        try {
            $part = $this->sparePartRepo->find($partId);
            if (!$part) {
                throw new DomainException('ไม่พบข้อมูลอะไหล่ที่เลือก');
            }

            $this->ticketPartsRepo->requestPart($ticketId, $partId, $quantity);

            if ($ticket['status'] === 'in_progress') {
                $this->statusService->transition($ticketId, 'waiting_parts', $user, "ส่งคำขอเบิกอะไหล่: {$part['name']} ({$quantity} ชิ้น)");
            }

            Response::setFlash('success', "ส่งคำขอเบิก {$part['name']} จำนวน {$quantity} ชิ้นแล้ว");
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('requestPart error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถส่งคำขอเบิกอะไหล่ได้');
        }

        Response::redirect("/technician/jobs/{$ticketId}");
    }

    public function closeJob(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $user = Auth::user();
        $this->findAuthorizedJob($ticketId, $user);

        $rootCause = trim((string) $request->input('root_cause', ''));
        $solutionNote = trim((string) $request->input('solution_note', ''));
        $actualHours = (float) $request->input('actual_hours', 0);

        if ($rootCause === '' || $solutionNote === '') {
            Response::setFlash('error', 'กรุณาระบุสาเหตุที่แท้จริงและวิธีการแก้ไขปัญหาให้ครบถ้วน');
            Response::redirect("/technician/jobs/{$ticketId}");
        }
        if ($actualHours <= 0 || $actualHours > 500) {
            Response::setFlash('error', 'เวลาปฏิบัติงานจริงต้องอยู่ระหว่าง 0.1 ถึง 500 ชั่วโมง');
            Response::redirect("/technician/jobs/{$ticketId}");
        }

        try {
            $proofImagePath = null;
            if ($file = $request->file('proof_photo')) {
                $proofImagePath = $this->uploadService->upload($file);
            }

            $this->statusService->resolveTicketWithLog($ticketId, [
                'root_cause' => $rootCause,
                'solution_note' => $solutionNote,
                'actual_hours' => $actualHours,
                'proof_image_path' => $proofImagePath,
            ], $user);

            Response::setFlash('success', 'บันทึกผลการซ่อมและส่งมอบงานให้ผู้แจ้งตรวจสอบแล้ว');
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('closeJob error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถส่งมอบงานได้ กรุณาลองใหม่อีกครั้ง');
        }

        Response::redirect("/technician/jobs/{$ticketId}");
    }

    public function addComment(Request $request, string $id): void
    {
        $ticketId = (int) $id;
        $user = Auth::user();
        $this->findAuthorizedJob($ticketId, $user);

        $body = trim((string) $request->input('body', ''));

        if ($body === '' && !$request->file('image')) {
            Response::setFlash('error', 'กรุณากรอกข้อความหรือแนบรูปภาพ');
            Response::redirect("/technician/jobs/{$ticketId}");
        }

        try {
            $imagePath = null;
            if ($file = $request->file('image')) {
                $imagePath = $this->uploadService->upload($file);
            }

            $this->commentRepo->create([
                'ticket_id' => $ticketId,
                'user_id' => $user['id'],
                'body' => $body !== '' ? $body : 'แนบรูปภาพประกอบ',
                'image_path' => $imagePath,
            ]);

            Response::setFlash('success', 'ส่งข้อความตอบกลับเรียบร้อยแล้ว');
        } catch (DomainException $e) {
            Response::setFlash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('Tech addComment error: ' . $e->getMessage());
            Response::setFlash('error', 'ไม่สามารถส่งข้อความได้');
        }

        Response::redirect("/technician/jobs/{$ticketId}");
    }
}
