<?php
// Student / public panel strings (Bangla). Use t('key') — never hard-code text in views.
return [
    // Site
    'site.name'      => 'ফেনী পলিটেকনিক ইনস্টিটিউট',
    'site.tagline'   => 'অনলাইন ভর্তি পোর্টাল',
    'site.est'       => 'স্থাপিত-১৯৬৪',

    // Navigation
    'nav.home'       => 'হোম',
    'nav.admission'  => 'ভর্তি',
    'nav.login'      => 'লগইন',
    'nav.dashboard'  => 'ড্যাশবোর্ড',
    'nav.logout'     => 'লগআউট',
    'nav.menu'       => 'মেনু',

    // Footer
    'footer.copy'    => '© :year ফেনী পলিটেকনিক ইনস্টিটিউট। সর্বস্বত্ব সংরক্ষিত।',
    'footer.admin'   => 'অ্যাডমিন লগইন',

    // Common
    'common.submit'  => 'জমা দিন',
    'common.save'    => 'সংরক্ষণ করুন',
    'common.cancel'  => 'বাতিল',
    'common.back'    => 'ফিরে যান',
    'common.print'   => 'প্রিন্ট / PDF সংরক্ষণ',
    'common.copy'    => 'কপি করুন',
    'common.copied'  => 'কপি হয়েছে',
    'common.close'   => 'বন্ধ করুন',
    'common.required'=> 'আবশ্যক',
    'common.select'  => '— নির্বাচন করুন —',
    'common.yes'     => 'হ্যাঁ',
    'common.no'      => 'না',

    // Statuses
    'status.pending'      => 'অপেক্ষমাণ',
    'status.under_review' => 'যাচাই চলছে',
    'status.approved'     => 'ভর্তি নিশ্চিত',
    'status.rejected'     => 'বাতিল',
    'status.waitlisted'   => 'অপেক্ষমাণ তালিকা',
    'payment.unpaid'      => 'অপরিশোধিত',
    'payment.submitted'   => 'যাচাইয়ের অপেক্ষায়',
    'payment.verified'    => 'পরিশোধিত',

    // Auth
    'auth.login_required' => 'অনুগ্রহ করে আগে লগইন করুন।',
    'auth.invalid'        => 'পাসের বছর, রোল নম্বর বা সিকিউরিটি কী সঠিক নয়।',
    'auth.locked'         => 'অনেকবার ভুল চেষ্টা করা হয়েছে। কিছুক্ষণ পর আবার চেষ্টা করুন।',
    'auth.logged_out'     => 'আপনি সফলভাবে লগআউট করেছেন।',

    // Errors
    'error.400'      => 'অনুরোধটি সঠিক নয়।',
    'error.403'      => 'এই পৃষ্ঠা দেখার অনুমতি আপনার নেই।',
    'error.404'      => 'পৃষ্ঠাটি খুঁজে পাওয়া যায়নি।',
    'error.419'      => 'অনুরোধের মেয়াদ শেষ হয়েছে। পৃষ্ঠাটি রিফ্রেশ করে আবার চেষ্টা করুন।',
    'error.429'      => 'অনেক বেশি অনুরোধ করা হয়েছে। কিছুক্ষণ পর আবার চেষ্টা করুন।',
    'error.500'      => 'দুঃখিত, কিছু ভুল হয়েছে। অনুগ্রহ করে পরে আবার চেষ্টা করুন।',
    'error.home'     => 'হোম পেজে ফিরে যান',

    // Upload
    'upload.required' => 'একটি ছবি নির্বাচন করুন।',
    'upload.too_large'=> 'ফাইলের সাইজ অনেক বড়।',
    'upload.bad_type' => 'শুধুমাত্র JPG বা PNG ছবি দেওয়া যাবে।',
    'upload.failed'   => 'ফাইল আপলোড করা যায়নি। আবার চেষ্টা করুন।',

    // Validation (:label = field label)
    'validation.required'  => ':label আবশ্যক।',
    'validation.max'       => ':label সর্বোচ্চ :max অক্ষরের হতে পারবে।',
    'validation.min'       => ':label কমপক্ষে :min অক্ষরের হতে হবে।',
    'validation.in'        => ':label এর মান সঠিক নয়।',
    'validation.numeric'   => ':label শুধুমাত্র সংখ্যা হতে হবে।',
    'validation.digits'    => ':label অবশ্যই :digits অঙ্কের হতে হবে।',
    'validation.date'      => ':label সঠিক তারিখ নয়।',
    'validation.past_date' => ':label অতীতের তারিখ হতে হবে।',
    'validation.mobile_bd' => 'সঠিক মোবাইল নম্বর দিন (যেমন: 01XXXXXXXXX)।',
    'validation.bn_text'   => ':label বাংলায় লিখুন।',
    'validation.en_text'   => ':label ইংরেজিতে (A-Z) লিখুন।',
    'validation.email'     => 'সঠিক ইমেইল ঠিকানা দিন।',
    'validation.gpa'       => ':label ০.০০ থেকে ৫.০০ এর মধ্যে হতে হবে।',
    'validation.same'      => ':label মিলছে না।',
    'validation.year'      => ':label সঠিক সাল নয়।',
];
