<input type="hidden" name="parent_guid" value="<?= (int)$vars['parent'] ?>">
<textarea name="description" rows="2" required aria-label="Bình luận" placeholder="Viết bình luận…" maxlength="<?= (int)elgg_get_plugin_setting('limit','thewire') ?: 1500 ?>"></textarea>
<button class="nx-cta" type="submit">Gửi bình luận</button>
