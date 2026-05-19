<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Flash;
use App\Models\Order;
use App\Models\SupportTicket;
use Throwable;

class SupportController
{
    public function index(): void
    {
        Auth::requireRole('customer');

        render('support/index', [
            'title'   => 'My Support Tickets',
            'tickets' => SupportTicket::listByCustomer((int) Auth::id()),
            'orders'  => Order::listByCustomer((int) Auth::id()),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole('customer');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('support'));
        }

        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($subject === '' || $message === '') {
            Flash::set('error', 'Subject and message are required.');
            redirect(route_url('support'));
        }

        try {
            SupportTicket::create([
                'customer_id' => (int) Auth::id(),
                'order_id'    => !empty($_POST['order_id']) ? (int) $_POST['order_id'] : null,
                'subject'     => $subject,
                'message'     => $message,
            ]);
            Flash::set('success', 'Your ticket has been submitted. Our team will respond shortly.');
        } catch (Throwable) {
            Flash::set('error', 'Could not submit your ticket. Please try again.');
        }

        redirect(route_url('support'));
    }
}
