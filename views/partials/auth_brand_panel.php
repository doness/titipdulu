<?php
declare(strict_types=1);

$caption = (string) ($caption ?? 'Rekening bersama aman untuk jual beli item & akun game.');
?>
<div class="lg:col-span-6 td-auth-stage flex flex-col items-center justify-center p-4 sm:p-6 lg:p-8 rounded-[18px] select-none" data-auth-mascots>
    <div class="w-full max-w-[300px] sm:max-w-[360px] lg:max-w-[400px] mx-auto td-mascot-stage" data-mascot-stage>
        <svg viewBox="0 0 400 320" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-auto block" role="img" aria-label="Karakter maskot Titip Squad">
            <!-- Bayangan lantai lembut -->
            <ellipse cx="200" cy="296" rx="158" ry="11" fill="currentColor" opacity="0.08"/>

            <!-- 1. VERO: Penjaga Brankas Tinggi (Kiri Belakang - Ungu Indigo) -->
            <g class="td-m-float-1">
                <rect x="48" y="88" width="84" height="196" rx="42" fill="#8B7AF9"/>
                <rect x="48" y="230" width="84" height="54" rx="10" fill="#8B7AF9"/>
                <!-- Antena -->
                <rect x="66" y="54" width="12" height="44" rx="6" transform="rotate(-14 66 54)" fill="#8B7AF9"/>
                <rect x="92" y="48" width="12" height="46" rx="6" transform="rotate(6 92 48)" fill="#8B7AF9"/>
                <!-- Mata terbuka -->
                <g class="td-eyes-open">
                    <circle cx="84" cy="142" r="14" fill="#FFFFFF"/>
                    <circle cx="114" cy="138" r="16" fill="#FFFFFF"/>
                    <g class="td-pupil" data-pupil data-cx="84" data-cy="142" data-r="5.5">
                        <circle cx="84" cy="142" r="6" fill="#141923"/>
                        <circle cx="82" cy="140" r="2" fill="#FFFFFF"/>
                    </g>
                    <g class="td-pupil" data-pupil data-cx="114" data-cy="138" data-r="6">
                        <circle cx="114" cy="138" r="6.5" fill="#141923"/>
                        <circle cx="112" cy="136" r="2" fill="#FFFFFF"/>
                    </g>
                </g>
                <!-- Mata tertutup sopan -->
                <g class="td-eyes-closed">
                    <path d="M72 142 Q84 152 96 142" stroke="#1E1B4B" stroke-width="3.2" stroke-linecap="round" fill="none"/>
                    <path d="M102 138 Q114 148 126 138" stroke="#1E1B4B" stroke-width="3.2" stroke-linecap="round" fill="none"/>
                </g>
                <!-- Mulut lucu -->
                <ellipse cx="99" cy="168" rx="9" ry="7" fill="#312E81"/>
                <rect x="96" y="161" width="6" height="4" rx="1.5" fill="#FFFFFF"/>
            </g>

            <!-- 2. KOIN: Maskot Saldo Hangat (Tengah Belakang - Kuning Emas) -->
            <g class="td-m-float-2">
                <path d="M126 284 V178 C126 136 154 114 192 114 C230 114 258 136 258 178 V284 Z" fill="#FBBF24"/>
                <!-- Mata terbuka -->
                <g class="td-eyes-open">
                    <circle cx="176" cy="166" r="15" fill="#FFFFFF"/>
                    <circle cx="208" cy="162" r="16" fill="#FFFFFF"/>
                    <g class="td-pupil" data-pupil data-cx="176" data-cy="166" data-r="6">
                        <circle cx="176" cy="166" r="6.5" fill="#141923"/>
                        <circle cx="174" cy="164" r="2" fill="#FFFFFF"/>
                    </g>
                    <g class="td-pupil" data-pupil data-cx="208" data-cy="162" data-r="6">
                        <circle cx="208" cy="162" r="6.5" fill="#141923"/>
                        <circle cx="206" cy="160" r="2" fill="#FFFFFF"/>
                    </g>
                </g>
                <!-- Mata tertutup -->
                <g class="td-eyes-closed">
                    <path d="M164 166 Q176 176 188 166" stroke="#78350F" stroke-width="3.2" stroke-linecap="round" fill="none"/>
                    <path d="M196 162 Q208 172 220 162" stroke="#78350F" stroke-width="3.2" stroke-linecap="round" fill="none"/>
                </g>
                <!-- Senyum -->
                <path d="M180 192 Q192 203 205 191" stroke="#78350F" stroke-width="3.2" stroke-linecap="round" fill="none"/>
            </g>

            <!-- 3. PIXO: Maskot Gamer Arcade (Kanan Belakang - Coral) -->
            <g class="td-m-float-3">
                <path d="M254 128 C254 100 280 86 306 90 C334 94 348 118 338 140 C354 150 356 178 338 192 C352 208 346 238 320 246 L252 246 Z" fill="#F4606C"/>
                <!-- Mata terbuka -->
                <g class="td-eyes-open">
                    <circle cx="282" cy="144" r="13" fill="#FFFFFF"/>
                    <circle cx="311" cy="148" r="15" fill="#FFFFFF"/>
                    <g class="td-pupil" data-pupil data-cx="282" data-cy="144" data-r="5">
                        <circle cx="282" cy="144" r="5.5" fill="#141923"/>
                        <circle cx="280" cy="142" r="1.8" fill="#FFFFFF"/>
                    </g>
                    <g class="td-pupil" data-pupil data-cx="311" data-cy="148" data-r="5.5">
                        <circle cx="311" cy="148" r="6" fill="#141923"/>
                        <circle cx="309" cy="146" r="1.8" fill="#FFFFFF"/>
                    </g>
                </g>
                <!-- Mata tertutup -->
                <g class="td-eyes-closed">
                    <path d="M271 144 Q282 153 293 144" stroke="#7F1D1D" stroke-width="3" stroke-linecap="round" fill="none"/>
                    <path d="M299 148 Q311 157 323 148" stroke="#7F1D1D" stroke-width="3" stroke-linecap="round" fill="none"/>
                </g>
                <!-- Mulut -->
                <ellipse cx="294" cy="172" rx="9" ry="7.5" fill="#7F1D1D"/>
                <rect x="291" y="165" width="5.5" height="3.8" rx="1.5" fill="#FFFFFF"/>
            </g>

            <!-- 4. MINTO: Slime RPG (Kiri Depan - Hijau Mint) -->
            <g class="td-m-float-2">
                <circle cx="82" cy="236" r="30" fill="#4FD1B5"/>
                <circle cx="114" cy="210" r="32" fill="#4FD1B5"/>
                <circle cx="144" cy="232" r="30" fill="#4FD1B5"/>
                <circle cx="114" cy="248" r="32" fill="#4FD1B5"/>
                <!-- Kaki mungil -->
                <rect x="92" y="268" width="16" height="24" rx="5" fill="#4FD1B5"/>
                <rect x="122" y="268" width="16" height="24" rx="5" fill="#4FD1B5"/>
                <!-- Mata terbuka -->
                <g class="td-eyes-open">
                    <circle cx="102" cy="224" r="13.5" fill="#FFFFFF"/>
                    <circle cx="131" cy="222" r="14" fill="#FFFFFF"/>
                    <g class="td-pupil" data-pupil data-cx="102" data-cy="224" data-r="5">
                        <circle cx="102" cy="224" r="5.5" fill="#141923"/>
                        <circle cx="100" cy="222" r="1.8" fill="#FFFFFF"/>
                    </g>
                    <g class="td-pupil" data-pupil data-cx="131" data-cy="222" data-r="5.5">
                        <circle cx="131" cy="222" r="5.5" fill="#141923"/>
                        <circle cx="129" cy="220" r="1.8" fill="#FFFFFF"/>
                    </g>
                </g>
                <!-- Mata tertutup -->
                <g class="td-eyes-closed">
                    <path d="M90 225 Q102 234 114 225" stroke="#115E59" stroke-width="3" stroke-linecap="round" fill="none"/>
                    <path d="M119 223 Q131 232 143 223" stroke="#115E59" stroke-width="3" stroke-linecap="round" fill="none"/>
                </g>
                <!-- Mulut -->
                <ellipse cx="117" cy="252" rx="10" ry="8" fill="#115E59"/>
                <rect x="114" y="244" width="6" height="4" rx="1.5" fill="#FFFFFF"/>
            </g>

            <!-- 5. LUMI: Maskot Pastel (Kanan Depan - Soft Pink) -->
            <g class="td-m-float-1">
                <path d="M242 290 V236 C242 204 268 186 298 186 C328 186 354 204 354 236 V290 H314 C314 276 306 268 298 268 C290 268 282 276 282 290 Z" fill="#F9A8D4"/>
                <!-- Mata terbuka -->
                <g class="td-eyes-open">
                    <circle cx="280" cy="226" r="13" fill="#FFFFFF"/>
                    <circle cx="310" cy="228" r="14" fill="#FFFFFF"/>
                    <g class="td-pupil" data-pupil data-cx="280" data-cy="226" data-r="5">
                        <circle cx="280" cy="226" r="5.5" fill="#141923"/>
                        <circle cx="278" cy="224" r="1.8" fill="#FFFFFF"/>
                    </g>
                    <g class="td-pupil" data-pupil data-cx="310" data-cy="228" data-r="5">
                        <circle cx="310" cy="228" r="5.5" fill="#141923"/>
                        <circle cx="308" cy="226" r="1.8" fill="#FFFFFF"/>
                    </g>
                </g>
                <!-- Mata tertutup -->
                <g class="td-eyes-closed">
                    <path d="M269 226 Q280 235 291 226" stroke="#831843" stroke-width="3" stroke-linecap="round" fill="none"/>
                    <path d="M298 228 Q310 237 322 228" stroke="#831843" stroke-width="3" stroke-linecap="round" fill="none"/>
                </g>
                <!-- Mulut -->
                <ellipse cx="294" cy="252" rx="9" ry="7.5" fill="#831843"/>
                <rect x="291" y="245" width="5.5" height="3.8" rx="1.5" fill="#FFFFFF"/>
            </g>

            <!-- 6. BITI: Bot Gaming Biru Mungil (Tengah Depan - SI PENGINTIP!) -->
            <g class="td-m-float-3" data-peeker>
                <!-- Antena -->
                <rect x="174" y="182" width="10" height="34" rx="5" transform="rotate(-18 174 182)" fill="#2563EB"/>
                <rect x="210" y="180" width="10" height="34" rx="5" transform="rotate(18 210 180)" fill="#2563EB"/>
                <!-- Badan bulat -->
                <circle cx="198" cy="242" r="42" fill="#2563EB"/>
                <!-- Kaki -->
                <rect x="176" y="272" width="14" height="20" rx="5" fill="#2563EB"/>
                <rect x="206" y="272" width="14" height="20" rx="5" fill="#2563EB"/>

                <!-- Mata terbuka normal (tracking kursor) -->
                <g class="td-eyes-open">
                    <circle cx="182" cy="236" r="13.5" fill="#FFFFFF"/>
                    <circle cx="212" cy="236" r="13.5" fill="#FFFFFF"/>
                    <g class="td-pupil" data-pupil data-cx="182" data-cy="236" data-r="5">
                        <circle cx="182" cy="236" r="5.5" fill="#141923"/>
                        <circle cx="180" cy="234" r="1.8" fill="#FFFFFF"/>
                    </g>
                    <g class="td-pupil" data-pupil data-cx="212" data-cy="236" data-r="5">
                        <circle cx="212" cy="236" r="5.5" fill="#141923"/>
                        <circle cx="210" cy="234" r="1.8" fill="#FFFFFF"/>
                    </g>
                </g>

                <!-- Mata tertutup sopan (saat ketik password tersembunyi) -->
                <g class="td-eyes-closed">
                    <path d="M170 237 Q182 246 194 237" stroke="#1E3A8A" stroke-width="3.2" stroke-linecap="round" fill="none"/>
                    <path d="M200 237 Q212 246 224 237" stroke="#1E3A8A" stroke-width="3.2" stroke-linecap="round" fill="none"/>
                </g>

                <!-- Mata MELIRIK NAKAL (khusus Biti saat tombol Show Password diklik!) -->
                <g class="td-eyes-peek">
                    <ellipse cx="182" cy="237" rx="13" ry="8.5" fill="#FFFFFF"/>
                    <ellipse cx="212" cy="237" rx="13" ry="8.5" fill="#FFFFFF"/>
                    <circle cx="188" cy="238" r="4.5" fill="#141923"/>
                    <circle cx="218" cy="238" r="4.5" fill="#141923"/>
                    <path d="M168 232 Q182 236 196 231" stroke="#2563EB" stroke-width="6" stroke-linecap="round"/>
                    <path d="M198 231 Q212 236 226 232" stroke="#2563EB" stroke-width="6" stroke-linecap="round"/>
                </g>

                <!-- Mulut kecil -->
                <ellipse cx="197" cy="260" rx="8" ry="6.5" fill="#1E3A8A"/>
                <rect x="194.5" y="254" width="5" height="3.5" rx="1.2" fill="#FFFFFF"/>
            </g>
        </svg>
    </div>

    <div class="hidden lg:flex flex-col items-center text-center gap-1.5 mt-3 max-w-xs">
        <p class="text-xs font-bold text-[#111827]"><?= e(copy_text('brand.name')) ?> · Rekening Bersama</p>
        <p class="text-xs text-[#5B6578] leading-relaxed"><?= e($caption) ?></p>
    </div>
</div>
