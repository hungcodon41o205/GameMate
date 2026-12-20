<section class="gm-hero">
 <div class="gm-copy">
  <div class="gm-label"><?= elgg_echo('gamemate:community') ?></div>
  <h1><?= elgg_echo('gamemate:headline') ?><br><span><?= elgg_echo('gamemate:tagline') ?></span></h1>
  <p><?= elgg_echo('gamemate:lead') ?></p>
  <?php if (!elgg_extract('login', $vars)): ?>
  <a class="elgg-button elgg-button-submit" href="<?= elgg_is_logged_in() ? elgg_generate_url('gamemate:find') : elgg_normalize_url('login') ?>"><?= elgg_echo(elgg_is_logged_in() ? 'gamemate:find' : 'login') ?> &nbsp; →</a>
  <?php if (!elgg_is_logged_in() && elgg_get_config('allow_registration')): ?>
    <a class="gm-secondary" href="<?= elgg_normalize_url('register') ?>"><?= elgg_echo('gm:join') ?></a>
  <?php elseif (elgg_is_logged_in()): ?>
    <a class="gm-secondary" href="<?= elgg_generate_url('gamemate:profile') ?>"><?= elgg_echo('gm:profile') ?></a>
  <?php endif ?>
  <a class="gm-secondary" href="<?= elgg_normalize_url('activity') ?>"><?= elgg_echo('gamemate:explore') ?></a>
  <?php endif ?>
 </div>
 <svg viewBox="0 0 480 380" class="gm-pad" aria-hidden="true">
  <defs>
   <linearGradient id="shell" x2=".3" y2="1"><stop stop-color="#ccbfff"/><stop offset=".25" stop-color="#9467ff"/><stop offset="1" stop-color="#4422a5"/></linearGradient>
   <linearGradient id="face" x2=".6" y2="1"><stop stop-color="#554994"/><stop offset="1" stop-color="#140f35"/></linearGradient>
  </defs>
  <g fill="none" stroke="#a68aff" opacity=".43"><circle cx="240" cy="190" r="147"/><circle cx="240" cy="190" r="172" stroke-dasharray="2 10" stroke-width="4"/><ellipse cx="240" cy="190" rx="225" ry="83" transform="rotate(-28 240 190)"/></g>
  <g transform="rotate(-14 240 190)">
   <path id="pad" d="M171 100Q121 91 101 154L66 253C46 322 99 339 137 300L187 243H293L343 300C381 339 434 322 414 253L379 154Q359 91 309 100Z" fill="#311866" stroke="#ad84ff" stroke-width="3"/>
   <use href="#pad" y="-16" style="fill:url(#shell)"/>
   <path d="M171 84Q121 75 101 138L66 237C46 306 99 323 137 284L187 227H293L343 284C381 323 434 306 414 237L379 138Q359 75 309 84Z" fill="url(#shell)" stroke="#c9baff" stroke-width="3"/>
   <rect x="112" y="99" width="256" height="113" rx="55" fill="url(#face)"/>
   <path d="M166 129v52m-26-26h52" stroke="#eaeaff" stroke-width="16" stroke-linejoin="round"/>
   <g fill="#58f5ed"><circle cx="314" cy="130" r="10"/><circle cx="314" cy="180" r="10"/></g>
   <g fill="#eb9aff"><circle cx="289" cy="155" r="10"/><circle cx="339" cy="155" r="10"/></g>
   <path stroke="#65f4e5" stroke-width="5" stroke-linecap="round" d="M226 122h28"/>
   <g fill="#221954" stroke="#8265de" stroke-width="6"><circle cx="211" cy="198" r="22"/><circle cx="269" cy="198" r="22"/></g>
  </g>
  <path stroke="#6affef" stroke-width="5" d="M68 84h26M81 71v26M377 302h22m-11-11v22"/>
 </svg>
</section>

