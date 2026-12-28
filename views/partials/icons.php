<?php

declare(strict_types=1);

/**
 * Bộ Icon SVG Cartoon đồng bộ (stroke-width="2.25", bo tròn, duotone Xanh Biển)
 * & Linh vật Cú Biển EngPlay (Ocean Blue Owl Mascot).
 */
if (!function_exists('engplay_mascot')) {
    function engplay_mascot(string $class = 'w-10 h-10'): string
    {
        return '<svg viewBox="0 0 48 48" fill="none" class="' . e($class) . '" aria-hidden="true">'
            . '<rect x="3" y="4" width="42" height="40" rx="14" fill="#0284C7" stroke="#0C4A6E" stroke-width="2.5"/>'
            . '<path d="M12 13L17 17M36 13L31 17" stroke="#38BDF8" stroke-width="3" stroke-linecap="round"/>'
            . '<ellipse cx="24" cy="31" rx="11" ry="9" fill="#E0F2FE"/>'
            . '<circle cx="17.5" cy="21" r="6" fill="#FFFFFF" stroke="#0C4A6E" stroke-width="2.25"/>'
            . '<circle cx="30.5" cy="21" r="6" fill="#FFFFFF" stroke="#0C4A6E" stroke-width="2.25"/>'
            . '<circle cx="18.5" cy="21" r="2.6" fill="#0F2942"/>'
            . '<circle cx="29.5" cy="21" r="2.6" fill="#0F2942"/>'
            . '<circle cx="19.5" cy="19.8" r="1" fill="#FFFFFF"/>'
            . '<circle cx="30.5" cy="19.8" r="1" fill="#FFFFFF"/>'
            . '<path d="M21.5 26L24 29.5L26.5 26H21.5Z" fill="#F59E0B" stroke="#0C4A6E" stroke-width="1.8" stroke-linejoin="round"/>'
            . '<path d="M19 34.5C21 36 27 36 29 34.5" stroke="#0284C7" stroke-width="2.25" stroke-linecap="round"/>'
            . '</svg>';
    }
}

if (!function_exists('engplay_icon')) {
    function engplay_icon(string $name, string $class = 'w-5 h-5'): string
    {
        $paths = [
            'learn' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" fill="#E0F2FE" fill-opacity="0.35"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/><path d="M9 7h6M9 11h4"/>',
            'practice' => '<circle cx="12" cy="12" r="9" fill="#38BDF8" fill-opacity="0.2"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5" fill="currentColor"/>',
            'vocab' => '<rect x="3" y="5" width="18" height="14" rx="3" fill="#38BDF8" fill-opacity="0.2"/><path d="M7 9h4M7 13h10M15 9h2"/>',
            'context' => '<path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z" fill="#38BDF8" fill-opacity="0.28"/>',
            'grammar' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z" fill="#38BDF8" fill-opacity="0.22"/>',
            'social' => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z" fill="#38BDF8" fill-opacity="0.25"/>',
            'store' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" fill="#38BDF8" fill-opacity="0.22"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>',
            'profile' => '<circle cx="12" cy="8" r="4" fill="#38BDF8" fill-opacity="0.25"/><path d="M5 20a7 7 0 0 1 14 0"/>',
            'admin' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" fill="#38BDF8" fill-opacity="0.25"/><path d="m9 12 2 2 4-4"/>',
            'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
            'flame' => '<path d="M12 2c.5 3.5-2 5.5-2 8.5 0 1.8 1.2 3 2.8 3 1.7 0 2.7-1.2 2.7-2.8 0-.9-.3-1.8-.8-2.6 2.3 1.3 4.3 4 4.3 7.2A7 7 0 0 1 5 15.3C5 10.6 8.3 6.2 12 2Z" fill="currentColor" fill-opacity="0.25"/>',
            'snowflake' => '<line x1="12" y1="2" x2="12" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/><path d="m17 7-5 5-5-5M7 17l5-5 5 5"/>',
            'bolt' => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" fill="currentColor" fill-opacity="0.25"/>',
            'crown' => '<path d="m2 7 4.5 4.5L12 5l5.5 6.5L22 7l-2 12H4L2 7Z" fill="currentColor" fill-opacity="0.28"/>',
            'check' => '<polyline points="20 6 9 17 4 12"/>',
            'lock' => '<rect x="5" y="11" width="14" height="10" rx="2.5" fill="currentColor" fill-opacity="0.18"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
            'unlock' => '<rect x="5" y="11" width="14" height="10" rx="2.5" fill="currentColor" fill-opacity="0.18"/><path d="M8 11V7a4 4 0 0 1 7.5-2"/>',
            'play' => '<polygon points="6 4 20 12 6 20 6 4" fill="currentColor" fill-opacity="0.25"/>',
            'book' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" fill="#38BDF8" fill-opacity="0.2"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
            'sun' => '<circle cx="12" cy="12" r="4" fill="currentColor" fill-opacity="0.25"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>',
            'moon' => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" fill="currentColor" fill-opacity="0.25"/>',
            'wrench' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z" fill="currentColor" fill-opacity="0.18"/>',
            'refresh' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
            'arrow-up' => '<path d="M12 19V5"/><polyline points="5 12 12 5 19 12"/>',
            'arrow-right' => '<path d="M5 12h14"/><polyline points="12 5 19 12 12 19"/>',
            'arrow-left' => '<path d="M19 12H5"/><polyline points="12 19 5 12 12 5"/>',
            'sparkles' => '<path d="m12 3 1.8 4.8L19 9.5l-4.5 2.3L12 17l-2.5-5.2L5 9.5l5.2-1.7L12 3Z" fill="currentColor" fill-opacity="0.25"/><path d="M5 3v4M3 5h4M19 17v4M17 19h4"/>',
            'flag' => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z" fill="currentColor" fill-opacity="0.2"/><line x1="4" y1="22" x2="4" y2="15"/>',
            'chat' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" fill="currentColor" fill-opacity="0.2"/>',
            'volume' => '<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5" fill="currentColor" fill-opacity="0.2"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07M19.07 4.93a10 10 0 0 1 0 14.14"/>',
            'mic' => '<rect x="9" y="2" width="6" height="11" rx="3" fill="currentColor" fill-opacity="0.25"/><path d="M19 10v2a7 7 0 0 1-14 0v-2M12 19v3M8 22h8"/>',
            'compass' => '<circle cx="12" cy="12" r="9" fill="#38BDF8" fill-opacity="0.2"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76" fill="currentColor" fill-opacity="0.3"/>',
            'brain' => '<path d="M9.5 4A3.5 3.5 0 0 0 6 7.5a3 3 0 0 0-2 2.8A3.2 3.2 0 0 0 5.5 13a3 3 0 0 0 2 5 3.5 3.5 0 0 0 4.5-1V4.5A2.5 2.5 0 0 0 9.5 4Z" fill="#38BDF8" fill-opacity="0.22"/><path d="M14.5 4A3.5 3.5 0 0 1 18 7.5a3 3 0 0 1 2 2.8 3.2 3.2 0 0 1-1.5 2.7 3 3 0 0 1-2 5 3.5 3.5 0 0 1-4.5-1V4.5A2.5 2.5 0 0 1 14.5 4Z"/>',
            'bandage' => '<rect x="3" y="8" width="18" height="8" rx="4" transform="rotate(-30 12 12)" fill="currentColor" fill-opacity="0.2"/><circle cx="10.5" cy="11.5" r="0.8" fill="currentColor"/><circle cx="13.5" cy="12.5" r="0.8" fill="currentColor"/>',
            'cards' => '<rect x="5" y="4" width="14" height="16" rx="3" fill="#38BDF8" fill-opacity="0.2"/><path d="M9 9h6M9 13h4"/>',
            'keyboard' => '<rect x="2" y="6" width="20" height="12" rx="3" fill="#38BDF8" fill-opacity="0.2"/><path d="M6 10h.01M10 10h.01M14 10h.01M18 10h.01M8 14h8"/>',
            'radio' => '<rect x="3" y="8" width="18" height="12" rx="3" fill="#38BDF8" fill-opacity="0.2"/><path d="M7 8 15 4"/><circle cx="9" cy="14" r="2.2"/><path d="M14 12h4M14 16h4"/>',
            'users' => '<circle cx="9" cy="8" r="3.5" fill="#38BDF8" fill-opacity="0.25"/><path d="M3 19a6 6 0 0 1 12 0"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14a4.5 4.5 0 0 1 4 4.5"/>',
            'plus' => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
            'search' => '<circle cx="11" cy="11" r="7" fill="#38BDF8" fill-opacity="0.18"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
            'trash' => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
            'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
            'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
            'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
            'bell' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" fill="currentColor" fill-opacity="0.22"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
            'timer' => '<circle cx="12" cy="13" r="8" fill="#38BDF8" fill-opacity="0.2"/><path d="M12 9v4l2.5 2.5M9 2h6"/>',
            'grid' => '<rect x="3" y="3" width="7" height="7" rx="2" fill="#38BDF8" fill-opacity="0.25"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2" fill="#38BDF8" fill-opacity="0.25"/>',
            'sliders' => '<line x1="4" y1="6" x2="20" y2="6"/><circle cx="9" cy="6" r="2" fill="currentColor"/><line x1="4" y1="12" x2="20" y2="12"/><circle cx="15" cy="12" r="2" fill="currentColor"/><line x1="4" y1="18" x2="20" y2="18"/><circle cx="10" cy="18" r="2" fill="currentColor"/>',
            'menu' => '<line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/>',
            'close' => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
            'star' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" fill="currentColor" fill-opacity="0.25"/>',
        ];
        $inner = $paths[$name] ?? $paths['sparkles'];
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" class="' . e($class) . ' shrink-0" aria-hidden="true">' . $inner . '</svg>';
    }
}

if (!function_exists('engplay_cefr_pill')) {
    /**
     * Pill cấp độ CEFR đồng nhất tông Xanh Biển (không tô cầu vồng).
     */
    function engplay_cefr_pill(string $level): string
    {
        $lv = strtoupper(trim($level));
        $cls = match ($lv) {
            'TOPIK 1', 'A1' => 'bg-sky-100 text-sky-800 border-sky-300 dark:bg-sky-900/60 dark:text-sky-200 dark:border-sky-700',
            'TOPIK 2', 'A2' => 'bg-sky-200/80 text-sky-900 border-sky-400 dark:bg-sky-800/70 dark:text-sky-100 dark:border-sky-600',
            'TOPIK 3', 'B1' => 'bg-[#0284C7] text-white border-[#0369A1] dark:bg-sky-600 dark:border-sky-400',
            'TOPIK 4', 'B2' => 'bg-[#0369A1] text-white border-[#0C4A6E] dark:bg-sky-500 dark:text-slate-950 dark:border-sky-300',
            default => 'bg-[#0C4A6E] text-white border-[#082F49] dark:bg-sky-400 dark:text-slate-950 dark:border-sky-200',
        };
        return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-[11px] font-extrabold whitespace-nowrap num-tabular ' . $cls . '">' . e($lv) . '</span>';
    }
}
