<?php

defined('ABSPATH') || exit;

/**
 * Content visibility by member level / brand, plus member level display on
 * the WordPress Users screens.
 *
 * Each content item has a "Visibility" box (acf-json/group_content_visibility.json):
 *   visibility_mode          everyone | show_only | hide_from
 *   visibility_member_levels bcl_member_level post IDs (empty = any level)
 *   visibility_brands        BCL_BRANDS keys (empty = any brand)
 *
 * A member "matches" a rule when their level is in the selected levels (or no
 * levels are selected) AND their brand is in the selected brands (or no brands
 * are selected). show_only shows the item to matching members only; hide_from
 * hides it from matching members. A rule with nothing selected has no effect.
 * Users who can edit posts always see everything.
 */

const BCL_CONTENT_POST_TYPES = array('bcl_article', 'bcl_ebook', 'bcl_calculator', 'bcl_tool', 'bcl_pdf', 'bcl_excel', 'bcl_checklist', 'bcl_plan', 'bcl_health_check', 'bcl_industry_profile', 'bcl_playbook', 'bcl_template');

/**
 * Member Level post ID for a user (0 when they have none).
 */
function bcl_user_member_level_id($user_id)
{
    return $user_id ? (int) get_user_meta($user_id, 'bcl_stripe_member_level_id', true) : 0;
}

/**
 * Whether a user may see a content item. Defaults to the current user.
 */
function bcl_user_can_view_content($post_id, $user_id = null)
{
    $user_id = $user_id === null ? get_current_user_id() : (int) $user_id;

    if ($user_id && user_can($user_id, 'edit_posts')) {
        return true;
    }
    if (!in_array(get_post_type($post_id), BCL_CONTENT_POST_TYPES, true)) {
        return true;
    }

    $mode = get_post_meta($post_id, 'visibility_mode', true);
    if ($mode !== 'show_only' && $mode !== 'hide_from') {
        return true;
    }

    $levels = array_filter(array_map('intval', (array) get_post_meta($post_id, 'visibility_member_levels', true)));
    $brands = array_filter((array) get_post_meta($post_id, 'visibility_brands', true));
    if (empty($levels) && empty($brands)) {
        return true;
    }

    $matches = (empty($levels) || in_array(bcl_user_member_level_id($user_id), $levels, true))
        && (empty($brands) || in_array(bcl_user_brand($user_id), $brands, true));

    return $mode === 'show_only' ? $matches : !$matches;
}

/**
 * IDs of restricted content the user can't see. Only items with a
 * show_only/hide_from rule are checked, so this stays cheap.
 */
function bcl_hidden_content_ids($user_id)
{
    static $cache = array();
    $user_id = (int) $user_id;
    if (isset($cache[$user_id])) {
        return $cache[$user_id];
    }

    $restricted = get_posts(array(
        'post_type'           => BCL_CONTENT_POST_TYPES,
        'post_status'         => 'any',
        'posts_per_page'      => -1,
        'fields'              => 'ids',
        'no_found_rows'       => true,
        'bcl_skip_visibility' => true,
        'meta_query'          => array(array(
            'key'     => 'visibility_mode',
            'value'   => array('show_only', 'hide_from'),
            'compare' => 'IN',
        )),
    ));

    $hidden = array();
    foreach ($restricted as $id) {
        if (!bcl_user_can_view_content($id, $user_id)) {
            $hidden[] = (int) $id;
        }
    }
    return $cache[$user_id] = $hidden;
}

/**
 * Exclude hidden content from every front-end/REST query of content types,
 * covering the bcl/v1 list endpoints, firm stats, wp/v2 routes and the
 * public single pages. Skipped in wp-admin, cron and WP-CLI, and for editors.
 */
add_action('pre_get_posts', function ($query) {
    if ($query->get('bcl_skip_visibility')) {
        return;
    }
    if ((is_admin() && !wp_doing_ajax()) || wp_doing_cron() || (defined('WP_CLI') && WP_CLI)) {
        return;
    }
    if (current_user_can('edit_posts')) {
        return;
    }

    $post_type = $query->get('post_type');
    if ($post_type !== 'any' && !array_intersect((array) $post_type, BCL_CONTENT_POST_TYPES)) {
        return;
    }

    $hidden = bcl_hidden_content_ids(get_current_user_id());
    if ($hidden) {
        $query->set('post__not_in', array_merge((array) $query->get('post__not_in'), $hidden));
    }
});

// Populate the brand checkboxes from BCL_BRANDS so new brands appear automatically.
add_filter('acf/load_field/key=field_bclvis00000003', function ($field) {
    $field['choices'] = BCL_BRANDS;
    return $field;
});

// ---------------------------------------------------------------------------
// Admin list column on content types
// ---------------------------------------------------------------------------

function bcl_content_visibility_summary($post_id)
{
    $mode = get_post_meta($post_id, 'visibility_mode', true);
    if ($mode !== 'show_only' && $mode !== 'hide_from') {
        return 'Everyone';
    }

    $parts = array();
    foreach (array_filter(array_map('intval', (array) get_post_meta($post_id, 'visibility_member_levels', true))) as $level_id) {
        $parts[] = get_the_title($level_id);
    }
    foreach (array_filter((array) get_post_meta($post_id, 'visibility_brands', true)) as $brand) {
        $parts[] = BCL_BRANDS[$brand] ?? $brand;
    }
    if (empty($parts)) {
        return 'Everyone';
    }
    return ($mode === 'show_only' ? 'Only: ' : 'Hidden from: ') . implode(', ', $parts);
}

foreach (BCL_CONTENT_POST_TYPES as $bcl_post_type) {
    add_filter("manage_{$bcl_post_type}_posts_columns", function ($columns) {
        $date = $columns['date'] ?? null;
        unset($columns['date']);
        $columns['bcl_visibility'] = 'Visibility';
        if ($date !== null) {
            $columns['date'] = $date;
        }
        return $columns;
    });
    add_action("manage_{$bcl_post_type}_posts_custom_column", function ($column, $post_id) {
        if ($column === 'bcl_visibility') {
            echo esc_html(bcl_content_visibility_summary($post_id));
        }
    }, 10, 2);
}
unset($bcl_post_type);

// ---------------------------------------------------------------------------
// Users screens: member level column, filter and profile section
// ---------------------------------------------------------------------------

function bcl_member_level_options()
{
    return get_posts(array(
        'post_type'      => 'bcl_member_level',
        'post_status'    => array('publish', 'draft', 'private'),
        'posts_per_page' => -1,
        'orderby'        => 'menu_order title',
        'order'          => 'ASC',
    ));
}

add_filter('manage_users_columns', function ($columns) {
    $columns['bcl_member_level'] = 'Member Level';
    return $columns;
});

add_filter('manage_users_custom_column', function ($output, $column, $user_id) {
    if ($column !== 'bcl_member_level') {
        return $output;
    }
    $level_id = bcl_user_member_level_id($user_id);
    if (!$level_id || !get_post($level_id)) {
        return '—';
    }

    $html = sprintf(
        '<a href="%s">%s</a><br><span class="description">%s',
        esc_url(get_edit_post_link($level_id)),
        esc_html(get_the_title($level_id)),
        esc_html(BCL_BRANDS[bcl_member_level_brand($level_id)])
    );
    $status = get_user_meta($user_id, 'bcl_stripe_subscription_status', true);
    if ($status) {
        $html .= ' &middot; ' . esc_html(ucwords(str_replace('_', ' ', $status)));
    }
    return $html . '</span>';
}, 10, 3);

// "Filter by member level" dropdown above the users table.
add_action('restrict_manage_users', function ($which) {
    if ($which !== 'top') {
        return;
    }
    $current = absint($_GET['bcl_member_level'] ?? 0);
    echo '<label class="screen-reader-text" for="bcl_member_level_filter">Filter by member level</label>';
    echo '<select name="bcl_member_level" id="bcl_member_level_filter" style="float:none;margin-left:8px;">';
    echo '<option value="">All member levels</option>';
    foreach (bcl_member_level_options() as $level) {
        printf('<option value="%d"%s>%s</option>', $level->ID, selected($current, $level->ID, false), esc_html($level->post_title));
    }
    echo '</select>';
    submit_button('Filter', '', 'bcl_filter_users', false);
});

add_action('pre_get_users', function ($query) {
    global $pagenow;
    if (!is_admin() || $pagenow !== 'users.php' || empty($_GET['bcl_member_level'])) {
        return;
    }
    $query->set('meta_key', 'bcl_stripe_member_level_id');
    $query->set('meta_value', absint($_GET['bcl_member_level']));
});

function bcl_user_membership_section($user)
{
    $level_id = bcl_user_member_level_id($user->ID);
    $status   = get_user_meta($user->ID, 'bcl_stripe_subscription_status', true);
    $can_edit = current_user_can('manage_options');
    ?>
    <h2>Membership</h2>
    <table class="form-table" role="presentation">
        <tr>
            <th><label for="bcl_member_level">Member level</label></th>
            <td>
                <?php if ($can_edit) : ?>
                    <?php wp_nonce_field('bcl_user_member_level', 'bcl_user_member_level_nonce'); ?>
                    <select name="bcl_member_level" id="bcl_member_level">
                        <option value="0">— None —</option>
                        <?php foreach (bcl_member_level_options() as $level) : ?>
                            <option value="<?php echo (int) $level->ID; ?>" <?php selected($level_id, $level->ID); ?>>
                                <?php echo esc_html($level->post_title . ' (' . BCL_BRANDS[bcl_member_level_brand($level->ID)] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description">Set automatically by Stripe checkout. A manual change here may be overwritten the next time the user's Stripe subscription syncs.</p>
                <?php else : ?>
                    <?php echo $level_id ? esc_html(get_the_title($level_id)) : '—'; ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <th>Brand</th>
            <td><?php echo esc_html(BCL_BRANDS[bcl_user_brand($user->ID)]); ?></td>
        </tr>
        <tr>
            <th>Subscription status</th>
            <td><?php echo $status ? esc_html(ucwords(str_replace('_', ' ', $status))) : '—'; ?></td>
        </tr>
    </table>
    <?php
}
add_action('show_user_profile', 'bcl_user_membership_section');
add_action('edit_user_profile', 'bcl_user_membership_section');

function bcl_save_user_membership_section($user_id)
{
    if (!current_user_can('manage_options') || !isset($_POST['bcl_member_level'])) {
        return;
    }
    if (empty($_POST['bcl_user_member_level_nonce']) || !wp_verify_nonce($_POST['bcl_user_member_level_nonce'], 'bcl_user_member_level')) {
        return;
    }

    $level_id = absint($_POST['bcl_member_level']);
    if ($level_id && get_post_type($level_id) === 'bcl_member_level') {
        update_user_meta($user_id, 'bcl_stripe_member_level_id', $level_id);
    } elseif ($level_id === 0) {
        delete_user_meta($user_id, 'bcl_stripe_member_level_id');
    }
}
add_action('personal_options_update', 'bcl_save_user_membership_section');
add_action('edit_user_profile_update', 'bcl_save_user_membership_section');
