<template>
  <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
    <!-- Static soft atmospheric light wash (zero animated blur) -->
    <div class="art-wash absolute inset-0" />

    <!-- Full-viewport Japanese sumi-e branches & sage blossoms -->
    <svg
      viewBox="0 0 1440 900"
      preserveAspectRatio="xMidYMid slice"
      class="absolute inset-0 h-full w-full"
      fill="none"
      xmlns="http://www.w3.org/2000/svg"
    >
      <defs>
        <!-- Full 5-petal Japanese blossom with notched tips & warm ochre stamens -->
        <g id="blossom-full">
          <g fill="var(--login-petal-light)" opacity="0.92">
            <path d="M0 -3 C-7 -11 -11 -22 -3 -25 C-1 -23 1 -23 3 -25 C11 -22 7 -11 0 -3 Z" />
            <path d="M0 -3 C-7 -11 -11 -22 -3 -25 C-1 -23 1 -23 3 -25 C11 -22 7 -11 0 -3 Z" transform="rotate(72)" />
            <path d="M0 -3 C-7 -11 -11 -22 -3 -25 C-1 -23 1 -23 3 -25 C11 -22 7 -11 0 -3 Z" transform="rotate(144)" />
            <path d="M0 -3 C-7 -11 -11 -22 -3 -25 C-1 -23 1 -23 3 -25 C11 -22 7 -11 0 -3 Z" transform="rotate(216)" />
            <path d="M0 -3 C-7 -11 -11 -22 -3 -25 C-1 -23 1 -23 3 -25 C11 -22 7 -11 0 -3 Z" transform="rotate(288)" />
          </g>
          <g fill="var(--login-petal-mid)" opacity="0.62">
            <path d="M0 -2 C-5 -9 -8 -16 -2 -18 C0 -17 0 -17 2 -18 C8 -16 5 -9 0 -2 Z" />
            <path d="M0 -2 C-5 -9 -8 -16 -2 -18 C0 -17 0 -17 2 -18 C8 -16 5 -9 0 -2 Z" transform="rotate(72)" />
            <path d="M0 -2 C-5 -9 -8 -16 -2 -18 C0 -17 0 -17 2 -18 C8 -16 5 -9 0 -2 Z" transform="rotate(144)" />
            <path d="M0 -2 C-5 -9 -8 -16 -2 -18 C0 -17 0 -17 2 -18 C8 -16 5 -9 0 -2 Z" transform="rotate(216)" />
            <path d="M0 -2 C-5 -9 -8 -16 -2 -18 C0 -17 0 -17 2 -18 C8 -16 5 -9 0 -2 Z" transform="rotate(288)" />
          </g>
          <circle r="5.5" fill="var(--login-petal-deep)" opacity="0.68" />
          <g stroke="var(--login-stamen)" stroke-width="0.7" opacity="0.88">
            <line x1="0" y1="0" x2="0" y2="-9" />
            <line x1="0" y1="0" x2="7.5" y2="-5" />
            <line x1="0" y1="0" x2="7.5" y2="5" />
            <line x1="0" y1="0" x2="-7.5" y2="5" />
            <line x1="0" y1="0" x2="-7.5" y2="-5" />
            <line x1="0" y1="0" x2="3.2" y2="-8.2" />
            <line x1="0" y1="0" x2="-3.6" y2="-7.8" />
          </g>
          <g fill="var(--login-stamen)">
            <circle cx="0" cy="-9.2" r="1.2" />
            <circle cx="7.8" cy="-5.2" r="1.1" />
            <circle cx="7.8" cy="5.2" r="1.1" />
            <circle cx="-7.8" cy="5.2" r="1.1" />
            <circle cx="-7.8" cy="-5.2" r="1.1" />
            <circle cx="3.3" cy="-8.5" r="0.95" />
            <circle cx="-3.8" cy="-8.1" r="0.95" />
          </g>
        </g>

        <!-- Side-profile angled blossom -->
        <g id="blossom-side">
          <path d="M0 0 C-10 -8 -14 -19 -5 -22 C-2 -18 2 -14 3 -4 Z" fill="var(--login-petal-mid)" opacity="0.84" />
          <path d="M0 0 C4 -10 14 -18 20 -12 C16 -4 10 1 2 2 Z" fill="var(--login-petal-light)" opacity="0.92" />
          <path d="M0 0 C-4 -12 3 -23 11 -21 C12 -14 9 -6 2 0 Z" fill="var(--login-petal-deep)" opacity="0.46" />
          <path d="M-2 2 Q1 5 4 2" stroke="var(--login-branch-soft)" stroke-width="1.3" stroke-linecap="round" />
          <circle cx="6" cy="-9" r="1" fill="var(--login-stamen)" />
          <circle cx="9" cy="-6" r="0.9" fill="var(--login-stamen)" />
        </g>

        <!-- Closed botanical bud -->
        <g id="blossom-bud">
          <path d="M0 0 C-5 -6 -5 -13 0 -17 C5 -13 5 -6 0 0 Z" fill="var(--login-petal-deep)" opacity="0.8" />
          <path d="M-2 -1 C-3 -7 -2 -12 0 -15 C1 -11 2 -6 1 -1 Z" fill="var(--login-petal-light)" opacity="0.72" />
          <path d="M-3 1 Q0 4 3 1" stroke="var(--login-branch-soft)" stroke-width="1.2" stroke-linecap="round" />
        </g>

        <!-- Single falling petals -->
        <path id="petal-a" d="M0 -8 C6 -6 9 1 4 8 C1 6 -1 6 -4 8 C-9 1 -6 -6 0 -8 Z" fill="var(--login-petal-mid)" />
        <path id="petal-b" d="M0 -7 C5 -4 7 2 2 7 C0 5 -2 5 -4 6 C-7 1 -5 -5 0 -7 Z" fill="var(--login-petal-light)" />
      </defs>

      <!-- ==================== TOP-RIGHT HERO JAPANESE BRANCH ==================== -->
      <g class="sumi-sway-top">
        <!-- Main calligraphic ink trunk (tapered organic silhouette) -->
        <path
          fill="var(--login-branch-ink)"
          d="M1462 34
             C1395 48 1340 62 1280 86
             C1215 112 1152 132 1085 156
             C1018 180 950 176 878 158
             C815 142 752 134 686 146
             C642 154 600 162 560 156
             C526 150 492 136 456 124
             C494 132 530 144 566 146
             C608 148 648 136 694 128
             C756 117 822 124 888 142
             C956 160 1016 158 1078 136
             C1142 114 1200 88 1266 64
             C1330 40 1392 22 1462 10 Z"
        />
        <!-- Secondary lower arching limb descending on the right -->
        <path
          fill="var(--login-branch-ink)"
          d="M1388 54
             C1336 108 1286 166 1226 226
             C1174 278 1120 326 1068 386
             C1112 318 1164 266 1212 214
             C1268 152 1316 98 1362 50 Z"
        />
        <!-- Upper sweeping fork -->
        <path
          fill="var(--login-branch-ink)"
          d="M1110 134
             C1056 88 994 54 918 32
             C876 20 834 12 790 6
             C836 8 880 14 926 24
             C1004 42 1068 78 1126 124 Z"
        />
        <!-- Fine calligraphic twigs -->
        <g stroke="var(--login-branch-soft)" stroke-linecap="round">
          <path d="M982 162 C936 196 894 234 854 276" stroke-width="2.2" />
          <path d="M896 232 C850 228 806 236 766 254" stroke-width="1.35" />
          <path d="M824 140 C786 102 742 74 692 58" stroke-width="1.8" />
          <path d="M742 74 C702 68 666 78 634 94" stroke-width="1.1" />
          <path d="M684 142 C636 184 584 214 528 232" stroke-width="1.45" />
          <path d="M582 150 C544 126 502 110 458 106" stroke-width="1.15" />
          <path d="M1238 198 C1274 234 1316 266 1366 286" stroke-width="2" />
          <path d="M1316 266 C1336 306 1366 340 1406 364" stroke-width="1.25" />
          <path d="M1176 258 C1132 268 1088 286 1048 312" stroke-width="1.65" />
          <path d="M1292 86 C1316 116 1344 148 1378 176" stroke-width="1.6" />
          <path d="M1356 154 C1392 156 1424 166 1450 182" stroke-width="1.15" />
          <path d="M1200 100 C1184 62 1160 28 1126 2" stroke-width="1.5" />
          <path d="M1044 68 C1028 40 1004 18 972 4" stroke-width="1.2" />
          <path d="M1098 344 C1084 388 1066 426 1038 462" stroke-width="1.2" />
        </g>

        <!-- Blossom clusters distributed organically along top-right canopy -->
        <use
          v-for="(b, i) in topBlossoms"
          :key="`tb-${i}`"
          :href="`#${b.type}`"
          :transform="`translate(${b.x} ${b.y}) rotate(${b.rot}) scale(${b.s})`"
          :opacity="b.o"
        />
      </g>

      <!-- ==================== BOTTOM-LEFT COMPANION BRANCH ==================== -->
      <g class="sumi-sway-bottom">
        <path
          fill="var(--login-branch-ink)"
          d="M-24 854
             C56 842 132 828 214 824
             C292 820 368 824 446 838
             C494 846 540 842 586 828
             C542 848 494 856 442 850
             C364 840 290 838 216 842
             C134 848 56 864 -24 878 Z"
        />
        <g stroke="var(--login-branch-soft)" stroke-linecap="round">
          <path d="M106 838 C142 784 188 738 242 702" stroke-width="2" />
          <path d="M180 752 C142 722 100 698 52 686" stroke-width="1.35" />
          <path d="M268 828 C306 782 354 748 408 726" stroke-width="1.75" />
          <path d="M356 756 C378 720 408 692 444 674" stroke-width="1.15" />
          <path d="M402 838 C448 806 498 784 552 772" stroke-width="1.35" />
          <path d="M56 846 C46 802 28 762 4 726" stroke-width="1.5" />
        </g>

        <use
          v-for="(b, i) in bottomBlossoms"
          :key="`bb-${i}`"
          :href="`#${b.type}`"
          :transform="`translate(${b.x} ${b.y}) rotate(${b.rot}) scale(${b.s})`"
          :opacity="b.o"
        />
      </g>

      <!-- ==================== FULL-SCREEN DRIFTING PETALS ==================== -->
      <g>
        <g
          v-for="(p, i) in driftingPetals"
          :key="`pt-${i}`"
          :class="p.cls"
          :style="{
            animationDuration: `${p.dur}s`,
            animationDelay: `${p.delay}s`,
            '--p-op': p.o,
          }"
        >
          <use
            :href="`#${p.id}`"
            :transform="`translate(${p.x} ${p.y}) rotate(${p.rot}) scale(${p.s})`"
          />
        </g>
      </g>
    </svg>

    <!-- Gentle readability veil behind the left-aligned login form -->
    <div class="art-veil absolute inset-0" />
  </div>
</template>

<script setup lang="ts">
interface Blossom {
  type: 'blossom-full' | 'blossom-side' | 'blossom-bud'
  x: number
  y: number
  s: number
  rot: number
  o: number
}

interface Petal {
  id: 'petal-a' | 'petal-b'
  x: number
  y: number
  s: number
  rot: number
  o: number
  dur: number
  delay: number
  cls: 'petal-drift-a' | 'petal-drift-b'
}

// Curated organic blossom clusters along the top-right Japanese branch
const topBlossoms: Blossom[] = [
  { type: 'blossom-full', x: 1384, y: 42, s: 1.02, rot: 14, o: 0.96 },
  { type: 'blossom-full', x: 1332, y: 66, s: 0.88, rot: -22, o: 0.9 },
  { type: 'blossom-side', x: 1358, y: 84, s: 0.95, rot: 32, o: 0.86 },
  { type: 'blossom-full', x: 1272, y: 78, s: 0.92, rot: 48, o: 0.92 },
  { type: 'blossom-bud', x: 1318, y: 120, s: 0.9, rot: -40, o: 0.85 },
  { type: 'blossom-full', x: 1212, y: 108, s: 1.08, rot: -8, o: 0.95 },
  { type: 'blossom-side', x: 1180, y: 122, s: 0.9, rot: -28, o: 0.88 },
  { type: 'blossom-full', x: 1152, y: 68, s: 0.72, rot: 26, o: 0.82 },
  { type: 'blossom-bud', x: 1126, y: 16, s: 0.88, rot: -32, o: 0.82 },
  { type: 'blossom-full', x: 1106, y: 136, s: 0.96, rot: 62, o: 0.94 },
  { type: 'blossom-full', x: 1068, y: 162, s: 0.82, rot: -15, o: 0.88 },
  { type: 'blossom-side', x: 1034, y: 68, s: 0.85, rot: -48, o: 0.84 },
  { type: 'blossom-full', x: 990, y: 158, s: 1.04, rot: 36, o: 0.95 },
  { type: 'blossom-full', x: 954, y: 184, s: 0.78, rot: -20, o: 0.88 },
  { type: 'blossom-bud', x: 928, y: 206, s: 0.85, rot: 142, o: 0.8 },
  { type: 'blossom-full', x: 890, y: 234, s: 0.86, rot: 18, o: 0.9 },
  { type: 'blossom-side', x: 856, y: 268, s: 0.76, rot: -120, o: 0.82 },
  { type: 'blossom-bud', x: 774, y: 252, s: 0.78, rot: -102, o: 0.76 },
  { type: 'blossom-full', x: 916, y: 38, s: 0.8, rot: 28, o: 0.86 },
  { type: 'blossom-side', x: 856, y: 20, s: 0.74, rot: -36, o: 0.78 },
  { type: 'blossom-full', x: 824, y: 136, s: 0.94, rot: -12, o: 0.92 },
  { type: 'blossom-full', x: 778, y: 98, s: 0.78, rot: 54, o: 0.86 },
  { type: 'blossom-bud', x: 702, y: 62, s: 0.85, rot: -74, o: 0.82 },
  { type: 'blossom-side', x: 642, y: 92, s: 0.74, rot: -130, o: 0.78 },
  { type: 'blossom-full', x: 716, y: 140, s: 0.88, rot: 22, o: 0.9 },
  { type: 'blossom-side', x: 672, y: 152, s: 0.78, rot: 140, o: 0.82 },
  { type: 'blossom-full', x: 622, y: 184, s: 0.72, rot: -30, o: 0.84 },
  { type: 'blossom-bud', x: 542, y: 226, s: 0.76, rot: -110, o: 0.76 },
  { type: 'blossom-full', x: 572, y: 148, s: 0.76, rot: 40, o: 0.84 },
  { type: 'blossom-bud', x: 472, y: 112, s: 0.72, rot: -84, o: 0.76 },
  { type: 'blossom-full', x: 1244, y: 204, s: 0.98, rot: -18, o: 0.92 },
  { type: 'blossom-full', x: 1296, y: 252, s: 0.84, rot: 44, o: 0.88 },
  { type: 'blossom-full', x: 1344, y: 280, s: 0.92, rot: -26, o: 0.9 },
  { type: 'blossom-side', x: 1384, y: 344, s: 0.82, rot: 122, o: 0.82 },
  { type: 'blossom-full', x: 1168, y: 266, s: 0.9, rot: 34, o: 0.9 },
  { type: 'blossom-side', x: 1104, y: 286, s: 0.8, rot: -135, o: 0.84 },
  { type: 'blossom-bud', x: 1054, y: 308, s: 0.84, rot: -115, o: 0.8 },
  { type: 'blossom-full', x: 1366, y: 158, s: 0.86, rot: 16, o: 0.88 },
  { type: 'blossom-bud', x: 1428, y: 176, s: 0.82, rot: 88, o: 0.82 },
  { type: 'blossom-side', x: 1074, y: 386, s: 0.74, rot: 156, o: 0.76 },
  { type: 'blossom-bud', x: 1044, y: 454, s: 0.72, rot: 164, o: 0.72 },
]

// Companion lower-left Japanese branch blossoms
const bottomBlossoms: Blossom[] = [
  { type: 'blossom-full', x: 46, y: 816, s: 0.86, rot: 18, o: 0.78 },
  { type: 'blossom-bud', x: 12, y: 734, s: 0.78, rot: -26, o: 0.7 },
  { type: 'blossom-full', x: 112, y: 822, s: 0.92, rot: -12, o: 0.8 },
  { type: 'blossom-full', x: 162, y: 766, s: 0.84, rot: 40, o: 0.82 },
  { type: 'blossom-side', x: 204, y: 728, s: 0.82, rot: -42, o: 0.78 },
  { type: 'blossom-bud', x: 238, y: 706, s: 0.8, rot: 36, o: 0.76 },
  { type: 'blossom-side', x: 96, y: 704, s: 0.76, rot: -68, o: 0.72 },
  { type: 'blossom-full', x: 274, y: 818, s: 0.9, rot: 24, o: 0.84 },
  { type: 'blossom-full', x: 344, y: 764, s: 0.94, rot: -20, o: 0.86 },
  { type: 'blossom-side', x: 394, y: 732, s: 0.84, rot: 46, o: 0.82 },
  { type: 'blossom-bud', x: 438, y: 678, s: 0.82, rot: 38, o: 0.78 },
  { type: 'blossom-full', x: 422, y: 830, s: 0.8, rot: 14, o: 0.82 },
  { type: 'blossom-full', x: 486, y: 798, s: 0.86, rot: -32, o: 0.84 },
  { type: 'blossom-side', x: 540, y: 778, s: 0.78, rot: 54, o: 0.8 },
  { type: 'blossom-bud', x: 576, y: 828, s: 0.76, rot: 78, o: 0.78 },
]

// 22 deterministic drifting petals spanning the full viewport (zero JS loops)
const driftingPetals: Petal[] = [
  { id: 'petal-a', x: 1320, y: 120, s: 0.92, rot: 22, o: 0.65, dur: 16, delay: -3, cls: 'petal-drift-a' },
  { id: 'petal-b', x: 1180, y: 190, s: 0.72, rot: -35, o: 0.58, dur: 19, delay: -9, cls: 'petal-drift-b' },
  { id: 'petal-a', x: 1040, y: 240, s: 0.84, rot: 48, o: 0.55, dur: 15, delay: -1, cls: 'petal-drift-a' },
  { id: 'petal-b', x: 960, y: 150, s: 0.66, rot: -18, o: 0.6, dur: 21, delay: -12, cls: 'petal-drift-b' },
  { id: 'petal-a', x: 870, y: 310, s: 0.78, rot: 64, o: 0.5, dur: 18, delay: -6, cls: 'petal-drift-a' },
  { id: 'petal-b', x: 780, y: 210, s: 0.68, rot: 12, o: 0.46, dur: 22, delay: -15, cls: 'petal-drift-b' },
  { id: 'petal-a', x: 1260, y: 350, s: 0.86, rot: -52, o: 0.62, dur: 14, delay: -7, cls: 'petal-drift-a' },
  { id: 'petal-b', x: 1120, y: 390, s: 0.74, rot: 36, o: 0.54, dur: 17, delay: -4, cls: 'petal-drift-b' },
  { id: 'petal-a', x: 1380, y: 290, s: 0.64, rot: -14, o: 0.56, dur: 20, delay: -11, cls: 'petal-drift-a' },
  { id: 'petal-b', x: 990, y: 450, s: 0.82, rot: 58, o: 0.48, dur: 16, delay: -13, cls: 'petal-drift-b' },
  { id: 'petal-a', x: 840, y: 490, s: 0.7, rot: -42, o: 0.44, dur: 23, delay: -2, cls: 'petal-drift-a' },
  { id: 'petal-b', x: 1200, y: 520, s: 0.78, rot: 16, o: 0.52, dur: 18, delay: -8, cls: 'petal-drift-b' },
  { id: 'petal-a', x: 690, y: 300, s: 0.62, rot: 44, o: 0.36, dur: 21, delay: -14, cls: 'petal-drift-a' },
  { id: 'petal-b', x: 620, y: 420, s: 0.72, rot: -26, o: 0.34, dur: 19, delay: -5, cls: 'petal-drift-b' },
  { id: 'petal-a', x: 1080, y: 610, s: 0.88, rot: 32, o: 0.5, dur: 15, delay: -10, cls: 'petal-drift-a' },
  { id: 'petal-b', x: 930, y: 640, s: 0.66, rot: -58, o: 0.46, dur: 20, delay: -16, cls: 'petal-drift-b' },
  { id: 'petal-a', x: 760, y: 580, s: 0.74, rot: 20, o: 0.38, dur: 18, delay: -6, cls: 'petal-drift-a' },
  { id: 'petal-b', x: 580, y: 680, s: 0.7, rot: 48, o: 0.36, dur: 22, delay: -9, cls: 'petal-drift-b' },
  { id: 'petal-a', x: 1290, y: 660, s: 0.76, rot: -30, o: 0.48, dur: 17, delay: -4, cls: 'petal-drift-a' },
  { id: 'petal-b', x: 460, y: 560, s: 0.62, rot: 26, o: 0.28, dur: 21, delay: -11, cls: 'petal-drift-b' },
  { id: 'petal-a', x: 340, y: 660, s: 0.66, rot: -16, o: 0.26, dur: 19, delay: -7, cls: 'petal-drift-a' },
  { id: 'petal-b', x: 700, y: 120, s: 0.64, rot: 38, o: 0.4, dur: 16, delay: -12, cls: 'petal-drift-b' },
]
</script>

<style scoped>
.art-wash {
  background:
    radial-gradient(56% 56% at 84% 18%, var(--login-art-glow) 0%, transparent 72%),
    radial-gradient(46% 46% at 14% 88%, var(--login-art-glow-2) 0%, transparent 70%);
}

/* Keeps the left-aligned login form crystal clear without cutting the artwork in half */
.art-veil {
  background: linear-gradient(
    to right,
    color-mix(in srgb, var(--color-bg) 88%, transparent) 0%,
    color-mix(in srgb, var(--color-bg) 72%, transparent) 28%,
    color-mix(in srgb, var(--color-bg) 18%, transparent) 52%,
    transparent 74%
  );
}

@media (max-width: 1023px) {
  .art-veil {
    background: linear-gradient(
      to bottom,
      color-mix(in srgb, var(--color-bg) 72%, transparent) 0%,
      color-mix(in srgb, var(--color-bg) 80%, transparent) 58%,
      color-mix(in srgb, var(--color-bg) 42%, transparent) 100%
    );
  }
}

.sumi-sway-top {
  transform-origin: 1440px 40px;
  animation: branch-sway-top 11s ease-in-out infinite;
  will-change: transform;
}

.sumi-sway-bottom {
  transform-origin: 0px 865px;
  animation: branch-sway-bottom 13s ease-in-out infinite;
  will-change: transform;
}

.petal-drift-a {
  opacity: 0;
  animation: petal-fall-a linear infinite;
  will-change: transform, opacity;
}

.petal-drift-b {
  opacity: 0;
  animation: petal-fall-b linear infinite;
  will-change: transform, opacity;
}

@keyframes branch-sway-top {
  0%, 100% {
    transform: rotate(-0.85deg) translate3d(0, 0, 0);
  }
  50% {
    transform: rotate(0.95deg) translate3d(0, 4px, 0);
  }
}

@keyframes branch-sway-bottom {
  0%, 100% {
    transform: rotate(0.8deg) translate3d(0, 0, 0);
  }
  50% {
    transform: rotate(-0.85deg) translate3d(0, -3px, 0);
  }
}

@keyframes petal-fall-a {
  0% {
    opacity: 0;
    transform: translate3d(42px, -36px, 0) rotate(0deg);
  }
  16% {
    opacity: var(--p-op, 0.55);
  }
  55% {
    opacity: var(--p-op, 0.55);
    transform: translate3d(-44px, 68px, 0) rotate(130deg);
  }
  84% {
    opacity: calc(var(--p-op, 0.55) * 0.7);
  }
  100% {
    opacity: 0;
    transform: translate3d(-126px, 168px, 0) rotate(245deg);
  }
}

@keyframes petal-fall-b {
  0% {
    opacity: 0;
    transform: translate3d(28px, -42px, 0) rotate(0deg);
  }
  18% {
    opacity: var(--p-op, 0.48);
  }
  52% {
    opacity: var(--p-op, 0.48);
    transform: translate3d(-34px, 62px, 0) rotate(-115deg);
  }
  86% {
    opacity: calc(var(--p-op, 0.48) * 0.65);
  }
  100% {
    opacity: 0;
    transform: translate3d(-104px, 152px, 0) rotate(-220deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .sumi-sway-top,
  .sumi-sway-bottom,
  .petal-drift-a,
  .petal-drift-b {
    animation: none !important;
    transform: none !important;
  }
  .petal-drift-a,
  .petal-drift-b {
    opacity: var(--p-op, 0.5) !important;
  }
}
</style>
