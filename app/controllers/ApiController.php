<?php
// FILE: /app/controllers/ApiController.php

/**
 * SplashDesk - API Controller
 *
 * Handles REST API endpoints for external integrations
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/ApiKey.php';
require_once __DIR__ . '/../models/Ticket.php';
require_once __DIR__ . '/../models/Contact.php';
require_once __DIR__ . '/../models/TicketMessage.php';
require_once __DIR__ . '/../models/ActivityLog.php';
require_once __DIR__ . '/../models/UsageRecord.php';
require_once __DIR__ . '/../models/Subscription.php';

class ApiController extends Controller {

    private $apiKey = null;
    private $apiTenantId = null;

    /**
     * Authenticate API request
     */
    private function authenticateApi() {
        $authHeader = isset($_SERVER['HTTP_X_API_KEY']) ? $_SERVER['HTTP_X_API_KEY'] : '';

        if (!$authHeader) {
            $this->json(['error' => 'API key required'], 401);
        }

        $apiKeyModel = new ApiKey();
        $this->apiKey = $apiKeyModel->findByKey($authHeader);

        if (!$this->apiKey) {
            $this->json(['error' => 'Invalid API key'], 401);
        }

        $this->apiTenantId = $this->apiKey['tenant_id'];

        // Update last used
        $apiKeyModel->updateLastUsed($this->apiKey['id']);
    }

    /**
     * Create ticket via API
     *
     * POST /api/tickets
     *
     * Request body:
     * {
     *   "subject": "Issue title",
     *   "description": "Issue description",
     *   "priority": "normal",
     *   "requester": {
     *     "name": "John Doe",
     *     "email": "john@example.com"
     *   }
     * }
     */
    public function createTicket() {
        $this->authenticateApi();

        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input) {
            $this->json(['error' => 'Invalid JSON'], 400);
        }

        // Validate required fields
        if (!isset($input['subject']) || !isset($input['description']) || !isset($input['requester']['email'])) {
            $this->json(['error' => 'Missing required fields: subject, description, requester.email'], 400);
        }

        // Check subscription limits
        $subscriptionModel = new Subscription();
        $usageModel = new UsageRecord();

        $currentTickets = $usageModel->getCurrentUsage($this->apiTenantId, 'tickets');
        if ($subscriptionModel->hasReachedLimit($this->apiTenantId, 'tickets', $currentTickets)) {
            $this->json(['error' => 'Ticket limit reached for your subscription'], 403);
        }

        $contactModel = new Contact();
        $ticketModel = new Ticket();
        $activityModel = new ActivityLog();

        // Parse requester name
        $requesterName = isset($input['requester']['name']) ? $input['requester']['name'] : 'Unknown User';
        $nameParts = explode(' ', $requesterName, 2);
        $firstName = $nameParts[0];
        $lastName = isset($nameParts[1]) ? $nameParts[1] : '';

        // Find or create contact
        $contactId = $contactModel->findOrCreate($this->apiTenantId, $input['requester']['email'], [
            'first_name' => $firstName,
            'last_name' => $lastName,
        ]);

        // Create ticket
        $ticketNumber = $ticketModel->generateTicketNumber();
        $priority = isset($input['priority']) ? $input['priority'] : 'normal';

        $ticketId = $ticketModel->create([
            'tenant_id' => $this->apiTenantId,
            'ticket_number' => $ticketNumber,
            'subject' => $input['subject'],
            'description' => $input['description'],
            'contact_id' => $contactId,
            'priority' => $priority,
            'status' => 'new',
            'source' => 'api',
        ]);

        if ($ticketId) {
            // Log activity
            $activityModel->log(
                $this->apiTenantId,
                'ticket_created',
                'Ticket created via API',
                $ticketId,
                null
            );

            // Update usage
            $usageModel->incrementUsage($this->apiTenantId, 'tickets');

            $this->json([
                'success' => true,
                'ticket_id' => $ticketId,
                'ticket_number' => $ticketNumber,
                'status' => 'created',
            ], 201);
        } else {
            $this->json(['error' => 'Failed to create ticket'], 500);
        }
    }

    /**
     * Get ticket details via API
     *
     * GET /api/tickets/:id
     */
    public function getTicket($id) {
        $this->authenticateApi();

        $ticketModel = new Ticket();
        $messageModel = new TicketMessage();
        $tagModel = new Tag();

        $ticket = $ticketModel->getWithRelations($id, $this->apiTenantId);

        if (!$ticket) {
            $this->json(['error' => 'Ticket not found'], 404);
        }

        // Get messages (only public replies for API)
        $messages = $messageModel->getByTicket($id, false);

        // Get tags
        $tags = $tagModel->getByTicket($id);

        $response = [
            'ticket' => [
                'id' => $ticket['id'],
                'ticket_number' => $ticket['ticket_number'],
                'subject' => $ticket['subject'],
                'description' => $ticket['description'],
                'status' => $ticket['status'],
                'priority' => $ticket['priority'],
                'source' => $ticket['source'],
                'created_at' => $ticket['created_at'],
                'updated_at' => $ticket['updated_at'],
            ],
            'requester' => [
                'name' => Contact::getFullName([
                    'first_name' => $ticket['contact_first_name'],
                    'last_name' => $ticket['contact_last_name']
                ]),
                'email' => $ticket['contact_email'],
            ],
            'department' => $ticket['department_name'],
            'assigned_agent' => $ticket['assigned_first_name'] ? User::getFullName([
                'first_name' => $ticket['assigned_first_name'],
                'last_name' => $ticket['assigned_last_name']
            ]) : null,
            'messages' => array_map(function($msg) {
                return [
                    'id' => $msg['id'],
                    'body' => $msg['body'],
                    'author' => $msg['user_id'] ? 'Agent' : 'Customer',
                    'created_at' => $msg['created_at'],
                ];
            }, $messages),
            'tags' => array_map(function($tag) {
                return $tag['name'];
            }, $tags),
        ];

        $this->json($response);
    }

    /**
     * Email to ticket simulation
     *
     * POST /api/email-to-ticket
     *
     * Simulates receiving an email and converting it to a ticket
     *
     * Request body:
     * {
     *   "from": "customer@example.com",
     *   "from_name": "John Doe",
     *   "subject": "Email subject",
     *   "body": "Email body content"
     * }
     */
    public function emailToTicket() {
        $this->authenticateApi();

        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input) {
            $this->json(['error' => 'Invalid JSON'], 400);
        }

        // Validate required fields
        if (!isset($input['from']) || !isset($input['subject']) || !isset($input['body'])) {
            $this->json(['error' => 'Missing required fields: from, subject, body'], 400);
        }

        // Check subscription limits
        $subscriptionModel = new Subscription();
        $usageModel = new UsageRecord();

        $currentTickets = $usageModel->getCurrentUsage($this->apiTenantId, 'tickets');
        if ($subscriptionModel->hasReachedLimit($this->apiTenantId, 'tickets', $currentTickets)) {
            $this->json(['error' => 'Ticket limit reached for your subscription'], 403);
        }

        $contactModel = new Contact();
        $ticketModel = new Ticket();
        $activityModel = new ActivityLog();

        // Parse sender name
        $fromName = isset($input['from_name']) ? $input['from_name'] : 'Unknown User';
        $nameParts = explode(' ', $fromName, 2);
        $firstName = $nameParts[0];
        $lastName = isset($nameParts[1]) ? $nameParts[1] : '';

        // Find or create contact
        $contactId = $contactModel->findOrCreate($this->apiTenantId, $input['from'], [
            'first_name' => $firstName,
            'last_name' => $lastName,
        ]);

        // Create ticket
        $ticketNumber = $ticketModel->generateTicketNumber();

        $ticketId = $ticketModel->create([
            'tenant_id' => $this->apiTenantId,
            'ticket_number' => $ticketNumber,
            'subject' => $input['subject'],
            'description' => $input['body'],
            'contact_id' => $contactId,
            'priority' => 'normal',
            'status' => 'new',
            'source' => 'email',
        ]);

        if ($ticketId) {
            // Log activity
            $activityModel->log(
                $this->apiTenantId,
                'ticket_created',
                'Ticket created from incoming email',
                $ticketId,
                null
            );

            // Update usage
            $usageModel->incrementUsage($this->apiTenantId, 'tickets');

            $this->json([
                'success' => true,
                'message' => 'Email converted to ticket',
                'ticket_id' => $ticketId,
                'ticket_number' => $ticketNumber,
            ], 201);
        } else {
            $this->json(['error' => 'Failed to create ticket from email'], 500);
        }
    }
}
