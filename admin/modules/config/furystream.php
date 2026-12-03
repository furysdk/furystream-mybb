<?php
/**
 * FuryStream videos list (ACP > Configuration > FuryStream videos).
 */

if (!defined('IN_MYBB')) {
    die('Direct initialization of this file is not allowed.');
}

require_once MYBB_ROOT . 'inc/plugins/furystream/api.php';

$lang->load('furystream');

$page->add_breadcrumb_item($lang->furystream_videos, 'index.php?module=config-furystream');

check_admin_permissions(array('module' => 'config', 'action' => 'furystream'));

$q = '';
$cursor = '';
if ($mybb->request_method == 'post') {
    verify_post_check($mybb->get_input('my_post_key'));
    $q = trim($mybb->get_input('q'));
    $cursor = trim($mybb->get_input('cursor'));
}

$page->output_header($lang->furystream_videos);
$page->output_nav_tabs(array('list' => array(
    'title'       => $lang->furystream_videos,
    'link'        => 'index.php?module=config-furystream',
    'description' => $lang->furystream_videos_desc,
)), 'list');

$apiKey = isset($mybb->settings['furystream_apikey']) ? (string) $mybb->settings['furystream_apikey'] : '';

if (trim($apiKey) === '') {
    $page->output_inline_message($lang->furystream_no_key);
    $page->output_footer();
    exit;
}

$form = new Form('index.php?module=config-furystream', 'post');
echo $form->generate_text_box('q', $q, array('placeholder' => $lang->furystream_search_placeholder)) . ' ';
echo $form->generate_submit_button($lang->furystream_search);
$form->end();

$api = new FuryStreamApi($apiKey);
$result = $api->listFiles($q, '', 25, $cursor);

if (!$result['ok']) {
    $page->output_inline_error(array($lang->sprintf($lang->furystream_api_error, htmlspecialchars_uni($result['error']))));
    $page->output_footer();
    exit;
}

$table = new Table;
$table->construct_header($lang->furystream_col_title);
$table->construct_header($lang->furystream_col_id);
$table->construct_header($lang->furystream_col_status, array('class' => 'align_center'));
$table->construct_header($lang->furystream_col_views, array('class' => 'align_center'));
$table->construct_header($lang->furystream_col_duration, array('class' => 'align_center'));
$table->construct_header($lang->furystream_col_code);

$rows = 0;
foreach ($result['data'] as $file) {
    if (!is_array($file) || !isset($file['file_id']) || !FuryStreamEmbed::isValidId($file['file_id'])) {
        continue;
    }
    $id = $file['file_id'];
    $title = isset($file['title']) && is_string($file['title']) ? $file['title'] : $id;
    $status = isset($file['status']) && is_string($file['status']) ? $file['status'] : '';
    $views = isset($file['views_total']) ? (int) $file['views_total'] : 0;
    $secs = isset($file['duration_ms']) ? (int) floor($file['duration_ms'] / 1000) : 0;
    $length = ($secs >= 3600 ? floor($secs / 3600) . ':' . sprintf('%02d', floor($secs / 60) % 60) : floor($secs / 60))
        . ':' . sprintf('%02d', $secs % 60);

    $code = htmlspecialchars_uni(FuryStreamEmbed::bbcode($id));
    $copy = '<input type="text" class="text_input" readonly="readonly" value="' . $code . '" onclick="this.select();" size="28" /> '
        . '<button type="button" class="button" onclick="var i=this.previousElementSibling;i.select();'
        . 'if(navigator.clipboard){navigator.clipboard.writeText(i.value);}else{document.execCommand(\'copy\');}">'
        . htmlspecialchars_uni($lang->furystream_copy) . '</button>';

    $table->construct_cell(htmlspecialchars_uni($title));
    $table->construct_cell(htmlspecialchars_uni($id));
    $table->construct_cell(htmlspecialchars_uni($status), array('class' => 'align_center'));
    $table->construct_cell(my_number_format($views), array('class' => 'align_center'));
    $table->construct_cell(htmlspecialchars_uni($length), array('class' => 'align_center'));
    $table->construct_cell($copy);
    $table->construct_row();
    $rows++;
}

if ($rows === 0) {
    $table->construct_cell($lang->furystream_no_videos, array('colspan' => 6, 'class' => 'align_center'));
    $table->construct_row();
}
$table->output($lang->furystream_videos);

if ($result['next_cursor'] !== '') {
    $next = new Form('index.php?module=config-furystream', 'post');
    echo $next->generate_hidden_field('q', $q);
    echo $next->generate_hidden_field('cursor', $result['next_cursor']);
    echo $next->generate_submit_button($lang->furystream_next_page);
    $next->end();
}

$page->output_footer();
