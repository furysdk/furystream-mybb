<?php
/**
 * FuryStream for MyBB 1.8: renders [fs]FILEID[/fs] and [fury]FILEID[/fury] as the official player.
 */

if (!defined('IN_MYBB')) {
    die('Direct initialization of this file is not allowed.');
}

require_once MYBB_ROOT . 'inc/plugins/furystream/embed.php';

if (defined('IN_ADMINCP')) {
    $plugins->add_hook('admin_config_menu', 'furystream_admin_config_menu');
    $plugins->add_hook('admin_config_action_handler', 'furystream_admin_action_handler');
    $plugins->add_hook('admin_config_permissions', 'furystream_admin_permissions');
} else {
    $plugins->add_hook('parse_message_end', 'furystream_parse_message_end');
}

function furystream_info()
{
    return array(
        'name'          => 'FuryStream',
        'description'   => 'Embed FuryStream videos with [fs]FILEID[/fs] or [fury]FILEID[/fury]. Optional ACP list of your videos.',
        'website'       => 'https://github.com/furysdk/furystream-mybb',
        'author'        => 'Anežka Křenková',
        'authorsite'    => 'https://github.com/furysdk/furystream-mybb',
        'version'       => '1.0.0',
        'codename'      => 'furystream',
        'compatibility' => '18*',
    );
}

function furystream_is_installed()
{
    global $db;
    $query = $db->simple_select('settinggroups', 'gid', "name='furystream'", array('limit' => 1));
    return (bool) $db->num_rows($query);
}

function furystream_install()
{
    global $db, $lang;

    $lang->load('furystream');

    $gid = $db->insert_query('settinggroups', array(
        'name'        => 'furystream',
        'title'       => $db->escape_string($lang->furystream_group_title),
        'description' => $db->escape_string($lang->furystream_group_desc),
        'disporder'   => 50,
        'isdefault'   => 0,
    ));

    $settings = array(
        array('furystream_enabled', $lang->furystream_enabled_title, $lang->furystream_enabled_desc, 'yesno', '1'),
        array('furystream_apikey', $lang->furystream_apikey_title, $lang->furystream_apikey_desc, 'passwordbox', ''),
        array('furystream_maxembeds', $lang->furystream_maxembeds_title, $lang->furystream_maxembeds_desc, 'numeric', '5'),
        array('furystream_groups', $lang->furystream_groups_title, $lang->furystream_groups_desc, 'groupselect', '-1'),
    );

    $order = 1;
    foreach ($settings as $s) {
        $db->insert_query('settings', array(
            'name'        => $db->escape_string($s[0]),
            'title'       => $db->escape_string($s[1]),
            'description' => $db->escape_string($s[2]),
            'optionscode' => $db->escape_string($s[3]),
            'value'       => $db->escape_string($s[4]),
            'disporder'   => $order++,
            'gid'         => (int) $gid,
        ));
    }

    rebuild_settings();
}

function furystream_uninstall()
{
    global $db;

    $db->delete_query('settings', "name IN ('furystream_enabled','furystream_apikey','furystream_maxembeds','furystream_groups')");
    $db->delete_query('settinggroups', "name='furystream'");

    rebuild_settings();
}

function furystream_activate()
{
    rebuild_settings();
}

function furystream_deactivate()
{
    // Nothing to undo: no templates or template edits are made.
}

/* ---------- Front end ---------- */

function furystream_parse_message_end($message)
{
    global $mybb, $parser;

    if (empty($mybb->settings['furystream_enabled'])) {
        return $message;
    }
    // Honor "allow mycode" of the parser that is rendering this message.
    if (isset($parser) && is_object($parser) && isset($parser->options) && is_array($parser->options)
        && array_key_exists('allow_mycode', $parser->options) && empty($parser->options['allow_mycode'])) {
        return $message;
    }
    $groups = isset($mybb->settings['furystream_groups']) ? (string) $mybb->settings['furystream_groups'] : '-1';
    if ($groups !== '-1' && !is_member($groups)) {
        return $message;
    }

    return FuryStreamEmbed::renderBbcode($message, (int) $mybb->settings['furystream_maxembeds']);
}

/* ---------- Admin CP ---------- */

function furystream_admin_config_menu(&$sub_menu)
{
    global $lang;
    $lang->load('furystream');
    $sub_menu[] = array(
        'id'    => 'furystream',
        'title' => $lang->furystream_menu,
        'link'  => 'index.php?module=config-furystream',
    );
}

function furystream_admin_action_handler(&$actions)
{
    $actions['furystream'] = array('active' => 'furystream', 'file' => 'furystream.php');
}

function furystream_admin_permissions(&$admin_permissions)
{
    global $lang;
    $lang->load('furystream');
    $admin_permissions['furystream'] = $lang->furystream_can_manage;
}
