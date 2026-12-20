<?php
elgg_require_css('gamemate/connect');

?>
<section class="iv-box iv-chat" data-user="<?= elgg_get_logged_in_user_guid() ?>">
<div class="iv-row"><strong>Kênh đội</strong><small>Riêng tư · Chỉ thành viên</small></div>
<div class="iv-pin" hidden><small>CHIẾN THUẬT · CHỦ ĐỘI</small><div></div></div>
<div role="log"  aria-label="Tin nhắn phòng chờ"></div>
<div class="iv-actions"><button type="button">🎧 Bật mic nhé</button><button type="button">Đã vào game</button><button type="button">Chờ mình 1 phút</button></div>
<form><input maxlength="500" autocomplete="off" placeholder="Nhắn cho cả đội…" aria-label="Nội dung" required><button>Gửi</button><?php if ($vars['owner']): ?><button type="button" data-pin>Ghim chiến thuật</button><button type="button" data-clear hidden>Bỏ ghim</button><?php endif ?></form>
</section>
