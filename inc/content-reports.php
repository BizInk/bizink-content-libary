<?php

defined('ABSPATH') || exit;

/**
 * Portal content statistics: records what signed-in members do with each
 * content item, and reports on it for administrators.
 *
 * Events share the bcl_analytics table with the calculator embeds. The
 * "source" column keeps them apart: 'portal' rows are written here and
 * `username` is the signed-in member; 'embed' rows come from embed.js on client
 * websites and `username` is the account that owns the embed.
 */

const BCL_PORTAL_EVENTS = array('view', 'download', 'download_branded', 'copy_text', 'copy_embed', 'request_branding');

function bcl_no_cache_response($data, $status = 200)
{
    $response = new WP_REST_Response($data, $status);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}

/**
 * POST /content/{id}/event  { event, label?, page_url? }
 */
function bcl_portal_event(WP_REST_Request $request)
{
    global $wpdb;

    $content_id = absint($request->get_url_params()['id'] ?? 0);
    $event      = $request->get_param('event');

    if (!in_array($event, BCL_PORTAL_EVENTS, true)) {
        return bcl_no_cache_response(array("message" => "Unknown event"), 400);
    }
    if (!in_array(get_post_type($content_id), BCL_CONTENT_POST_TYPES, true) || !bcl_user_can_view_content($content_id)) {
        return bcl_no_cache_response(array("message" => "Content not found"), 404);
    }

    $label    = $request->get_param('label');
    $page_url = $request->get_param('page_url');

    $saved = $wpdb->insert($wpdb->prefix . 'bcl_analytics', array(
        'content_id' => $content_id,
        'event'      => $event,
        'label'      => is_string($label) ? mb_substr(sanitize_text_field($label), 0, 100) : '',
        'source'     => 'portal',
        'page_url'   => is_string($page_url) ? substr(esc_url_raw($page_url), 0, 255) : '',
        'username'   => wp_get_current_user()->user_login,
        'time'       => current_time('mysql', true),
    ), array('%d', '%s', '%s', '%s', '%s', '%s', '%s'));

    if (!$saved) {
        return bcl_no_cache_response(array("message" => "Unable to record event"), 500);
    }
    return bcl_no_cache_response(array("message" => "Event recorded"), 201);
}

/**
 * Number of downloads a member has made since 1 January (site time).
 */
function bcl_member_downloads_ytd($username)
{
    global $wpdb;
    $start = new DateTimeImmutable(current_time('Y') . '-01-01 00:00:00', wp_timezone());

    return (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}bcl_analytics
          WHERE username = %s AND source = 'portal' AND event IN ('download', 'download_branded') AND time >= %s",
        $username,
        $start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s')
    ));
}

/**
 * Zeroed counters for one content item (or for the totals).
 */
function bcl_content_report_counters()
{
    return array_fill_keys(array_merge(BCL_PORTAL_EVENTS, array('embed_views', 'embed_calculations', 'embed_leads')), 0);
}

/**
 * GET /admin/reports/content-engagement  ?days=30  &content_id=123
 *
 * days:       length of the period ending today, in site time. 0 = all time.
 * content_id: limits the report to one item and adds its button and member
 *             breakdowns.
 */
function bcl_content_engagement_report(WP_REST_Request $request)
{
    global $wpdb;
    $table = $wpdb->prefix . 'bcl_analytics';
    $utc   = new DateTimeZone('UTC');
    $tz    = wp_timezone();

    $days       = min(730, absint($request->get_param('days') ?? 30));
    $content_id = absint($request->get_param('content_id') ?? 0);

    // Joining on posts drops events for deleted content and for made-up IDs
    // (the embed endpoint is public).
    $types = "'" . implode("','", BCL_CONTENT_POST_TYPES) . "'";
    $from  = "FROM $table a INNER JOIN {$wpdb->posts} p ON p.ID = a.content_id AND p.post_type IN ($types) WHERE 1=1";
    if ($content_id) {
        $from .= $wpdb->prepare(' AND a.content_id = %d', $content_id);
    }

    $today = new DateTimeImmutable('today', $tz);
    if ($days) {
        $start = $today->modify('-' . ($days - 1) . ' days');
    } else {
        $first = $wpdb->get_var("SELECT MIN(a.time) $from AND a.source = 'portal'");
        $start = $first ? (new DateTimeImmutable($first, $utc))->setTimezone($tz)->setTime(0, 0) : $today;
    }
    // "All time" must not cut off embed events older than the first portal event.
    if ($days) {
        $from .= $wpdb->prepare(' AND a.time >= %s', $start->setTimezone($utc)->format('Y-m-d H:i:s'));
    }

    // Per-item counts.
    $items = array();
    $posts = $wpdb->get_results(
        "SELECT ID, post_title, post_type FROM {$wpdb->posts} WHERE post_type IN ($types) AND post_status = 'publish'"
        . ($content_id ? $wpdb->prepare(' AND ID = %d', $content_id) : '')
    );
    $add_item = function ($id, $title, $type) use (&$items) {
        $items[$id] = array('id' => (int) $id, 'title' => html_entity_decode($title, ENT_QUOTES, 'UTF-8'), 'content_type' => $type, 'members' => 0)
            + bcl_content_report_counters();
    };
    foreach ($posts as $post) {
        $add_item($post->ID, $post->post_title, $post->post_type);
    }

    $embed_keys = array('view' => 'embed_views', 'caculate' => 'embed_calculations', 'lead_capture' => 'embed_leads');
    $totals     = bcl_content_report_counters();
    $rows       = $wpdb->get_results(
        "SELECT a.content_id, p.post_title, p.post_type, a.source, a.event, COUNT(*) AS count $from
          GROUP BY a.content_id, p.post_title, p.post_type, a.source, a.event"
    );
    foreach ($rows as $row) {
        $key = $row->source === 'portal' ? $row->event : ($embed_keys[$row->event] ?? null);
        if ($key === null || !isset($totals[$key])) {
            continue;
        }
        if (!isset($items[$row->content_id])) { // unpublished since, but has activity
            $add_item($row->content_id, $row->post_title, $row->post_type);
        }
        $items[$row->content_id][$key] = (int) $row->count;
        $totals[$key] += (int) $row->count;
    }

    $members = $wpdb->get_results("SELECT a.content_id, COUNT(DISTINCT a.username) AS members $from AND a.source = 'portal' GROUP BY a.content_id");
    foreach ($members as $row) {
        if (isset($items[$row->content_id])) {
            $items[$row->content_id]['members'] = (int) $row->members;
        }
    }
    $totals['members'] = (int) $wpdb->get_var("SELECT COUNT(DISTINCT a.username) $from AND a.source = 'portal'");

    // Daily trend. Times are stored in UTC, so group in half-hour buckets and
    // let PHP move each one to the right site day (handles daylight saving).
    $trend = array();
    for ($day = $start; $day <= $today; $day = $day->modify('+1 day')) {
        $trend[$day->format('Y-m-d')] = array('date' => $day->format('Y-m-d'), 'views' => 0, 'downloads' => 0);
    }
    $buckets = $wpdb->get_results(
        "SELECT CONCAT(LEFT(a.time, 14), IF(MINUTE(a.time) < 30, '00:00', '30:00')) AS bucket,
                SUM(a.event = 'view') AS views, SUM(a.event IN ('download', 'download_branded')) AS downloads
         $from AND a.source = 'portal' GROUP BY bucket"
    );
    foreach ($buckets as $row) {
        $day = (new DateTimeImmutable($row->bucket, $utc))->setTimezone($tz)->format('Y-m-d');
        if (isset($trend[$day])) {
            $trend[$day]['views']     += (int) $row->views;
            $trend[$day]['downloads'] += (int) $row->downloads;
        }
    }

    $report = array(
        'from'   => $start->format('Y-m-d'),
        'to'     => $today->format('Y-m-d'),
        'totals' => $totals,
        'trend'  => array_values($trend),
        'items'  => array_values($items),
    );

    if ($content_id) {
        $report['buttons'] = array_map(function ($row) {
            return array('event' => $row->event, 'label' => $row->label, 'count' => (int) $row->count);
        }, $wpdb->get_results(
            "SELECT a.event, a.label, COUNT(*) AS count $from AND a.source = 'portal' AND a.event != 'view'
              GROUP BY a.event, a.label ORDER BY count DESC"
        ));

        $report['members'] = array_map(function ($row) {
            return array(
                'username'  => $row->username,
                'name'      => $row->display_name ?: $row->username,
                'views'     => (int) $row->views,
                'actions'   => (int) $row->actions,
                'last_seen' => mysql_to_rfc3339($row->last_seen) . 'Z',
            );
        }, $wpdb->get_results(
            "SELECT e.*, u.display_name FROM (
                SELECT a.username, SUM(a.event = 'view') AS views, SUM(a.event != 'view') AS actions, MAX(a.time) AS last_seen
                $from AND a.source = 'portal' GROUP BY a.username
             ) e LEFT JOIN {$wpdb->users} u ON u.user_login = e.username
             ORDER BY e.views + e.actions DESC, e.last_seen DESC LIMIT 50"
        ));
    }

    return bcl_no_cache_response($report);
}

/**
 * GET /admin/reports/content-performance — the ten most used items this month.
 */
function bcl_content_performance_report(WP_REST_Request $request)
{
    global $wpdb;
    $types = "'" . implode("','", BCL_CONTENT_POST_TYPES) . "'";
    $start = (new DateTimeImmutable('first day of this month midnight', wp_timezone()))->setTimezone(new DateTimeZone('UTC'));

    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT p.ID, p.post_title, p.post_type,
                SUM(a.source = 'portal' AND a.event = 'view') AS views,
                SUM(a.source = 'portal' AND a.event IN ('download', 'download_branded')) AS downloads,
                SUM(a.source = 'embed' AND a.event = 'view') AS embed_views
           FROM {$wpdb->prefix}bcl_analytics a
           INNER JOIN {$wpdb->posts} p ON p.ID = a.content_id AND p.post_type IN ($types)
          WHERE a.time >= %s
            AND (a.event = 'view' OR (a.source = 'portal' AND a.event IN ('download', 'download_branded')))
          GROUP BY p.ID, p.post_title, p.post_type
          ORDER BY COUNT(*) DESC, p.post_title
          LIMIT 10",
        $start->format('Y-m-d H:i:s')
    ));

    return bcl_no_cache_response(array_map(function ($row) {
        return array(
            'id'           => (int) $row->ID,
            'title'        => html_entity_decode($row->post_title, ENT_QUOTES, 'UTF-8'),
            'content_type' => $row->post_type,
            'views'        => (int) $row->views,
            'downloads'    => (int) $row->downloads,
            'embed_views'  => (int) $row->embed_views,
        );
    }, $rows));
}

add_action('rest_api_init', function () {
    register_rest_route('bcl/v1', '/admin/reports/content-performance', array(
        'methods' => 'GET',
        'callback' => 'bcl_content_performance_report',
        'permission_callback' => function () {
            return current_user_can('manage_options');
        },
    ));
    register_rest_route('bcl/v1', '/content/(?P<id>\d+)/event', array(
        'methods' => 'POST',
        'callback' => 'bcl_portal_event',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
    register_rest_route('bcl/v1', '/admin/reports/content-engagement', array(
        'methods' => 'GET',
        'callback' => 'bcl_content_engagement_report',
        'permission_callback' => function () {
            return current_user_can('manage_options');
        },
    ));
});
