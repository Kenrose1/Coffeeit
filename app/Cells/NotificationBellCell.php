<?php

declare(strict_types=1);

namespace App\Cells;

use App\Libraries\NotificationService;
use CodeIgniter\View\Cells\Cell;

/**
 * Renders the notification bell for a signed-in user.
 *
 * The storefront nav uses the "storefront" scope (personal + broadcast
 * alerts); the admin topbar uses "admin" (new orders only). Guests and, for
 * the admin scope, non-admins render nothing, so no query runs for them.
 */
class NotificationBellCell extends Cell
{
    public function storefront(): string
    {
        return $this->renderScope(NotificationService::SCOPE_STOREFRONT);
    }

    public function admin(): string
    {
        return $this->renderScope(NotificationService::SCOPE_ADMIN);
    }

    private function renderScope(string $scope): string
    {
        if (! session()->get('logged_in')) {
            return '';
        }

        if ($scope === NotificationService::SCOPE_ADMIN && ! session()->get('is_admin')) {
            return '';
        }

        $summary = service('notifications')->summary(
            (int) session()->get('user_id'),
            $scope
        );

        return view('cells/notification_bell', $summary);
    }
}
