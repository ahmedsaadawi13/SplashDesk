<?php
// FILE: /app/controllers/PortalController.php

/**
 * SplashDesk - Customer Portal Controller
 *
 * Public-facing portal for customers to submit and view tickets
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Tenant.php';
require_once __DIR__ . '/../models/Ticket.php';
require_once __DIR__ . '/../models/Contact.php';
require_once __DIR__ . '/../models/TicketMessage.php';
require_once __DIR__ . '/../models/Department.php';
require_once __DIR__ . '/../models/ActivityLog.php';
require_once __DIR__ . '/../models/UsageRecord.php';
require_once __DIR__ . '/../models/Subscription.php';

class PortalController extends Controller {

    /**
     * Portal home page - submit ticket form
     */
    public function index() {
        // For simplicity, we'll use a tenant_id from query param
        // In a real implementation, this would be based on subdomain
        $tenantId = $this->get('tenant_id', 1);

        $tenantModel = new Tenant();
        $departmentModel = new Department();

        $tenant = $tenantModel->findById($tenantId);

        if (!$tenant) {
            echo "Tenant not found";
            exit;
        }

        $departments = $departmentModel->getActive($tenantId);

        $this->view('portal/index', [
            'tenant' => $tenant,
            'departments' => $departments,
            'csrf_token' => $this->generateCsrfToken(),
        ], 'portal');
    }

    /**
     * Submit new ticket from portal
     */
    public function submitTicket() {
        $this->validateCsrf();

        $tenantId = $this->post('tenant_id');
        $firstName = $this->post('first_name');
        $lastName = $this->post('last_name');
        $email = $this->post('email');
        $subject = $this->post('subject');
        $description = $this->post('description');
        $departmentId = $this->post('department_id');

        // Validate
        if (!$firstName || !$lastName || !$email || !$subject || !$description) {
            $this->setFlash('error', 'Please fill in all required fields');
            $this->redirect('/portal?tenant_id=' . $tenantId);
        }

        // Check subscription limits
        $subscriptionModel = new Subscription();
        $usageModel = new UsageRecord();

        $currentTickets = $usageModel->getCurrentUsage($tenantId, 'tickets');
        if ($subscriptionModel->hasReachedLimit($tenantId, 'tickets', $currentTickets)) {
            $this->setFlash('error', 'Service temporarily unavailable. Please try again later.');
            $this->redirect('/portal?tenant_id=' . $tenantId);
        }

        $contactModel = new Contact();
        $ticketModel = new Ticket();
        $activityModel = new ActivityLog();

        // Find or create contact
        $contactId = $contactModel->findOrCreate($tenantId, $email, [
            'first_name' => $firstName,
            'last_name' => $lastName,
        ]);

        // Create ticket
        $ticketNumber = $ticketModel->generateTicketNumber();

        $ticketId = $ticketModel->create([
            'tenant_id' => $tenantId,
            'ticket_number' => $ticketNumber,
            'subject' => $subject,
            'description' => $description,
            'contact_id' => $contactId,
            'department_id' => $departmentId ?: null,
            'priority' => 'normal',
            'status' => 'new',
            'source' => 'portal',
        ]);

        if ($ticketId) {
            // Log activity
            $activityModel->log(
                $tenantId,
                'ticket_created',
                'Ticket created via customer portal',
                $ticketId,
                null
            );

            // Update usage
            $usageModel->incrementUsage($tenantId, 'tickets');

            $this->setFlash('success', "Thank you! Your ticket #$ticketNumber has been created. We'll get back to you soon.");
            $this->redirect('/portal/ticket/' . $ticketNumber . '?email=' . urlencode($email));
        } else {
            $this->setFlash('error', 'Failed to create ticket. Please try again.');
            $this->redirect('/portal?tenant_id=' . $tenantId);
        }
    }

    /**
     * View ticket from portal
     */
    public function viewTicket($ticketNumber) {
        $email = $this->get('email');

        if (!$email) {
            echo "Email required to view ticket";
            exit;
        }

        $ticketModel = new Ticket();
        $messageModel = new TicketMessage();
        $contactModel = new Contact();

        $ticket = $ticketModel->findByTicketNumber($ticketNumber);

        if (!$ticket) {
            echo "Ticket not found";
            exit;
        }

        // Verify email matches contact
        $contact = $contactModel->findById($ticket['contact_id']);

        if (!$contact || strtolower($contact['email']) !== strtolower($email)) {
            echo "Unauthorized";
            exit;
        }

        // Get ticket with relations
        $ticket = $ticketModel->getWithRelations($ticket['id'], $ticket['tenant_id']);

        // Get messages (only public replies)
        $messages = $messageModel->getByTicket($ticket['id'], false);

        $this->view('portal/ticket', [
            'ticket' => $ticket,
            'messages' => $messages,
            'contact' => $contact,
            'csrf_token' => $this->generateCsrfToken(),
        ], 'portal');
    }

    /**
     * Add customer reply from portal
     */
    public function addReply($ticketNumber) {
        $this->validateCsrf();

        $email = $this->post('email');
        $body = $this->post('body');

        if (!$email || !$body) {
            $this->setFlash('error', 'Message is required');
            $this->redirect('/portal/ticket/' . $ticketNumber . '?email=' . urlencode($email));
        }

        $ticketModel = new Ticket();
        $messageModel = new TicketMessage();
        $contactModel = new Contact();
        $activityModel = new ActivityLog();

        $ticket = $ticketModel->findByTicketNumber($ticketNumber);

        if (!$ticket) {
            echo "Ticket not found";
            exit;
        }

        // Verify email matches contact
        $contact = $contactModel->findById($ticket['contact_id']);

        if (!$contact || strtolower($contact['email']) !== strtolower($email)) {
            echo "Unauthorized";
            exit;
        }

        // Create message
        $messageId = $messageModel->create([
            'ticket_id' => $ticket['id'],
            'contact_id' => $contact['id'],
            'body' => $body,
            'type' => 'reply',
        ]);

        if ($messageId) {
            // Update ticket status if it was resolved/closed
            if (in_array($ticket['status'], ['resolved', 'closed'])) {
                $ticketModel->update($ticket['id'], ['status' => 'open'], $ticket['tenant_id']);
            }

            // Log activity
            $activityModel->log(
                $ticket['tenant_id'],
                'reply_added',
                'Customer replied via portal',
                $ticket['id'],
                null
            );

            $this->setFlash('success', 'Your reply has been added');
        } else {
            $this->setFlash('error', 'Failed to add reply');
        }

        $this->redirect('/portal/ticket/' . $ticketNumber . '?email=' . urlencode($email));
    }
}
