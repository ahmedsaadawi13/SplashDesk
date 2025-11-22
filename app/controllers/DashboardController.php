<?php
// FILE: /app/controllers/DashboardController.php

/**
 * SplashDesk - Dashboard Controller
 *
 * Main dashboard for tenant users
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Ticket.php';
require_once __DIR__ . '/../models/Contact.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/ActivityLog.php';
require_once __DIR__ . '/../models/Subscription.php';

class DashboardController extends Controller {

    /**
     * Show main dashboard
     */
    public function index() {
        $this->requireAuth();

        $ticketModel = new Ticket();
        $contactModel = new Contact();
        $userModel = new User();
        $activityModel = new ActivityLog();
        $subscriptionModel = new Subscription();

        // Get statistics
        $totalTickets = $ticketModel->count($this->tenantId);
        $totalContacts = $contactModel->count($this->tenantId);

        // Get tickets by status
        $statsByStatus = $ticketModel->getStatsByStatus($this->tenantId);
        $statusCounts = [
            'new' => 0,
            'open' => 0,
            'pending' => 0,
            'resolved' => 0,
            'closed' => 0
        ];

        foreach ($statsByStatus as $stat) {
            $statusCounts[$stat['status']] = $stat['count'];
        }

        // Get tickets by priority
        $statsByPriority = $ticketModel->getStatsByPriority($this->tenantId);
        $priorityCounts = [
            'low' => 0,
            'normal' => 0,
            'high' => 0,
            'urgent' => 0
        ];

        foreach ($statsByPriority as $stat) {
            $priorityCounts[$stat['priority']] = $stat['count'];
        }

        // Get average times
        $avgResolutionTime = $ticketModel->getAvgResolutionTime($this->tenantId);
        $avgFirstResponseTime = $ticketModel->getAvgFirstResponseTime($this->tenantId);

        // Get recent tickets
        $recentTickets = $ticketModel->getFiltered($this->tenantId, [], 10, 0);

        // Get recent activity
        $recentActivity = $activityModel->getRecent($this->tenantId, 10);

        // Get subscription info
        $subscription = $subscriptionModel->getWithUsage($this->tenantId);

        // Get agent stats (if user is agent)
        $myTicketsCount = 0;
        if ($this->currentUser['role'] === 'agent') {
            $myTicketsCount = $ticketModel->count($this->tenantId, [
                'assigned_to' => $this->currentUser['id'],
                'status' => 'open'
            ]);
        }

        $this->view('dashboard/index', [
            'totalTickets' => $totalTickets,
            'totalContacts' => $totalContacts,
            'statusCounts' => $statusCounts,
            'priorityCounts' => $priorityCounts,
            'avgResolutionTime' => $avgResolutionTime,
            'avgFirstResponseTime' => $avgFirstResponseTime,
            'recentTickets' => $recentTickets,
            'recentActivity' => $recentActivity,
            'subscription' => $subscription,
            'myTicketsCount' => $myTicketsCount,
        ]);
    }
}
