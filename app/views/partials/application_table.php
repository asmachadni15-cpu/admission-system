<?php
/** Admin table of applications. @var array $rows from application_search() */
if (!$rows): ?>
    <p class="text-sm text-slate-500"><?= te('list.empty') ?></p>
    <?php return;
endif; ?>
<div class="overflow-x-auto">
    <table class="table-simple whitespace-nowrap">
        <thead>
        <tr>
            <th scope="col"><?= te('list.app_no') ?></th>
            <th scope="col"><?= te('list.name') ?></th>
            <th scope="col"><?= te('list.ssc') ?></th>
            <th scope="col"><?= te('field.department_id') ?></th>
            <th scope="col"><?= te('field.shift_id') ?></th>
            <th scope="col"><?= te('field.status') ?></th>
            <th scope="col"><?= te('field.payment_status') ?></th>
            <th scope="col"><?= te('list.date') ?></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr class="hover:bg-slate-50">
                <td><a class="font-medium text-brand-700 hover:underline" href="<?= e(url('admin/application.php?id=' . $r['id'])) ?>"><?= e($r['application_no']) ?></a></td>
                <td>
                    <span class="block"><?= e($r['name_en']) ?></span>
                    <span class="block text-xs text-slate-500" lang="bn"><?= e($r['name_bn']) ?></span>
                </td>
                <td><?= e($r['ssc_roll']) ?> / <?= e($r['ssc_year']) ?></td>
                <td><?= e($r['department_en']) ?></td>
                <td><?= e($r['shift_en']) ?></td>
                <td><?= status_badge($r['status']) ?></td>
                <td><?= payment_badge($r['payment_status']) ?></td>
                <td><?= e(format_date($r['created_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
