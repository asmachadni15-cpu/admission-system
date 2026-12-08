<?php
/**
 * Layout of the printable documents (admission form, money receipt). The document is always Bangla,
 * for students and admins alike; only the on-screen toolbar follows the viewer's panel language.
 *
 * @var string $title        browser title — also the suggested PDF file name
 * @var string $heading      document heading
 * @var array  $toolbar      back (URL), backLabel, printLabel, lang
 */
$contact = array_filter([
    setting('institute_address_bn'),
    setting('institute_phone') !== '' ? t('doc.phone') . ': ' . bn_digits(setting('institute_phone')) : '',
    setting('institute_email'),
]);
?><!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?></title>
    <link rel="icon" href="<?= e(asset('img/logo.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/icofont.min.css')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body>
<div class="no-print mx-auto flex max-w-[210mm] items-center justify-between gap-3 px-4 py-4" lang="<?= e($toolbar['lang']) ?>">
    <a href="<?= e($toolbar['back']) ?>" class="btn-secondary"><?= icon('arrow-left') ?><?= e($toolbar['backLabel']) ?></a>
    <button type="button" class="btn-primary" data-print><?= icon('print') ?><?= e($toolbar['printLabel']) ?></button>
</div>

<main class="print-page mx-auto mb-8 max-w-[210mm] border border-slate-200 bg-white p-5 text-[13px] leading-snug shadow-sm sm:p-[12mm]">
    <header class="flex items-center gap-4 border-b-2 border-brand-600 pb-2">
        <img src="<?= e(asset('img/logo.png')) ?>" alt="" class="h-16 w-16 shrink-0">
        <div class="grow text-center">
            <p class="text-2xl font-bold text-ink-700"><?= e(setting('institute_name_bn', t('site.name'))) ?></p>
            <p class="text-sm text-slate-600" lang="en"><?= e(setting('institute_name_en')) ?></p>
            <p class="text-xs text-slate-600"><?= e(implode(' · ', $contact)) ?></p>
        </div>
        <div class="hidden w-16 shrink-0 sm:block print:block" aria-hidden="true"></div>
    </header>

    <h1 class="mx-auto my-2 w-fit rounded border border-ink-700 px-5 py-1 text-base font-semibold text-ink-700"><?= e($heading) ?></h1>
