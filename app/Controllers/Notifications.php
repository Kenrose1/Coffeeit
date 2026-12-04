<?php

namespace App\Controllers;

use App\Libraries\NotificationService;

/**
 * Notification read actions. Both endpoints are POST: reading changes state,
 * so it belongs behind CSRF like every other write in the app.
 */
class Notifications extends BaseController
{
    /**
     * Open one notification: mark it read, then follow its stored internal
     * destination. The return type stays open because every guard returns a
     * RedirectResponse while the success path also redirects.
     */
    public function open()
    {
        if ($response = $this->requireLogin()) {
            return $response;
        }

        $scope = $this->requestedScope();

        if ($scope === NotificationService::SCOPE_ADMIN && ! session()->get('is_admin')) {
            return redirect()->to('/profile')->with('error', 'Administrator access is required.');
        }

        $id = (int) $this->request->getPost('id');

        $service = service('notifications');
        $notification = $service->findForScope(
            (int) session()->get('user_id'),
            $id,
            $scope
        );

        if ($notification === null) {
            return $this->scopeHome($scope)
                ->with('error', 'Notification not found.');
        }

        $service->markRead((int) session()->get('user_id'), $id, $scope);

        return redirect()->to($this->safeDestination($notification, $scope));
    }

    /**
     * Mark every visible notification read for the current scope.
     */
    public function readAll()
    {
        if ($response = $this->requireLogin()) {
            return $response;
        }

        $scope = $this->requestedScope();

        if ($scope === NotificationService::SCOPE_ADMIN && ! session()->get('is_admin')) {
            return redirect()->to('/profile')->with('error', 'Administrator access is required.');
        }

        service('notifications')->markAllRead((int) session()->get('user_id'), $scope);

        return $this->scopeHome($scope)
            ->with('success', 'All notifications marked read.');
    }

    /**
     * Lightweight bell state for the browser's 20-second poll. This is a
     * read-only GET, so it needs no CSRF token; the session still scopes
     * every row, and the admin scope is refused for non-admins.
     */
    public function poll()
    {
        if (! session()->get('logged_in')) {
            return $this->response->setStatusCode(401)->setJSON([
                'error' => 'login_required',
            ]);
        }

        $scope = $this->queryScope();

        if ($scope === NotificationService::SCOPE_ADMIN && ! session()->get('is_admin')) {
            return $this->response->setStatusCode(403)->setJSON([
                'error' => 'admin_required',
            ]);
        }

        $summary = service('notifications')->summary(
            (int) session()->get('user_id'),
            $scope
        );

        $items = array_map(
            fn (array $notification): array => [
                'id'    => (int) $notification['id'],
                'title' => (string) $notification['title'],
                'body'  => (string) $notification['body'],
                'time'  => $this->displayTime((string) $notification['created_at']),
                'read'  => ! empty($notification['read_at']),
            ],
            $summary['notifications']
        );

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Cache-Control', 'no-store')
            ->setJSON([
                'scope'     => $scope,
                'unread'    => (int) $summary['unread'],
                'signature' => (string) $summary['signature'],
                'csrfName'  => csrf_token(),
                'csrfHash'  => csrf_hash(),
                'items'     => $items,
            ]);
    }

    /**
     * Whitelist the posted scope. A tampered or missing value lands the user
     * back on their own notifications, never on the admin view.
     */
    private function requestedScope(): string
    {
        $scope = (string) $this->request->getPost('scope');

        return in_array($scope, [NotificationService::SCOPE_STOREFRONT, NotificationService::SCOPE_ADMIN], true)
            ? $scope
            : NotificationService::SCOPE_STOREFRONT;
    }

    /**
     * Same whitelist for the read-only poll query.
     */
    private function queryScope(): string
    {
        $scope = (string) $this->request->getGet('scope');

        return in_array($scope, [NotificationService::SCOPE_STOREFRONT, NotificationService::SCOPE_ADMIN], true)
            ? $scope
            : NotificationService::SCOPE_STOREFRONT;
    }

    /**
     * Timestamp shown in the bell. Notification rows are stored in UTC and
     * displayed in the shop's Manila calendar, matching the initial render.
     */
    private function displayTime(string $createdAt): string
    {
        return (new \DateTimeImmutable($createdAt, new \DateTimeZone('UTC')))
            ->setTimezone(new \DateTimeZone('Asia/Manila'))
            ->format('M j, g:i a');
    }

    private function scopeHome(string $scope)
    {
        return redirect()->to($scope === NotificationService::SCOPE_ADMIN ? '/admin/overview' : '/profile');
    }

    /**
     * Destinations are written by NotificationService, but treat the column
     * as untrusted anyway: only same-app paths may redirect.
     *
     * @param array<string, mixed> $notification
     */
    private function safeDestination(array $notification, string $scope): string
    {
        $url = trim((string) ($notification['url'] ?? ''));
        if ($url === '' || $url[0] !== '/' || str_starts_with($url, '//')) {
            return $scope === NotificationService::SCOPE_ADMIN ? '/admin/overview' : '/profile';
        }

        return $url;
    }

    private function requireLogin()
    {
        if (! session()->get('logged_in')) {
            return redirect()->to('/login')->with('error', 'Please log in to view notifications.');
        }

        return null;
    }
}
