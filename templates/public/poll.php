<?php
/** @var array $poll; @var array|null $own; @var array|null $old; @var array $items; @var array $summary; @var array $names */
$token = $poll['token'];
$emailReq = (int) ($poll['email_required'] ?? 1);
$own = $own ?? null;
// Rejected input (validation error) wins over the stored entry.
$src = $old ?? $own ?? [];
$sel = $src['selections'] ?? [];
$vName = (string) ($src['name'] ?? '');
$vEmail = (string) ($src['email'] ?? '');
$showWho = $poll['visibility'] === 'who_and_what';
$entries = array_column($summary, 'entries', 'id');
?>
<div class="card card--pad-lg">
    <p class="eyebrow"><?= e(t('poll.eyebrow')) ?></p>
    <h1><?= e($poll['title']) ?></h1>
    <?php if ($poll['event_date']): ?>
        <p class="muted" style="margin-top:-4px;">📅 <?= e(t('poll.needed_on')) ?> <strong><?= e(fmt_date($poll['event_date'])) ?></strong></p>
    <?php endif; ?>
    <?php if ($poll['description']): ?>
        <p style="white-space:pre-line;"><?= e($poll['description']) ?></p>
    <?php endif; ?>
</div>

<?php if ($own !== null): ?>
    <div class="flash flash--info"><?= e(t('poll.editing')) ?></div>
<?php endif; ?>

<?php if (!$items): ?>
    <div class="card"><p class="muted" style="margin:0;"><?= e(t('poll.no_things')) ?></p></div>
<?php else: ?>
<form method="post" action="<?= e(base_url()) ?>/index.php?<?= e(http_build_query(['r' => 'poll_submit', 'token' => $token])) ?>">
    <?= csrf_field() ?>

    <div class="card">
        <h2><?= e(t('poll.choose_title')) ?></h2>
        <p class="hint" style="margin-bottom:14px;"><?= e(t('poll.choose_hint')) ?></p>
        <ul class="bring">
            <?php foreach ($items as $it): $iid = (int) $it['id']; ?>
                <?php $isSel = array_key_exists($iid, $sel); ?>
                <li class="bring__item" data-checked="<?= $isSel ? '1' : '0' ?>">
                    <div class="bring__top">
                        <input type="checkbox" id="item<?= $iid ?>" name="items[<?= $iid ?>]" value="1" <?= $isSel ? 'checked' : '' ?><?= $showWho ? ' aria-describedby="who' . $iid . '"' : '' ?>>
                        <label for="item<?= $iid ?>"><?= e($it['label']) ?></label>
                    </div>
                    <?php if ($showWho): ?>
                        <div class="bring__who" id="who<?= $iid ?>">
                            <?php if (!empty($entries[$iid])): ?>
                                <span class="bring__who-label"><?= e(t('poll.already_title')) ?>:</span>
                                <?php foreach ($entries[$iid] as $en): ?>
                                    <span class="person"><?= e($en['name']) ?><?php if (trim((string) $en['detail']) !== ''): ?> · <?= e($en['detail']) ?><?php endif; ?></span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="muted"><?= e(t('poll.nobody_yet')) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <div class="bring__detail" <?= $isSel ? '' : 'hidden' ?>>
                        <input type="text" name="detail[<?= $iid ?>]" value="<?= e($sel[$iid] ?? '') ?>" maxlength="<?= LIMIT_DETAIL ?>" placeholder="<?= e(t('poll.detail_ph')) ?>" aria-label="<?= e(t('poll.detail') . ': ' . $it['label']) ?>">
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="card stack">
        <h2><?= e(t('poll.your_data')) ?></h2>
        <div class="field">
            <label for="name"><?= e(t('poll.name')) ?> *</label>
            <input type="text" id="name" name="name" value="<?= e($vName) ?>" autocomplete="name" maxlength="<?= LIMIT_NAME ?>" required>
        </div>
        <div class="field">
            <label for="email"><?= e(t('poll.email')) ?> <?= $emailReq ? '*' : '<span class="muted" style="font-weight:400;">' . e(t('poll.optional')) . '</span>' ?></label>
            <input type="email" id="email" name="email" value="<?= e($vEmail) ?>" autocomplete="email" maxlength="<?= LIMIT_EMAIL ?>" <?= $emailReq ? 'required' : '' ?>>
            <p class="hint"><?= $emailReq ? e(t('poll.email_hint_required')) : e(t('poll.email_hint_optional')) ?></p>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn--lg"><?= e(t($own !== null ? 'poll.save' : 'poll.submit')) ?></button>
        </div>
    </div>
</form>
<?php if ($own !== null): ?>
    <form method="post" class="card" action="<?= e(base_url()) ?>/index.php?<?= e(http_build_query(['r' => 'poll_submit', 'token' => $token])) ?>" data-confirm="<?= e(t('poll.withdraw_confirm')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="withdraw" value="1">
        <p class="hint"><?= e(t('poll.withdraw_hint')) ?></p>
        <button type="submit" class="btn btn--danger"><?= e(t('poll.withdraw')) ?></button>
    </form>
<?php endif; ?>
<?php endif; ?>

<?php if ($poll['visibility'] === 'names_only' && $names): ?>
    <div class="card">
        <h2><?= e(t('poll.already_names', ['n' => count($names)])) ?></h2>
        <div class="tag-people">
            <?php foreach ($names as $n): ?><span class="person"><?= e($n) ?></span><?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>
