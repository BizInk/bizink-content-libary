<?php

defined('ABSPATH') || exit;

ini_set('max_execution_time', '300');

function bcl_filter_domains($d)
{
    // Rows come from the `domains` ACF repeater as ['url' => '...'], but older
    // / API-written data may be a plain string. Handle both.
    $url = is_array($d) ? ($d['url'] ?? '') : (is_string($d) ? $d : '');
    return bcl_normalize_domain($url);
}

function bcl_normalize_domain($url)
{
    if (!is_string($url)) {
        return '';
    }
    $url = strtolower(trim($url));
    $url = preg_replace('#^https?://#', '', $url);
    $url = preg_replace('#^www\.#', '', $url);
    return rtrim($url, '/');
}

function bcl_getuser_domains($user_id)
{
    if (empty($user_id) || function_exists('get_fields') == false) {
        return [];
    }
    $user_fields = get_fields('user_' . $user_id);
    // An empty ACF repeater returns false; guard against every non-array shape
    // so array_map() below can't fatal (HTTP 500).
    $rows = (is_array($user_fields) && isset($user_fields['domains']) && is_array($user_fields['domains']))
        ? $user_fields['domains']
        : [];

    $domains = array_map('bcl_filter_domains', $rows);

    return array_values(array_unique(array_filter($domains, 'strlen')));
}

function bcl_save_user_domains($user_id, array $domains)
{
    if (empty($user_id) || function_exists('update_field') == false) {
        return [];
    }
    $domains = array_values(array_unique(array_filter(array_map('bcl_normalize_domain', $domains), 'strlen')));
    // `domains` is an ACF repeater with a single `url` sub-field, so it must be
    // written as an array of rows, not a flat list of strings.
    $rows = array_map(function ($url) {
        return array('url' => $url);
    }, $domains);
    update_field('field_6aa20c2d34ed6', $rows, 'user_' . $user_id);
    return $domains;
}

function bcl_calculator_code(WP_POST $post, array $fields)
{
    $content = "";
    ob_start();

    if (!empty($fields['backgroundColor'])) {
        $fields['outer-background'] = $fields['calc-background'] = $fields['backgroundColor']; // backgroundColor
    }
    if (!empty($fields['tabColor'])) {
        $fields['tab-background'] = $fields['tabColor']; // tabColor
    }
    if (!empty($fields['sliderColor'])) {
        $fields['slider-thumb-color']  = $fields['sliderColor']; // sliderColor
    }
    if (!empty($fields['sliderBgColor'])) {
        $fields['slider-track-color']  = $fields['sliderBgColor']; // sliderBgColor
    }
    if (!empty($fields['headerColor'])) {
        $fields['disclaimer-heading-color'] = $fields['headerColor']; // headerColor
    }
    if (!empty($fields['textColor'])) {
        $fields['input-color'] = $fields['results-summary-text-color'] = $fields['call-to-action-color'] = $fields['disclaimer-color'] = $fields['intro-font-color'] = $fields['textColor']; // textColor
    }
    if (!empty($fields['buttonColor'])) {
        $fields['button-grad-background'] = $fields['button-background'] = $fields['buttonColor']; //buttonColor
    }
?>
    <!doctype html>
    <html>

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?php echo $post->post_title; ?></title>
        <script async src="https://portal.bizinkonline.com/resizer.js"></script>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
        <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css2?family=Poppins:wght@100;200;300;400;500;600;700;800;900&display=swap" />
        <link rel="stylesheet" type="text/css" href="https://smartbizcalcs.com/css/style.css" />
        <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
        <script src="https://cdn.jsdelivr.net/npm/chart.js" type="text/javascript"></script>
        <style>
            /** brand.css */
            .bizinkEmbed {
                padding: 2rem;
            }

            .bizinkEmbed .TSBCcontainer {
                border: solid 1px var(--brand-tab-border-color);
            }

            :root {
                /* fonts */
                --brand-headline-font: <?php echo $fields['headline-font'] ?? "'Poppins', sans-serif"; ?> !important;
                --brand-headline-font-size: <?php echo $fields['headline-font-size'] ?? '2rem'; ?> !important;
                --brand-headline-font-weight: <?php echo $fields['headline-font-weight'] ?? '500'; ?> !important;
                --brand-body-font: <?php echo $fields['body-font'] ?? "'Poppins', sans-serif"; ?> !important;
                --brand-body-font-size: <?php echo $fields['body-font-size'] ?? '1rem'; ?> !important;
                --brand-body-font-weight: <?php echo $fields['body-font-weight'] ?? '500'; ?> !important;
                --brand-input-font-size: <?php echo $fields['input-font-size'] ?? '1rem'; ?> !important;
                --brand-output-expression-font-size: <?php echo $fields['output-expression-font-size'] ?? '1.5rem'; ?> !important;
                --brand-output-font-size: <?php echo $fields['output-font-size'] ?? '1.2rem'; ?> !important;
                --brand-h1-font-size: <?php echo $fields['h1-font-size'] ?? '20rem'; ?> !important;
                --brand-h2-font-size: <?php echo $fields['h2-font-size'] ?? '1.6rem'; ?> !important;
                --brand-h3-font-size: <?php echo $fields['h3-font-size'] ?? '1.2rem'; ?> !important;
                --brand-h4-font-size: <?php echo $fields['h4-font-size'] ?? '1rem'; ?> !important;
                --brand-h4-font-weight: <?php echo $fields['h4-font-weight'] ?? '600'; ?> !important;
                --brand-intro-font-color: <?php echo $fields['intro-font-color'] ?? '#000'; ?> !important;
                --brand-output-font-weight: <?php echo $fields['output-font-weight'] ?? '500'; ?> !important;
                --brand-btn-font: <?php echo $fields['btn-font'] ?? "'Poppins', sans-serif"; ?> !important;
                --brand-btn-font-size: <?php echo $fields['btn-font-size'] ?? '1.2rem'; ?> !important;
                --brand-btn-font-weight: <?php echo $fields['btn-font-weight'] ?? '600'; ?> !important;
                --brand-button-font-transform: <?php echo $fields['button-font-transform'] ?? 'none'; ?> !important;
                --brand-disclaimer-heading-size: <?php echo $fields['disclaimer-heading-size'] ?? '1.0rem'; ?> !important;
                --brand-disclaimer-heading-weight: <?php echo $fields['disclaimer-heading-weight'] ?? '600'; ?> !important;
                --brand-disclaimer-size: <?php echo $fields['disclaimer-size'] ?? '0.8rem'; ?> !important;
                --brand-largeAnswerText-font-size: <?php echo $fields['largeanswerttext-font-size'] ?? '2.5rem'; ?> !important;
                --brand-largeAnswerText-font-weight: <?php echo $fields['largeanswerttext-font-weight'] ?? '500'; ?> !important;

                /* backgrounds */
                --brand-outer-background: <?php echo $fields['outer-background'] ?? '#fff'; ?> !important;
                --brand-calc-background: <?php echo $fields['calc-background'] ?? '#fefefe'; ?> !important;
                --brand-input-background: <?php echo $fields['input-background'] ?? '#eee'; ?> !important;
                --brand-output-background: <?php echo $fields['output-background'] ?? 'rgba(113, 134, 157, .1)'; ?> !important;
                --brand-output-effect: <?php echo $fields['output-effect-hover'] ?? '0 12px 15px'; ?> <?php echo $fields['output-effect-color'] ?? 'rgba(140, 152, 164, .1)'; ?> !important;
                --brand-tool-shape: <?php echo $fields['tool-shape'] ?? '8px 8px 8px 8px'; ?> !important;
                --brand-tool-effect: <?php echo $fields['tool-effect-color'] ?? 'rgba(0, 0, 0, 0.2)'; ?> <?php echo $fields['tool-effect'] ?? '5px 5px 5px '; ?> !important;
                --brand-subtotal-background: <?php echo $fields['subtotal-background'] ?? '#036'; ?> !important;
                --brand-subtotal-text-color: <?php echo $fields['subtotal-text-color'] ?? '#fff'; ?> !important;
                --brand-results-summary-background: <?php echo $fields['results-summary-background'] ?? 'rgba(0, 0, 0, 0.1)'; ?> !important;
                --brand-results-summary-text-color: <?php echo $fields['results-summary-text-color'] ?? '#036'; ?> !important;
                --brand-results-summary-border-radius: <?php echo $fields['results-summary-border-radius'] ?? '.5rem'; ?> !important;
                --brand-results-summary-border-width: <?php echo $fields['results-summary-border-width'] ?? '1px'; ?> !important;
                --brand-results-summary-border-style: <?php echo $fields['results-summary-border-style'] ?? 'solid'; ?> !important;
                --brand-results-summary-border-color: <?php echo $fields['results-summary-border-color'] ?? 'rgba(0, 0, 0, 0.12)'; ?> !important;

                /* text color */
                --brand-calc-color: <?php echo $fields['calc-color'] ?? '#036'; ?> !important;
                --brand-input-color: <?php echo $fields['input-color'] ?? '#080808'; ?> !important;
                --brand-output-color: <?php echo $fields['output-color'] ?? '#036'; ?> !important;
                --brand-disclaimer-heading-color: <?php echo $fields['disclaimer-heading-color'] ?? '#000'; ?> !important;
                --brand-disclaimer-color: <?php echo $fields['disclaimer-color'] ?? '#000'; ?> !important;
                --brand-call-to-action-color: <?php echo $fields['call-to-action-color'] ?? '#000'; ?> !important;

                /* buttons*/
                --brand-button-background: <?php echo $fields['button-background'] ?? '#000'; ?> !important;
                --brand-button-grad-background: <?php echo $fields['button-grad-background'] ?? 'linear-gradient(6deg, #575757 0%, #1f1f1f 35%, #000 100%)'; ?> !important;
                --brand-button-background-hover: <?php echo $fields['button-background-hover'] ?? '#1f1f1f'; ?> !important;
                --brand-button-shape: <?php echo $fields['button-shape'] ?? '35px'; ?> !important;
                --brand-button-padding: <?php echo $fields['button-padding'] ?? '.5rem 1rem'; ?> !important;
                --brand-button-width: <?php echo $fields['button-width'] ?? 'auto'; ?> !important;
                --brand-button-text-color: <?php echo $fields['button-text-color'] ?? '#fff'; ?> !important;
                --brand-button-text-hover-color: <?php echo $fields['button-text-hover-color'] ?? '#fff'; ?> !important;
                --brand-button-effect: <?php echo $fields['button-effect-color'] ?? 'rgba(0, 0, 0, 0)'; ?> <?php echo $fields['button-effect'] ?? '0px 5px 15px'; ?> !important;
                --brand-button-hover-effect: <?php echo $fields['button-hover-effect-color'] ?? 'rgba(0, 0, 0, 0)'; ?> <?php echo $fields['button-hover-effect'] ?? '0px 5px 15px'; ?> !important;

                /* CTA buttons */
                --brand-callToActionButton1-background: <?php echo $fields['calltoactionbutton1-background'] ?? '#be1749'; ?> !important;
                --brand-callToActionButton1-background-hover: <?php echo $fields['calltoactionbutton1-background-hover'] ?? '#307FE2'; ?> !important;
                --brand-callToActionButton1-shape: <?php echo $fields['calltoactionbutton1-shape'] ?? '35px'; ?> !important;
                --brand-callToActionButton1-padding: <?php echo $fields['calltoactionbutton1-padding'] ?? '.5rem 1rem'; ?> !important;
                --brand-callToActionButton1-text-color: <?php echo $fields['calltoactionbutton1-text-color'] ?? '#fff'; ?> !important;
                --brand-callToActionButton1-text-hover-color: <?php echo $fields['calltoactionbutton1-text-hover-color'] ?? '#fff'; ?> !important;
                --brand-callToActionButton1-effect: <?php echo $fields['calltoactionbutton1-effect-color'] ?? 'rgba(0, 0, 0, 0.35)'; ?> <?php echo $fields['calltoactionbutton1-effect'] ?? '0px 5px 15px'; ?> !important;
                --brand-callToActionButton1-hover-effect: <?php echo $fields['calltoactionbutton1-hover-effect-color'] ?? 'rgba(0, 0, 0, 0.35)'; ?> <?php echo $fields['calltoactionbutton1-effect-hover'] ?? '0px 5px 15px'; ?> !important;

                --brand-callToActionButton2-background: <?php echo $fields['calltoactionbutton2-background'] ?? '#307FE2'; ?> !important;
                --brand-callToActionButton2-background-hover: <?php echo $fields['calltoactionbutton2-background-hover'] ?? '#001871'; ?> !important;
                --brand-callToActionButton2-shape: <?php echo $fields['calltoactionbutton2-shape'] ?? '35px'; ?> !important;
                --brand-callToActionButton2-padding: <?php echo $fields['calltoactionbutton2-padding'] ?? '.5rem 1rem'; ?> !important;
                --brand-callToActionButton2-text-color: <?php echo $fields['calltoactionbutton2-text-color'] ?? '#fff'; ?> !important;
                --brand-callToActionButton2-text-hover-color: <?php echo $fields['calltoactionbutton2-text-hover-color'] ?? '#fff'; ?> !important;
                --brand-callToActionButton2-effect: <?php echo $fields['calltoactionbutton2-effect-color'] ?? 'rgba(0, 0, 0, 0)'; ?> <?php echo $fields['calltoactionbutton2-effect'] ?? '0px 5px 15px'; ?> !important;
                --brand-callToActionButton2-hover-effect: <?php echo $fields['calltoactionbutton2-hover-effect-color'] ?? 'rgba(0, 0, 0, 0.35)'; ?> <?php echo $fields['calltoactionbutton2-effect-hover'] ?? '0px 5px 15px'; ?> !important;

                /* chart colors */
                --brand-chart-primary: <?php echo $fields['chart-primary'] ?? '#036'; ?> !important;
                --brand-chart-secondary: <?php echo $fields['chart-secondary'] ?? '#377dff'; ?> !important;
                --brand-chart-tertiary: <?php echo $fields['chart-tertiary'] ?? '#4caf50'; ?> !important;
                --brand-chart-line: <?php echo $fields['chart-line'] ?? '#001871'; ?> !important;
                --brand-chart-danger: <?php echo $fields['chart-danger'] ?? '#377dff'; ?> !important;

                /* sliders */
                --brand-slider-track-color: <?php echo $fields['slider-track-color'] ?? '#d0d4e5'; ?> !important;
                --brand-slider-thumb-color: <?php echo $fields['slider-thumb-color'] ?? '#001871'; ?> !important;

                /* tabs*/
                --brand-tab-background: <?php echo $fields['tab-background'] ?? '#eee'; ?> !important;
                --brand-tab-inactive-background: <?php echo $fields['tab-inactive-background'] ?? '#ccc'; ?> !important;
                --brand-tab-active-color: <?php echo $fields['tab-active-color'] ?? '#000'; ?> !important;
                --brand-tab-hover-background: <?php echo $fields['tab-hover-background'] ?? '#bbb'; ?> !important;
                --brand-tab-hover-color: <?php echo $fields['tab-hover-color'] ?? '#000'; ?> !important;
                --brand-tab-border-shape: <?php echo $fields['tab-border-shape'] ?? '8px'; ?> !important;
                --brand-tab-border-color: <?php echo $fields['tab-border-color'] ?? '#b8b7b7'; ?> !important;
                --brand-tab-text-color: <?php echo $fields['tab-text-color'] ?? '#000'; ?> !important;
                --brand-tab-font-size: <?php echo $fields['tab-font-size'] ?? '1.1'; ?>rem !important;
                --brand-tab-font-weight: <?php echo $fields['tab-font-weight'] ?? '600'; ?> !important;
            }

            * {
                color: var(--brand-intro-font-color);
            }
        </style>
        <script>
            // brandContent.js

            const brandContent = {
                // Currency symbol used by calculator displays
                currencyCode: '<?php echo $fields['currencyCode'] ?? 'USD'; ?>',
                disclaimerHead: '<?php echo $fields['disclaimerHead'] ?? 'Disclaimer'; ?>',
                disclaimerText: '<?php echo $fields['disclaimerText'] ?? 'Figures and results from these calculators are a general guide only and are not financial or professional advice. Consider getting professional advice before making decisions based on these results.'; ?>',
                // Contact information (applies to all calculators)
                contactAddress: '<?php echo $fields['contactEmail'] ?? 'Optional email address for enquiries here'; ?>',
                contactText: '<?php echo $fields['contactText'] ?? 'Add your call to action text here.'; ?>',
                tab1: '<?php echo $fields['tabLabel1'] ?? 'Calculator'; ?>',
                tab2: '<?php echo $fields['tabLabel2'] ?? 'About this calculator'; ?>',
                tab3: '<?php echo $fields['tabLabel3'] ?? 'Help'; ?>',
                tab4: '<?php echo $fields['tabLabel4'] ?? 'AI Coach'; ?>',
                defaultTab2Text: '<p>This section explains what this calculator does, what inputs it uses, and how to interpret the results.</p>',
                defaultTab3Text: '<p>This section provides guidance on how to use this calculator and what to consider before acting on the results.</p>',
                defaultTab4Text: '<p>Use the AI coach to ask questions about this calculator, your numbers, and how they relate to your business decisions.</p>',
                // Optional override for AI coach disclaimer (HTML allowed)
                defaultAiCoachDisclaimerText: '<?php echo $fields['aicoachdisclaimertext'] ?? ''; ?>',
                // Global toggles for optional sections
                showDisclaimer: <?php echo ($fields['showDisclaimer'] ?? true) ? 'true' : 'false'; ?>,
                showContactAddress: <?php echo ($fields['showContactEmail'] ?? false) ? 'true' : 'false'; ?>,
                showContactText: <?php echo ($fields['showContactText'] ?? false) ? 'true' : 'false'; ?>,
                mobileIconCalc: 'https://smartbizcalcs.com/bizink/embedau/css/images/icon-calc.svg',
                mobileIconInfo: 'https://smartbizcalcs.com/bizink/embedau/css/images/icon-info.svg',
                mobileIconHelp: 'https://smartbizcalcs.com/bizink/embedau/css/images/icon-help.svg',
            };

            // content.js

            // Content for Break-even plus profit calculator

            const aiCoachDisclaimerText = '<?php
                                            if (isset($fields['aicoachdisclaimertext'])) {
                                                echo str_replace('"', '\"', trim(preg_replace('/\s+/', ' ', $fields['aicoachdisclaimertext'])));
                                            } else {
                                                echo "<div class=\"mt-4 pt-3 border-top\"><p class=\"mb-1\"><strong>Disclaimer</strong></p><p class=\"mb-0\">This AI Coach tool helps you create example prompts that you may choose to use with third party artificial intelligence (AI) platforms. It does not provide financial, legal, tax, or other professional advice, and it does not make recommendations about any products or services. Any prompts or examples generated by this tool are for general informational and educational purposes only. They are not tailored to your personal financial situation, objectives, or needs, and they may produce inaccurate, incomplete, biased, or outdated results when used with external AI tools. We do not control, monitor, or verify the content or accuracy of any information generated by third party AI platforms, and we do not endorse or guarantee any results obtained from those platforms. You are solely responsible for how you use any prompts and for all decisions you make based on AI generated content. We are not responsible for the security, privacy, or use of any information you choose to provide to third party AI providers.</p></div>";
                                            }
                                            ?>';

            const content = [{
                groupId: <?php echo $post->ID; ?>,
                CalcName: '<?php echo $post->post_title; ?>',
                showHelpTab: <?php if (isset($fields['showhelptab']) && $fields['showhelptab']): echo "true";
                                else: echo "false";
                                endif; ?>,
                showTabs: <?php if (isset($fields['showtabs']) && $fields['showtabs']): echo "true";
                            else: echo "false";
                            endif; ?>,
                // Optional AI coach tab
                showCoachTab: <?php if (isset($fields['showcoachtab']) && $fields['showcoachtab']): echo "true";
                                else: echo "false";
                                endif; ?>,
                defaultValues: <?php
                    echo "{";
                    if(isset($fields['values'])){
                        foreach($fields['values'] as $key => $value){
                            echo $key.":".$value.",";
                        }
                    }
                    echo "}"; ?>,
                Intro: '<?php echo isset($fields['intro']) ? $fields['intro'] : 'Estimate how many units you need to sell to cover your overheads and achieve a target profit over a set time period.' ?>',
                tab2Text: 'TestTab2Text',
                tab3Text: 'TestTab3Text',
                tab4Text: 'TestTab4Text',
                resultIntro: '',

                singleColumnLayout: <?php if (isset($fields['singlecolumnlayout']) && $fields['singlecolumnlayout']): echo "true";
                                    else: echo "false";
                                    endif; ?>,
                labelsfor: <?php
                    echo "{";
                    if(isset($fields['labelsfor'])){
                        foreach($fields['labelsfor'] as $key => $value){
                            echo $key.":".$value.",";
                        }
                    }
                    echo "}"; ?>,
                labels: <?php
                    echo "{";
                    if(isset($fields['labels'])){
                        foreach($fields['labels'] as $key => $value){
                            echo $key.":".$value.",";
                        }
                    }
                    echo "}"; ?>,
                noCashMessage: 'Enter your available cash to estimate when you could run out of money.',
                noBurnMessage: 'Your income is at least equal to your monthly expenses, so this simple cash burn calculation does not show a cash zero date.',
                zeroDateSummary: "The cash zero date is an estimate of when you could run out of money based on today's available cash and your monthly net burn. To move this date, look for ways to increase income, reduce expenses, or increase available cash by collecting receivables, raising capital or securing funding.",
                noBurnLabel: 'No burn',

                resultsText: {
                    breakEvenSummaryMessages: {
                        missingInputs: 'Enter your overheads, sales price and costs to see the break-even result.',
                        basePrefix: 'Based on these numbers, you would need to sell about ',
                        baseSuffix: ' units in total to cover your overheads.',
                    },
                },
            }, ];

            window.calculatorTabDefaults = {
                tab2Text: content.tab2Text,
                tab3Text: content.tab3Text,
                tab4Text: content.tab4Text
            };
            // window.calculatorCoachDefaults = {};
        </script>
        <?php
        echo $fields['head_code'] ?? '';
        ?>
    </head>

    <body>
        <script>
            window.iframeResizer = {
                license: "GPLv3"
            }
        </script>
        <?php echo $fields['body_code'] ?? $post->post_content; ?>
        <script src="https://smartbizcalcs.com/js/calculators.js"></script>
    </body>

    </html>
    <?php
    $content = ob_get_contents();
    ob_end_clean();
    return $content;
}


function bcl_noAcfResponce()
{
    // No ACF
    $response = new WP_REST_Response(array("message" => "Plugin Missing"), 500);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}

function bcl_passwordreset(WP_REST_Request $request)
{
    $data = json_decode($request->get_body(), true);
    if (empty($data['email'])) {
        $response = new WP_REST_Response(array(
            "message" => "Email parameter missing"
        ), 400);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }
    try {
        retrieve_password($data['email']);
    } catch (Exception $e) {
        // Error
        $response = new WP_REST_Response(array(
            "message" => $e->getMessage()
        ), 400);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }
    $response = new WP_REST_Response(array(
        "message" => "A password reset link has been sent to your email."
    ), 200);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}

function bcl_resetpassword(WP_REST_Request $request)
{
    //$parameters = $request->get_params();
    $data = json_decode($request->get_body(), true);
    if (empty($data)) {
        $response = new WP_REST_Response(array(
            "message" => "Misssing Data Fields",
            "fileds" => ['username', 'token', 'password', 'confirmPassword']
        ), 400);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }
    if (empty($data['username']) || empty($data['token']) || empty($data['password']) || empty($data['confirmPassword'])) {
        $response = new WP_REST_Response(array(
            "message" => "Misssing Data Fields",
            "fileds" => ['username', 'token', 'password', 'confirmPassword']
        ), 400);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }
    $user = check_password_reset_key($data['token'], $data['username']);
    if (is_wp_error($user)) {
        $response = new WP_REST_Response(array(
            "message" => $user->get_error_message(),
        ), 400);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    if ($data['password'] != $data['confirmPassword']) {
        $response = new WP_REST_Response(array(
            "message" => 'Error Password Missmatch',
        ), 400);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    reset_password($user, $data['password']);

    $response = new WP_REST_Response(array(
        "message" => 'Success - Login with your new password',
    ), 200);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}


/**
 * POST /changepassword  { currentPassword, password, confirmPassword }
 * Errors are 400s: the portal signs the user out on a 401 or 403.
 */
function bcl_changepassword(WP_REST_Request $request)
{
    $user     = wp_get_current_user();
    $current  = (string) $request->get_param('currentPassword');
    $password = (string) $request->get_param('password');

    $error = null;
    if ($current === '' || $password === '') {
        $error = 'Enter your current password and a new password.';
    } elseif (!wp_check_password($current, $user->user_pass, $user->ID)) {
        $error = 'Your current password is incorrect.';
    } elseif (strlen($password) < 8) {
        $error = 'Your new password must be at least 8 characters.';
    } elseif ($password !== (string) $request->get_param('confirmPassword')) {
        $error = 'New password and confirmation do not match.';
    }
    if ($error) {
        return bcl_no_cache_response(array("message" => $error), 400);
    }

    wp_set_password($password, $user->ID);
    return bcl_no_cache_response(array("message" => "Password updated"));
}

function bcl_register(WP_REST_Request $request)
{
    $data = json_decode($request->get_body(), true);

    if (!is_array($data)) {
        $response = new WP_REST_Response(array("message" => "Invalid or empty request body"), 400);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    $first_name  = sanitize_text_field($data['first_name'] ?? '');
    $last_name   = sanitize_text_field($data['last_name'] ?? '');
    $firm_name   = sanitize_text_field($data['firm_name'] ?? '');
    $email       = sanitize_email($data['email'] ?? '');
    $password    = $data['password'] ?? '';

    $card_name   = sanitize_text_field($data['card_name'] ?? '');
    $payment_method_id   = sanitize_text_field($data['payment_method_id'] ?? '');
    $plan     = $data['plan'] ?? '';
    $level_id = absint($plan);
    $interval = ($data['interval'] ?? 'month') === 'year' ? 'year' : 'month';
    $currency = strtoupper(sanitize_text_field($data['currency'] ?? ''));

    $missing = array();
    if (empty($first_name))  $missing[] = 'first_name';
    if (empty($last_name))   $missing[] = 'last_name';
    if (empty($email))       $missing[] = 'email';
    if (empty($password))    $missing[] = 'password';

    // A plan means this is a paid signup: card and currency must come with it.
    if ($level_id) {
        if (empty($payment_method_id)) $missing[] = 'payment_method_id';
        if (empty($currency))          $missing[] = 'currency';
    }

    if (!empty($missing)) {
        $response = new WP_REST_Response(array(
            "message" => "Missing required fields: " . implode(', ', $missing),
            "fields"  => $missing
        ), 400);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    if (!is_email($email)) {
        $response = new WP_REST_Response(array(
            "message" => "Invalid email address",
            "fields"  => array('email')
        ), 400);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    if (email_exists($email)) {
        $response = new WP_REST_Response(array("message" => "User already exists"), 409);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    $level = null;
    $price = null;
    if ($level_id) {
        if (empty(bcl_stripe_option('secret_key'))) {
            return bcl_stripe_error_response('Stripe is not configured', 500);
        }
        if (!in_array($currency, bcl_stripe_enabled_currencies(), true)) {
            return bcl_stripe_error_response('Currency not enabled', 400);
        }
        $level = get_post($level_id);
        if (!$level || $level->post_type !== 'bcl_member_level' || $level->post_status !== 'publish') {
            return bcl_stripe_error_response('Invalid plan', 400);
        }
        $price = bcl_member_level_price($level_id, $interval, $currency);
        if ($price === null || $price <= 0) {
            return bcl_stripe_error_response('This plan has no price set for that currency', 400);
        }
    }

    $base_username = sanitize_user(strtolower($first_name . '.' . $last_name), true);
    $username = $base_username;
    $i = 1;
    while (username_exists($username)) {
        $username = $base_username . $i;
        $i++;
    }

    $user_id = wp_create_user($username, $password, $email);

    if (is_wp_error($user_id)) {
        $response = new WP_REST_Response(array("message" => $user_id->get_error_message()), 400);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    wp_update_user(array(
        'ID'         => $user_id,
        'first_name' => $first_name,
        'last_name'  => $last_name,
    ));
    update_user_meta($user_id, 'firm_name', $firm_name);
    update_user_meta($user_id, 'payment_method_id', $payment_method_id);
    update_user_meta($user_id, 'card_name', $card_name);
    update_user_meta($user_id, 'plan', $plan);

    if ($level_id) {
        $error = bcl_register_process_payment($user_id, $level_id, $interval, $currency, $price, $payment_method_id);
        if (is_wp_error($error)) {
            require_once ABSPATH . 'wp-admin/includes/user.php';
            wp_delete_user($user_id);

            $response = new WP_REST_Response(array("message" => $error->get_error_message()), 402);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }
    }

    $response = new WP_REST_Response(array(
        "message" => "User created successfully",
        "user_id" => $user_id
    ), 201);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}

/**
 * Create the Stripe customer for a newly-registered member, attach their
 * card, and start the subscription for the plan they signed up for.
 *
 * @return true|WP_Error True on success; WP_Error (and nothing charged) on
 *                        any failure, so the caller can roll the signup back.
 */
function bcl_register_process_payment($user_id, $level_id, $interval, $currency, $price, $payment_method_id)
{
    $customer_id = bcl_stripe_get_or_create_customer($user_id);
    if (is_wp_error($customer_id)) {
        return $customer_id;
    }

    $product_id = bcl_stripe_product_id_for_level($level_id);
    if (is_wp_error($product_id)) {
        return $product_id;
    }

    $attached = bcl_stripe_request('POST', 'payment_methods/' . $payment_method_id . '/attach', array(
        'customer' => $customer_id,
    ));
    if (is_wp_error($attached)) {
        return $attached;
    }

    $updated_customer = bcl_stripe_request('POST', 'customers/' . $customer_id, array(
        'invoice_settings' => array('default_payment_method' => $payment_method_id),
    ));
    if (is_wp_error($updated_customer)) {
        return $updated_customer;
    }

    $params = array(
        'customer'                => $customer_id,
        'default_payment_method'  => $payment_method_id,
        'items'                   => array(
            array(
                'price_data' => array(
                    'currency'    => strtolower($currency),
                    'unit_amount' => (int) round($price * 100),
                    'recurring'   => array('interval' => $interval),
                    'product'     => $product_id,
                ),
            ),
        ),
        'metadata'                => array(
            'wp_user_id'      => $user_id,
            'member_level_id' => $level_id,
        ),
        'expand'                  => array('default_payment_method', 'latest_invoice.payment_intent'),
    );

    $upfront_price = bcl_member_level_price($level_id, $interval, $currency, true);
    if ($upfront_price !== null && $upfront_price > 0) {
        $params['add_invoice_items'] = array(
            array(
                'price_data' => array(
                    'currency'    => strtolower($currency),
                    'unit_amount' => (int) round($upfront_price * 100),
                    'product'     => $product_id,
                ),
            ),
        );
    }

    $subscription = bcl_stripe_request('POST', 'subscriptions', $params);
    if (is_wp_error($subscription)) {
        return $subscription;
    }

    bcl_stripe_store_subscription($user_id, $subscription);

    return true;
}

function bcl_content(WP_REST_Request $request)
{
    $response = new WP_REST_Response(array(), 200);

    // Set headers.
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);

    return $response;
}

function bcl_content_regions(WP_REST_Request $request)
{
    //$parameters = $request->get_params();

    $term_query = new WP_Term_Query(array(
        'taxonomy' => 'region',
        'orderby'                => 'name',
        'order'                  => 'ASC',
        'child_of'               => 0,
        'parent' => 0,
        'fields'                 => 'all',
        'hide_empty'             => true,
    ));

    if (is_wp_error($term_query)) {
        $response = new WP_REST_Response($term_query->get_error_messages, 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    $response = new WP_REST_Response(array_values($term_query->terms ?? []), 200);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}

/**
 * Default Bootstrap icon for a topic with no icon selected.
 */
const BCL_TOPIC_DEFAULT_ICON = 'bi-tag';

/**
 * Returns the Bootstrap icon class (e.g. "bi-briefcase") set on a bcl_topic term,
 * falling back to BCL_TOPIC_DEFAULT_ICON. Reads term meta directly (saved by the
 * ACF "Topic Icon" field) so it works without ACF and uses the primed meta cache.
 */
function bcl_topic_icon($term_id)
{
    $icon = get_term_meta((int) $term_id, 'icon', true);
    return (is_string($icon) && $icon !== '') ? $icon : BCL_TOPIC_DEFAULT_ICON;
}

function bcl_content_topics(WP_REST_Request $request)
{
    // $parameters = $request->get_params();

    $term_query = new WP_Term_Query(array(
        'taxonomy' => 'bcl_topic',
        'orderby'                => 'name',
        'order'                  => 'ASC',
        'child_of'               => 0,
        'parent' => 0,
        'fields'                 => 'all',
        'hide_empty'             => true,
    ));

    if (is_wp_error($term_query)) {
        $response = new WP_REST_Response($term_query->get_error_messages, 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    $terms = array_map(function ($term) {
        $term->icon = bcl_topic_icon($term->term_id);
        return $term;
    }, array_values($term_query->terms ?? []));

    $response = new WP_REST_Response($terms, 200);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}

function bcl_content_item_all(WP_REST_Request $request)
{
    $parameters = $request->get_params();

    $args = array(
        'posts_per_page' => empty($parameters['per_page']) ? 20 : max(1, min(100, (int) $parameters['per_page'])),
        'paged' => empty($parameters['page']) ? 1 : max(1, (int) $parameters['page']),
        'post_type' => empty($parameters['content_type']) ? ['bcl_article', 'bcl_ebook', 'bcl_calculator', 'bcl_tool', 'bcl_pdf', 'bcl_excel', 'bcl_checklist', 'bcl_plan', 'bcl_health_check', 'bcl_industry_profile', 'bcl_playbook', 'bcl_template'] : $parameters['content_type'],
        // Newest first by default (used by the dashboard "Recently added" list);
        // featured/search below override this.
        'orderby' => 'date',
        'order' => 'DESC'
    );

    if (isset($parameters['featured']) && $parameters['featured'] == true) {
        $args['meta_key'] = 'featured';
        $args['meta_value'] = true;
        $args['orderby'] = 'meta_value';
        $args['order'] = 'DESC';
    }
    if (!empty($parameters['search'])) {
        $args['s'] = $parameters['search'];
        $args['orderby'] = 'relevance';
    }
    if (!empty($parameters['topics'])) {
        //tax_query 'relation' => 'OR',
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'bcl_topic',
                'field' => 'slug',
                'terms' => $parameters['topics'],
                'operator' => 'IN'
            )
        );
    }
    // Explicit ordering (used by the member Library page sort control).
    // 'relevance' needs a search term; without one the defaults above stand.
    $orderby = isset($parameters['orderby']) ? $parameters['orderby'] : '';
    if (in_array($orderby, ['title', 'date', 'modified', 'type'], true)) {
        $order = (isset($parameters['order']) && strtoupper($parameters['order']) === 'DESC') ? 'DESC' : 'ASC';
        // Secondary sort on title keeps ties (e.g. same content type) alphabetical.
        $args['orderby'] = $orderby === 'title'
            ? ['title' => $order]
            : [$orderby => $order, 'title' => 'ASC'];
        unset($args['order']);
    } elseif ($orderby === 'relevance' && !empty($parameters['search'])) {
        $args['orderby'] = 'relevance';
    }

    if (function_exists('get_fields')) {
        $the_query = new WP_Query($args);

        $postData = [];
        if ($the_query->have_posts()) {
            while ($the_query->have_posts()) {
                $the_query->the_post();
                global $post;
                $fields = get_fields($post->ID);
                $d = array(
                    "id" => $post->ID,
                    "title" => $post->post_title,
                    "content" => $post->post_content,
                    "excerpt" => $post->post_excerpt,
                    "published_date" => $post->post_date,
                    "meta" => array(
                        "content_type" => $post->post_type
                    )
                );
                if (isset($fields['read_time'])) {
                    $d['meta']['read_time'] = $fields['read_time'];
                } else {
                    $d['meta']['read_time'] = 0;
                }
                if (isset($fields['download_links'])) {
                    $d['meta']['download_links'] = $fields['download_links'];
                } else {
                    $d['meta']['download_links'] = [];
                }
                $d['meta']['allow_branding'] = !empty($fields['allow_branding']);
                array_push($postData, $d);
            }
        }
        wp_reset_postdata();
        $response = new WP_REST_Response($postData, 200);

        $response->set_headers([
            'Cache-Control' => 'must-revalidate, no-cache, no-store, private',
            'x-wp-total' => (int) $the_query->found_posts,
            'x-wp-totalpages' => max(1, (int) $the_query->max_num_pages),
        ]);

        return $response;
    } else {
        bcl_noAcfResponce();
    }
}

function bcl_request_origin_host()
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
    $host = parse_url($origin, PHP_URL_HOST);
    return $host ? bcl_normalize_domain($host) : '';
}

function bcl_is_embed_domain_allowed($username)
{
    $username = sanitize_user($username, true);
    if (empty($username) || !function_exists('get_fields')) {
        return true;
    }

    $user = get_user_by('login', $username);
    if (!$user) {
        return true;
    }

    $domains = bcl_getuser_domains($user->ID);

    // No domains registered for this content -> unrestricted.
    if (empty($domains)) {
        return true;
    }

    $host = bcl_request_origin_host();

    // Local/dev testing is always allowed.
    if (empty($host) || in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
        return true;
    }

    if (in_array($host, $domains)) {
        return true;
    }

    return false;
}

function bcl_content_embed(WP_REST_Request $request)
{
    $parameters = $request->get_params();
    $parameters['id'] = filter_var($parameters['id'], FILTER_SANITIZE_NUMBER_INT, FILTER_NULL_ON_FAILURE);
    $parameters['comp'] = htmlspecialchars($parameters['comp']);
    if (empty($parameters['id'])) {
        $response = new WP_REST_Response(array(), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }
    if (empty($parameters['comp'])) {
        $response = new WP_REST_Response(array(), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    if (function_exists('get_fields')) {
        $post = get_post($parameters['id']);
        if (!$post) {
            $response = new WP_REST_Response(array(), 404);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }
        // get_fields() returns false when the post has no ACF data; keep it an
        // array so array_merge() below can't fatal (HTTP 500).
        $fields = get_fields($post->ID);
        $fields = is_array($fields) ? $fields : array();
        $user = get_user_by('login', $parameters['comp']);
        if ($user == false || !bcl_user_can_view_content($post->ID, $user->ID)) {
            // User not found, or their member level/brand can't see this content.
            $response = new WP_REST_Response(array(), 404);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }
        $user_settings = bcl_get_user_content_settings($user->ID, $post->ID);
        $calculator_fields = array_merge($fields, $user_settings);

        if (!bcl_is_embed_domain_allowed($parameters['comp'] ?? '')) {
            $content = "";
            ob_start();
    ?>
            <!doctype html>
            <html>

            <head>
                <meta charset="utf-8">
                <meta name="viewport" content="width=device-width, initial-scale=1">
                <title><?php echo $post->post_title; ?></title>
                <script async src="https://portal.bizinkonline.com/resizer.js"></script>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
                <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css2?family=Poppins:wght@100;200;300;400;500;600;700;800;900&display=swap" />
                <link rel="stylesheet" type="text/css" href="https://smartbizcalcs.com/css/style.css" />
                <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
                <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
            </head>

            <body>
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Domain Not Allowed</h5>
                        <p>Caculator not allowed on this website.</p>
                    </div>
                </div>
                <script>
                    window.iframeResizer = {
                        license: "GPLv3"
                    }
                </script>
            </body>

            </html>
<?php
            $content = ob_get_contents();
            ob_end_clean();

            $response = new WP_REST_Response(array(
                "title" => $post->post_title,
                "content" => $content,
            ), 200);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }

        $response = new WP_REST_Response(array(
            "title" => $post->post_title,
            "content" => bcl_calculator_code($post, $calculator_fields),
        ), 200);

        // Set headers.
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);

        return $response;
    } else {
        bcl_noAcfResponce();
    }
}

function bcl_get_user_content_settings($user_id, $content_id)
{
    if (empty($user_id) || empty($content_id)) {
        return array();
    }

    $prefix = 'content_settings_' . $content_id . '_';
    $prefix_len = strlen($prefix);

    $settings = array(
        'currencyCode' => 'NZD',
        'labels' => [],
        'values' => [],
        'labelsfor' => []
    );
    if (function_exists('get_fields')) {
        $fields = get_fields($content_id);
        $settings['labels'] = $fields['labels'] ?? [];
        $settings['values'] = $fields['values'] ?? [];
        $settings['labelsfor'] = $fields['labelsfor'] ?? [];

        $testData = [];
        if($fields['labels']){
            foreach( $fields['labels'] as $row ) {
                $testData[$row['label_id']] = $row['label_text'];
            }
        }

        $settigns['test'] = $testData;

    }

    foreach (get_user_meta($user_id) as $meta_key => $meta_value) {
        if (strncmp($meta_key, $prefix, $prefix_len) === 0) {
            $field_name = substr($meta_key, $prefix_len);
            $settings[$field_name] = maybe_unserialize($meta_value[0]);
        }
    }

    return $settings;
}

function bcl_content_item(WP_REST_Request $request)
{
    $parameters = $request->get_params();
    $parameters['id'] = filter_var($parameters['id'], FILTER_SANITIZE_NUMBER_INT, FILTER_NULL_ON_FAILURE);
    if (empty($parameters['id'])) {
        $response = new WP_REST_Response(array(), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }
    if (function_exists('get_fields')) {
        $post = get_post($parameters['id']);
        if (!$post || !bcl_user_can_view_content($post->ID)) {
            $response = new WP_REST_Response(array(), 404);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }
        // get_fields() returns false when the post has no ACF data; keep it an
        // array so array_merge() below can't fatal (HTTP 500).
        $fields = get_fields($post->ID);
        $fields = is_array($fields) ? $fields : array();
        $user_id = get_current_user_id();
        $domains = bcl_getuser_domains($user_id);

        // Per-user, per-content overrides (not managed via ACF; stored as user meta
        // keyed 'content_settings_{content_id}_{field_name}'). Anything not set here
        // falls back to the content's own $fields.
        $user_settings = bcl_get_user_content_settings($user_id, $post->ID);
        $calculator_fields = array_merge($fields, $user_settings);

        $data = array(
            "id" => $post->ID,
            "title" => $post->post_title,
            "content" => bcl_calculator_code($post, $calculator_fields),
            "excerpt" => $post->post_excerpt,
            "published_date" => $post->post_date,
            "modified_date" => $post->post_modified,
            "user_settings" => $user_settings,
            "meta" => array(
                "content_type" => $post->post_type,
                "allowed_domains" => $domains ?? [],
            )
        );
        $topics = wp_get_post_terms($post->ID, 'bcl_topic');
        $data['meta']['topics'] = is_wp_error($topics) ? [] : array_map(function ($t) {
            return array('slug' => $t->slug, 'name' => $t->name, 'icon' => bcl_topic_icon($t->term_id));
        }, $topics);
        if (isset($fields['enable_whats_inside_items']) && ($fields['enable_whats_inside_items'] == true || $fields['enable_whats_inside_items'] == 'yes')) {
            if ($fields['whats_inside']) {
                $data['meta']['whats_inside'] = $fields['whats_inside'];
            }
        }
        if (isset($fields['read_time'])) {
            $data['meta']['read_time'] = $fields['read_time'];
        } else {
            $data['meta']['read_time'] = 0;
        }
        if (isset($fields['download_links'])) {
            $data['meta']['download_links'] = $fields['download_links'];
        } else {
            $data['meta']['download_links'] = [];
        }
        if (isset($fields['file_download'])) {
            $data['meta']['file_download'] = $fields['file_download'];
        }
        if (isset($fields['allow_branding'])) {
            $data['meta']['allow_branding'] = $fields['allow_branding'];
        } else {
            $data['meta']['allow_branding'] = false;
        }

        $response = new WP_REST_Response($data, 200);

        // Set headers.
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);

        return $response;
    } else {
        bcl_noAcfResponce();
    }
}

function bcl_update_address_fields(array $address, string $field_prefix, $user)
{
    foreach (array('line_1', 'line_2', 'city', 'state', 'postal_code', 'country') as $key) {
        if (isset($address[$key])) {
            update_field($field_prefix . '_' . $key, sanitize_text_field($address[$key]), 'user_' . $user);
        }
    }
}

function bcl_get_address_fields(array $fields, string $group_name)
{
    return array(
        "line_1" => $fields[$group_name]['line_1'] ?? "",
        "line_2" => $fields[$group_name]['line_2'] ?? "",
        "city" => $fields[$group_name]['city'] ?? "",
        "state" => $fields[$group_name]['state'] ?? "",
        "postal_code" => $fields[$group_name]['postal_code'] ?? "",
        "country" => $fields[$group_name]['country'] ?? "",
    );
}

/**
 * Save the name and email from the Profile page. WordPress emails the old
 * address when the email changes.
 *
 * @return int|true|WP_Error
 */
function bcl_update_account_details($user_id, array $data)
{
    $update = array();
    if (isset($data['first_name']) || isset($data['last_name'])) {
        $user  = get_userdata($user_id);
        $first = sanitize_text_field($data['first_name'] ?? $user->first_name);
        $last  = sanitize_text_field($data['last_name'] ?? $user->last_name);
        $name  = trim("$first $last");
        if ($name === '') {
            return new WP_Error('bcl_name', 'Enter your name.');
        }
        $update += array('first_name' => $first, 'last_name' => $last, 'display_name' => $name);
    }
    if (isset($data['email'])) {
        $email = sanitize_email($data['email']);
        if (!is_email($email)) {
            return new WP_Error('bcl_email', 'Enter a valid email address.');
        }
        $owner = email_exists($email);
        if ($owner && (int) $owner !== (int) $user_id) {
            return new WP_Error('bcl_email', 'That email address is already in use.');
        }
        $update['user_email'] = $email;
    }
    return $update ? wp_update_user(array('ID' => $user_id) + $update) : true;
}

/**
 * A member's firm name: from their brand kit, else from signup.
 */
function bcl_user_firm_name($user_id)
{
    $name = get_user_meta($user_id, 'brand_kit_brand_name', true) ?: get_user_meta($user_id, 'firm_name', true);
    return html_entity_decode((string) $name, ENT_QUOTES, 'UTF-8');
}

function bcl_firm(WP_REST_Request $request)
{
    $user = get_current_user_id();
    if (!$user) {
        $response = new WP_REST_Response(array("message" => "User Not Found"), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    if (!function_exists('get_fields')) {
        return bcl_noAcfResponce();
    }

    if ($request->get_method() === 'PATCH') {
        if (!function_exists('update_field')) {
            return bcl_noAcfResponce();
        }

        $data = json_decode($request->get_body(), true);
        if (!is_array($data)) {
            $response = new WP_REST_Response(array("message" => "Invalid or empty request body"), 400);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }

        $error = bcl_update_account_details($user, $data);
        if (is_wp_error($error)) {
            return bcl_no_cache_response(array("message" => $error->get_error_message()), 400);
        }

        if (isset($data['firm_name'])) {
            update_field('brand_kit_brand_name', htmlspecialchars($data['firm_name'], ENT_QUOTES), 'user_' . $user);
        }
        if (isset($data['website'])) {
            update_field('brand_kit_website', filter_var($data['website'], FILTER_SANITIZE_URL, FILTER_NULL_ON_FAILURE), 'user_' . $user);
        }
        if (isset($data['primary_color'])) {
            update_field('brand_kit_primary_color', htmlspecialchars($data['primary_color'], ENT_QUOTES), 'user_' . $user);
        }
        if (isset($data['accent_color'])) {
            update_field('brand_kit_accent_color', htmlspecialchars($data['accent_color'], ENT_QUOTES), 'user_' . $user);
        }

        if (is_array($data['address'] ?? null)) {
            bcl_update_address_fields($data['address'], 'firm_address', $user);
        }
        if (is_array($data['billing_address'] ?? null)) {
            bcl_update_address_fields($data['billing_address'], 'billing_address', $user);
        }
    }

    $fields = get_fields('user_' . $user);
    $account = get_userdata($user);
    $response = new WP_REST_Response(array(
        "first_name" => $account->first_name,
        "last_name" => $account->last_name,
        "name" => $account->display_name,
        "email" => $account->user_email,
        "firm_name" => bcl_user_firm_name($user),
        "plan" => "Test Plan",
        "next_billing_date" => "N/A",
        "card_last4" => "N/A",
        "logo_url" => $fields['brand_kit']['brand_logo'] ?? null,
        "website" => $fields['brand_kit']['website'] ?? "",
        "primary_color" => $fields['brand_kit']['primary_color'] ?? "#1F4E79",
        "accent_color" =>  $fields['brand_kit']['accent_color'] ?? "#2E75B6",
        "address" => bcl_get_address_fields($fields, 'firm_address'),
        "billing_address" => bcl_get_address_fields($fields, 'billing_address'),
    ), 200);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}

function bcl_firm_subscription(WP_REST_Request $request)
{
    $user_id = get_current_user_id();
    if (!$user_id) {
        return bcl_stripe_error_response('User Not Found', 404);
    }

    $method = $request->get_method();

    // POST/PATCH — update the payment method used for this member's subscription.
    // The PaymentMethod is created client-side via Stripe.js/Elements using the
    // publishable key from /bcl/v1/stripe-config; only its ID is sent here.
    if ($method === 'POST' || $method === 'PATCH' || $method === 'PUT') {
        $data = json_decode($request->get_body(), true);
        $payment_method_id = sanitize_text_field($data['payment_method_id'] ?? '');

        if (empty($payment_method_id)) {
            return bcl_stripe_error_response('Missing required field: payment_method_id', 400);
        }

        $customer_id = get_user_meta($user_id, 'bcl_stripe_customer_id', true);
        if (empty($customer_id)) {
            return bcl_stripe_error_response('No Stripe customer found for this user', 404);
        }

        $attached = bcl_stripe_request('POST', 'payment_methods/' . $payment_method_id . '/attach', array(
            'customer' => $customer_id,
        ));
        if (is_wp_error($attached)) {
            return bcl_stripe_error_response($attached->get_error_message(), 402);
        }

        $updated_customer = bcl_stripe_request('POST', 'customers/' . $customer_id, array(
            'invoice_settings' => array('default_payment_method' => $payment_method_id),
        ));
        if (is_wp_error($updated_customer)) {
            return bcl_stripe_error_response($updated_customer->get_error_message(), 502);
        }

        $subscription_id = get_user_meta($user_id, 'bcl_stripe_subscription_id', true);
        if (!empty($subscription_id)) {
            bcl_stripe_request('POST', 'subscriptions/' . $subscription_id, array(
                'default_payment_method' => $payment_method_id,
            ));
        }

        if (!empty($attached['card'])) {
            bcl_stripe_store_card($user_id, $attached['card']);
        }
    }

    // Refresh from Stripe so this always reflects the true state, even if a
    // webhook was missed.
    $subscription_id = get_user_meta($user_id, 'bcl_stripe_subscription_id', true);
    if (!empty($subscription_id) && !empty(bcl_stripe_option('secret_key'))) {
        bcl_stripe_sync_subscription($user_id, $subscription_id);
    }

    $level_id   = (int) get_user_meta($user_id, 'bcl_stripe_member_level_id', true);
    $period_end = (int) get_user_meta($user_id, 'bcl_stripe_current_period_end', true);
    $exp_month  = get_user_meta($user_id, 'bcl_stripe_card_exp_month', true);
    $exp_year   = get_user_meta($user_id, 'bcl_stripe_card_exp_year', true);
    $amount     = get_user_meta($user_id, 'bcl_stripe_price_amount', true);
    $trial_end  = (int) get_user_meta($user_id, 'bcl_stripe_trial_end', true);

    $response = new WP_REST_Response(array(
        "has_subscription"     => !empty($subscription_id),
        "status"               => get_user_meta($user_id, 'bcl_stripe_subscription_status', true) ?: null,
        "member_level_id"      => $level_id ?: null,
        "member_level_name"    => $level_id ? get_the_title($level_id) : null,
        "brand"                => bcl_member_level_brand($level_id),
        "billing_interval"     => get_user_meta($user_id, 'bcl_stripe_billing_interval', true) ?: null,
        "currency"             => get_user_meta($user_id, 'bcl_stripe_currency', true) ?: null,
        "amount"               => $amount !== '' ? (int) $amount : null,
        "trial_end"            => $trial_end ?: null,
        "current_period_end"   => $period_end ?: null,
        "cancel_at_period_end" => (bool) get_user_meta($user_id, 'bcl_stripe_cancel_at_period_end', true),
        "card" => array(
            "brand"     => get_user_meta($user_id, 'bcl_stripe_card_brand', true) ?: null,
            "last4"     => get_user_meta($user_id, 'bcl_stripe_card_last4', true) ?: null,
            "exp_month" => $exp_month !== '' ? (int) $exp_month : null,
            "exp_year"  => $exp_year !== '' ? (int) $exp_year : null,
        ),
    ), 200);

    // Set headers.
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);

    return $response;
}

/**
 * GET — the current member's Stripe invoices, newest first. Paginate by
 * passing the last returned invoice id as `starting_after`.
 */
function bcl_firm_invoices(WP_REST_Request $request)
{
    $user_id = get_current_user_id();
    if (!$user_id) {
        return bcl_stripe_error_response('User Not Found', 404);
    }

    $customer_id = get_user_meta($user_id, 'bcl_stripe_customer_id', true);
    if (empty($customer_id) || empty(bcl_stripe_option('secret_key'))) {
        $response = new WP_REST_Response(array('invoices' => array(), 'has_more' => false), 200);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    $params = array(
        'customer' => $customer_id,
        'limit'    => min(max(absint($request->get_param('limit')) ?: 12, 1), 100),
    );
    $starting_after = sanitize_text_field($request->get_param('starting_after') ?? '');
    if ($starting_after !== '') {
        $params['starting_after'] = $starting_after;
    }

    $result = bcl_stripe_request('GET', 'invoices', $params);
    if (is_wp_error($result)) {
        return bcl_stripe_error_response($result->get_error_message(), 502);
    }

    $invoices = array();
    foreach ($result['data'] ?? array() as $invoice) {
        // Drafts aren't finalised yet, so they aren't real invoices to the member.
        if (($invoice['status'] ?? '') === 'draft') {
            continue;
        }
        $line = $invoice['lines']['data'][0] ?? array();
        $invoices[] = array(
            'id'                 => $invoice['id'],
            'number'             => $invoice['number'] ?? null,
            'status'             => $invoice['status'] ?? null,
            'created'            => (int) ($invoice['created'] ?? 0),
            'due_date'           => !empty($invoice['due_date']) ? (int) $invoice['due_date'] : null,
            'period_start'       => !empty($line['period']['start']) ? (int) $line['period']['start'] : null,
            'period_end'         => !empty($line['period']['end']) ? (int) $line['period']['end'] : null,
            'description'        => $invoice['description'] ?? ($line['description'] ?? null),
            'currency'           => strtoupper($invoice['currency'] ?? ''),
            'total'              => (int) ($invoice['total'] ?? 0),
            'amount_paid'        => (int) ($invoice['amount_paid'] ?? 0),
            'amount_due'         => (int) ($invoice['amount_due'] ?? 0),
            'hosted_invoice_url' => $invoice['hosted_invoice_url'] ?? null,
            'invoice_pdf'        => $invoice['invoice_pdf'] ?? null,
        );
    }

    $data_list = $result['data'] ?? array();
    $last      = end($data_list);

    $response = new WP_REST_Response(array(
        'invoices' => $invoices,
        'has_more' => !empty($result['has_more']),
        // Cursor is the last Stripe invoice fetched (drafts included), so paging never skips any.
        'next_cursor' => !empty($result['has_more']) && $last ? $last['id'] : null,
    ), 200);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}

function bcl_firm_team(WP_REST_Request $request)
{
    $response = new WP_REST_Response(array(), 200);

    // Set headers.
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);

    return $response;
}

function bcl_firm_stats(WP_REST_Request $request)
{
    global $wpdb;

    $content_types = array('bcl_article', 'bcl_ebook', 'bcl_calculator', 'bcl_tool', 'bcl_pdf', 'bcl_excel', 'bcl_checklist', 'bcl_plan', 'bcl_health_check', 'bcl_industry_profile', 'bcl_playbook', 'bcl_template');

    // New content = items of the tracked types published so far this calendar month.
    $new_content_query = new WP_Query(array(
        'post_type'      => $content_types,
        'post_status'    => 'publish',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'date_query'     => array(
            array(
                'year'  => (int) current_time('Y'),
                'month' => (int) current_time('n'),
            ),
        ),
    ));
    $new_content = $new_content_query->found_posts;

    // Active embeds = distinct content items with at least one embed event recorded for this user.
    $active_embeds = 0;
    $downloads_ytd = 0;
    $manual_requests = 0;
    $user = wp_get_current_user();
    if ($user && $user->exists()) {
        $table = $wpdb->prefix . 'bcl_analytics';
        $active_embeds = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT content_id) FROM $table WHERE username = %s AND source = 'embed'",
            $user->user_login
        ));
        $downloads_ytd = bcl_member_downloads_ytd($user->user_login);
        $manual_requests = (int) count_user_posts($user->ID, 'bcl_request');
    }

    $response = new WP_REST_Response(array(
        "new_content" => (int) $new_content,
        "downloads_ytd" => $downloads_ytd,
        "active_embeds" => $active_embeds,
        "manual_requests" => $manual_requests
    ), 200);

    // Set headers.
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);

    return $response;
}

function bcl_branded_assets(WP_REST_Request $request)
{
    $response = new WP_REST_Response(array(), 200);

    // Set headers.
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);

    return $response;
}

function bcl_branded_assets_generate(WP_REST_Request $request)
{
    $parameters = $request->get_url_params();
    if (empty($parameters['id'])) {
        $response = new WP_REST_Response(array(), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }
    $post = get_post($parameters['id']);

    $response = new WP_REST_Response(array(), 200);

    // Set headers.
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);

    return $response;
}

function bcl_firm_brand_logo(WP_REST_Request $request)
{
    $user = get_current_user_id();
    if ($user) {
        if (function_exists('get_fields') && function_exists('update_field')) {
            if ($request->get_method() == 'POST') {
                $files = $request->get_file_params();
                $file_key = isset($files['logo']) ? 'logo' : (isset($files['file']) ? 'file' : array_key_first($files ?? []));
                if (empty($file_key) || empty($files[$file_key]['tmp_name']) || !empty($files[$file_key]['error'])) {
                    $response = new WP_REST_Response(array("message" => "No File Uploaded"), 400);
                    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
                    return $response;
                }
                $file = $files[$file_key];

                // Check the file is genuinely an image and of an allowed type.
                $allowed_mimes = array(
                    'jpg|jpeg|jpe' => 'image/jpeg',
                    'png'          => 'image/png',
                    'gif'          => 'image/gif',
                    'webp'         => 'image/webp',
                );
                $image_info = @getimagesize($file['tmp_name']);
                $filetype = wp_check_filetype_and_ext($file['tmp_name'], $file['name'], $allowed_mimes);
                if ($image_info === false || empty($filetype['type']) || !in_array($filetype['type'], $allowed_mimes, true)) {
                    $response = new WP_REST_Response(array("message" => "File Must Be An Image (JPG, PNG, GIF or WEBP)"), 415);
                    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
                    return $response;
                }

                require_once ABSPATH . 'wp-admin/includes/file.php';
                require_once ABSPATH . 'wp-admin/includes/image.php';
                require_once ABSPATH . 'wp-admin/includes/media.php';

                $attachment_id = media_handle_sideload($file, 0, null, array('mimes' => $allowed_mimes, 'test_form' => false));
                if (is_wp_error($attachment_id)) {
                    $response = new WP_REST_Response(array("message" => $attachment_id->get_error_message()), 500);
                    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
                    return $response;
                }

                update_field('brand_kit_brand_logo', $attachment_id, 'user_' . $user); // Brand Logo
            }
            $fields = get_fields('user_' . $user);
            $response = new WP_REST_Response(array(
                "logo_url" => $fields['brand_kit']['brand_logo'] ?? null
            ), 200);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        } else {
            bcl_noAcfResponce();
        }
    } else {
        $response = new WP_REST_Response(array("message" => "User Not Found"), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }
}

function bcl_firm_brand(WP_REST_Request $request)
{
    $user = get_current_user_id();
    if ($user) {
        $method = $request->get_method();
        if ($method == 'POST' || $method == 'PUT' || $method == 'PATCH') {
            if (function_exists('get_fields') && function_exists('update_field')) {
                $data = json_decode($request->get_body(), true);
                $data['firm_name'] = htmlspecialchars($data['firm_name'], ENT_QUOTES);
                $data['primary_color'] = htmlspecialchars($data['primary_color'], ENT_QUOTES);
                $data['accent_color'] = htmlspecialchars($data['accent_color'], ENT_QUOTES);
                $data['website'] = filter_var($data['website'], FILTER_SANITIZE_URL, FILTER_NULL_ON_FAILURE);
                update_field('brand_kit_brand_name', $data['firm_name'], 'user_' . $user); // Brand Name
                update_field('brand_kit_primary_color', $data['primary_color'], 'user_' . $user); // primary_color
                update_field('brand_kit_accent_color', $data['accent_color'], 'user_' . $user); // accent_color
                update_field('brand_kit_website', $data['website'], 'user_' . $user); // website
                $fields = get_fields('user_' . $user);
                $response = new WP_REST_Response(array(
                    "firm_name" => bcl_user_firm_name($user),
                    "logo_url" => $fields['brand_kit']['brand_logo'],
                    "website" => $fields['brand_kit']['website'],
                    "primary_color" => $fields['brand_kit']['primary_color'],
                    "accent_color" =>  $fields['brand_kit']['accent_color']
                ), 200);
                $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
                return $response;
            } else {
                bcl_noAcfResponce();
            }
        } else {
            if (function_exists('get_fields')) {
                $fields = get_fields('user_' . $user);
                $response = new WP_REST_Response(array(
                    "firm_name" => bcl_user_firm_name($user),
                    "logo_url" => $fields['brand_kit']['brand_logo'],
                    "website" => $fields['brand_kit']['website'],
                    "primary_color" => $fields['brand_kit']['primary_color'],
                    "accent_color" =>  $fields['brand_kit']['accent_color']
                ), 200);
                $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
                return $response;
            } else {
                bcl_noAcfResponce();
            }
        }
    } else {
        $response = new WP_REST_Response(array("message" => "User Not Found"), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }
}

function bcl_analytics_parse_timestamp($raw)
{
    if (!empty($raw)) {
        // Accept unix timestamps (seconds or milliseconds) or any strtotime-parseable string.
        if (is_numeric($raw)) {
            $unix = (int) $raw;
            if ($unix > 9999999999) { // milliseconds
                $unix = (int) ($unix / 1000);
            }
            return gmdate('Y-m-d H:i:s', $unix);
        }
        $unix = strtotime($raw);
        if ($unix !== false) {
            return gmdate('Y-m-d H:i:s', $unix);
        }
    }
    return current_time('mysql', true);
}

function bcl_analytics(WP_REST_Request $request)
{
    $parameters = $request->get_url_params();
    $content_id = absint($parameters['id'] ?? 0);
    if (empty($content_id)) {
        $response = new WP_REST_Response(array(), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    global $wpdb;
    $table = $wpdb->prefix . 'bcl_analytics';

    if ($request->get_method() === 'POST') {
        $data = json_decode($request->get_body(), true);
        if (!is_array($data)) {
            $response = new WP_REST_Response(array("message" => "Invalid or empty request body"), 400);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }

        $event = sanitize_text_field($data['event'] ?? '');
        if (empty($event)) {
            $response = new WP_REST_Response(array("message" => "Missing required field: event"), 400);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }

        $page_url = esc_url_raw($data['pageUrl'] ?? '');
        $time     = bcl_analytics_parse_timestamp($data['timestamp'] ?? '');
        $duration = is_numeric($data['durationSeconds'] ?? null) ? round((float) $data['durationSeconds'], 2) : null;

        // `comp` is the username of the account the content is embedded with.
        $username = sanitize_user($data['comp'] ?? '', true);

        $wpdb->insert($table, array(
            'content_id'        => $content_id,
            'event'             => substr($event, 0, 50),
            'page_url'          => substr($page_url, 0, 255),
            'duration_seconds'  => $duration,
            'username'          => substr($username, 0, 60),
            'time'              => $time,
        ), array('%d', '%s', '%s', '%f', '%s', '%s'));

        $response = new WP_REST_Response(array("message" => "Event recorded"), 201);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    // GET — sum up recorded embed events by type for this content ID, optionally scoped to one user via `comp`.
    // Portal activity (source 'portal') is reported separately in content-reports.php.
    $query_params = $request->get_params();
    $filter_username = sanitize_user($query_params['comp'] ?? '', true);

    $where = "content_id = %d AND source = 'embed'";
    $args  = array($content_id);
    if (!empty($filter_username)) {
        $where .= " AND username = %s";
        $args[] = $filter_username;
    }

    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT event, COUNT(*) as count FROM $table WHERE $where GROUP BY event",
        $args
    ));

    $totals = array();
    $total_events = 0;
    foreach ($rows as $row) {
        $count = (int) $row->count;
        $totals[$row->event] = $count;
        $total_events += $count;
    }

    $engagement = $wpdb->get_row($wpdb->prepare(
        "SELECT COUNT(duration_seconds) as count, SUM(duration_seconds) as total, AVG(duration_seconds) as average
           FROM $table WHERE $where AND event = 'engagement' AND duration_seconds IS NOT NULL",
        $args
    ));

    // Per-user breakdown, grouped by the `comp` username stored with each event.
    $user_rows = $wpdb->get_results($wpdb->prepare(
        "SELECT username, event, COUNT(*) as count FROM $table WHERE $where AND username != '' GROUP BY username, event",
        $args
    ));

    $users = array();
    foreach ($user_rows as $row) {
        $uname = $row->username;
        if (!isset($users[$uname])) {
            $users[$uname] = array(
                "total_events"     => 0,
                "events"           => array(),
                "total_engagement" => 0,
                "avg_engagement"   => 0,
            );
        }
        $count = (int) $row->count;
        $users[$uname]['events'][$row->event] = $count;
        $users[$uname]['total_events'] += $count;
    }

    $user_engagement_rows = $wpdb->get_results($wpdb->prepare(
        "SELECT username, SUM(duration_seconds) as total, AVG(duration_seconds) as average
           FROM $table WHERE $where AND event = 'engagement' AND duration_seconds IS NOT NULL AND username != ''
           GROUP BY username",
        $args
    ));

    foreach ($user_engagement_rows as $row) {
        $uname = $row->username;
        if (!isset($users[$uname])) {
            $users[$uname] = array(
                "total_events"     => 0,
                "events"           => array(),
                "total_engagement" => 0,
                "avg_engagement"   => 0,
            );
        }
        $users[$uname]['total_engagement'] = $row->total !== null ? round((float) $row->total, 2) : 0;
        $users[$uname]['avg_engagement']   = $row->average !== null ? round((float) $row->average, 2) : 0;
    }

    $response = new WP_REST_Response(array(
        "content_id"      => $content_id,
        "total_events"    => $total_events,
        "calculations"     => isset($totals['caculate']) ? $totals['caculate'] : 0,
        "views"            => isset($totals['view']) ? $totals['view'] : 0,
        "aicopy"           => isset($totals['aicopy']) ? $totals['aicopy'] : 0,
        "total_engagement" => isset($engagement->total) ? round((float) $engagement->total, 2) : 0,
        "avg_engagement"   => isset($engagement->average) ? round((float) $engagement->average, 2) : 0,
    ), 200);

    // Set headers.
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);

    return $response;
}

function bcl_content_settings(WP_REST_Request $request)
{
    $user_id = get_current_user_id();
    if (!$user_id) {
        $response = new WP_REST_Response(array("message" => "User Not Found"), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    $parameters = $request->get_params();
    $content_id  = absint($parameters['id'] ?? 0);
    if (empty($content_id)) {
        $response = new WP_REST_Response(array("message" => "Invalid content ID"), 400);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    if (!function_exists('get_fields') || !function_exists('update_field')) {
        return bcl_noAcfResponce();
    }

    $post = get_post($content_id);
    if (!$post || !bcl_user_can_view_content($post->ID, $user_id)) {
        $response = new WP_REST_Response(array("message" => "Content not found"), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    $method = $request->get_method();
    if ($method === 'GET') {
        // Per-user overrides fall back to the content's own ACF fields for any
        // field the user hasn't set.
        $fields        = get_fields($post->ID);
        $user_settings = bcl_get_user_content_settings($user_id, $post->ID);
        $settings      = array_merge((array) $fields, $user_settings);

        $response = new WP_REST_Response(array(
            "content_id" => $content_id,
            "settings"   => $settings,
        ), 200);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    } else {
        // PATCH — update the current user's per-content setting overrides.
        // Stored as user meta keyed 'content_settings_{content_id}_{field_name}',
        // mirroring bcl_get_user_content_settings().
        $data     = json_decode($request->get_body(), true);
        $settings = (array) ($data['settings'] ?? $data);

        if (empty($settings)) {
            $response = new WP_REST_Response(array("message" => "No settings provided"), 400);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }

        foreach ($settings as $field_name => $value) {
            $field_name = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $field_name);
            if ($field_name === '' || $field_name == "head_code" || $field_name == "body_code" || $field_name == "read_time" || $field_name == 'download_links') {
                continue;
            }
            $value = is_string($value) ? sanitize_text_field($value) : $value;
            update_user_meta($user_id, 'content_settings_' . $content_id . '_' . $field_name, $value);
        }

        $fields        = get_fields($post->ID);
        $user_settings = bcl_get_user_content_settings($user_id, $post->ID);
        $merged        = array_merge((array) $fields, $user_settings);

        $response = new WP_REST_Response(array(
            "content_id" => $content_id,
            "settings"   => $merged,
        ), 200);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }
}

function bcl_reshape_uploaded_files(array $files): array
{
    if (!isset($files['name']) || !is_array($files['name'])) {
        return empty($files['name']) ? array() : array($files);
    }

    $reshaped = array();
    foreach ($files['name'] as $index => $name) {
        if ($name === '' || $name === null) {
            continue;
        }
        $reshaped[] = array(
            'name'     => $name,
            'type'     => $files['type'][$index] ?? '',
            'tmp_name' => $files['tmp_name'][$index] ?? '',
            'error'    => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
            'size'     => $files['size'][$index] ?? 0,
        );
    }
    return $reshaped;
}

function bcl_branding_request(WP_REST_Request $request)
{
    $method = $request->get_method();
    if ($method === 'GET') {
        $user_id = get_current_user_id();
        if (!$user_id) {
            $response = new WP_REST_Response(array("message" => "User Not Found"), 404);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }
        if (!function_exists('get_fields') || !function_exists('update_field')) {
            return bcl_noAcfResponce();
        }

        $parameters = $request->get_params();

        $args = array(
            'post_type'      => 'bcl_request',
            'author'         => $user_id,
            'post_status'    => 'any',
            'posts_per_page' => empty($parameters['per_page']) ? 20 : $parameters['per_page'],
            'paged'          => empty($parameters['page']) ? 1 : $parameters['page'],
            'orderby'        => 'date',
            'order'          => 'DESC',
        );
        if (!empty($parameters['content_item_id'])) {
            $args['meta_query'] = array(array('key' => 'content_item_id', 'value' => absint($parameters['content_item_id'])));
        }

        $the_query = new WP_Query($args);

        $requests = array();
        if ($the_query->have_posts()) {
            while ($the_query->have_posts()) {
                $the_query->the_post();
                global $post;
                $fields = get_fields($post->ID);
                $requests[] = array(
                    "id"              => $post->ID,
                    "title"           => html_entity_decode($post->post_title, ENT_QUOTES, 'UTF-8'),
                    "status"          => $fields['status'] ?? '',
                    "content_item_id" => $fields['content_item_id'] ?? null,
                    "notes"           => $fields['notes'] ?? '',
                    "images"          => bcl_branding_request_images($post->ID),
                    "download_url"    => $fields['download_url'] ?? '',
                    "file_url"        => $fields['download_url'] ?? '',
                    "created_date"    => $post->post_date,
                );
            }
        }
        wp_reset_postdata();

        $response = new WP_REST_Response($requests, 200);
        $response->set_headers([
            'Cache-Control' => 'must-revalidate, no-cache, no-store, private',
            'x-wp-total' => $the_query->found_posts,
            'x-wp-totalpages' => $the_query->max_num_pages,
        ]);
        return $response;
    } else {
        $user_id = get_current_user_id();
        if (!$user_id) {
            $response = new WP_REST_Response(array("message" => "User Not Found"), 404);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }

        if (!function_exists('get_fields') || !function_exists('update_field')) {
            return bcl_noAcfResponce();
        }

        $params = $request->get_params();
        $content_item_id = absint($params['content_item_id'] ?? 0);
        if (
            !$content_item_id
            || get_post_status($content_item_id) !== 'publish'
            || !in_array(get_post_type($content_item_id), BCL_CONTENT_POST_TYPES, true)
            || !bcl_user_can_view_content($content_item_id)
        ) {
            $response = new WP_REST_Response(array("message" => "Invalid content item"), 400);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }

        $request_note = sanitize_textarea_field($params['request_note'] ?? '');

        $files = $request->get_file_params();
        $attachments = bcl_reshape_uploaded_files($files['attachments'] ?? array());

        $post_id = wp_insert_post(array(
            'post_type'   => 'bcl_request',
            'post_title'  => sprintf('Branding Request - %s', get_the_title($content_item_id)),
            'post_status' => 'publish',
            'post_author' => $user_id,
        ), true);

        if (is_wp_error($post_id)) {
            $response = new WP_REST_Response(array("message" => "Unable to create request"), 500);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $images = array();
        foreach ($attachments as $file) {
            if (empty($file['tmp_name']) || !empty($file['error'])) {
                continue;
            }
            $attachment_id = media_handle_sideload($file, $post_id);
            if (!is_wp_error($attachment_id)) {
                $images[] = array('image' => $attachment_id);
            }
        }

        update_field('content_item_id', $content_item_id, $post_id);
        update_field('notes', $request_note, $post_id);
        update_field('images', $images, $post_id);
        update_field('status', 'pending', $post_id);

        $response = new WP_REST_Response(array(
            "message" => "Branding request submitted successfully",
            "id"      => $post_id,
        ), 201);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }
}

/**
 * Normalise the ACF "images" repeater into a flat list the portal can render.
 */
function bcl_branding_request_images($post_id): array
{
    $rows = get_field('images', $post_id);
    $images = array();
    foreach ((array) $rows as $row) {
        $image = $row['image'] ?? null;
        $attachment_id = is_array($image) ? (int) ($image['ID'] ?? $image['id'] ?? 0) : (int) $image;
        if (!$attachment_id) {
            continue;
        }
        $url = wp_get_attachment_url($attachment_id);
        if (!$url) {
            continue;
        }
        $thumb = wp_get_attachment_image_src($attachment_id, 'medium');
        $images[] = array(
            "id"        => $attachment_id,
            "url"       => $url,
            "thumbnail" => $thumb ? $thumb[0] : $url,
            "filename"  => basename(get_attached_file($attachment_id) ?: $url),
            "mime_type" => get_post_mime_type($attachment_id),
        );
    }
    return $images;
}

/**
 * Sideload uploaded files and append them to the request's "images" repeater.
 * Returns the number of files added.
 */
function bcl_branding_request_add_images($post_id, array $attachments): int
{
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';

    $images = array();
    foreach (bcl_branding_request_images($post_id) as $existing) {
        $images[] = array('image' => $existing['id']);
    }

    $added = 0;
    foreach ($attachments as $file) {
        if (empty($file['tmp_name']) || !empty($file['error'])) {
            continue;
        }
        $attachment_id = media_handle_sideload($file, $post_id);
        if (!is_wp_error($attachment_id)) {
            $images[] = array('image' => $attachment_id);
            $added++;
        }
    }

    if ($added) {
        update_field('images', $images, $post_id);
    }
    return $added;
}

function bcl_branding_request_format(WP_Post $post): array
{
    $fields = get_fields($post->ID);
    return array(
        "id"              => $post->ID,
        "title"           => html_entity_decode($post->post_title, ENT_QUOTES, 'UTF-8'),
        "status"          => $fields['status'] ?? '',
        "content_item_id" => $fields['content_item_id'] ?? null,
        "notes"           => $fields['notes'] ?? '',
        "images"          => bcl_branding_request_images($post->ID),
        "download_url"    => $fields['download_url'] ?? '',
        "file_url"        => $fields['download_url'] ?? '',
        "created_date"    => $post->post_date,
        "modified_date"   => $post->post_modified,
    );
}

/**
 * Chat messages are stored as one "bcl_message" post meta row per message
 * (rather than WP comments) so they are never exposed via /wp/v2/comments.
 */
function bcl_branding_request_messages($post_id): array
{
    $messages = array();
    foreach ((array) get_post_meta($post_id, 'bcl_message', false) as $msg) {
        if (!is_array($msg) || empty($msg['message'])) {
            continue;
        }
        $user = get_userdata((int) ($msg['user_id'] ?? 0));
        $messages[] = array(
            "id"          => $msg['id'] ?? '',
            "user_id"     => (int) ($msg['user_id'] ?? 0),
            "author_name" => $user ? $user->display_name : ($msg['author_name'] ?? 'Unknown'),
            "is_admin"    => !empty($msg['is_admin']),
            "message"     => $msg['message'],
            "created"     => $msg['created'] ?? '',
        );
    }
    return $messages;
}

function bcl_branding_request_add_message($post_id, $user_id, string $message, bool $touch_post = true): array
{
    $is_admin = user_can($user_id, 'edit_others_posts');
    $user = get_userdata($user_id);
    $msg = array(
        "id"          => wp_generate_uuid4(),
        "user_id"     => (int) $user_id,
        "author_name" => $user ? $user->display_name : '',
        "is_admin"    => $is_admin,
        "message"     => $message,
        "created"     => current_time('mysql'),
    );
    add_post_meta($post_id, 'bcl_message', $msg);

    // Flag whose turn it is, unless the request is already closed.
    $status = get_field('status', $post_id);
    if (!in_array($status, array('done', 'cancelled'), true)) {
        update_field('status', $is_admin ? 'adminResponse' : 'clientResponse', $post_id);
    }
    if ($touch_post) {
        wp_update_post(array('ID' => $post_id));
    }

    return $msg;
}

/**
 * Load a branding request the current user may access (its author, or staff).
 * Returns the WP_Post or a WP_REST_Response error.
 */
function bcl_branding_request_for_user(WP_REST_Request $request)
{
    $user_id = get_current_user_id();
    if (!$user_id) {
        $response = new WP_REST_Response(array("message" => "User Not Found"), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }
    if (!function_exists('get_fields') || !function_exists('update_field')) {
        return bcl_noAcfResponce();
    }

    $request_id = absint($request->get_param('id'));
    $post = $request_id ? get_post($request_id) : null;
    if (!$post || $post->post_type !== 'bcl_request') {
        $response = new WP_REST_Response(array("message" => "Branding request not found"), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }
    if ((int) $post->post_author !== $user_id && !current_user_can('edit_others_posts')) {
        $response = new WP_REST_Response(array("message" => "You do not have permission to view this request"), 403);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }
    return $post;
}

function bcl_branding_request_images_upload(WP_REST_Request $request)
{
    $post = bcl_branding_request_for_user($request);
    if ($post instanceof WP_REST_Response) {
        return $post;
    }

    $files = $request->get_file_params();
    $attachments = bcl_reshape_uploaded_files($files['attachments'] ?? array());
    if (empty($attachments) || !bcl_branding_request_add_images($post->ID, $attachments)) {
        $response = new WP_REST_Response(array("message" => "No valid images uploaded"), 400);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    wp_update_post(array('ID' => $post->ID));

    $response = new WP_REST_Response(bcl_branding_request_format(get_post($post->ID)), 200);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}

function bcl_branding_request_chat(WP_REST_Request $request)
{
    $post = bcl_branding_request_for_user($request);
    if ($post instanceof WP_REST_Response) {
        return $post;
    }

    if ($request->get_method() === 'POST') {
        $message = trim(sanitize_textarea_field($request->get_param('message') ?? ''));
        if ($message === '') {
            $response = new WP_REST_Response(array("message" => "Message cannot be empty"), 400);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }
        bcl_branding_request_add_message($post->ID, get_current_user_id(), $message);
    }

    $response = new WP_REST_Response(array(
        "status"   => get_field('status', $post->ID) ?: '',
        "messages" => bcl_branding_request_messages($post->ID),
    ), $request->get_method() === 'POST' ? 201 : 200);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}

function bcl_branding_request_update(WP_REST_Request $request)
{
    $user_id = get_current_user_id();
    if (!$user_id) {
        $response = new WP_REST_Response(array("message" => "User Not Found"), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    if (!function_exists('get_fields') || !function_exists('update_field')) {
        return bcl_noAcfResponce();
    }

    $request_id = absint($request->get_param('id'));
    $post = $request_id ? get_post($request_id) : null;

    if (!$post || $post->post_type !== 'bcl_request') {
        $response = new WP_REST_Response(array("message" => "Branding request not found"), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    // Only the author of the request may view or update it.
    if ((int) $post->post_author !== $user_id) {
        $response = new WP_REST_Response(array("message" => "You do not have permission to view this request"), 403);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    if ($request->get_method() === 'GET') {
        $response = new WP_REST_Response(bcl_branding_request_format($post), 200);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    $params  = $request->get_params();
    $updated = false;

    $note = $params['notes'] ?? $params['request_note'] ?? null;
    if ($note !== null) {
        update_field('notes', sanitize_textarea_field($note), $post->ID);
        $updated = true;
    }

    if (isset($params['status'])) {
        $current_status = get_field('status', $post->ID);
        // Clients may only cancel their own request, and only before it has been completed.
        if (($params['status'] !== 'cancelled' && $params['status'] !== 'pending') || in_array($current_status, array('done', 'processing'), true)) {
            $response = new WP_REST_Response(array("message" => "Invalid status"), 400);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }
        update_field('status', $params['status'], $post->ID);
        $updated = true;
    }

    $files = $request->get_file_params();
    $attachments = bcl_reshape_uploaded_files($files['attachments'] ?? array());
    if (!empty($attachments)) {
        bcl_branding_request_add_images($post->ID, $attachments);
        $updated = true;
    }

    if (!$updated) {
        $response = new WP_REST_Response(array("message" => "No fields provided"), 400);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    wp_update_post(array('ID' => $post->ID));

    $response = new WP_REST_Response(array_merge(
        array("message" => "Branding request updated successfully"),
        bcl_branding_request_format(get_post($post->ID))
    ), 200);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}

function bcl_content_allowed_domains(WP_REST_Request $request)
{
    $user_id = get_current_user_id();
    if (!$user_id) {
        $response = new WP_REST_Response(array("message" => "User Not Found"), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    $domains = bcl_getuser_domains($user_id);

    if (!function_exists('get_fields') || !function_exists('update_field')) {
        return bcl_noAcfResponce();
    }

    $method = $request->get_method();

    // GET — return all allowed domains for this post ID across all users
    if ($method === 'GET') {
        $response = new WP_REST_Response(array(
            "allowed_domains" => $domains,
        ), 200);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    } else if ($method == 'DELETE') {
        $data = json_decode($request->get_body(), true);
        $url = bcl_normalize_domain(filter_var($data['domain'] ?? '', FILTER_SANITIZE_URL));

        if (empty($url)) {
            $response = new WP_REST_Response(array("message" => "URL is required"), 400);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }

        $key = array_search($url, $domains, true);
        if ($key !== false) {
            array_splice($domains, $key, 1);
        }
        $domains = bcl_save_user_domains($user_id, $domains);

        $response = new WP_REST_Response(array(
            "message"         => "Domain deleted successfully",
            "allowed_domains" => $domains,
        ), 200);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    } else {
        $data = json_decode($request->get_body(), true);
        $url = bcl_normalize_domain(filter_var($data['domain'] ?? '', FILTER_SANITIZE_URL));

        if (empty($url)) {
            $response = new WP_REST_Response(array("message" => "URL is required"), 400);
            $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
            return $response;
        }

        $domains[] = $url;
        $domains = bcl_save_user_domains($user_id, $domains);

        $response = new WP_REST_Response(array(
            "message"         => "Domain added successfully",
            "allowed_domains" => $domains,
        ), 201);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }
}

function bcl_admin_branding_queue(WP_REST_Request $request)
{
    if (!function_exists('get_fields')) {
        return bcl_noAcfResponce();
    }

    // Open requests oldest first, as a to-do list; ?scope=all adds finished and
    // cancelled ones, newest first.
    $all = $request->get_param('scope') === 'all';
    $statuses = array('pending', 'clientResponse', 'adminResponse', 'processing');
    if ($all) {
        array_push($statuses, 'done', 'cancelled');
    }

    $query = new WP_Query(array(
        'post_type'      => 'bcl_request',
        'posts_per_page' => -1,
        'orderby'        => 'date',
        'order'          => $all ? 'DESC' : 'ASC',
        'meta_query'     => array(array(
            'key'     => 'status',
            'value'   => $statuses,
            'compare' => 'IN',
        )),
    ));

    return bcl_no_cache_response(array_map('bcl_admin_branding_request_format', $query->posts));
}

function bcl_admin_branding_request_format(WP_Post $post): array
{
    $fields  = get_fields($post->ID) ?: array();
    $item    = get_post((int) get_post_meta($post->ID, 'content_item_id', true));
    $author  = get_userdata($post->post_author);
    $author_name = $author ? $author->display_name : '';

    return array(
        "id"              => $post->ID,
        "title"           => html_entity_decode($post->post_title, ENT_QUOTES, 'UTF-8'),
        "status"          => $fields['status'] ?? '',
        "content_item_id" => $item ? $item->ID : 0,
        "asset_name"      => $item ? html_entity_decode($item->post_title, ENT_QUOTES, 'UTF-8') : '',
        "firm_name"       => bcl_user_firm_name($post->post_author) ?: $author_name,
        "requested_by"    => $author_name,
        "description"     => $fields['notes'] ?? '',
        "file_url"        => $fields['download_url'] ?? '',
        "edit_url"        => admin_url('post.php?action=edit&post=' . $post->ID),
        "user_id"         => (int) $post->post_author,
        "created_date"    => $post->post_date,
    );
}

/**
 * One request with everything needed to work on it: the member's brand kit and
 * contact details, their images, and the original files.
 */
function bcl_admin_branding_request_detail(WP_Post $post): array
{
    $user_id = (int) $post->post_author;
    $account = get_userdata($user_id);
    $profile = get_fields('user_' . $user_id) ?: array();
    $kit     = $profile['brand_kit'] ?? array();
    $detail  = bcl_admin_branding_request_format($post);

    $files = array();
    if ($detail['content_item_id']) {
        $item = get_fields($detail['content_item_id']) ?: array();
        if (!empty($item['file_download'])) {
            $files[] = array('label' => 'Original file', 'url' => $item['file_download']);
        }
        foreach ((array) ($item['download_links'] ?? array()) as $link) {
            if (!empty($link['url'])) {
                $files[] = array('label' => $link['label'] ?: 'Download', 'url' => $link['url']);
            }
        }
    }

    return array_merge($detail, array(
        "content_type"   => $detail['content_item_id'] ? get_post_type($detail['content_item_id']) : '',
        "original_files" => $files,
        "images"         => bcl_branding_request_images($post->ID),
        "modified_date"  => $post->post_modified,
        "contact_email"  => $account ? $account->user_email : '',
        "brand_kit"      => array(
            "firm_name"     => bcl_user_firm_name($user_id),
            "logo_url"      => ($kit['brand_logo'] ?? '') ?: '',
            "website"       => $kit['website'] ?? '',
            "primary_color" => $kit['primary_color'] ?? '',
            "accent_color"  => $kit['accent_color'] ?? '',
            "address"       => bcl_get_address_fields($profile, 'firm_address'),
        ),
    ));
}

/**
 * POST /admin/branding-queue/{id}/deliver
 *
 * Attach the finished file (multipart "file") or a link to it ("file_url"), and
 * mark the request done so the member can download it.
 */
function bcl_admin_branding_deliver(WP_REST_Request $request)
{
    if (!function_exists('get_fields') || !function_exists('update_field')) {
        return bcl_noAcfResponce();
    }
    $post = get_post(absint($request->get_url_params()['id']));
    if (!$post || $post->post_type !== 'bcl_request') {
        return bcl_no_cache_response(array("message" => "Branding request not found"), 404);
    }

    $file = $request->get_file_params()['file'] ?? null;
    if ($file) {
        if (in_array($file['error'], array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE), true)) {
            return bcl_no_cache_response(array("message" => sprintf('That file is too big. The limit is %s.', size_format(wp_max_upload_size()))), 400);
        }
        if (!empty($file['error'])) {
            return bcl_no_cache_response(array("message" => "The file didn't upload. Please try again."), 400);
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $allowed = array_intersect_key(wp_get_mime_types(), array_flip(array(
            'pdf', 'doc', 'docx', 'xla|xls|xlt|xlw', 'xlsx', 'pot|pps|ppt', 'pptx', 'zip', 'jpg|jpeg|jpe', 'png',
        )));
        $attachment_id = media_handle_sideload($file, $post->ID, null, array('mimes' => $allowed, 'test_form' => false));
        if (is_wp_error($attachment_id)) {
            return bcl_no_cache_response(array("message" => $attachment_id->get_error_message()), 400);
        }
        $url = wp_get_attachment_url($attachment_id);
    } else {
        $url = esc_url_raw(trim((string) $request->get_param('file_url')), array('http', 'https'));
        if (!$url || !wp_parse_url($url, PHP_URL_HOST)) {
            return bcl_no_cache_response(array("message" => "Choose a file or enter a full link, starting with https://"), 400);
        }
    }

    update_field('download_url', $url, $post->ID);
    update_field('status', 'done', $post->ID);
    wp_update_post(array('ID' => $post->ID));
    return bcl_no_cache_response(bcl_admin_branding_request_detail(get_post($post->ID)));
}

/**
 * GET   /admin/branding-queue/{id}
 * PATCH /admin/branding-queue/{id}  { status }
 */
function bcl_admin_branding_queue_update(WP_REST_Request $request)
{
    if (!function_exists('get_fields') || !function_exists('update_field')) {
        return bcl_noAcfResponce();
    }
    $post = get_post(absint($request->get_url_params()['id']));
    if (!$post || $post->post_type !== 'bcl_request') {
        return bcl_no_cache_response(array("message" => "Branding request not found"), 404);
    }
    if ($request->get_method() === 'GET') {
        return bcl_no_cache_response(bcl_admin_branding_request_detail($post));
    }
    $status = $request->get_param('status');
    if (!in_array($status, array('pending', 'processing', 'clientResponse', 'adminResponse', 'done', 'cancelled'), true)) {
        return bcl_no_cache_response(array("message" => "Invalid status"), 400);
    }

    update_field('status', $status, $post->ID);
    wp_update_post(array('ID' => $post->ID));
    return bcl_no_cache_response(bcl_admin_branding_request_format(get_post($post->ID)));
}

function bcl_getpage(WP_REST_Request $request)
{
    $parameters = $request->get_params();
    if (gettype($parameters['slug']) == 'object') {
        $slug = '';
    } else {
        $slug = sanitize_title($parameters['slug'] ?? '');
    }

    if (empty($slug)) {
        $front_page_id = (int) get_option('page_on_front');
        $post = $front_page_id ? get_post($front_page_id) : null;
    } else {
        $post = get_page_by_path($slug, OBJECT, 'page');
    }

    if (!$post) {
        $response = new WP_REST_Response(array("message" => "Page not found"), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    setup_postdata($post);

    $data = array(
        "id"             => $post->ID,
        "title"          => $post->post_title,
        "content"        => $post->post_content,
        "slug"           => $post->post_name,
        "status"         => $post->post_status,
        "published_date" => $post->post_date,
        "modified_date"  => $post->post_modified,
        "built_with_elementor" => false
    );

    $elementor_edit_mode = get_post_meta($post->ID, '_elementor_edit_mode', true);
    $elementor_data      = json_decode(get_post_meta($post->ID, '_elementor_data', true));

    if ($elementor_edit_mode === 'builder' && !empty($elementor_data)) {
        $data['built_with_elementor'] = true;
        if (class_exists("\\Elementor\\Plugin")) {
            $pluginElementor = \Elementor\Plugin::instance();
            $data['content'] = $pluginElementor->frontend->get_builder_content_for_display($post->ID, true);
            $data['settings'] = $elementor_data;
        }
    }

    $response = new WP_REST_Response($data, 200);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}

function bcl_aiprompt(WP_REST_Request $request)
{
    $data = array();

    $response = new WP_REST_Response($data, 200);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}

// Routes
add_action('rest_api_init', function () {
    register_rest_route('bcl/v1', '/firm/stats', array(
        'methods' => 'GET',
        'callback' => 'bcl_firm_stats',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
    register_rest_route('bcl/v1', '/firm/subscription', array(
        'methods' => array('GET', 'POST', 'PATCH'),
        'callback' => 'bcl_firm_subscription',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
    register_rest_route('bcl/v1', '/firm/invoices', array(
        'methods' => 'GET',
        'callback' => 'bcl_firm_invoices',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
    register_rest_route('bcl/v1', '/firm/team', array(
        'methods' => 'GET',
        'callback' => 'bcl_firm_team',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
    register_rest_route('bcl/v1', '/firm/brand-kit', array(
        'methods' => array('GET', 'POST', 'PATCH', 'PUT'),
        'callback' => 'bcl_firm_brand',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
    register_rest_route('bcl/v1', '/firm/logo', array(
        'methods' => array('GET', 'POST'),
        'callback' => 'bcl_firm_brand_logo',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
    register_rest_route('bcl/v1', '/firm/branded-assets', array(
        'methods' => 'GET',
        'callback' => 'bcl_branded_assets',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
    register_rest_route('bcl/v1', '/firm/branded-assets/generate/(?P<id>\d+)', array(
        'methods' => 'GET',
        'callback' => 'bcl_branded_assets_generate',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
    register_rest_route('bcl/v1', '/firm', array(
        'methods' => ['GET', 'PATCH'],
        'callback' => 'bcl_firm',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
    register_rest_route('bcl/v1', '/bcl_content_embed', array(
        'methods' => 'GET',
        'callback' => 'bcl_content_embed',
        'permission_callback' => '__return_true',
    ));
    register_rest_route('bcl/v1', '/bcl_regions', array(
        'methods' => 'GET',
        'callback' => 'bcl_content_regions',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
    register_rest_route('bcl/v1', '/bcl_topics', array(
        'methods' => 'GET',
        'callback' => 'bcl_content_topics',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
    register_rest_route('bcl/v1', '/bcl_content_item', array(
        'methods' => 'GET',
        'callback' => 'bcl_content_item_all',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
    register_rest_route('bcl/v1', '/bcl_content_item/(?P<id>\d+)', array(
        'methods' => 'GET',
        'callback' => 'bcl_content_item',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
    register_rest_route('bcl/v1', '/content/(?P<id>\d+)', array(
        'methods' => 'GET',
        'callback' => 'bcl_content',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
    register_rest_route('bcl/v1', '/content/(?P<id>\d+)/analytics', array(
        'methods' => ['GET', 'POST'],
        'callback' => 'bcl_analytics',
        'permission_callback' => function (WP_REST_Request $request) {
            if ($request->get_method() == "POST") {
                return true;
            } else {
                return current_user_can('read');
            }
        },
    ));
    register_rest_route('bcl/v1', '/content/(?P<id>\d+)/allowed-domains', array(
        'methods' => array('GET', 'POST', "DELETE", 'PUT'),
        'callback' => 'bcl_content_allowed_domains',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));

    register_rest_route('bcl/v1', '/content/(?P<id>\d+)/settings', array(
        'methods' => array('GET', 'POST', 'PATCH'),
        'callback' => 'bcl_content_settings',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));

    register_rest_route('bcl/v1', '/admin/branding-queue', array(
        'methods' => 'GET',
        'callback' => 'bcl_admin_branding_queue',
        'permission_callback' => function () {
            return current_user_can('manage_options');
        },
    ));

    register_rest_route('bcl/v1', '/admin/branding-queue/(?P<id>\d+)', array(
        'methods' => array('GET', 'PATCH', 'PUT'),
        'callback' => 'bcl_admin_branding_queue_update',
        'permission_callback' => function () {
            return current_user_can('manage_options');
        },
    ));

    register_rest_route('bcl/v1', '/admin/branding-queue/(?P<id>\d+)/deliver', array(
        'methods' => 'POST',
        'callback' => 'bcl_admin_branding_deliver',
        'permission_callback' => function () {
            return current_user_can('manage_options');
        },
    ));

    register_rest_route('bcl/v1', '/packages', array(
        'methods' => 'GET',
        'callback' => 'bcl_getpackeges',
        'permission_callback' => '__return_true',
    ));

    register_rest_route('bcl/v1', '/curencies', array(
        'methods' => 'GET',
        'callback' => 'bcl_getcurencies',
        'permission_callback' => '__return_true',
    ));

    register_rest_route('bcl/v1', '/register', array(
        'methods' => 'POST',
        'callback' => 'bcl_register',
        'permission_callback' => '__return_true'
    ));

    register_rest_route('bcl/v1', '/passwordreset', array(
        'methods' => 'POST',
        'callback' => 'bcl_passwordreset',
        'permission_callback' => '__return_true'
    ));

    register_rest_route('bcl/v1', '/resetpassword', array(
        'methods' => 'POST',
        'callback' => 'bcl_resetpassword',
        'permission_callback' => '__return_true'
    ));

    register_rest_route('bcl/v1', '/changepassword', array(
        'methods' => 'POST',
        'callback' => 'bcl_changepassword',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));

    register_rest_route('bcl/v1', '/page', array(
        'methods' => 'GET',
        'callback' => 'bcl_getpage',
        'permission_callback' => '__return_true',
        'args' => array(
            'slug' => array(
                'required'          => false,
                'sanitize_callback' => 'sanitize_title',
            ),
        ),
    ));

    register_rest_route('bcl/v1', '/aiprompt', array(
        'methods' => 'POST',
        'callback' => 'bcl_aiprompt',
        'permission_callback' => '__return_true',
        'args' => array(
            'slug' => array(
                'required'          => false,
                'sanitize_callback' => 'sanitize_title',
            ),
        ),
    ));

    register_rest_route('bcl/v1', '/menu', array(
        'methods' => 'GET',
        'callback' => 'bcl_getmenu',
        'permission_callback' => '__return_true',
        'args' => array(
            'name' => array(
                'required'          => true,
                'sanitize_callback' => 'sanitize_text_field',
            ),
        ),
    ));

    register_rest_route('bcl/v1', '/branding-requests', array(
        'methods' => ['GET', 'POST'],
        'callback' => 'bcl_branding_request',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));

    register_rest_route('bcl/v1', '/branding-requests/(?P<id>\d+)', array(
        'methods' => ['GET', 'PATCH', 'PUT'],
        'callback' => 'bcl_branding_request_update',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));

    // Multipart uploads must use POST — PHP does not parse multipart bodies on PATCH/PUT.
    register_rest_route('bcl/v1', '/branding-requests/(?P<id>\d+)/images', array(
        'methods' => 'POST',
        'callback' => 'bcl_branding_request_images_upload',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));

    register_rest_route('bcl/v1', '/branding-requests/(?P<id>\d+)/messages', array(
        'methods' => ['GET', 'POST'],
        'callback' => 'bcl_branding_request_chat',
        'permission_callback' => function () {
            return current_user_can('read');
        },
    ));
});

function bcl_getcurencies(WP_REST_Request $request)
{
    $enabled  = bcl_stripe_enabled_currencies();
    $currency = array();
    foreach (BCL_STRIPE_CURRENCIES as $code => $meta) {
        $currency[] = array(
            'code'   => $code,
            'label'  => $meta['label'],
            'active' => in_array($code, $enabled, true),
        );
    }
    $response = new WP_REST_Response($currency, 200);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}

// Kept as an alias of /member-levels for backwards compatibility with existing frontend code.
function bcl_getpackeges(WP_REST_Request $request)
{
    return bcl_member_levels($request);
}

function bcl_getmenu(WP_REST_Request $request)
{
    $parameters = $request->get_params();
    $name = sanitize_text_field($parameters['name'] ?? '');

    if (empty($name)) {
        $response = new WP_REST_Response(array("message" => "Menu name is required"), 400);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    $menu = wp_get_nav_menu_object($name);

    if (!$menu) {
        $response = new WP_REST_Response(array("message" => "Menu not found"), 404);
        $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
        return $response;
    }

    $items = wp_get_nav_menu_items($menu->term_id);

    if (!$items) {
        $items = [];
    }

    $formatted = array_map(function ($item) {
        return array(
            'id'        => (int) $item->ID,
            'title'     => $item->title,
            'url'       => $item->url,
            'target'    => $item->target,
            'parent'    => (int) $item->menu_item_parent,
            'order'     => (int) $item->menu_order,
            'classes'   => array_filter($item->classes),
            'object'    => $item->object,
            'object_id' => (int) $item->object_id,
        );
    }, $items);

    $response = new WP_REST_Response(array(
        'name'  => $menu->name,
        'slug'  => $menu->slug,
        'items' => array_values($formatted),
    ), 200);
    $response->set_headers(['Cache-Control' => 'must-revalidate, no-cache, no-store, private']);
    return $response;
}

function bcl_before_jwt_token($data, $user)
{
    //$data['user'] = $user;
    $d = $data;
    $d['username'] = $user->data->user_login;
    $d['roles'] = $user->roles;
    $d['brand'] = bcl_user_brand($user->ID);
    return $d;
}
add_filter('jwt_auth_token_before_dispatch', 'bcl_before_jwt_token', 10, 3);
