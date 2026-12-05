<?php
// Run with: php tests/run.php
require __DIR__ . '/../inc/plugins/furystream/api.php';

$fail = 0;
$n = 0;
function check($name, $cond)
{
    global $fail, $n;
    $n++;
    if (!$cond) {
        $fail++;
        echo "FAIL: $name\n";
    }
}

// id validation
foreach (array('abcDEF123456', 'abcdef123456') as $id) {
    check("valid $id", FuryStreamEmbed::isValidId($id));
}
foreach (array('', 'abc12', 'abcdef12345', str_repeat('a', 13), 'abc def1', 'abc-def1', "abcdef0000012\n", '"><x>12', null, 12345678) as $id) {
    check('invalid ' . var_export($id, true), !FuryStreamEmbed::isValidId($id));
}

// builders
$iframe = FuryStreamEmbed::iframeHtml('abcDEF123456');
check('iframe src', strpos($iframe, 'src="https://furystream.com/embed/player?file=abcDEF123456"') !== false);
check('iframe attrs', strpos($iframe, 'allow="autoplay; fullscreen; picture-in-picture; encrypted-media" allowfullscreen loading="lazy" referrerpolicy="origin" style="border:0;width:100%;aspect-ratio:16/9;display:block;max-width:100%;background:#000 url(data:image/svg+xml,%3Csvg%20xmlns=%27http://www.w3.org/2000/svg%27%20viewBox=%270%200%2050%2050%27%3E%3Ccircle%20cx=%2725%27%20cy=%2725%27%20r=%2720%27%20fill=%27none%27%20stroke=%27%23fff%27%20stroke-opacity=%27.25%27%20stroke-width=%274%27/%3E%3Cpath%20d=%27M25%205a20%2020%200%200%201%2020%2020%27%20fill=%27none%27%20stroke=%27%23fff%27%20stroke-width=%274%27%20stroke-linecap=%27round%27%3E%3CanimateTransform%20attributeName=%27transform%27%20type=%27rotate%27%20from=%270%2025%2025%27%20to=%27360%2025%2025%27%20dur=%27.8s%27%20repeatCount=%27indefinite%27/%3E%3C/path%3E%3C/svg%3E) center/44px no-repeat"') !== false);
check('iframe invalid empty', FuryStreamEmbed::iframeHtml('x"y') === '');
$tag = FuryStreamEmbed::playerTagHtml('abcDEF123456');
check('player tag', $tag === '<script src="https://furystream.com/player/embed.js" async></script><fury-player file="abcDEF123456"></fury-player>');
check('player tag invalid', FuryStreamEmbed::playerTagHtml('<b>') === '');
check('bbcode helper', FuryStreamEmbed::bbcode('abcDEF123456') === '[fs]abcDEF123456[/fs]' && FuryStreamEmbed::bbcode('bad') === '');
check('escape', FuryStreamEmbed::esc('<a href="x">\'&') === '&lt;a href=&quot;x&quot;&gt;&#039;&amp;');

// BBCode replace
$out = FuryStreamEmbed::renderBbcode('Hi [fs]abcDEF123456[/fs] and [FURY] zzzzzz999999 [/fury]!');
check('both tags', substr_count($out, '<iframe') === 2);
check('no raw tag left', strpos($out, '[fs]') === false && strpos($out, '[/fury]') === false);
check('invalid stays', FuryStreamEmbed::renderBbcode('[fs]abc[/fs]') === '[fs]abc[/fs]');
check('injection stays', FuryStreamEmbed::renderBbcode('[fs]a"onload=x[/fs]') === '[fs]a"onload=x[/fs]');
check('mismatched stays', FuryStreamEmbed::renderBbcode('[fs]abcDEF123456[/fury]') === '[fs]abcDEF123456[/fury]');
$code = '<div class="codeblock"><div class="body"><code>[fs]abcDEF123456[/fs]</code></div></div> [fs]abcDEF123456[/fs]';
$out = FuryStreamEmbed::renderBbcode($code);
check('code skipped', substr_count($out, '<iframe') === 1 && strpos($out, '<code>[fs]abcDEF123456[/fs]</code>') !== false);
$out = FuryStreamEmbed::renderBbcode('[fs]abcdef000001[/fs][fs]abcdef000002[/fs][fs]abcdef000003[/fs]', 2);
check('max embeds', substr_count($out, '<iframe') === 2 && strpos($out, '[fs]abcdef000003[/fs]') !== false);
check('max 0 unlimited', substr_count(FuryStreamEmbed::renderBbcode('[fs]abcdef000001[/fs][fs]abcdef000002[/fs][fs]abcdef000003[/fs]', 0), '<iframe') === 3);
check('plain text untouched', FuryStreamEmbed::renderBbcode('hello') === 'hello');

// API client with mocked transport
$seen = array();
$ok = new FuryStreamApi('fsk_test', function ($url, $headers, $timeout) use (&$seen) {
    $seen = array($url, $headers);
    return array(200, json_encode(array('data' => array(array('file_id' => 'abcDEF123456', 'title' => 'T')), 'next_cursor' => 'c2')));
});
$r = $ok->listFiles('my vid', 'ready', 500, 'cur_1');
check('api ok', $r['ok'] && count($r['data']) === 1 && $r['next_cursor'] === 'c2');
check('api url', strpos($seen[0], 'https://api.furystream.com/api/v1/files?') === 0
    && strpos($seen[0], 'limit=100') !== false && strpos($seen[0], 'q=my%20vid') !== false
    && strpos($seen[0], 'cursor=cur_1') !== false && strpos($seen[0], 'status=ready') !== false);
check('api bearer', in_array('Authorization: Bearer fsk_test', $seen[1], true));
$r = $ok->listFiles('', 'bad status!', 0, 'bad cursor&x=1');
check('bad params dropped', strpos($seen[0], 'status') === false && strpos($seen[0], 'cursor') === false && strpos($seen[0], 'limit=1') !== false);

$bad = new FuryStreamApi('fsk_secret', function () {
    return array(401, json_encode(array('title' => 'Unauthorized', 'detail' => 'invalid key')));
});
$r = $bad->listFiles();
check('api 401', !$r['ok'] && strpos($r['error'], '401') !== false && strpos($r['error'], 'invalid key') !== false);
check('error hides key', strpos($r['error'], 'fsk_secret') === false);
$down = new FuryStreamApi('fsk_x', function () {
    throw new Exception('boom');
});
$r = $down->listFiles();
check('network failure', !$r['ok'] && $r['data'] === array());
$junk = new FuryStreamApi('fsk_x', function () {
    return array(200, 'not json');
});
check('junk body', !$junk->listFiles()['ok']);
$never = new FuryStreamApi('', function () {
    throw new Exception('must not be called');
});
check('no key no call', !$never->listFiles()['ok']);

echo $fail ? "$fail of $n checks FAILED\n" : "All $n checks passed\n";
exit($fail ? 1 : 0);
