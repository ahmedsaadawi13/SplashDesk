<?php
// FILE: /app/controllers/TicketsController.php

/**
 * SplashDesk - Tickets Controller
 *
 * Manages ticket CRUD operations and workflows
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Ticket.php';
require_once __DIR__ . '/../models/Contact.php';
require_once __DIR__ . '/../models/Department.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/TicketMessage.php';
require_once __DIR__ . '/../models/Tag.php';
require_once __DIR__ . '/../models/ActivityLog.php';
require_once __DIR__ . '/../models/UsageRecord.php';
require_once __DIR__ . '/../models/Subscription.php';

class TicketsController extends Controller {

    /**
     * List tickets with filters
     */
    public function index() {
        $this->requireAuth();

        $config = require __DIR__ . '/../../config/app.php';
        $perPage = $config['per_page'];

        $page = (int) $this->get('page', 1);
        $offset = ($page - 1) * $perPage;

        // Get filters
        $filters = [
            'status' => $this->get('status', ''),
            'priority' => $this->get('priority', ''),
            'department_id' => $this->get('department_id', ''),
            'assigned_to' => $this->get('assigned_to', ''),
            'search' => $this->get('search', ''),
        ];

        $ticketModel = new Ticket();
        $departmentModel = new Department();
        $userModel = new User();

        $tickets = $ticketModel->getFiltered($this->tenantId, $filters, $perPage, $offset);
        $totalTickets = $ticketModel->countFiltered($this->tenantId, $filters);
        $totalPages = ceil($totalTickets / $perPage);

        $departments = $departmentModel->getActive($this->tenantId);
        $agents = $userModel->getAgents($this->tenantId);

        $this->view('tickets/index', [
            'tickets' => $tickets,
            'filters' => $filters,
            'departments' => $departments,
            'agents' => $agents,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalTickets' => $totalTickets,
        ]);
    }

    /**
     * Show create ticket form
     */
    public function create() {
        $this->requireAuth();

        $departmentModel = new Department();
        $contactModel = new Contact();
        $tagModel = new Tag();

        $departments = $departmentModel->getActive($this->tenantId);
        $contacts = $contactModel->findAll($this->tenantId, [], 'first_name, last_name', 100);
        $tags = $tagModel->findAll($this->tenantId, [], 'name');

        $this->view('tickets/create', [
            'csrf_token' => $this->generateCsrfToken(),
            'departments' => $departments,
            'contacts' => $contacts,
            'tags' => $tags,
        ]);
    }

    /**
     * Store new ticket
     */
    public function store() {
        $this->requireAuth();
        $this->validateCsrf();

        // Check subscription limits
        $subscriptionModel = new Subscription();
        $usageModel = new UsageRecord();

        $currentTickets = $usageModel->getCurrentUsage($this->tenantId, 'tickets');
        if ($subscriptionModel->hasReachedLimit($this->tenantId, 'tickets', $currentTickets)) {
            $this->setFlash('error', 'Ticket limit reached for your subscription plan');
            $this->redirect('/tickets');
        }

        $ticketModel = new Ticket();
        $contactModel = new Contact();
        $activityModel = new ActivityLog();

        // Get form data
        $contactId = $this->post('contact_id');
        $subject = $this->post('subject');
        $description = $this->post('description');
        $departmentId = $this->post('department_id');
        $priority = $this->post('priority', 'normal');
        $tagIds = $this->post('tag_ids', []);

        // Validate
        if (!$subject || !$description || !$contactId) {
            $this->setFlash('error', 'Please fill in all required fields');
            $this->redirect('/tickets/create');
        }

        // Create ticket
        $ticketNumber = $ticketModel->generateTicketNumber();

        $ticketId = $ticketModel->create([
            'tenant_id' => $this->tenantId,
            'ticket_number' => $ticketNumber,
            'subject' => $subject,
            'description' => $description,
            'contact_id' => $contactId,
            'department_id' => $departmentId ?: null,
            'priority' => $priority,
            'status' => 'new',
            'source' => 'web',
        ]);

        if ($ticketId) {
            // Attach tags
            if (!empty($tagIds)) {
                $tagModel = new Tag();
                foreach ($tagIds as $tagId) {
                    $tagModel->attachToTicket($ticketId, $tagId);
                }
            }

            // Log activity
            $activityModel->log(
                $this->tenantId,
                'ticket_created',
                'Ticket created via web interface',
                $ticketId,
                $this->currentUser['id']
            );

            // Update usage
            $usageModel->incrementUsage($this->tenantId, 'tickets');

            $this->setFlash('success', 'Ticket created successfully');
            $this->redirect('/tickets/' . $ticketId);
        } else {
            $this->setFlash('error', 'Failed to create ticket');
            $this->redirect('/tickets/create');
        }
    }

    /**
     * Show ticket details
     */
    public function show($id) {
        $this->requireAuth();

        $ticketModel = new Ticket();
        $messageModel = new TicketMessage();
        $tagModel = new Tag();
        $activityModel = new ActivityLog();
        $departmentModel = new Department();
        $userModel = new User();

        $ticket = $ticketModel->getWithRelations($id, $this->tenantId);

        if (!$ticket) {
            $this->setFlash('error', 'Ticket not found');
            $this->redirect('/tickets');
        }

        $messages = $messageModel->getByTicket($id, true);
        $tags = $tagModel->getByTicket($id);
        $activity = $activityModel->getByTicket($id, 20);

        $departments = $departmentModel->getActive($this->tenantId);
        $agents = $userModel->getAgents($this->tenantId);
        $allTags = $tagModel->findAll($this->tenantId, [], 'name');

        $this->view('tickets/show', [
            'ticket' => $ticket,
            'messages' => $messages,
            'tags' => $tags,
            'activity' => $activity,
            'departments' => $departments,
            'agents' => $agents,
            'allTags' => $allTags,
            'csrf_token' => $this->generateCsrfToken(),
        ]);
    }

    /**
     * Add reply or internal note
     */
    public function addMessage($id) {
        $this->requireAuth();
        $this->validateCsrf();

        $ticketModel = new Ticket();
        $messageModel = new TicketMessage();
        $activityModel = new ActivityLog();

        $ticket = $ticketModel->findById($id, $this->tenantId);

        if (!$ticket) {
            $this->json(['success' => false, 'message' => 'Ticket not found'], 404);
        }

        $body = $this->post('body');
        $type = $this->post('type', 'reply');

        if (!$body) {
            $this->json(['success' => false, 'message' => 'Message body is required'], 400);
        }

        // Create message
        $messageId = $messageModel->create([
            'ticket_id' => $id,
            'user_id' => $this->currentUser['id'],
            'body' => $body,
            'type' => $type,
        ]);

        if ($messageId) {
            // Update ticket status if it's new
            if ($ticket['status'] === 'new') {
                $ticketModel->update($id, ['status' => 'open'], $this->tenantId);
            }

            // Mark first response if applicable
            if ($type === 'reply') {
                $ticketModel->markFirstResponse($id);
            }

            // Log activity
            $actionType = $type === 'reply' ? 'reply_added' : 'internal_note_added';
            $description = $type === 'reply' ? 'Agent replied to ticket' : 'Internal note added';

            $activityModel->log(
                $this->tenantId,
                $actionType,
                $description,
                $id,
                $this->currentUser['id']
            );

            $this->setFlash('success', 'Message added successfully');
        } else {
            $this->setFlash('error', 'Failed to add message');
        }

        $this->redirect('/tickets/' . $id);
    }

    /**
     * Update ticket status
     */
    public function updateStatus($id) {
        $this->requireAuth();
        $this->validateCsrf();

        $ticketModel = new Ticket();
        $activityModel = new ActivityLog();

        $ticket = $ticketModel->findById($id, $this->tenantId);

        if (!$ticket) {
            $this->json(['success' => false, 'message' => 'Ticket not found'], 404);
        }

        $status = $this->post('status');
        $validStatuses = ['new', 'open', 'pending', 'resolved', 'closed'];

        if (!in_array($status, $validStatuses)) {
            $this->json(['success' => false, 'message' => 'Invalid status'], 400);
        }

        $updateData = ['status' => $status];

        // Set resolved/closed timestamps
        if ($status === 'resolved' && !$ticket['resolved_at']) {
            $updateData['resolved_at'] = date('Y-m-d H:i:s');
        }

        if ($status === 'closed' && !$ticket['closed_at']) {
            $updateData['closed_at'] = date('Y-m-d H:i:s');
        }

        if ($ticketModel->update($id, $updateData, $this->tenantId)) {
            // Log activity
            $activityModel->log(
                $this->tenantId,
                'status_changed',
                "Status changed from {$ticket['status']} to $status",
                $id,
                $this->currentUser['id']
            );

            $this->setFlash('success', 'Ticket status updated');
        } else {
            $this->setFlash('error', 'Failed to update status');
        }

        $this->redirect('/tickets/' . $id);
    }

    /**
     * Update ticket priority
     */
    public function updatePriority($id) {
        $this->requireAuth();
        $this->validateCsrf();

        $ticketModel = new Ticket();
        $activityModel = new ActivityLog();

        $ticket = $ticketModel->findById($id, $this->tenantId);

        if (!$ticket) {
            $this->json(['success' => false, 'message' => 'Ticket not found'], 404);
        }

        $priority = $this->post('priority');
        $validPriorities = ['low', 'normal', 'high', 'urgent'];

        if (!in_array($priority, $validPriorities)) {
            $this->json(['success' => false, 'message' => 'Invalid priority'], 400);
        }

        if ($ticketModel->update($id, ['priority' => $priority], $this->tenantId)) {
            // Log activity
            $activityModel->log(
                $this->tenantId,
                'priority_changed',
                "Priority changed from {$ticket['priority']} to $priority",
                $id,
                $this->currentUser['id']
            );

            $this->setFlash('success', 'Ticket priority updated');
        } else {
            $this->setFlash('error', 'Failed to update priority');
        }

        $this->redirect('/tickets/' . $id);
    }

    /**
     * Assign ticket to agent
     */
    public function assign($id) {
        $this->requireAuth();
        $this->validateCsrf();

        $ticketModel = new Ticket();
        $activityModel = new ActivityLog();
        $userModel = new User();

        $ticket = $ticketModel->findById($id, $this->tenantId);

        if (!$ticket) {
            $this->json(['success' => false, 'message' => 'Ticket not found'], 404);
        }

        $assignedTo = $this->post('assigned_to');

        // Validate agent belongs to tenant
        if ($assignedTo) {
            $agent = $userModel->findById($assignedTo, $this->tenantId);
            if (!$agent) {
                $this->setFlash('error', 'Invalid agent');
                $this->redirect('/tickets/' . $id);
            }
        }

        if ($ticketModel->update($id, ['assigned_to' => $assignedTo ?: null], $this->tenantId)) {
            // Log activity
            if ($assignedTo) {
                $agent = $userModel->findById($assignedTo);
                $agentName = User::getFullName($agent);
                $description = "Ticket assigned to $agentName";
            } else {
                $description = "Ticket unassigned";
            }

            $activityModel->log(
                $this->tenantId,
                'ticket_assigned',
                $description,
                $id,
                $this->currentUser['id']
            );

            $this->setFlash('success', 'Ticket assignment updated');
        } else {
            $this->setFlash('error', 'Failed to update assignment');
        }

        $this->redirect('/tickets/' . $id);
    }

    /**
     * Add tag to ticket
     */
    public function addTag($id) {
        $this->requireAuth();
        $this->validateCsrf();

        $ticketModel = new Ticket();
        $tagModel = new Tag();
        $activityModel = new ActivityLog();

        $ticket = $ticketModel->findById($id, $this->tenantId);

        if (!$ticket) {
            $this->json(['success' => false, 'message' => 'Ticket not found'], 404);
        }

        $tagId = $this->post('tag_id');
        $tag = $tagModel->findById($tagId, $this->tenantId);

        if (!$tag) {
            $this->setFlash('error', 'Tag not found');
            $this->redirect('/tickets/' . $id);
        }

        if ($tagModel->attachToTicket($id, $tagId)) {
            // Log activity
            $activityModel->log(
                $this->tenantId,
                'tag_added',
                "Tag '{$tag['name']}' added",
                $id,
                $this->currentUser['id']
            );

            $this->setFlash('success', 'Tag added');
        } else {
            $this->setFlash('error', 'Tag already attached or failed to add');
        }

        $this->redirect('/tickets/' . $id);
    }

    /**
     * Remove tag from ticket
     */
    public function removeTag($id, $tagId) {
        $this->requireAuth();
        $this->validateCsrf();

        $ticketModel = new Ticket();
        $tagModel = new Tag();
        $activityModel = new ActivityLog();

        $ticket = $ticketModel->findById($id, $this->tenantId);

        if (!$ticket) {
            $this->json(['success' => false, 'message' => 'Ticket not found'], 404);
        }

        $tag = $tagModel->findById($tagId, $this->tenantId);

        if ($tagModel->detachFromTicket($id, $tagId)) {
            // Log activity
            if ($tag) {
                $activityModel->log(
                    $this->tenantId,
                    'tag_removed',
                    "Tag '{$tag['name']}' removed",
                    $id,
                    $this->currentUser['id']
                );
            }

            $this->setFlash('success', 'Tag removed');
        } else {
            $this->setFlash('error', 'Failed to remove tag');
        }

        $this->redirect('/tickets/' . $id);
    }
}
