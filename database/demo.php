<?php
declare(strict_types=1);

/**
 * CLI: fill the database with fake applicants for demos and manual testing.
 *
 *   php database/demo.php [--count=25]      add demo applicants (Bangladeshi names; identified for removal by mobile 01700000xxx)
 *   php database/demo.php --remove          delete every demo applicant and its files again
 *
 * Demo applicants all use SSC year = last year and rolls 900001+, so they never clash with real ones.
 * Prints the login (year, roll, security key) of the first 3 so you can try the student panel.
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only.');
}
const PANEL = 'public';
require __DIR__ . '/../app/bootstrap.php';
require_once APP_PATH . '/models/admission.php';

const DEMO_MOBILE_PREFIX = '01700000';

function demo_remove(): int
{
    $pdo = db();
    $rows = db_all('SELECT id, photo_path, doc_confirmation_path, doc_transcript_path, doc_payment_path
                      FROM applications WHERE mobile_no LIKE ?', [DEMO_MOBILE_PREFIX . '%']);
    $pdo->beginTransaction();
    foreach ($rows as $r) {
        foreach (['receipts', 'payments', 'application_status_history'] as $t) {
            db_query("DELETE FROM $t WHERE application_id = ?", [$r['id']]);
        }
        db_query("DELETE FROM activity_logs WHERE entity = 'application' AND entity_id = ?", [$r['id']]);
        db_query('DELETE FROM applications WHERE id = ?', [$r['id']]);
    }
    $pdo->commit();
    foreach ($rows as $r) {
        delete_uploads([$r['photo_path'], $r['doc_confirmation_path'], $r['doc_transcript_path'], $r['doc_payment_path']]);
    }
    return count($rows);
}

/** Write a tiny valid PNG into storage/uploads/{subdir}/ and return its relative path. */
function demo_file(string $subdir): string
{
    static $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    $dir = rtrim((string)config('upload.dir'), '/\\') . '/' . $subdir;
    is_dir($dir) || mkdir($dir, 0775, true);
    $name = bin2hex(random_bytes(16)) . '.png';
    file_put_contents($dir . '/' . $name, base64_decode($png));
    return $subdir . '/' . $name;
}

$opts = getopt('', ['count::', 'remove']);
if (isset($opts['remove'])) {
    echo 'Removed ' . demo_remove() . " demo applicant(s).\n";
    exit(0);
}

$session = active_session() ?? throw new RuntimeException('No active admission session. Create one in the admin panel first.');
$lists = admission_lists();
$depts = array_keys($lists['departments']);
$shifts = array_keys($lists['shifts']);
$boards = array_keys($lists['boards']);
$count = max(1, min(500, (int)($opts['count'] ?? 25)));
$year = (int)date('Y') - 1;

$names = [
    ['মোঃ রাকিবুল হাসান', 'Md. Rakibul Hasan'], ['সুমাইয়া আক্তার', 'Sumaiya Akter'], ['নাহিদ ইসলাম', 'Nahid Islam'],
    ['তানজিলা বেগম', 'Tanzila Begum'], ['ফারহান চৌধুরী', 'Farhan Chowdhury'], ['মেহজাবিন খানম', 'Mehjabin Khanam'],
    ['আরিফুল হক', 'Ariful Haque'], ['জান্নাতুল ফেরদৌস', 'Jannatul Ferdous'], ['শাহরিয়ার আহমেদ', 'Shahriar Ahmed'],
    ['মোঃ সোহেল রানা', 'Md. Sohel Rana'], ['ফাতেমা তুজ জোহরা', 'Fatema Tuz Zohra'], ['আবদুল্লাহ আল মামুন', 'Abdullah Al Mamun'],
    ['নুসরাত জাহান', 'Nusrat Jahan'], ['ইমরান হোসেন', 'Imran Hossain'], ['সাদিয়া সুলতানা', 'Sadia Sultana'],
    ['মাহফুজ আলম', 'Mahfuz Alam'], ['রুবিনা ইয়াসমিন', 'Rubina Yasmin'], ['তানভীর আহমেদ', 'Tanvir Ahmed'],
];
$fathers = [
    ['মোঃ আবদুর রহিম', 'Md. Abdur Rahim'], ['মোঃ কামাল উদ্দিন', 'Md. Kamal Uddin'], ['আবুল কালাম', 'Abul Kalam'],
    ['মোঃ শহিদুল ইসলাম', 'Md. Shahidul Islam'], ['নুরুল আমিন', 'Nurul Amin'], ['মোঃ জাহাঙ্গীর আলম', 'Md. Jahangir Alam'],
    ['আবদুল মান্নান', 'Abdul Mannan'], ['মোঃ হারুন অর রশিদ', 'Md. Harun Or Rashid'],
];
$mothers = [
    ['মোছাঃ রোকেয়া বেগম', 'Mst. Rokeya Begum'], ['মোছাঃ শিরিনা আক্তার', 'Mst. Shirina Akter'], ['ফাতেমা খাতুন', 'Fatema Khatun'],
    ['মোছাঃ নাসিমা বেগম', 'Mst. Nasima Begum'], ['সালমা আক্তার', 'Salma Akter'], ['মোছাঃ হালিমা খাতুন', 'Mst. Halima Khatun'],
    ['রহিমা বেগম', 'Rahima Begum'], ['মোছাঃ জেসমিন আরা', 'Mst. Jesmin Ara'],
];
$addresses = [
    'গ্রাম: উত্তর শর্শদী, ডাকঘর: ফেনী সদর, ফেনী', 'মহিপাল, ফেনী সদর, ফেনী', 'ট্রাংক রোড, ফেনী পৌরসভা, ফেনী',
    'গ্রাম: ছাগলনাইয়া সদর, ছাগলনাইয়া, ফেনী', 'গ্রাম: দাগনভূঞা সদর, দাগনভূঞা, ফেনী', 'গ্রাম: পরশুরাম সদর, পরশুরাম, ফেনী',
    'গ্রাম: ফুলগাজী সদর, ফুলগাজী, ফেনী', 'গ্রাম: সোনাগাজী সদর, সোনাগাজী, ফেনী',
];
$statuses = ['pending', 'pending', 'pending', 'under_review', 'approved', 'rejected', 'waitlisted'];

$start = (int)db_value('SELECT COALESCE(MAX(ssc_roll + 0), 900000) FROM applications WHERE ssc_year = ? AND mobile_no LIKE ?', [$year, DEMO_MOBILE_PREFIX . '%']);
$made = 0;
for ($i = 1; $i <= $count; $i++) {
    $roll = (string)($start + $i);
    $n = $names[array_rand($names)];
    $f = $fathers[array_rand($fathers)];
    $m = $mothers[array_rand($mothers)];
    $addr = $addresses[array_rand($addresses)];
    $files = [
        'photo' => demo_file('photos'), 'confirmation' => demo_file('docs'),
        'transcript' => demo_file('docs'), 'payment' => demo_file('docs'),
    ];
    $data = [
        'name_bn' => $n[0], 'name_en' => $n[1],
        'father_name_bn' => $f[0], 'father_name_en' => $f[1],
        'mother_name_bn' => $m[0], 'mother_name_en' => $m[1],
        'date_of_birth' => (($year - 16) . '-0' . random_int(1, 9) . '-1' . random_int(0, 9)), 'gender' => random_int(0, 1) ? 'male' : 'female',
        'mobile_no' => DEMO_MOBILE_PREFIX . str_pad((string)$i, 3, '0', STR_PAD_LEFT), 'email' => '',
        'present_address' => $addr, 'permanent_address' => $addr,
        'ssc_year' => (string)$year, 'ssc_roll' => $roll, 'ssc_board_id' => (string)$boards[array_rand($boards)],
        'ssc_reg_no' => '1' . random_int(100000000, 999999999), 'ssc_gpa' => number_format(random_int(300, 500) / 100, 2),
        'ssc_group' => ADMISSION_GROUPS[array_rand(ADMISSION_GROUPS)], 'department_id' => (string)$depts[array_rand($depts)], 'shift_id' => (string)$shifts[array_rand($shifts)],
    ];
    try {
        $r = create_application($data, $files, $session);
    } catch (DuplicateApplicationException) {
        delete_uploads($files);
        continue;
    }
    $made++;
    $status = $statuses[array_rand($statuses)];
    if ($status !== 'pending') {
        db_query('UPDATE applications SET status = ? WHERE id = ?', [$status, $r['id']]);
        db_query('INSERT INTO application_status_history (application_id, from_status, to_status) VALUES (?, ?, ?)', [$r['id'], 'pending', $status]);
    }
    if ($made <= 3) {
        printf("Login: year %d  roll %s  key %s   (%s)\n", $year, $roll, format_security_key($r['security_key']), $r['application_no']);
    }
}
echo "Created $made demo applicant(s). Remove with: php database/demo.php --remove\n";
