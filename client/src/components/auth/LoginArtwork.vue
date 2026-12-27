<template>
  <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
    <!-- Layer 1: Static atmospheric light washes (zero animated blur, zero CPU load) -->
    <div class="art-wash absolute inset-0" />

    <!-- Layer 2 & 3: Full-viewport editorial geometry + 3-plane botanical line art -->
    <svg
      viewBox="0 0 1440 900"
      preserveAspectRatio="xMidYMid slice"
      class="absolute inset-0 h-full w-full"
      fill="none"
      xmlns="http://www.w3.org/2000/svg"
    >
      <!-- Layer 2: Architectural studio geometry -->
      <g stroke="var(--login-art-grid)" stroke-linecap="round">
        <line x1="0" y1="210" x2="1440" y2="210" stroke-width="0.8" />
        <line x1="0" y1="690" x2="1440" y2="690" stroke-width="0.8" />
        <line x1="690" y1="0" x2="690" y2="900" stroke-width="0.8" />
        <line x1="1080" y1="0" x2="1080" y2="900" stroke-width="0.8" />
        <circle cx="1040" cy="450" r="340" stroke-width="0.9" stroke-dasharray="3 9" />
        <circle cx="1040" cy="450" r="465" stroke-width="0.8" />
        <circle cx="1040" cy="450" r="225" stroke-width="0.75" stroke-dasharray="2 7" />
        <path d="M520 900 C690 610 930 330 1440 160" stroke-width="0.85" />
        <path d="M180 0 C540 190 880 510 1120 900" stroke-width="0.75" stroke-dasharray="4 10" />
      </g>

      <!-- Layer 3A: Far plane drifting contours spanning full canvas -->
      <g class="art-drift-slow" stroke="var(--login-art-line)" stroke-linecap="round" stroke-linejoin="round" opacity="0.52">
        <path pathLength="1" class="art-draw" style="animation-delay: 0.08s" d="M-40 760 C260 660 510 490 790 540 S1210 460 1480 280" stroke-width="0.9" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.14s" d="M-40 792 C280 692 520 520 805 574 S1220 492 1480 318" stroke-width="0.85" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.2s" d="M-40 824 C300 724 535 552 820 608 S1235 524 1480 356" stroke-width="0.8" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.26s" d="M360 -20 C560 170 760 220 990 120 S1290 60 1480 18" stroke-width="0.85" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.32s" d="M390 -20 C595 198 790 250 1020 152 S1305 90 1480 52" stroke-width="0.75" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.38s" d="M-20 180 C180 120 340 160 540 90" stroke-width="0.7" />
        <!-- Soft far eucalyptus silhouette (upper mid) -->
        <path pathLength="1" class="art-draw" style="animation-delay: 0.28s" d="M770 28 C820 120 865 215 940 310" stroke-width="0.9" opacity="0.7" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.38s" d="M825 130 C780 122 748 96 742 64 C782 72 814 96 825 130Z" fill="var(--login-art-fill)" stroke-width="0.8" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.44s" d="M862 192 C906 186 942 162 954 128 C912 132 878 156 862 192Z" fill="var(--login-art-fill)" stroke-width="0.8" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.5s" d="M902 252 C860 248 828 228 818 198 C856 202 888 222 902 252Z" fill="var(--login-art-fill)" stroke-width="0.8" />
      </g>

      <!-- Layer 3B: Mid plane hero botanical stems (right-side balanced canopy) -->
      <g class="art-sway-a" stroke="var(--login-art-line)" stroke-linecap="round" stroke-linejoin="round">
        <!-- Main tall stem rising from bottom-right -->
        <path pathLength="1" class="art-draw" style="animation-delay: 0.05s" d="M1130 930 C1105 760 1135 585 1045 380 C1000 280 960 198 980 118" stroke-width="1.35" />
        <!-- Leaves along tall stem -->
        <path pathLength="1" class="art-draw" style="animation-delay: 0.16s" d="M1108 770 C1018 748 948 688 932 608 C1014 624 1084 686 1108 770Z" fill="var(--login-art-fill)" stroke-width="1.15" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.28s" d="M1108 770 C1048 712 994 664 948 622" stroke-width="0.8" opacity="0.65" />

        <path pathLength="1" class="art-draw" style="animation-delay: 0.22s" d="M1102 680 C1202 660 1280 598 1304 514 C1214 528 1138 592 1102 680Z" fill="var(--login-art-fill)" stroke-width="1.15" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.34s" d="M1102 680 C1176 622 1236 572 1286 528" stroke-width="0.8" opacity="0.65" />

        <path pathLength="1" class="art-draw" style="animation-delay: 0.28s" d="M1082 552 C994 528 928 468 916 392 C998 408 1062 470 1082 552Z" fill="var(--login-art-fill)" stroke-width="1.15" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.4s" d="M1082 552 C1022 496 972 448 932 408" stroke-width="0.8" opacity="0.65" />

        <path pathLength="1" class="art-draw" style="animation-delay: 0.34s" d="M1050 426 C1142 404 1214 344 1234 266 C1148 282 1080 342 1050 426Z" fill="var(--login-art-fill)" stroke-width="1.15" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.46s" d="M1050 426 C1118 368 1174 320 1218 280" stroke-width="0.8" opacity="0.65" />

        <path pathLength="1" class="art-draw" style="animation-delay: 0.4s" d="M1006 300 C928 280 878 232 868 170 C936 184 986 234 1006 300Z" fill="var(--login-art-fill)" stroke-width="1.1" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.46s" d="M982 212 C1052 192 1106 146 1122 86 C1056 100 1002 146 982 212Z" fill="var(--login-art-fill)" stroke-width="1.1" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.54s" d="M980 118 C948 148 928 182 924 216 C958 194 982 158 980 118Z" fill="var(--login-art-fill)" stroke-width="1.05" />

        <!-- Secondary arching right stem -->
        <path pathLength="1" class="art-draw" style="animation-delay: 0.2s" d="M1260 930 C1250 810 1295 700 1380 572 C1408 530 1432 496 1456 468" stroke-width="1.1" opacity="0.85" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.34s" d="M1292 748 C1228 730 1188 688 1182 632 C1236 644 1278 688 1292 748Z" fill="var(--login-art-fill)" stroke-width="1" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.44s" d="M1332 666 C1390 658 1432 628 1450 584 C1396 588 1352 620 1332 666Z" fill="var(--login-art-fill)" stroke-width="1" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.52s" d="M1376 580 C1330 554 1308 514 1312 468 C1352 490 1378 532 1376 580Z" fill="var(--login-art-fill)" stroke-width="0.95" />
      </g>

      <!-- Layer 3C: Near accent sprigs (top-right + lower-left frame wrapping whole viewport) -->
      <g class="art-sway-b" stroke="var(--login-art-line-strong)" stroke-linecap="round" stroke-linejoin="round">
        <!-- Upper-right sweeping accent -->
        <path pathLength="1" class="art-draw" style="animation-delay: 0.12s" d="M1420 -18 C1350 74 1280 158 1186 246" stroke-width="1.25" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.24s" d="M1338 82 C1274 68 1226 32 1212 -14 C1268 0 1316 34 1338 82Z" fill="var(--login-art-fill)" stroke-width="1" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.34s" d="M1284 144 C1352 146 1408 126 1444 86 C1384 82 1326 104 1284 144Z" fill="var(--login-art-fill)" stroke-width="1" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.44s" d="M1226 206 C1176 190 1146 154 1142 108 C1186 126 1218 162 1226 206Z" fill="var(--login-art-fill)" stroke-width="0.95" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.54s" d="M1186 246 C1218 236 1244 216 1258 190 C1226 196 1200 218 1186 246Z" fill="var(--login-art-fill)" stroke-width="0.95" />

        <!-- Subtle lower-left corner sprig framing the form -->
        <path pathLength="1" class="art-draw" style="animation-delay: 0.2s" d="M-12 912 C28 846 66 792 126 738" stroke-width="1.15" opacity="0.65" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.34s" d="M36 838 C14 812 8 776 18 742 C42 764 50 802 36 838Z" fill="var(--login-art-fill)" stroke-width="0.9" opacity="0.65" />
        <path pathLength="1" class="art-draw" style="animation-delay: 0.44s" d="M76 792 C110 788 140 772 158 746 C126 742 94 760 76 792Z" fill="var(--login-art-fill)" stroke-width="0.9" opacity="0.65" />
      </g>

      <!-- Delicate focal sage nodes -->
      <g fill="var(--login-art-dot)">
        <circle class="art-node" style="animation-delay: 0.2s" cx="1040" cy="450" r="3" />
        <circle class="art-node" style="animation-delay: 1.4s" cx="690" cy="210" r="2.2" />
        <circle class="art-node" style="animation-delay: 2.3s" cx="1080" cy="690" r="2.4" />
        <circle class="art-node" style="animation-delay: 3.1s" cx="980" cy="118" r="2.4" />
        <circle class="art-node" style="animation-delay: 0.9s" cx="1284" cy="144" r="2.2" />
        <circle class="art-node" style="animation-delay: 1.9s" cx="1186" cy="246" r="2.5" />
      </g>
    </svg>

    <!-- Layer 4: Smooth readability veil behind the left-aligned form -->
    <div class="art-veil absolute inset-0" />
  </div>
</template>

<style scoped>
.art-wash {
  background:
    radial-gradient(60% 60% at 78% 42%, var(--login-art-glow) 0%, transparent 72%),
    radial-gradient(45% 45% at 18% 82%, var(--login-art-glow-2) 0%, transparent 70%);
}

.art-veil {
  background: linear-gradient(
    to right,
    var(--color-bg) 0%,
    color-mix(in srgb, var(--color-bg) 92%, transparent) 30%,
    color-mix(in srgb, var(--color-bg) 42%, transparent) 52%,
    transparent 74%
  );
}

@media (max-width: 1023px) {
  .art-veil {
    background: linear-gradient(
      to bottom,
      color-mix(in srgb, var(--color-bg) 90%, transparent) 0%,
      color-mix(in srgb, var(--color-bg) 78%, transparent) 62%,
      color-mix(in srgb, var(--color-bg) 52%, transparent) 100%
    );
  }
}

.art-draw {
  stroke-dasharray: 1;
  stroke-dashoffset: 1;
  animation: art-draw-in 1.65s cubic-bezier(0.22, 1, 0.36, 1) forwards;
}

.art-drift-slow {
  animation: art-drift 20s ease-in-out infinite;
  will-change: transform;
}

.art-sway-a {
  transform-origin: 1120px 920px;
  animation: art-sway-primary 13s ease-in-out infinite;
  will-change: transform;
}

.art-sway-b {
  transform-origin: 1380px 0px;
  animation: art-sway-secondary 16s ease-in-out infinite;
  will-change: transform;
}

.art-node {
  animation: art-node-pulse 5.8s ease-in-out infinite;
}

@keyframes art-draw-in {
  from {
    stroke-dashoffset: 1;
    opacity: 0.08;
  }
  to {
    stroke-dashoffset: 0;
    opacity: 1;
  }
}

@keyframes art-drift {
  0%, 100% {
    transform: translate3d(0, 0, 0);
  }
  50% {
    transform: translate3d(-10px, -8px, 0);
  }
}

@keyframes art-sway-primary {
  0%, 100% {
    transform: rotate(-1deg) translate3d(0, 0, 0);
  }
  50% {
    transform: rotate(1.1deg) translate3d(0, -4px, 0);
  }
}

@keyframes art-sway-secondary {
  0%, 100% {
    transform: rotate(0.9deg) translate3d(0, 0, 0);
  }
  50% {
    transform: rotate(-1deg) translate3d(0, 4px, 0);
  }
}

@keyframes art-node-pulse {
  0%, 100% {
    opacity: 0.32;
  }
  50% {
    opacity: 0.88;
  }
}

@media (prefers-reduced-motion: reduce) {
  .art-draw,
  .art-drift-slow,
  .art-sway-a,
  .art-sway-b,
  .art-node {
    animation: none !important;
    stroke-dashoffset: 0 !important;
    opacity: 1 !important;
    transform: none !important;
  }
}
</style>
