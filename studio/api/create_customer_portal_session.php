<?php

declare(strict_types=1);

require_once __DIR__ . '/../_private/_core/bootstrap.php';
require_once __DIR__ . '/../_private/_core/tool_access.php';
require_once __DIR__ . '/../_private/_core/subscription_billing.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        exit;
    }

    if (!Auth::isLoggedIn()) {
        http_response_code(401);
        echo json_encode([
            'error' => 'Login required',
            'login_url' => base_url('member/login.php'),
        ]);
        exit;
    }

    if (!csrf_verify($_POST['_csrf'] ?? null)) {
        http_response_code(400);
        echo json_encode(['error' => 'Security check failed. Please refresh the page and try again.']);
        exit;
    }

    $userId = (int)Auth::userId();
    $row = ns_active_stripe_subscription_for_user($pdo, $userId);
    if (!$row) {
        http_response_code(404);
        echo json_encode(['error' => 'No active Stripe subscription was found for this account.']);
        exit;
    }

    require_once __DIR__ . '/../_private/config/stripe.php';
    $action = (string)($_POST['action'] ?? 'portal');
    $customer = trim((string)$row['stripe_customer_id']);
    $id = trim((string)$row['stripe_subscription_id']);
    header('Cache-Control: no-store');
    if ($action === 'portal') {
        $parts = parse_url(SITE_URL);
        if (empty($parts['host']) || !in_array($parts['scheme'] ?? '', ['https', 'http'], true)) {
            throw new DomainException('Billing return URL is missing or invalid. Contact support.');
        }
        $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $session = \Stripe\BillingPortal\Session::create([
            'customer' => $customer,
            'return_url' => $origin . base_url('member/settings.php') . '#subscription',
        ]);
        echo json_encode(['url' => $session->url]);
        exit;
    }

    if (!in_array($action, ['status', 'pause', 'undo', 'resume', 'cancel'], true) || !str_starts_with($id, 'sub_')) {
        throw new DomainException('No matching Stripe subscription is available. Contact support.');
    }
    $sub = \Stripe\Subscription::retrieve(['id' => $id, 'expand' => ['latest_invoice']]);
    if ($sub->customer !== $customer || $sub->id !== $id
        || (!empty($sub->metadata->app_user_id) && (int)$sub->metadata->app_user_id !== $userId)) {
        throw new DomainException('The Stripe billing record does not match your account. Contact support.');
    }
    $controls = rss_billing_controls($sub, time());
    if ($action !== 'status') {
        $params = rss_billing_change($sub, $controls, $action, (string)($_POST['version'] ?? ''));
        $params['expand'] = ['latest_invoice'];
        $sub = \Stripe\Subscription::update($id, $params, [
            'idempotency_key' => 'rss-' . $action . '-' . $controls['version'],
        ]);
        $controls = rss_billing_controls($sub, time());
    }
    echo json_encode($controls);
} catch (DomainException $e) {
    http_response_code(409);
    echo json_encode(['error' => $e->getMessage()]);
} catch (Throwable $e) {
    $message = 'Could not verify billing with Stripe. Refresh the page to check your status or contact support.';
    $reason = strtolower($e->getMessage());
    if (str_contains($reason, 'no such customer') || str_contains($reason, 'no such subscription')) {
        $message = 'Stripe could not find this billing record. Ask support to check the Stripe account and test/live mode.';
    } elseif (str_contains($reason, 'configuration') || str_contains($reason, 'portal settings')) {
        $message = 'The Stripe billing portal needs to be configured. Please contact support.';
    } elseif ($e instanceof \Stripe\Exception\CardException) {
        $message = 'Payment could not be completed. Check your payment method in Manage / Cancel Subscription.';
    } elseif ($e instanceof \Stripe\Exception\AuthenticationException || $e instanceof \Stripe\Exception\PermissionException) {
        $message = 'Stripe billing credentials or permissions need attention. Please contact support.';
    }
    $request = $e instanceof \Stripe\Exception\ApiErrorException ? $e->getRequestId() : null;
    error_log(sprintf('RSS billing user=%d mode=%s action=%s request=%s %s: %s',
        $userId ?? 0, $mode ?? 'unknown', $action ?? 'lookup', $request ?? '-', get_class($e),
        preg_replace('/(?:sk|rk)_(?:test|live)_\S+/', '[redacted]', $e->getMessage())));
    http_response_code(502);
    echo json_encode(['error' => $message]);
}
