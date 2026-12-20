<input type="hidden" name="op" value="share">
<input type="hidden" name="post" value="<?= $vars['post'] ?>">
<textarea name="description" maxlength="<?= (int)elgg_get_plugin_setting('limit','thewire')?:1500 ?>" placeholder="Viết lời chia sẻ…" aria-label="Lời chia sẻ"></textarea>
<button class="nx-cta" type="submit"><?= elgg_view_icon('share') ?> Chia sẻ công khai</button>
