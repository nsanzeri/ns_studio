<?php
declare(strict_types=1);

// Paused accounts still need billing controls after their paid access expires.
function ns_active_stripe_subscription_for_user(PDO $pdo, int $userId): ?array
{
    if ($userId <= 0 || !rss_table_exists($pdo, 'user_subscriptions') || !rss_table_exists($pdo, 'subscription_plans')) {
        return null;
    }

    $toolSlugs = rss_tools_product_slugs();
    $placeholders = implode(',', array_fill(0, count($toolSlugs), '?'));

    $sql = "
        SELECT
            us.id,
            us.status,
            us.stripe_subscription_id,
            us.stripe_customer_id,
            us.current_period_end,
            us.canceled_at,
            sp.name AS plan_name,
            sp.slug AS plan_slug
        FROM user_subscriptions us
        JOIN subscription_plans sp ON sp.id = us.subscription_plan_id
        WHERE us.user_id = ?
          AND us.stripe_customer_id IS NOT NULL
          AND us.stripe_customer_id <> ''
          AND us.status IN ('trialing', 'active', 'past_due', 'unpaid')
          AND sp.slug IN ($placeholders)
        ORDER BY
          CASE us.status
            WHEN 'active' THEN 1
            WHEN 'trialing' THEN 2
            WHEN 'past_due' THEN 3
            WHEN 'unpaid' THEN 4
            ELSE 5
          END,
          us.id DESC
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$userId], $toolSlugs));
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

// Stripe moved billing periods onto subscription items in API 2025-03-31.
function rss_billing_period(object $sub): array
{
    $item = $sub->items->data[0] ?? null;
    $start = (int)($item->current_period_start ?? $sub->current_period_start ?? 0);
    $end = (int)($item->current_period_end ?? $sub->current_period_end ?? 0);
    // Voided renewals advance Stripe's dates but must not extend Pro access.
    $paidThrough = (int)($sub->metadata->rss_paid_through ?? 0);
    if (!empty($sub->pause_collection) && $paidThrough > 0) {
        $end = $paidThrough;
        $start = (int)($sub->metadata->rss_paid_from ?? 0);
    }
    return [$start, $end];
}

function rss_billing_controls(object $sub, int $now): array
{
    [, $end] = rss_billing_period($sub);
    $paused = !empty($sub->pause_collection);
    $ending = !empty($sub->cancel_at_period_end) || !empty($sub->cancel_at);
    $result = ['message' => 'Manage payment details and cancellation in Stripe.'];
    if ($ending) {
        $until = (int)($sub->cancel_at ?? $end);
        return ['message' => 'Cancellation scheduled' . ($until ? ' for ' . date('M j, Y', $until) : '') . '.'];
    }
    if ($sub->status !== 'active') {
        return ['message' => 'Stripe subscription status: ' . $sub->status . '. Check billing details in Stripe.'];
    }
    $items = $sub->items->data ?? [];
    $item = $items[0] ?? null;
    $price = $item->price ?? null;
    if ($paused && (empty($sub->metadata->rss_paid_through) || !empty($sub->pause_collection->resumes_at)
        || ($sub->pause_collection->behavior ?? '') !== 'void')) {
        return ['message' => 'Billing is paused outside Ready Set Shows. Contact support to change it.'];
    }
    if (count($items) !== 1 || !$end || !empty($sub->schedule) || !empty($sub->pending_update)
        || $sub->collection_method !== 'charge_automatically'
        || ($price->recurring->interval ?? '') !== 'month' || ($price->recurring->interval_count ?? 0) !== 1
        || ($price->recurring->usage_type ?? '') !== 'licensed' || ($price->currency ?? '') !== 'usd'
        || ($price->unit_amount ?? 0) <= 0 || ($item->quantity ?? 0) !== 1) {
        return $paused ? ['message' => 'Billing is paused. Contact support to resume this plan.'] : $result;
    }
    $date = date('M j, Y', $end);
    $amount = '$' . number_format($price->unit_amount / 100, 2);
    if (!$paused && ($end <= $now + 300 || ($sub->latest_invoice->status ?? '') !== 'paid')) {
        return ['message' => 'Pausing is available after payment clears and until five minutes before renewal.'];
    }
    if (!$paused) {
        $action = 'pause';
        $label = 'Pause subscription';
        $message = "Pro stays available until $date. Pause to stop renewals until you resume. Your songs and setlists stay saved.";
        $confirm = "Pause automatic renewals? After $date you will have Free access until you resume. Existing invoices are unaffected.";
    } elseif ($end > $now) {
        $action = 'undo';
        $label = 'Undo pause';
        $message = "Renewals are paused. Pro stays available until $date, then your account switches to Free.";
        $confirm = "Restart monthly renewals at $amount/month on $date, subject to taxes and discounts?";
    } else {
        $action = 'resume';
        $label = 'Resume Pro';
        $message = "Billing is paused. Resume to start a new monthly billing cycle today at $amount/month. Skipped months will not be billed.";
        $confirm = "Resume Pro and charge your saved payment method $amount today and monthly thereafter, subject to taxes and discounts?";
    }
    // Reject stale confirmations, including an undo crossing into a paid restart.
    $version = hash('sha256', implode('|', [$sub->id, $action, $end, $price->id, $amount, $sub->metadata->rss_pause_id ?? '']));
    $cancelConfirm = 'Cancel this subscription at the end of the current Stripe billing period? It will not renew. This does not refund past payments.';
    return compact('action', 'label', 'message', 'confirm', 'version', 'cancelConfirm');
}

function rss_billing_change(object $sub, array $controls, string $action, string $version): array
{
    $cancel = $action === 'cancel' && isset($controls['cancelConfirm']);
    if (!isset($controls['action']) || (!$cancel && $controls['action'] !== $action) || !hash_equals($controls['version'], $version)) {
        throw new DomainException('Billing details changed. Refresh the page and review your subscription.');
    }
    if ($cancel) return ['cancel_at_period_end' => true];
    if ($action === 'pause') {
        [$start, $end] = rss_billing_period($sub);
        return [
            'pause_collection' => ['behavior' => 'void'],
            'metadata' => ['rss_paid_from' => (string)$start, 'rss_paid_through' => (string)$end,
                           'rss_pause_id' => $version],
        ];
    }
    $params = ['pause_collection' => '', 'metadata' => ['rss_paid_from' => '', 'rss_paid_through' => '', 'rss_pause_id' => $version]];
    if ($action === 'resume') {
        $params += ['billing_cycle_anchor' => 'now', 'proration_behavior' => 'none', 'payment_behavior' => 'error_if_incomplete'];
    }
    return $params;
}
