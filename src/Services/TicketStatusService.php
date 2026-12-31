<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\EventDispatcher;
use App\Enums\TicketStatus;
use App\Enums\TicketPriority;
use App\Repositories\TicketRepository;
use App\Repositories\StatusLogRepository;
use App\Repositories\RatingRepository;
use App\Repositories\RepairLogRepository;
use App\Repositories\TicketPartsRepository;
use App\Repositories\SparePartRepository;
use App\Repositories\UserRepository;
use DomainException;

class TicketStatusService
{
    private TicketRepository $ticketRepo;
    private StatusLogRepository $logRepo;
    private RatingRepository $ratingRepo;
    private RepairLogRepository $repairLogRepo;
    private TicketPartsRepository $ticketPartsRepo;
    private SparePartRepository $sparePartRepo;
    private UserRepository $userRepo;
    private EventDispatcher $events;
    private Database $db;

    public function __construct()
    {
        $this->ticketRepo = new TicketRepository();
        $this->logRepo = new StatusLogRepository();
        $this->ratingRepo = new RatingRepository();
        $this->repairLogRepo = new RepairLogRepository();
        $this->ticketPartsRepo = new TicketPartsRepository();
        $this->sparePartRepo = new SparePartRepository();
        $this->userRepo = new UserRepository();
        $this->events = EventDispatcher::getInstance();
        $this->db = Database::getInstance();
    }

    /**
     * Single Source of Truth: Can the user view this ticket?
     */
    public function canViewTicket(array $ticket, array $user): bool
    {
        $role = $user['role'] ?? 'user';
        $userId = (int) ($user['id'] ?? 0);

        if ($role === 'admin') {
            return true;
        }
        if ($role === 'technician') {
            return !empty($ticket['technician_id']) && (int) $ticket['technician_id'] === $userId;
        }
        return (int) ($ticket['user_id'] ?? 0) === $userId;
    }

    /**
     * Single Source of Truth: Can the user comment on this ticket?
     */
    public function canCommentOnTicket(array $ticket, array $user): bool
    {
        return $this->canViewTicket($ticket, $user);
    }

    /**
     * General State Machine Transition
     */
    public function transition(int $ticketId, string $newStatusStr, array $actor, ?string $note = null, ?array $ratingData = null): void
    {
        $ticket = $this->ticketRepo->find($ticketId);
        if (!$ticket) {
            throw new DomainException("ไม่พบข้อมูลใบงาน #{$ticketId}");
        }

        $currentStatus = TicketStatus::tryFrom($ticket['status']);
        $targetStatus = TicketStatus::tryFrom($newStatusStr);

        if (!$targetStatus) {
            throw new DomainException("สถานะปลายทางไม่ถูกต้อง: '{$newStatusStr}'");
        }

        // 1. Validate State Machine Transitions
        $this->validateStateTransition($currentStatus, $targetStatus);

        // 2. Check Role & Permissions
        $this->checkPermission($actor, $ticket, $currentStatus, $targetStatus);

        // 3. Perform Updates within DB Transaction
        $this->db->beginTransaction();

        try {
            $timeField = null;
            if ($targetStatus === TicketStatus::RESOLVED) {
                $timeField = 'resolved_at';
            } elseif ($targetStatus === TicketStatus::CLOSED) {
                $timeField = 'closed_at';
            }

            $this->ticketRepo->updateStatus($ticketId, $targetStatus->value, $timeField);

            $this->logRepo->create([
                'ticket_id' => $ticketId,
                'changed_by' => $actor['id'],
                'from_status' => $ticket['status'],
                'to_status' => $targetStatus->value,
                'note' => $note ?: "เปลี่ยนสถานะเป็น {$targetStatus->label()}",
            ]);

            if ($targetStatus === TicketStatus::CLOSED && !empty($ratingData)) {
                $score = (int) ($ratingData['score'] ?? 0);
                if ($score < 1 || $score > 5) {
                    throw new DomainException('คะแนนความพึงพอใจต้องอยู่ระหว่าง 1 ถึง 5 ดาว');
                }
                $this->ratingRepo->create([
                    'ticket_id' => $ticketId,
                    'score' => $score,
                    'feedback' => $ratingData['feedback'] ?? null,
                ]);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        $updatedTicket = $this->ticketRepo->find($ticketId);

        // 4. Dispatch Domain Events
        $this->events->dispatch('ticket.status_updated', [
            'ticket' => $updatedTicket,
            'from_status' => $ticket['status'],
            'to_status' => $targetStatus->value,
            'note' => $note,
            'actor' => $actor,
        ]);

        if ($targetStatus === TicketStatus::RESOLVED) {
            $this->events->dispatch('ticket.resolved', [
                'ticket' => $updatedTicket,
                'actor' => $actor,
            ]);
        }

        if ($ticket['status'] === TicketStatus::RESOLVED->value && $targetStatus === TicketStatus::IN_PROGRESS) {
            $this->events->dispatch('ticket.rejected', [
                'ticket' => $updatedTicket,
                'reason' => $note,
                'actor' => $actor,
            ]);
        }
    }

    /**
     * User Cancels Ticket (only allowed before repair starts)
     */
    public function cancelTicket(int $ticketId, string $reason, array $actor): void
    {
        $ticket = $this->ticketRepo->find($ticketId);
        if (!$ticket) {
            throw new DomainException('ไม่พบข้อมูลใบงาน');
        }

        if ($actor['role'] === 'user' && (int) $ticket['user_id'] !== (int) $actor['id']) {
            throw new DomainException('คุณสามารถยกเลิกได้เฉพาะใบงานของตนเองเท่านั้น');
        }

        $currentStatus = TicketStatus::tryFrom($ticket['status']);
        if (!$currentStatus || !$currentStatus->canCancel()) {
            throw new DomainException('ไม่สามารถยกเลิกได้ เนื่องจากช่างเริ่มปฏิบัติงานแล้วหรือใบงานปิดไปแล้ว');
        }

        $this->transition($ticketId, 'cancelled', $actor, "ผู้แจ้งขอยกเลิกคำขอ: {$reason}");
    }

    /**
     * Dispatcher/Supervisor Screens & Approves Ticket
     */
    public function approveTicket(int $ticketId, array $actor, ?string $note = null): void
    {
        $this->transition($ticketId, 'approved', $actor, $note ?: 'หัวหน้างานตรวจสอบและอนุมัติรับเรื่อง');
    }

    /**
     * Dispatcher Assigns Ticket to Technician and sets Priority & SLA
     */
    public function assignTechnician(int $ticketId, int $technicianId, array $actor, ?string $priority = null, ?string $note = null): void
    {
        if (($actor['role'] ?? '') !== 'admin') {
            throw new DomainException('เฉพาะผู้ดูแลระบบเท่านั้นที่สามารถมอบหมายงานได้');
        }

        $ticket = $this->ticketRepo->find($ticketId);
        if (!$ticket) {
            throw new DomainException("ไม่พบข้อมูลใบงาน #{$ticketId}");
        }

        $currentStatus = TicketStatus::tryFrom($ticket['status']);
        if (!$currentStatus || !$currentStatus->canTransitionTo(TicketStatus::ASSIGNED)) {
            throw new DomainException("ไม่สามารถมอบหมายช่างในสถานะ '{$currentStatus?->label()}' ได้");
        }

        if ($priority !== null && $priority !== '') {
            if (!TicketPriority::tryFrom($priority)) {
                throw new DomainException('ระดับความเร่งด่วนไม่ถูกต้อง');
            }
        } else {
            $priority = null;
        }

        $technician = $this->userRepo->find($technicianId);
        if (!$technician || $technician['role'] !== 'technician') {
            throw new DomainException('ไม่พบช่างเทคนิคที่เลือก หรือผู้ใช้ไม่ได้เป็นช่างเทคนิค');
        }

        $this->db->beginTransaction();

        try {
            $this->ticketRepo->assignTechnician($ticketId, $technicianId, $priority);

            $this->logRepo->create([
                'ticket_id' => $ticketId,
                'changed_by' => $actor['id'],
                'from_status' => $ticket['status'],
                'to_status' => TicketStatus::ASSIGNED->value,
                'note' => $note ?: "มอบหมายงานให้ {$technician['name']}" . ($priority ? ' (ปรับความสำคัญเป็น: ' . strtoupper($priority) . ')' : ''),
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        $updatedTicket = $this->ticketRepo->find($ticketId);

        $this->events->dispatch('ticket.assigned', [
            'ticket' => $updatedTicket,
            'technician' => $technician,
            'actor' => $actor,
            'note' => $note,
        ]);
    }

    /**
     * Technician Logs Repair & Resolves Ticket (enforces State Machine + Authorization)
     */
    public function resolveTicketWithLog(int $ticketId, array $logData, array $actor): void
    {
        $ticket = $this->ticketRepo->find($ticketId);
        if (!$ticket) {
            throw new DomainException("ไม่พบข้อมูลใบงาน #{$ticketId}");
        }

        $currentStatus = TicketStatus::tryFrom($ticket['status']);
        $this->validateStateTransition($currentStatus, TicketStatus::RESOLVED);
        $this->checkPermission($actor, $ticket, $currentStatus, TicketStatus::RESOLVED);

        $actualHours = (float) ($logData['actual_hours'] ?? 0);
        if ($actualHours <= 0 || $actualHours > 500) {
            throw new DomainException('จำนวนชั่วโมงซ่อมจริงต้องอยู่ระหว่าง 0.1 ถึง 500 ชั่วโมง');
        }

        $rootCause = trim((string) ($logData['root_cause'] ?? ''));
        $solutionNote = trim((string) ($logData['solution_note'] ?? ''));
        if ($rootCause === '' || $solutionNote === '') {
            throw new DomainException('กรุณาระบุสาเหตุที่แท้จริงและวิธีการแก้ไขปัญหาให้ครบถ้วน');
        }

        $this->db->beginTransaction();

        try {
            $this->repairLogRepo->save([
                'ticket_id' => $ticketId,
                'root_cause' => $rootCause,
                'solution_note' => $solutionNote,
                'actual_hours' => $actualHours,
                'proof_image_path' => $logData['proof_image_path'] ?? null,
            ]);

            $this->ticketRepo->updateStatus($ticketId, TicketStatus::RESOLVED->value, 'resolved_at');

            $this->logRepo->create([
                'ticket_id' => $ticketId,
                'changed_by' => $actor['id'],
                'from_status' => $ticket['status'],
                'to_status' => TicketStatus::RESOLVED->value,
                'note' => 'ซ่อมเสร็จสิ้น: ' . mb_substr($solutionNote, 0, 100, 'UTF-8'),
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        $updatedTicket = $this->ticketRepo->find($ticketId);

        $this->events->dispatch('ticket.resolved', [
            'ticket' => $updatedTicket,
            'actor' => $actor,
        ]);
    }

    /**
     * Approve Spare Part Requisition with atomic stock deduction (prevents TOCTOU race).
     */
    public function approvePartRequest(int $ticketPartId, array $actor): void
    {
        if (($actor['role'] ?? '') !== 'admin') {
            throw new DomainException('เฉพาะผู้ดูแลระบบเท่านั้นที่สามารถอนุมัติการเบิกอะไหล่ได้');
        }

        $partUsed = $this->ticketPartsRepo->find($ticketPartId);
        if (!$partUsed) {
            throw new DomainException('ไม่พบรายการขอเบิกอะไหล่');
        }

        if ($partUsed['status'] !== 'requested') {
            throw new DomainException('รายการนี้ได้รับการพิจารณาไปแล้ว');
        }

        $this->db->beginTransaction();
        try {
            $decremented = $this->sparePartRepo->decreaseStockAtomic(
                (int) $partUsed['part_id'],
                (int) $partUsed['quantity']
            );
            if (!$decremented) {
                throw new DomainException("สต็อกคงเหลือไม่เพียงพอ (คงเหลือ {$partUsed['stock_quantity']} ชิ้น แต่ขอเบิก {$partUsed['quantity']} ชิ้น)");
            }

            $this->ticketPartsRepo->updateStatus($ticketPartId, 'approved');

            $this->logRepo->create([
                'ticket_id' => $partUsed['ticket_id'],
                'changed_by' => $actor['id'],
                'from_status' => 'waiting_parts',
                'to_status' => 'waiting_parts',
                'note' => "อนุมัติเบิกอะไหล่: {$partUsed['part_name']} จำนวน {$partUsed['quantity']} ชิ้น",
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Reject Spare Part Requisition
     */
    public function rejectPartRequest(int $ticketPartId, string $reason, array $actor): void
    {
        if (($actor['role'] ?? '') !== 'admin') {
            throw new DomainException('เฉพาะผู้ดูแลระบบเท่านั้นที่สามารถปฏิเสธการเบิกอะไหล่ได้');
        }

        $partUsed = $this->ticketPartsRepo->find($ticketPartId);
        if (!$partUsed) {
            throw new DomainException('ไม่พบรายการขอเบิกอะไหล่');
        }

        if ($partUsed['status'] !== 'requested') {
            throw new DomainException('รายการนี้ได้รับการพิจารณาไปแล้ว');
        }

        $this->db->beginTransaction();
        try {
            $this->ticketPartsRepo->updateStatus($ticketPartId, 'rejected');

            $this->logRepo->create([
                'ticket_id' => $partUsed['ticket_id'],
                'changed_by' => $actor['id'],
                'from_status' => 'waiting_parts',
                'to_status' => 'waiting_parts',
                'note' => "ไม่อนุมัติการเบิกอะไหล่ ({$partUsed['part_name']}): {$reason}",
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function validateStateTransition(?TicketStatus $from, TicketStatus $to): void
    {
        if ($from === null || $from === $to) {
            return;
        }

        if (!$from->canTransitionTo($to)) {
            throw new DomainException("ไม่สามารถเปลี่ยนสถานะจาก '{$from->label()}' ไปเป็น '{$to->label()}' ได้ตามกฎ State Machine");
        }
    }

    private function checkPermission(array $actor, array $ticket, ?TicketStatus $from, TicketStatus $to): void
    {
        $role = $actor['role'] ?? '';
        $actorId = (int) ($actor['id'] ?? 0);

        if ($role === 'admin') {
            return;
        }

        if ($role === 'user') {
            if ((int) $ticket['user_id'] !== $actorId) {
                throw new DomainException('คุณสามารถจัดการเฉพาะใบงานที่ตนเองเป็นผู้แจ้งเท่านั้น');
            }

            if ($to === TicketStatus::CANCELLED && $from && $from->canCancel()) {
                return;
            }

            if ($from === TicketStatus::RESOLVED && in_array($to, [TicketStatus::CLOSED, TicketStatus::IN_PROGRESS], true)) {
                return;
            }

            throw new DomainException('ผู้ใช้งานทั่วไปไม่มีสิทธิ์เปลี่ยนเป็นสถานะนี้');
        }

        if ($role === 'technician') {
            // Strictly require this ticket to be assigned to the acting technician (blocks unassigned & cross-tech takeover)
            if (empty($ticket['technician_id']) || (int) $ticket['technician_id'] !== $actorId) {
                throw new DomainException('คุณสามารถดำเนินการได้เฉพาะใบงานที่ได้รับมอบหมายให้คุณเท่านั้น');
            }

            if (in_array($to, [TicketStatus::EN_ROUTE, TicketStatus::IN_PROGRESS, TicketStatus::WAITING_PARTS, TicketStatus::RESOLVED], true)) {
                return;
            }

            throw new DomainException('ช่างเทคนิคไม่มีสิทธิ์เปลี่ยนเป็นสถานะนี้');
        }

        throw new DomainException('ไม่ได้รับอนุญาตให้ดำเนินการ');
    }
}
