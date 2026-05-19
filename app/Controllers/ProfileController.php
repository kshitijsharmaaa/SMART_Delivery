<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Flash;
use App\Models\User;

class ProfileController
{
    public function show(): void
    {
        Auth::requireRole('customer');
        render('profile/show', [
            'title'       => 'My Profile',
            'currentUser' => Auth::user(),
        ]);
    }

    public function update(): void
    {
        Auth::requireRole('customer');

        if (!verify_csrf_token($_POST['_token'] ?? null)) {
            Flash::set('error', 'Invalid request token.');
            redirect(route_url('profile'));
        }

        $userId  = (int) Auth::id();
        $address = trim($_POST['delivery_address'] ?? '');
        $phone   = trim($_POST['phone']            ?? '');
        $dob     = trim($_POST['dob']              ?? '');

        if ($address === '') {
            Flash::set('error', 'Delivery address cannot be empty.');
            redirect(route_url('profile'));
        }

        User::updateProfile($userId, array_filter([
            'delivery_address' => $address,
            'phone'            => $phone ?: null,
            'dob'              => $dob   ?: null,
        ], fn($v) => $v !== null));

        // Refresh session user data
        $fresh = User::findById($userId);
        if ($fresh) {
            $_SESSION['user'] = $fresh;
        }

        Flash::set('success', 'Profile updated successfully.');
        redirect(route_url('profile'));
    }
}
