<?php

defined('ABSPATH') || exit;

/**
 * Subscription, activity and member reports for administrators.
 *
 * Revenue history is rebuilt from Stripe's own list of subscriptions (start,
 * end, price), so it covers members who joined before these reports existed.
 * Stripe's list only has each subscription's current price, so price changes
 * are logged to bcl_subscription_changes as they are seen; a change made before
 * logging began shows as if the current price had always applied.
 *
 * Amounts are list prices before coupons and tax. Currencies are never added
 * together: revenue figures cover one currency at a time.
 */

const BCL_SUBSCRIPTION_CACHE_KEY = 'bcl_report_subscriptions';

// ---------------------------------------------------------------------------
// Price change log
// ---------------------------------------------------------------------------

/**
 * A Stripe subscription's recurring price per month, in cents.
 */
function bcl_subscription_monthly_cents(array $subscription)
{
    $months_per = array('day' => 12 / 365, 'week' => 12 / 52, 'month' => 1, 'year' => 12);
    $total = 0;
    foreach ($subscription['items']['data'] ?? array() as $item) {
        $price    = $item['price'] ?? array();
        $interval = $price['recurring']['interval'] ?? 'month';
        $months   = ($months_per[$interval] ?? 1) * max(1, (int) ($price['recurring']['interval_count'] ?? 1));
        $total   += (float) ($price['unit_amount_decimal'] ?? $price['unit_amount'] ?? 0) * (int) ($item['quantity'] ?? 1) / $months;
    }
    return (int) round($total);
}

/**
 * Called whenever a subscription is stored on a user: logs a price change, and
 * drops the cached report data when anything the reports use has changed.
 */
function bcl_log_subscription_change($user_id, array $subscription)
{
    global $wpdb;

    $state = array(
        'id'       => $subscription['id'],
        'status'   => $subscription['status'] ?? '',
        'currency' => strtoupper($subscription['currency'] ?? ($subscription['items']['data'][0]['price']['currency'] ?? '')),
        'monthly'  => bcl_subscription_monthly_cents($subscription),
    );
    $previous = get_user_meta($user_id, 'bcl_stripe_report_state', true);
    if ($previous === $state) {
        return;
    }
    update_user_meta($user_id, 'bcl_stripe_report_state', $state);
    delete_transient(BCL_SUBSCRIPTION_CACHE_KEY);

    if (
        is_array($previous) && $previous['id'] === $state['id']
        && $previous['currency'] === $state['currency'] && $previous['monthly'] !== $state['monthly']
    ) {
        $wpdb->insert($wpdb->prefix . 'bcl_subscription_changes', array(
            'user_id'         => $user_id,
            'subscription_id' => $state['id'],
            'currency'        => $state['currency'],
            'old_monthly'     => $previous['monthly'],
            'new_monthly'     => $state['monthly'],
            'time'            => current_time('mysql', true),
        ), array('%d', '%s', '%s', '%d', '%d', '%s'));
    }
}

// ---------------------------------------------------------------------------
// Loading subscriptions
// ---------------------------------------------------------------------------

/**
 * Every portal subscription in Stripe, past and present, cached for 10 minutes.
 *
 * @return array|WP_Error
 */
function bcl_report_subscriptions($refresh = false)
{
    global $wpdb;

    if (!$refresh) {
        $cached = get_transient(BCL_SUBSCRIPTION_CACHE_KEY);
        if (is_array($cached)) {
            return $cached;
        }
    }

    $customers = array();
    foreach ($wpdb->get_results("SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = 'bcl_stripe_customer_id' AND meta_value != ''") as $row) {
        $customers[$row->meta_value] = (int) $row->user_id;
    }
    $levels = array();
    foreach ($wpdb->get_results("SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'bcl_stripe_product_id' AND meta_value != ''") as $row) {
        $levels[$row->meta_value] = (int) $row->post_id;
    }

    $subscriptions = array();
    $params = array('status' => 'all', 'limit' => 100);
    do {
        $page = bcl_stripe_request('GET', 'subscriptions', $params);
        if (is_wp_error($page)) {
            return $page;
        }
        $rows = $page['data'] ?? array();
        foreach ($rows as $row) {
            $customer = is_array($row['customer'] ?? null) ? ($row['customer']['id'] ?? '') : ($row['customer'] ?? '');
            // The Stripe account may also sell things outside the portal.
            $is_portal = isset($customers[$customer]) || !empty($row['metadata']['wp_user_id']) || !empty($row['metadata']['member_level_id']);
            // Signups whose first payment never went through were never subscribers.
            if (!$is_portal || in_array($row['status'], array('incomplete', 'incomplete_expired'), true)) {
                continue;
            }

            $item    = $row['items']['data'][0] ?? array();
            $product = $item['price']['product'] ?? '';
            $product = is_array($product) ? ($product['id'] ?? '') : $product;
            $level   = $levels[$product] ?? (int) ($row['metadata']['member_level_id'] ?? 0);

            $end = !empty($row['ended_at']) ? (int) $row['ended_at'] : null;
            if ($end === null && in_array($row['status'], array('unpaid', 'paused'), true)) {
                // Not being paid for: stop counting from the first unpaid period.
                $end = (int) ($row['current_period_start'] ?? $item['current_period_start'] ?? time());
            }

            $subscriptions[] = array(
                'id'         => $row['id'],
                'customer'   => $customer,
                'user_id'    => (int) ($row['metadata']['wp_user_id'] ?? 0) ?: ($customers[$customer] ?? 0),
                'level_id'   => $level,
                'status'     => $row['status'],
                'currency'   => strtoupper($row['currency'] ?? ($item['price']['currency'] ?? '')),
                'interval'   => $item['price']['recurring']['interval'] ?? 'month',
                'monthly'    => bcl_subscription_monthly_cents($row),
                // Trials don't count as revenue until they convert.
                'start'      => max((int) ($row['start_date'] ?? $row['created']), (int) ($row['trial_end'] ?? 0)),
                'end'        => $end,
                'cancelling' => $end === null && (!empty($row['cancel_at_period_end']) || !empty($row['cancel_at'])),
                'changes'    => array(),
            );
        }
        $last = end($rows);
        $params['starting_after'] = $last['id'] ?? '';
    } while (!empty($page['has_more']) && $last);

    set_transient(BCL_SUBSCRIPTION_CACHE_KEY, $subscriptions, 10 * MINUTE_IN_SECONDS);
    return $subscriptions;
}

/**
 * Subscriptions with their logged price changes attached.
 */
function bcl_report_subscriptions_with_changes($refresh = false)
{
    global $wpdb;

    $subscriptions = bcl_report_subscriptions($refresh);
    if (is_wp_error($subscriptions)) {
        return $subscriptions;
    }
    $changes = array();
    foreach ($wpdb->get_results("SELECT subscription_id, old_monthly, time FROM {$wpdb->prefix}bcl_subscription_changes ORDER BY time, id") as $row) {
        $changes[$row->subscription_id][] = array(strtotime($row->time . ' UTC'), (int) $row->old_monthly);
    }
    foreach ($subscriptions as &$sub) {
        $sub['changes'] = $changes[$sub['id']] ?? array();
    }
    unset($sub);
    return $subscriptions;
}

function bcl_report_is_active(array $sub, $time)
{
    return $sub['start'] <= $time && ($sub['end'] === null || $sub['end'] > $time);
}

/**
 * Monthly cents per paying customer at a moment in time: [customer => cents].
 */
function bcl_report_customers_at(array $subscriptions, $time)
{
    $customers = array();
    foreach ($subscriptions as $sub) {
        if (!bcl_report_is_active($sub, $time)) {
            continue;
        }
        $monthly = $sub['monthly'];
        foreach ($sub['changes'] as [$changed_at, $old_monthly]) {
            if ($changed_at > $time) {
                $monthly = $old_monthly;
                break;
            }
        }
        $customers[$sub['customer']] = ($customers[$sub['customer']] ?? 0) + $monthly;
    }
    return $customers;
}

/**
 * Times customers started paying (from not paying) or stopped altogether.
 * Swapping one subscription for another at the same moment is neither.
 */
function bcl_report_customer_events(array $subscriptions)
{
    $by_customer = array();
    foreach ($subscriptions as $sub) {
        if ($sub['end'] === null || $sub['end'] > $sub['start']) { // skips trials that never converted
            $by_customer[$sub['customer']][] = $sub;
        }
    }

    $now = time();
    $events = array('start' => array(), 'end' => array());
    foreach ($by_customer as $subs) {
        $active_at = function ($time, $except) use ($subs) {
            foreach ($subs as $i => $sub) {
                if ($i !== $except && bcl_report_is_active($sub, $time)) {
                    return true;
                }
            }
            return false;
        };
        foreach ($subs as $i => $sub) {
            if ($sub['start'] <= $now && !$active_at($sub['start'] - 1, $i)) {
                $events['start'][] = $sub + array('time' => $sub['start']);
            }
            if ($sub['end'] !== null && $sub['end'] <= $now && !$active_at($sub['end'], $i)) {
                $events['end'][] = $sub + array('time' => $sub['end']);
            }
        }
    }
    return $events;
}

/**
 * The last $count calendar months in site time, oldest first. Each ends at its
 * last second, or now for the current month.
 */
function bcl_report_months($count)
{
    $first  = new DateTimeImmutable('first day of this month midnight', wp_timezone());
    $months = array();
    for ($i = $count - 1; $i >= 0; $i--) {
        $start    = $first->modify("-$i months");
        $months[] = array(
            'key'   => $start->format('Y-m'),
            'label' => $start->format('M y'),
            'start' => $start->getTimestamp(),
            'end'   => min(time(), $start->modify('+1 month')->getTimestamp() - 1),
        );
    }
    return $months;
}

function bcl_report_month_count(WP_REST_Request $request)
{
    return min(36, absint($request->get_param('months')) ?: 12);
}

/**
 * Percentage change, or null when there is nothing to compare with.
 */
function bcl_report_delta($now, $before)
{
    return $before ? round(($now - $before) / $before * 100, 1) : null;
}

function bcl_report_plan_name($level_id)
{
    return $level_id && get_post($level_id) ? html_entity_decode(get_the_title($level_id), ENT_QUOTES, 'UTF-8') : 'Other';
}

function bcl_report_error(WP_Error $error)
{
    // Not a 401/403: the portal signs the user out on those.
    return bcl_no_cache_response(array('message' => 'Could not load subscriptions from Stripe: ' . $error->get_error_message()), 502);
}

// ---------------------------------------------------------------------------
// Reports
// ---------------------------------------------------------------------------

/**
 * GET /admin/reports/mrr  ?currency=NZD &months=12 &refresh=1
 */
function bcl_report_mrr(WP_REST_Request $request)
{
    $all = bcl_report_subscriptions_with_changes((bool) $request->get_param('refresh'));
    if (is_wp_error($all)) {
        return bcl_report_error($all);
    }

    // Offer every currency in use, the most used first.
    $now    = time();
    $counts = array();
    foreach ($all as $sub) {
        $counts[$sub['currency']] = ($counts[$sub['currency']] ?? 0) + (bcl_report_is_active($sub, $now) ? 1 : 0);
    }
    arsort($counts);
    $currencies = array_keys($counts) ?: bcl_stripe_enabled_currencies();
    $currency   = strtoupper((string) $request->get_param('currency'));
    if (!in_array($currency, $currencies, true)) {
        $currency = $currencies[0];
    }
    $subs = array_values(array_filter($all, function ($sub) use ($currency) {
        return $sub['currency'] === $currency;
    }));

    $dollars = function ($cents) {
        return round($cents / 100, 2);
    };

    $months   = bcl_report_months(bcl_report_month_count($request));
    $previous = bcl_report_customers_at($subs, $months[0]['start'] - 1);
    $trend    = array();
    $movement = array();
    foreach ($months as $month) {
        $current = bcl_report_customers_at($subs, $month['end']);
        $move    = array('new' => 0, 'expansion' => 0, 'contraction' => 0, 'churn' => 0);
        foreach ($current + $previous as $customer => $unused) {
            $was = $previous[$customer] ?? 0;
            $is  = $current[$customer] ?? 0;
            if (!$was) {
                $move['new'] += $is;
            } elseif (!$is) {
                $move['churn'] -= $was;
            } else {
                $move[$is > $was ? 'expansion' : 'contraction'] += $is - $was;
            }
        }
        $trend[]    = array('month' => $month['label'], 'mrr' => $dollars(array_sum($current)), 'active_subs' => count($current));
        $movement[] = array('month' => $month['label']) + array_map($dollars, $move);
        $previous   = $current;
    }

    // Headline figures compare now with this time last month.
    $month_ago  = strtotime('-1 month', $now);
    $two_ago    = strtotime('-2 months', $now);
    $at_now     = bcl_report_customers_at($subs, $now);
    $at_month   = bcl_report_customers_at($subs, $month_ago);
    $at_two     = bcl_report_customers_at($subs, $two_ago);
    $mrr        = array_sum($at_now);
    $mrr_before = array_sum($at_month);
    $churn      = function ($from, $to) {
        return $from ? round(count(array_diff_key($from, $to)) / count($from) * 100, 1) : 0;
    };

    return bcl_no_cache_response(array(
        'currency'     => $currency,
        'currencies'   => $currencies,
        'symbol'       => BCL_STRIPE_CURRENCIES[$currency]['symbol'] ?? '',
        'test_mode'    => strpos(bcl_stripe_option('secret_key'), '_test_') !== false,
        'mrr'          => $dollars($mrr),
        'mrr_delta'    => bcl_report_delta($mrr, $mrr_before),
        'arr'          => $dollars($mrr * 12),
        'arr_delta'    => bcl_report_delta($mrr, $mrr_before),
        'net_new_mrr'  => $dollars($mrr - $mrr_before),
        'churn_rate'   => $churn($at_month, $at_now),
        // Percentage points, not percent.
        'churn_delta'  => $at_two ? round($churn($at_month, $at_now) - $churn($at_two, $at_month), 1) : null,
        'arpu'         => $at_now ? $dollars($mrr / count($at_now)) : 0,
        'trend'        => $trend,
        'movement'     => $movement,
    ));
}

/**
 * GET /admin/reports/subscribers  ?months=12   (all currencies)
 */
function bcl_report_subscribers(WP_REST_Request $request)
{
    $subs = bcl_report_subscriptions();
    if (is_wp_error($subs)) {
        return bcl_report_error($subs);
    }

    $now     = time();
    $by_plan = array();
    $counts  = array('trialing' => 0, 'past_due' => 0, 'cancelling' => 0);
    foreach ($subs as $sub) {
        if ($sub['status'] === 'trialing') {
            $counts['trialing']++;
        }
        if (!bcl_report_is_active($sub, $now)) {
            continue;
        }
        $plan = bcl_report_plan_name($sub['level_id']);
        $by_plan[$plan] = ($by_plan[$plan] ?? 0) + 1;
        $counts['past_due']   += $sub['status'] === 'past_due' ? 1 : 0;
        $counts['cancelling'] += $sub['cancelling'] ? 1 : 0;
    }
    arsort($by_plan);

    $events = bcl_report_customer_events($subs);
    $signups_churn = array();
    foreach (bcl_report_months(bcl_report_month_count($request)) as $month) {
        $in_month = function ($event) use ($month) {
            return $event['time'] >= $month['start'] && $event['time'] <= $month['end'];
        };
        $signups_churn[] = array(
            'month'   => $month['label'],
            'signups' => count(array_filter($events['start'], $in_month)),
            'churn'   => count(array_filter($events['end'], $in_month)),
        );
    }

    $active = count(bcl_report_customers_at($subs, $now));
    return bcl_no_cache_response(array(
        'active'        => $active,
        'active_delta'  => bcl_report_delta($active, count(bcl_report_customers_at($subs, strtotime('-1 month', $now)))),
        'by_plan'       => (object) $by_plan,
        'signups_churn' => $signups_churn,
    ) + $counts);
}

/**
 * GET /admin/reports/cohort-retention
 *
 * Customers grouped by the month they first paid, and the share still paying at
 * the end of that month (M0) and each month after.
 */
function bcl_report_cohort_retention(WP_REST_Request $request)
{
    $subs = bcl_report_subscriptions();
    if (is_wp_error($subs)) {
        return bcl_report_error($subs);
    }

    $first_paid = array();
    foreach (bcl_report_customer_events($subs)['start'] as $event) {
        $first_paid[$event['customer']] = min($first_paid[$event['customer']] ?? PHP_INT_MAX, $event['time']);
    }

    $months = bcl_report_months(bcl_report_month_count($request));
    $active = array_map(function ($month) use ($subs) {
        return bcl_report_customers_at($subs, $month['end']);
    }, $months);

    $rows = array();
    foreach ($months as $i => $month) {
        $cohort = array_filter($first_paid, function ($time) use ($month) {
            return $time >= $month['start'] && $time <= $month['end'];
        });
        if (!$cohort) {
            continue;
        }
        $values = array();
        for ($m = $i; $m < count($months); $m++) {
            $values[] = round(count(array_intersect_key($cohort, $active[$m])) / count($cohort), 4);
        }
        $rows[] = array('cohort' => $month['label'], 'size' => count($cohort), 'values' => array_pad($values, count($months), null));
    }

    return bcl_no_cache_response(array(
        'months' => array_map(function ($i) {
            return 'M' . $i;
        }, array_keys($months)),
        'rows'   => $rows,
    ));
}

/**
 * GET /admin/reports/activity  ?per_page=10
 */
function bcl_report_activity(WP_REST_Request $request)
{
    global $wpdb;

    $limit  = min(50, absint($request->get_param('per_page')) ?: 10);
    $name   = function ($user_id) {
        $user = $user_id ? get_userdata($user_id) : null;
        return $user ? $user->display_name : 'A former member';
    };
    $events = array();
    $add    = function ($id, $type, $description, $time) use (&$events) {
        $events[] = array('id' => $id, 'event_type' => $type, 'description' => $description, 'created_at' => gmdate('Y-m-d\TH:i:s\Z', $time), 'time' => $time);
    };

    // Without Stripe the rest of the feed is still worth showing.
    $subs = bcl_report_subscriptions();
    if (!is_wp_error($subs)) {
        $customer_events = bcl_report_customer_events($subs);
        $newest = function ($list) use ($limit) {
            usort($list, function ($a, $b) {
                return $b['time'] <=> $a['time'];
            });
            return array_slice($list, 0, $limit);
        };
        foreach ($newest($customer_events['start']) as $e) {
            $add('start-' . $e['id'], 'signup', sprintf('%s subscribed to %s', $name($e['user_id']), bcl_report_plan_name($e['level_id'])), $e['time']);
        }
        foreach ($newest($customer_events['end']) as $e) {
            $add('end-' . $e['id'], 'churn', sprintf('%s\'s %s subscription ended', $name($e['user_id']), bcl_report_plan_name($e['level_id'])), $e['time']);
        }
    }

    foreach ($wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}bcl_subscription_changes ORDER BY time DESC, id DESC LIMIT %d", $limit)) as $row) {
        $up     = $row->new_monthly > $row->old_monthly;
        $symbol = BCL_STRIPE_CURRENCIES[$row->currency]['symbol'] ?? '';
        $add('change-' . $row->id, $up ? 'upgrade' : 'downgrade', sprintf(
            '%s %s from %s to %s %s a month',
            $name($row->user_id),
            $up ? 'upgraded' : 'downgraded',
            $symbol . number_format($row->old_monthly / 100, 2),
            $symbol . number_format($row->new_monthly / 100, 2),
            $row->currency
        ), strtotime($row->time . ' UTC'));
    }

    foreach (get_posts(array('post_type' => 'bcl_request', 'post_status' => 'publish', 'posts_per_page' => $limit)) as $post) {
        $item = get_post((int) get_post_meta($post->ID, 'content_item_id', true));
        $add('request-' . $post->ID, 'brand_request', sprintf(
            '%s requested branding%s',
            $name($post->post_author),
            $item ? ' for ' . html_entity_decode(get_the_title($item), ENT_QUOTES, 'UTF-8') : ''
        ), get_post_timestamp($post));
    }

    foreach (get_users(array('orderby' => 'registered', 'order' => 'DESC', 'number' => $limit)) as $user) {
        $add('user-' . $user->ID, 'register', sprintf('%s created an account', $user->display_name), strtotime($user->user_registered . ' UTC'));
    }

    usort($events, function ($a, $b) {
        return $b['time'] <=> $a['time'];
    });
    return bcl_no_cache_response(array_map(function ($event) {
        unset($event['time']);
        return $event;
    }, array_slice($events, 0, $limit)));
}

/**
 * GET /admin/reports/members
 *
 * Every member with their plan and what they have used in the last 30 days.
 * Subscription details come from user meta, so this works without Stripe.
 */
function bcl_report_members(WP_REST_Request $request)
{
    global $wpdb;

    $usage = $wpdb->get_results($wpdb->prepare(
        "SELECT username, MAX(time) AS last_active,
                SUM(event = 'view' AND time >= %s) AS views,
                SUM(event IN ('download', 'download_branded') AND time >= %s) AS downloads
           FROM {$wpdb->prefix}bcl_analytics WHERE source = 'portal' GROUP BY username",
        gmdate('Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS),
        gmdate('Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS)
    ), OBJECT_K);

    $members = array();
    foreach (get_users(array('orderby' => 'registered', 'order' => 'DESC')) as $user) {
        if (user_can($user, 'edit_posts')) {
            continue; // staff
        }
        $meta = function ($key) use ($user) {
            return get_user_meta($user->ID, 'bcl_stripe_' . $key, true);
        };
        // Starting a checkout stores the level before anything is paid, so only
        // report a plan once there is a subscription.
        $status     = $meta('subscription_status');
        $level_id   = $status ? (int) $meta('member_level_id') : 0;
        $period_end = (int) $meta('current_period_end');
        $used       = $usage[$user->user_login] ?? null;

        $members[] = array(
            'id'           => $user->ID,
            'name'         => $user->display_name,
            'email'        => $user->user_email,
            'firm_name'    => bcl_user_firm_name($user->ID),
            'plan'         => $level_id ? bcl_report_plan_name($level_id) : null,
            'status'       => $status ?: null,
            'interval'     => $status ? ($meta('billing_interval') ?: null) : null,
            'amount'       => $status && $meta('price_amount') !== '' ? (int) $meta('price_amount') / 100 : null,
            'currency'     => $status ? ($meta('currency') ?: null) : null,
            'period_end'   => $status && $period_end ? gmdate('Y-m-d\TH:i:s\Z', $period_end) : null,
            'cancelling'   => (bool) $meta('cancel_at_period_end'),
            'joined'       => mysql_to_rfc3339($user->user_registered) . 'Z',
            'last_active'  => $used ? mysql_to_rfc3339($used->last_active) . 'Z' : null,
            'views'        => $used ? (int) $used->views : 0,
            'downloads'    => $used ? (int) $used->downloads : 0,
        );
    }
    return bcl_no_cache_response($members);
}

add_action('rest_api_init', function () {
    $reports = array(
        'mrr'              => 'bcl_report_mrr',
        'subscribers'      => 'bcl_report_subscribers',
        'cohort-retention' => 'bcl_report_cohort_retention',
        'activity'         => 'bcl_report_activity',
        'members'          => 'bcl_report_members',
    );
    foreach ($reports as $slug => $callback) {
        register_rest_route('bcl/v1', '/admin/reports/' . $slug, array(
            'methods'             => 'GET',
            'callback'            => $callback,
            'permission_callback' => function () {
                return current_user_can('manage_options');
            },
        ));
    }
});
