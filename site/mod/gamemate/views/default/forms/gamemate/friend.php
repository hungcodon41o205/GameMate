<?php $state=$vars['state']; ?>
<input type="hidden" name="target" value="<?= (int)$vars['target'] ?>">
<?php if ($state==='blocked'): ?>
<button type="submit" name="op" value="unblock">Bỏ chặn</button>
<?php else: ?>
<?php if ($state==='friends'): ?>
<?php $pinned=elgg_get_logged_in_user_entity()->hasRelationship((int)$vars['target'],'gm_favorite'); ?>
<button type="submit" name="op" value="<?= $pinned?'unpin':'pin' ?>" class="gm-fav"><?= $pinned?'★ Bỏ ghim':'☆ Ghim' ?></button>
<a href="<?= elgg_generate_url('gamemate:chat',['peer'=>$vars['target']]) ?>" class="nx-cta">Nhắn tin</a>
<?php elseif ($state==='sent'): ?>
<button type="submit" name="op" value="cancel">Rút lời mời</button>
<?php elseif ($state==='received'): ?>
<button type="submit" class="nx-cta" name="op" value="accept">Chấp nhận</button>
<button type="submit" name="op" value="decline">Từ chối</button>
<?php elseif ($state==='discover'): ?>
<button type="submit" name="op" value="invite" class="nx-cta"><?= elgg_view_icon('user-plus') ?> Kết bạn</button>
<?php endif ?>
<details class="gm-contact-menu"><summary aria-label="Quản lý liên hệ" title="Quản lý liên hệ"><?= elgg_view_icon('ellipsis-h') ?></summary><div class="gm-contact-options">
<?php if ($state==='friends'): ?><button type="submit" name="op" value="remove"><?= elgg_view_icon('user-minus') ?> Hủy kết bạn</button><?php endif ?>
<button type="submit" name="op" value="block"><?= elgg_view_icon('ban') ?> Chặn liên hệ</button></div></details>
<?php endif ?>
