-- Master data. Safe to re-run (uses INSERT IGNORE / existence checks via unique keys).

INSERT IGNORE INTO departments (code, name_en, name_bn, seats, sort_order) VALUES
('CIV',  'Civil',                           'সিভিল',                           100, 1),
('ELE',  'Electrical',                      'ইলেকট্রিক্যাল',                    100, 2),
('POW',  'Power',                           'পাওয়ার',                          100, 3),
('ARC',  'Architecture',                    'আর্কিটেকচার',                      50,  4),
('MEC',  'Mechanical',                      'মেকানিক্যাল',                      100, 5),
('CST',  'Computer Science & Technology',   'কম্পিউটার সায়েন্স অ্যান্ড টেকনোলজি', 100, 6);

INSERT INTO shifts (name_en, name_bn, sort_order)
SELECT * FROM (SELECT 'Morning' AS name_en, 'মর্নিং' AS name_bn, 1 AS sort_order UNION ALL SELECT 'Day', 'ডে', 2) s
WHERE NOT EXISTS (SELECT 1 FROM shifts);

INSERT INTO boards (name_en, name_bn, sort_order)
SELECT * FROM (
    SELECT 'Barishal' AS name_en, 'বরিশাল' AS name_bn, 1 AS sort_order
    UNION ALL SELECT 'Chattogram', 'চট্টগ্রাম', 2
    UNION ALL SELECT 'Cumilla', 'কুমিল্লা', 3
    UNION ALL SELECT 'Dhaka', 'ঢাকা', 4
    UNION ALL SELECT 'Dinajpur', 'দিনাজপুর', 5
    UNION ALL SELECT 'Jashore', 'যশোর', 6
    UNION ALL SELECT 'Mymensingh', 'ময়মনসিংহ', 7
    UNION ALL SELECT 'Rajshahi', 'রাজশাহী', 8
    UNION ALL SELECT 'Sylhet', 'সিলেট', 9
    UNION ALL SELECT 'Madrasah', 'মাদ্রাসা', 10
    UNION ALL SELECT 'Technical (BTEB)', 'কারিগরি (বিটিইবি)', 11
) b
WHERE NOT EXISTS (SELECT 1 FROM boards);

INSERT INTO admission_sessions (title, session_year, fee_amount, start_date, end_date, is_active)
SELECT '2026-2027', 2026, 500.00, '2026-12-01', '2027-01-31', 1
WHERE NOT EXISTS (SELECT 1 FROM admission_sessions);

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('institute_name_bn', 'ফেনী পলিটেকনিক ইনস্টিটিউট'),
('institute_name_en', 'Feni Polytechnic Institute'),
('institute_address_bn', 'ফেনী'),
('institute_phone', ''),
('institute_email', ''),
('admission_instructions_bn', 'ভর্তির যোগ্যতা: এসএসসি বা সমমান পরীক্ষায় উত্তীর্ণ।\nভর্তি ফরম পূরণ করতে "ভর্তি হোন" বাটনে ক্লিক করুন।\nসঠিক এসএসসি রোল, রেজিস্ট্রেশন ও বোর্ডের তথ্য দিন।\nরেজিস্ট্রেশন শেষে একটি সিকিউরিটি কী দেওয়া হবে। এটি সংরক্ষণ করা আপনার নিজের দায়িত্ব।\nএসএসসি পাসের বছর, রোল নম্বর ও সিকিউরিটি কী দিয়ে লগইন করে ভর্তির অবস্থা দেখুন।\nব্যাংকে ভর্তি ফি জমা দিয়ে রসিদের ছবি ভর্তি ফরমের সাথে সংযুক্ত করুন। আবেদন জমার পর লগইন করে ভর্তি ফরম ডাউনলোড করুন; পেমেন্ট যাচাই হলে মানি রিসিপ্ট পাওয়া যাবে।');
