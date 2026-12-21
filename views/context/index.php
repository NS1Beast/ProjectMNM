<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="space-y-7">
  <div class="space-y-1">
    <h1 class="font-black text-2xl sm:text-3xl text-[#0F2942] dark:text-[#F0F9FF]">Ngữ cảnh thực tế</h1>
    <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Rèn phản xạ tự nhiên qua hội thoại gần gũi, podcast ngắn và tình huống nhập vai.</p>
  </div>

  <!-- 1. Truyện hội thoại (Stories) -->
  <section class="space-y-3">
    <div class="flex items-center gap-2">
      <span class="w-8 h-8 rounded-xl ocean-subtle flex items-center justify-center text-[#0284C7] dark:text-[#38BDF8]">
        <?= engplay_icon('chat', 'w-4 h-4') ?>
      </span>
      <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Truyện hội thoại (Stories)</h2>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <?php foreach ($stories as $st): ?>
        <a href="<?= e(url('/context/stories/' . $st['id'])) ?>" class="btn-cartoon flex-col items-stretch justify-between text-left rounded-3xl ocean-surface p-5 gap-4 hover:border-[#0284C7] dark:hover:border-[#38BDF8]">
          <div class="space-y-3 w-full">
            <div class="h-24 rounded-2xl bg-[#E0F2FE] dark:bg-[#1B3657] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-center relative overflow-hidden">
              <svg viewBox="0 0 120 70" fill="none" class="w-28 h-16" aria-hidden="true">
                <rect x="8" y="10" width="58" height="32" rx="12" fill="#FFFFFF" stroke="#0284C7" stroke-width="2.5"/>
                <path d="M22 42L16 52L32 42" fill="#FFFFFF" stroke="#0284C7" stroke-width="2.5" stroke-linejoin="round"/>
                <path d="M20 22H52M20 30H42" stroke="#38BDF8" stroke-width="3" stroke-linecap="round"/>
                <rect x="54" y="28" width="58" height="30" rx="12" fill="#0284C7" stroke="#0C4A6E" stroke-width="2.5"/>
                <path d="M68 40H98M68 48H86" stroke="#E0F2FE" stroke-width="3" stroke-linecap="round"/>
              </svg>
              <span class="absolute top-2.5 right-2.5"><?= engplay_cefr_pill((string) ($st['cefr_level'] ?? 'A1')) ?></span>
            </div>
            <div class="space-y-1">
              <h3 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF] leading-snug"><?= e($st['title']) ?></h3>
              <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] line-clamp-2"><?= e($st['subtitle'] ?? '') ?></p>
            </div>
          </div>
          <div class="flex items-center justify-between w-full pt-2 border-t border-[#BAE6FD]/60 dark:border-[#1E3A5F] text-xs font-black text-[#0284C7] dark:text-[#38BDF8]">
            <span class="num-tabular">~<?= (int) ($st['estimated_minutes'] ?? 3) ?> phút</span>
            <span class="inline-flex items-center gap-1 whitespace-nowrap">Đọc ngay <?= engplay_icon('arrow-right', 'w-3.5 h-3.5') ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- 2. Podcast / Radio -->
  <section class="space-y-3">
    <div class="flex items-center gap-2">
      <span class="w-8 h-8 rounded-xl ocean-subtle flex items-center justify-center text-[#0284C7] dark:text-[#38BDF8]">
        <?= engplay_icon('radio', 'w-4 h-4') ?>
      </span>
      <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Podcast / Radio</h2>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <?php foreach ($radios as $ep): ?>
        <a href="<?= e(url('/context/radio/' . $ep['id'])) ?>" class="btn-cartoon flex-col items-stretch justify-between text-left rounded-3xl ocean-surface p-5 gap-4 hover:border-[#0284C7] dark:hover:border-[#38BDF8]">
          <div class="space-y-3 w-full">
            <div class="h-24 rounded-2xl bg-[#E0F2FE] dark:bg-[#1B3657] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-center relative overflow-hidden">
              <svg viewBox="0 0 120 70" fill="none" class="w-28 h-16" aria-hidden="true">
                <rect x="22" y="18" width="76" height="42" rx="12" fill="#0284C7" stroke="#0C4A6E" stroke-width="2.5"/>
                <path d="M40 18L72 6" stroke="#0C4A6E" stroke-width="3" stroke-linecap="round"/>
                <circle cx="44" cy="39" r="11" fill="#E0F2FE" stroke="#0C4A6E" stroke-width="2.2"/>
                <circle cx="44" cy="39" r="4" fill="#0284C7"/>
                <path d="M64 32H86M64 40H86M64 48H78" stroke="#BAE6FD" stroke-width="3" stroke-linecap="round"/>
              </svg>
              <span class="absolute top-2.5 right-2.5"><?= engplay_cefr_pill((string) ($ep['cefr_level'] ?? 'A2')) ?></span>
            </div>
            <div class="space-y-1">
              <div class="text-[11px] font-extrabold text-[#0284C7] dark:text-[#38BDF8] num-tabular"><?= e($ep['host'] ?? 'EngPlay Host') ?> · <?= e($ep['duration_label'] ?? '02:00') ?></div>
              <h3 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF] leading-snug"><?= e($ep['title']) ?></h3>
              <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] line-clamp-2"><?= e($ep['description'] ?? '') ?></p>
            </div>
          </div>
          <div class="flex items-center justify-between w-full pt-2 border-t border-[#BAE6FD]/60 dark:border-[#1E3A5F] text-xs font-black text-[#0284C7] dark:text-[#38BDF8]">
            <span>Kèm lời thoại đồng bộ</span>
            <span class="inline-flex items-center gap-1 whitespace-nowrap">Nghe ngay <?= engplay_icon('arrow-right', 'w-3.5 h-3.5') ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- 3. Phiêu lưu tình huống (Adventures) -->
  <section class="space-y-3">
    <div class="flex items-center gap-2">
      <span class="w-8 h-8 rounded-xl ocean-subtle flex items-center justify-center text-[#0284C7] dark:text-[#38BDF8]">
        <?= engplay_icon('compass', 'w-4 h-4') ?>
      </span>
      <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Phiêu lưu tình huống (Adventures)</h2>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <?php foreach ($adventures as $adv): ?>
        <a href="<?= e(url('/context/adventures/' . $adv['id'])) ?>" class="btn-cartoon flex-col items-stretch justify-between text-left rounded-3xl ocean-surface p-5 gap-4 hover:border-[#0284C7] dark:hover:border-[#38BDF8]">
          <div class="space-y-3 w-full">
            <div class="h-24 rounded-2xl bg-[#E0F2FE] dark:bg-[#1B3657] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-center relative overflow-hidden">
              <svg viewBox="0 0 120 70" fill="none" class="w-28 h-16" aria-hidden="true">
                <circle cx="60" cy="35" r="24" fill="#FFFFFF" stroke="#0284C7" stroke-width="2.8"/>
                <polygon points="60,17 67,35 60,53 53,35" fill="#38BDF8" stroke="#0C4A6E" stroke-width="2" stroke-linejoin="round"/>
                <polygon points="60,17 67,35 53,35" fill="#0284C7" stroke="#0C4A6E" stroke-width="2" stroke-linejoin="round"/>
                <circle cx="60" cy="35" r="3" fill="#FFFFFF"/>
              </svg>
              <span class="absolute top-2.5 right-2.5"><?= engplay_cefr_pill((string) ($adv['cefr_level'] ?? 'A2')) ?></span>
            </div>
            <div class="space-y-1">
              <h3 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF] leading-snug"><?= e($adv['title']) ?></h3>
              <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] line-clamp-2"><?= e($adv['description'] ?? '') ?></p>
            </div>
          </div>
          <div class="flex items-center justify-between w-full pt-2 border-t border-[#BAE6FD]/60 dark:border-[#1E3A5F] text-xs font-black text-[#0284C7] dark:text-[#38BDF8]">
            <span>Tình huống nhập vai</span>
            <span class="inline-flex items-center gap-1 whitespace-nowrap">Khởi hành <?= engplay_icon('arrow-right', 'w-3.5 h-3.5') ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
</div>
