<?php
// FILE: /app/controllers/ContactsController.php

/**
 * SplashDesk - Contacts Controller
 *
 * Manages customer/contact records
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Contact.php';
require_once __DIR__ . '/../models/Ticket.php';

class ContactsController extends Controller {

    /**
     * List contacts
     */
    public function index() {
        $this->requireAuth();

        $config = require __DIR__ . '/../../config/app.php';
        $perPage = $config['per_page'];

        $page = (int) $this->get('page', 1);
        $offset = ($page - 1) * $perPage;
        $search = $this->get('search', '');

        $contactModel = new Contact();

        if ($search) {
            $contacts = $contactModel->search($this->tenantId, $search, $perPage);
            $totalContacts = count($contacts);
        } else {
            $contacts = $contactModel->getWithTicketCount($this->tenantId, $perPage, $offset);
            $totalContacts = $contactModel->count($this->tenantId);
        }

        $totalPages = ceil($totalContacts / $perPage);

        $this->view('contacts/index', [
            'contacts' => $contacts,
            'search' => $search,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalContacts' => $totalContacts,
        ]);
    }

    /**
     * Show create contact form
     */
    public function create() {
        $this->requireAuth();

        $this->view('contacts/create', [
            'csrf_token' => $this->generateCsrfToken(),
        ]);
    }

    /**
     * Store new contact
     */
    public function store() {
        $this->requireAuth();
        $this->validateCsrf();

        $contactModel = new Contact();

        $firstName = $this->post('first_name');
        $lastName = $this->post('last_name');
        $email = $this->post('email');
        $phone = $this->post('phone');
        $company = $this->post('company');
        $notes = $this->post('notes');

        // Validate
        if (!$firstName || !$lastName || !$email) {
            $this->setFlash('error', 'Please fill in all required fields');
            $this->redirect('/contacts/create');
        }

        // Check if email already exists
        if ($contactModel->findByEmail($email, $this->tenantId)) {
            $this->setFlash('error', 'A contact with this email already exists');
            $this->redirect('/contacts/create');
        }

        $contactId = $contactModel->create([
            'tenant_id' => $this->tenantId,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'company' => $company,
            'notes' => $notes,
        ]);

        if ($contactId) {
            $this->setFlash('success', 'Contact created successfully');
            $this->redirect('/contacts/' . $contactId);
        } else {
            $this->setFlash('error', 'Failed to create contact');
            $this->redirect('/contacts/create');
        }
    }

    /**
     * Show contact details
     */
    public function show($id) {
        $this->requireAuth();

        $contactModel = new Contact();
        $ticketModel = new Ticket();

        $contact = $contactModel->findById($id, $this->tenantId);

        if (!$contact) {
            $this->setFlash('error', 'Contact not found');
            $this->redirect('/contacts');
        }

        $tickets = $ticketModel->getByContact($id, $this->tenantId);

        $this->view('contacts/show', [
            'contact' => $contact,
            'tickets' => $tickets,
            'csrf_token' => $this->generateCsrfToken(),
        ]);
    }

    /**
     * Show edit contact form
     */
    public function edit($id) {
        $this->requireAuth();

        $contactModel = new Contact();
        $contact = $contactModel->findById($id, $this->tenantId);

        if (!$contact) {
            $this->setFlash('error', 'Contact not found');
            $this->redirect('/contacts');
        }

        $this->view('contacts/edit', [
            'contact' => $contact,
            'csrf_token' => $this->generateCsrfToken(),
        ]);
    }

    /**
     * Update contact
     */
    public function update($id) {
        $this->requireAuth();
        $this->validateCsrf();

        $contactModel = new Contact();
        $contact = $contactModel->findById($id, $this->tenantId);

        if (!$contact) {
            $this->setFlash('error', 'Contact not found');
            $this->redirect('/contacts');
        }

        $firstName = $this->post('first_name');
        $lastName = $this->post('last_name');
        $email = $this->post('email');
        $phone = $this->post('phone');
        $company = $this->post('company');
        $notes = $this->post('notes');

        // Validate
        if (!$firstName || !$lastName || !$email) {
            $this->setFlash('error', 'Please fill in all required fields');
            $this->redirect('/contacts/' . $id . '/edit');
        }

        // Check if email exists for different contact
        $existing = $contactModel->findByEmail($email, $this->tenantId);
        if ($existing && $existing['id'] != $id) {
            $this->setFlash('error', 'A contact with this email already exists');
            $this->redirect('/contacts/' . $id . '/edit');
        }

        if ($contactModel->update($id, [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'company' => $company,
            'notes' => $notes,
        ], $this->tenantId)) {
            $this->setFlash('success', 'Contact updated successfully');
            $this->redirect('/contacts/' . $id);
        } else {
            $this->setFlash('error', 'Failed to update contact');
            $this->redirect('/contacts/' . $id . '/edit');
        }
    }

    /**
     * Delete contact
     */
    public function delete($id) {
        $this->requireAuth();
        $this->requireRole(['tenant_admin']);
        $this->validateCsrf();

        $contactModel = new Contact();
        $ticketModel = new Ticket();

        $contact = $contactModel->findById($id, $this->tenantId);

        if (!$contact) {
            $this->setFlash('error', 'Contact not found');
            $this->redirect('/contacts');
        }

        // Check if contact has tickets
        $ticketCount = $ticketModel->count($this->tenantId, ['contact_id' => $id]);

        if ($ticketCount > 0) {
            $this->setFlash('error', 'Cannot delete contact with existing tickets');
            $this->redirect('/contacts/' . $id);
        }

        if ($contactModel->delete($id, $this->tenantId)) {
            $this->setFlash('success', 'Contact deleted successfully');
        } else {
            $this->setFlash('error', 'Failed to delete contact');
        }

        $this->redirect('/contacts');
    }
}
