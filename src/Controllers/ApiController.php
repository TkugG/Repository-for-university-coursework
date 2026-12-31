<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\TicketRepository;
use App\Services\TicketStatusService;
use DomainException;

class ApiController
{
    private TicketRepository $ticketRepo;
    private TicketStatusService $statusService;

    public function __construct()
    {
        $this->ticketRepo = new TicketRepository();
        $this->statusService = new TicketStatusService();
    }

    public function getTickets(Request $request): void
    {
        $user = Auth::user();
        if (!$user) {
            Response::json(['error' => 'Unauthorized'], 401);
        }

        $allowedKeys = ['status', 'priority', 'category_id', 'sla_filter', 'keyword', 'limit'];
        $filters = [];
        foreach ($allowedKeys as $key) {
            $val = $request->input($key);
            if ($val !== null && $val !== '') {
                $filters[$key] = $val;
            }
        }

        if (isset($filters['limit'])) {
            $filters['limit'] = max(1, min(100, (int) $filters['limit']));
        }

        if ($user['role'] === 'user') {
            $filters['user_id'] = $user['id'];
        } elseif ($user['role'] === 'technician') {
            $filters['technician_id'] = $user['id'];
        }

        $tickets = $this->ticketRepo->search($filters);
        Response::json(['data' => $tickets]);
    }

    public function getTicketDetail(Request $request, string $id): void
    {
        $user = Auth::user();
        if (!$user) {
            Response::json(['error' => 'Unauthorized'], 401);
        }

        if (!ctype_digit($id) || (int) $id <= 0) {
            Response::json(['error' => 'Invalid ticket ID'], 400);
        }

        $ticketId = (int) $id;
        $ticket = $this->ticketRepo->find($ticketId);

        if (!$ticket) {
            Response::json(['error' => 'Ticket not found'], 404);
        }

        if (!$this->statusService->canViewTicket($ticket, $user)) {
            Response::json(['error' => 'Forbidden'], 403);
        }

        Response::json(['data' => $ticket]);
    }

    public function updateStatus(Request $request, string $id): void
    {
        $user = Auth::user();
        if (!$user) {
            Response::json(['error' => 'Unauthorized'], 401);
        }

        if (!ctype_digit($id) || (int) $id <= 0) {
            Response::json(['error' => 'Invalid ticket ID'], 400);
        }

        $ticketId = (int) $id;
        $status = trim((string) $request->input('status', ''));
        $note = trim((string) $request->input('note', ''));

        if ($status === '') {
            Response::json(['error' => 'Status is required'], 422);
        }

        try {
            $this->statusService->transition($ticketId, $status, $user, $note !== '' ? $note : null);
            $updatedTicket = $this->ticketRepo->find($ticketId);
            Response::json(['success' => true, 'data' => $updatedTicket]);
        } catch (DomainException $e) {
            Response::json(['error' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            error_log('API updateStatus error: ' . $e->getMessage());
            Response::json(['error' => 'เกิดข้อผิดพลาดภายในระบบ'], 500);
        }
    }

    public function getStats(Request $request): void
    {
        $user = Auth::user();
        if (!$user) {
            Response::json(['error' => 'Unauthorized'], 401);
        }

        $counts = $this->ticketRepo->getStatusCounts(
            userId: $user['role'] === 'user' ? $user['id'] : null,
            techId: $user['role'] === 'technician' ? $user['id'] : null
        );

        Response::json([
            'counts' => $counts,
            'mttr_hours' => $this->ticketRepo->getAverageResolutionTimeHours(),
        ]);
    }
}
