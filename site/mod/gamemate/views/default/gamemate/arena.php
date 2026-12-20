<svg class="nx-arena" viewBox="0 0 800 230" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
 <defs>
 <linearGradient id="nxsky"><stop stop-color="#07425d"/><stop offset=".5" stop-color="#142248"/><stop offset="1" stop-color="#441862"/></linearGradient>
 <radialGradient id="nxlight"><stop stop-color="#cdfbff"/><stop offset=".12" stop-color="#64e5ff"/><stop offset="1" stop-color="#4f25af" stop-opacity="0"/></radialGradient>
 <linearGradient id="nxice" x2=".8" y2="1"><stop stop-color="#fff"/><stop offset=".5" stop-color="#46ebff"/><stop offset="1" stop-color="#1467b2"/></linearGradient>
 <linearGradient id="nxviolet" x2=".8" y2="1"><stop stop-color="#fff"/><stop offset=".5" stop-color="#c98eff"/><stop offset="1" stop-color="#8426e4"/></linearGradient>
 <g id="nxwing"><path d="M-47 -45L-14 -33 0 -42 14 -33 47 -45 33 9 0 43 -33 9Z" fill="#0c1025" stroke="currentColor" stroke-width="2"/><path d="M-55 -37L-6 -19 0 -29 6 -19 55 -37 33 -7 14 -4 0 30 -14 -4 -33 -7Z" fill="currentColor"/><path d="M-42 -27L-8 -13 0 10 8 -13 42 -27 28 -13 10 -8 0 22 -10 -8 -28 -13Z" fill="#181938"/><path d="M-25 5L0 42 25 5 18 26 0 51 -18 26Z" fill="currentColor"/></g>
 </defs>
 <rect width="800" height="230" fill="url(#nxsky)"/>
 <ellipse cx="468" cy="126" rx="254" ry="128" fill="url(#nxlight)" opacity=".55"/>
 <?php foreach ([0,1] as $i): ?>
 <g transform="<?= $i ? 'translate(936 0) scale(-1 1)' : '' ?>" fill="#080e20" stroke="<?= $i?'#c061fd':'#2be5f7' ?>" stroke-opacity=".38">
 <path d="M0 0H223L445 120H0ZM0 230V140H446L204 230Z"/>
 <?php for ($j=0;$j<14;$j++): $x=18+$j*30; $y=16+$j*7; ?>
 <path d="M<?= $x ?> <?= $y ?>l23 8v<?= 185-$j*13 ?>l-23 8Z" opacity=".85"/>
 <path d="M<?= $x ?> <?= $y+18 ?>l23 7" stroke-width="3"/>
 <?php endfor ?>
 <path d="M10 1L446 125M0 204L446 142M180 230L446 142" stroke-opacity=".85" stroke-width="2"/>
 </g><?php endforeach ?>
 <g fill="#060b1b"><path d="M0 230L407 146H529L800 222V230Z"/></g>
 <?php for ($i=-11;$i<=11;$i++): ?><path d="M<?= 468+$i*6 ?> 146L<?= 468+$i*45 ?> 230" stroke="#897aff" opacity=".4"/><?php endfor ?>
 <use href="#nxwing" transform="translate(385 113) rotate(-9)" color="#4aeeff"/>
 <use href="#nxwing" transform="translate(551 113) rotate(9)" color="#c58cff"/>
 <text x="468" y="123" text-anchor="middle" font-family="Arial" font-weight="900" font-size="22" font-style="italic" fill="white">VS</text>
</svg>
