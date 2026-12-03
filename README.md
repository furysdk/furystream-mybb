# FuryStream for MyBB

Put FuryStream videos in your forum posts. Members type a short tag and the official player appears. For MyBB 1.8.x.

## Install

1. Upload the `inc/` and `admin/` folders from the release zip into your MyBB root (merge with the existing folders).
2. In the Admin CP go to **Configuration > Plugins**, find **FuryStream** and click **Install & Activate**.

To remove it, click **Deactivate** and then **Uninstall**. Uninstall deletes the plugin settings.

## Use it in 3 minutes

Write this in any post, with your own file id:

```
[fs]abcDEF123456[/fs]
```

`[fury]abcDEF123456[/fury]` does the same. Embedding needs no API key.

Settings are in **Configuration > Settings > FuryStream**:

- **Enable FuryStream embeds**: on/off.
- **API key (optional)**: only for the video list below. Use a read-only key (starts with `fsk_`) with the scopes `account:read`, `files:read`, `stats:read`, `earnings:read`.
- **Maximum embeds per post**: extra tags stay as text. `0` means no limit.
- **Usergroups that see embeds**: other groups see the tag as text.

### Video list (optional)

With an API key set, **Configuration > FuryStream videos** shows your videos. Click **Copy** next to a video and paste the code into a post. You can search by title and page through the results.

## FAQ

**Do I need an API key?** No. Only the video list needs one.

**Is the key shown to visitors?** No. It is used on the server only. It is stored in your MyBB settings, so give ACP settings access only to people you trust.

**Does it work inside `[code]`?** No on purpose. Tags inside code blocks stay as text.

**Why does my tag show as text?** The file id must be 12 letters and digits, the plugin must be enabled, your usergroup must be allowed, and the post must allow MyCode.

**Is there an editor button?** Not in 1.0.0.

## Development

`php tests/run.php` runs the tests. `php -l` checks syntax.

MIT licensed (see `LICENSE`).
