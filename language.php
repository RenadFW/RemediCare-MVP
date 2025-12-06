<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('t')) {
    $translations = [
        'en' => [
            'welcome' => 'Welcome',
            'dashboard' => 'Dashboard',
            'medications' => 'Medications',
            'appointments' => 'Appointments',
            'communication' => 'Communication',
            'profile' => 'Profile',
            'logout' => 'Logout',
            'add_medication' => 'Add Medication',
            'medication_name' => 'Medication Name',
            'dosage' => 'Dosage',
            'frequency' => 'Frequency',
            'instructions' => 'Instructions',
            'save' => 'Save',
            'delete' => 'Delete',
            'edit' => 'Edit',
            'taken' => 'Taken',
            'missed' => 'Missed',
            'overdue' => 'Overdue',
            'active' => 'Active',
            'inactive' => 'Inactive',
            'patient' => 'Patient',
            'doctor' => 'Doctor',
            'specialization' => 'Specialization',
            'license_number' => 'License Number',
            'date_of_birth' => 'Date of Birth',
            'emergency_contact' => 'Emergency Contact',
            'medical_history' => 'Medical History',
            'prescriptions' => 'Prescriptions',
            'patients' => 'Patients',
            'start_date' => 'Start Date',
            'end_date' => 'End Date',
            'optional' => 'Optional'
        ],
        'ar' => [
            'welcome' => 'مرحباً',
            'dashboard' => 'لوحة التحكم',
            'medications' => 'الأدوية',
            'appointments' => 'المواعيد',
            'communication' => 'التواصل',
            'profile' => 'الملف الشخصي',
            'logout' => 'تسجيل الخروج',
            'add_medication' => 'إضافة دواء',
            'medication_name' => 'اسم الدواء',
            'dosage' => 'الجرعة',
            'frequency' => 'التكرار',
            'instructions' => 'التعليمات',
            'save' => 'حفظ',
            'delete' => 'حذف',
            'edit' => 'تعديل',
            'taken' => 'تم تناوله',
            'missed' => 'مفقود',
            'overdue' => 'متأخر',
            'active' => 'نشط',
            'inactive' => 'غير نشط',
            'patient' => 'مريض',
            'doctor' => 'طبيب',
            'specialization' => 'التخصص',
            'license_number' => 'رقم الرخصة',
            'date_of_birth' => 'تاريخ الميلاد',
            'emergency_contact' => 'رقم الطوارئ',
            'medical_history' => 'التاريخ الطبي',
            'prescriptions' => 'الوصفات',
            'patients' => 'المرضى',
            'start_date' => 'تاريخ البدء',
            'end_date' => 'تاريخ الانتهاء',
            'optional' => 'اختياري'
        ]
    ];

    if (isset($_GET['lang']) && array_key_exists($_GET['lang'], $translations)) {
        $_SESSION['lang'] = $_GET['lang'];
    } elseif (!isset($_SESSION['lang'])) {
        $_SESSION['lang'] = 'en';
    }

    $current_lang = $_SESSION['lang'];

    function t($key) {
        global $translations, $current_lang;
        return isset($translations[$current_lang][$key]) ? $translations[$current_lang][$key] : $key;
    }

    function get_text_direction() {
        global $current_lang;
        return $current_lang == 'ar' ? 'rtl' : 'ltr';
    }
}
?>