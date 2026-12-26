<script>
/**
 * Pharmasis Multilingual Localization Engine (i18n) & AI Drug Humanizer
 * Supports 11 Global Languages with Clean Minimalist iOS Glass Preloader
 */

const PHARMASIS_LANGUAGES = [
    { code: 'en', name: 'English', native: 'English', dir: 'ltr' },
    { code: 'id', name: 'Indonesian', native: 'Bahasa Indonesia', dir: 'ltr' },
    { code: 'ja', name: 'Japanese', native: '日本語', dir: 'ltr' },
    { code: 'es', name: 'Spanish', native: 'Español', dir: 'ltr' },
    { code: 'zh', name: 'Chinese', native: '简体中文', dir: 'ltr' },
    { code: 'ar', name: 'Arabic', native: 'العربية', dir: 'rtl' },
    { code: 'fr', name: 'French', native: 'Français', dir: 'ltr' },
    { code: 'de', name: 'German', native: 'Deutsch', dir: 'ltr' },
    { code: 'ko', name: 'Korean', native: '한국어', dir: 'ltr' },
    { code: 'pt', name: 'Portuguese', native: 'Português', dir: 'ltr' },
    { code: 'ru', name: 'Russian', native: 'Русский', dir: 'ltr' },
];

const PHARMASIS_TRANSLATIONS = {
    // ── 1. ENGLISH ──
    en: {
        partner_concept: "Healthcare partnerships",
        partner_supported: "Supported by",
        partner_pending: "Partnership concept · No partners announced",
        partner_hospitals: "Hospitals",
        partner_clinics: "Primary care clinics",
        partner_pharmacies: "Pharmacies",
        partner_health_centres: "Community health centers",
        partner_pause: "Pause",
        partner_resume: "Resume",
        med_repo_original_language: "Medical reference text is displayed in its original language.",
        med_repo_reference_only: "Reference excerpt. Not clinically verified.",
        med_repo_no_reference: "Reference information unavailable",

        hero_step_1: 'Describe what you feel',
        hero_step_2: 'Answer AI screening',
        hero_step_3: "Review your consultation notes",
        hero_tab_type: 'Type',
        hero_tab_voice: 'Voice',
        hero_tab_search: 'Search Medicine',
        nav_home: 'Home',
        nav_interactions: 'Interactions',
        nav_browse: 'Browse Medicines',
        nav_facilities: "Facilities",
        nav_search_placeholder: 'Search medicines, generics, drug classes…',
        nav_search_mobile: 'Search medicines…',
        nav_see_all: 'See all results for',
        nav_no_result: 'No medicine found for',
        
        hero_badge: 'Next-Gen Clinical Intelligence',
        hero_title_1: "Understand your symptoms",
        hero_title_2: "before your consultation.",
        hero_desc: "Describe what you are experiencing. MediCore helps organize your symptoms, ask relevant follow-up questions and prepare a summary to discuss with a healthcare professional.",
        hero_placeholder: "Describe your symptoms in detail... Example: I've had a dry cough and a 38°C fever since two days ago, along with a headache and fatigue.",
        hero_hint: 'Describe your symptoms... Press Enter to start screening.',
        hero_btn_start: 'Start AI Screening',
        hero_quick_chips: 'Quick Clinical Queries:',

        inquiries_badge: 'Clinical Inquiries Overview',
        inquiries_title: 'Symptom Case Studies & Real-Time Triage',
        inquiries_desc: 'Explore authentic patient presentations processed through the MediCore multi-tier clinical verification engine.',
        inquiries_card_tab: 'CLINICAL PROTOCOL',
        inquiries_reported: 'Reported Symptoms',
        inquiries_action: 'Initiate AI Assessment',

        // Active Medicine Repository
        med_repo_badge: "Medicine references",
        med_repo_title_1: "Explore the medicine",
        med_repo_title_2: "reference directory",
        fallback_title: 'Unable to continue',
        fallback_retry: 'Try again',
        catalog_toast_title: 'Medicine catalog status',
        catalog_toast_fallback: 'Local catalog unavailable. Showing OpenFDA reference entries instead.',
        catalog_toast_unavailable: 'Local catalog unavailable. No alternate reference entries could be retrieved.',
        catalog_source_label: 'Reference source: OpenFDA',
        catalog_source_limited: 'Local catalog unavailable; coverage may be limited.',
        catalog_source_caution: 'U.S. drug-label references do not confirm local approval or individual suitability.',
        catalog_source_empty: 'Reference entries not available',
        catalog_source_retry: 'The local catalog is unavailable and no alternate entries were retrieved. Please try again later.',
        med_repo_desc: 'Hover anywhere over the catalog to pause and inspect formulations in detail.',
        med_repo_autoscroll: 'Auto-scrolling · Hover to pause',
        med_repo_browse_btn: 'Browse Full Directory',
        med_repo_quick_info: 'Quick Info',
        med_repo_monograph: 'Monograph',
        med_repo_indications: 'Therapeutic Indications',
        med_repo_adverse: 'Notable Adverse Effects & Precautions',
        med_repo_analyze_btn: 'Analyze with MediCheck',
        med_repo_open_monograph: 'Open Full Monograph',
        med_repo_ai_badge: 'AI Humanized Summary',
        med_repo_context_lang: 'Context Language',
        med_repo_switch_lang_btn: 'Change Context Language',
        med_repo_generic: 'Generic',
        med_repo_standard_formulation: 'Standard Formulation',

        arch_badge: 'Architecture & Engine',
        arch_title: 'MediCore Clinical Architecture',
        arch_desc: 'Three specialized layers engineered to convert unstructured human experience into validated clinical insights.',
        tab_medifacts_name: 'MediFacts',
        tab_medifacts_desc: 'Pharmacological & Interaction Engine',
        tab_medicheck_name: 'MediCheck',
        tab_medicheck_desc: 'Multi-Turn Symptom Triage',
        tab_medicombo_name: 'MediCombo',
        tab_medicombo_desc: 'Complex Multi-Drug Compatibility',

        dossier_query_title: '01 / Sample Query & Clinical Entry',
        dossier_pipeline_title: '02 / Execution Pipeline',
        dossier_output_title: '03 / Clinical Output Preview',

        case1_query: 'Patient in mid-50s on long-term Lisinopril for hypertension presents with new-onset dry nagging cough persisting for 4 weeks.',
        case1_patient_out: 'Dry cough is a known, non-allergic effect of ACE inhibitors occurring in 10-20% of patients due to bradykinin accumulation. Not infectious.',
        case1_clinician_out: "Discuss this example with a qualified clinician. Do not change medication based on an illustrative case.",

        case2_query: '42yo female reporting 3 days of progressive right upper quadrant abdominal pain postprandially, with mild nausea and low-grade fever.',
        case2_patient_out: 'Symptoms indicate gallbladder inflammation (biliary colic or cholecystitis). Requires direct physical exam and ultrasound.',
        case2_clinician_out: 'Differential: Acute cholecystitis vs symptomatic cholelithiasis. Recommended labs: CBC, LFTs, Lipase, Right upper quadrant ultrasound.',

        case3_query: '70yo male taking Warfarin for atrial fibrillation started on high-dose Fluconazole for oral candidiasis.',
        case3_patient_out: 'Major interaction alert: Fluconazole can significantly increase Warfarin bleeding risk. Contact your doctor or pharmacist before making any changes.',
        case3_clinician_out: "Discuss this example with a qualified clinician. Do not change medication based on an illustrative case.",

        mission_badge: 'Clinical Integrity',
        mission_title: "Our approach to clinical integrity",
        mission_desc: "Pharmasis helps people prepare for healthcare consultations and explore medicine references. Our focus is clear information, traceable sources and responsible use of AI. Clinical decisions remain with qualified healthcare professionals.",
        pillar_1_title: "Traceable reference sources",
        pillar_1_desc: "~16,000 historical WebMD entries and ~67,000 OpenFDA label records; ~83,000 raw entries pending deduplication, rights and pharmacist review.",
        pillar_2_title: "Draft safety screening",
        pillar_2_desc: "Urgency screening is a draft requiring clinician review.",
        pillar_3_title: 'Dual-Format Syntheses',
        pillar_3_desc: 'Produces easy-to-understand explanations for patients and concise summaries for physicians.',
        metric_1_label: "Raw reference entries",
        metric_2_label: "Triage validation status",
        metric_3_label: "Tested core languages",

        cta_badge: 'Direct Health Navigation',
        cta_title: "Find health and medicine information",
        cta_desc: "Search medicine references, review potential interactions and prepare for consultation.",
        cta_btn: 'Launch MediCore Screening',

        
        voice_tap_to_speak: 'Tap to speak (any language)',
        voice_recording_tap_stop: 'Recording: tap to stop',
        voice_preparing_questions: 'Preparing clinical questions...',
        voice_active_transcription: 'Voice transcription active',
        voice_recording_badge: 'Recording',
        search_medicine_placeholder: 'Search by medicine name...',
        search_button: 'Search',
        screening_header_title: 'Symptom Screening',
        screening_question_of: 'Question {0} of {1}',
        screening_your_symptoms: 'Your symptoms',
        screening_select_multiple: 'You can select more than one',
        screening_freetext_placeholder: 'Add your own details here (optional)...',
        screening_btn_back: 'Back',
        screening_btn_continue: 'Continue',
        screening_btn_skip: 'Skip',
        screening_final_step: 'Final step',
        screening_doctor_card_title: 'Doctor / Healthcare Provider',
        screening_doctor_card_desc: 'Detailed clinical conclusion: differential diagnosis, drug regimen, interactions, and management.',
        screening_patient_card_title: 'Patient / General Public',
        screening_patient_card_desc: 'A reassuring explanation, self-care, lifestyle tips, and guidance to a doctor.',
        concluding_building: 'Building conclusion...',
        concluding_step1_label: 'Summarizing your answers',
        concluding_step1_detail: 'Building the screening transcript · recognizing clinical entities',
        concluding_step2_label: 'Forming a likely condition',
        concluding_step2_detail: 'Differential diagnosis · clinical reasoning',
        concluding_step3_label: 'Building recommendations',
        concluding_step3_detail: 'Medicines / care · safety · next steps',
        concluding_step4_label: 'Conclusion ready to display',
        concluding_step4_detail: 'Validated JSON · report tailored to your role',
        concluding_wait: 'Please wait, preparing a conclusion tailored to your role...',
        result_report_clinical: 'Clinical Report',
        result_report_health: 'Health Report',
        result_new_analysis: 'New Analysis',
        result_symptoms_described: 'The symptoms you described',
        result_differential_title: 'Differential Diagnosis',
        result_differential_desc: 'Possible differentials based on the screening results',
        result_regimen_title: 'Pharmacologic Regimen',
        result_regimen_desc: 'Tap a medicine name for full details',
        result_interactions_title: 'Drug Interactions',
        result_management_title: 'Management',
        result_redflags_title: 'Red Flags',
        result_summary_title: 'Clinical Summary',
        result_export_pdf_title: 'Clinical document',
        result_export_pdf_desc: 'Export this formal summary for medical records or referrals.',
        result_export_pdf_btn: 'Clinical PDF',
        result_likely_condition: 'Likely Condition',
        result_selfcare_title: 'Self-Care',
        result_lifestyle_title: 'Lifestyle Adjustments',
        result_seek_care_title: 'When to Seek Medical Care',
        result_should_see_title: 'You Should See',
        result_what_to_ask_title: 'What to Ask Your Doctor',
        result_facilities_title: 'Nearby Healthcare Facilities',
        result_disclaimer: 'This report is for educational purposes only. Always consult a healthcare professional.',
        result_btn_copy: 'Copy Report',
        result_btn_copied: 'Copied to Clipboard!',
        result_btn_share: 'Share',
        result_btn_save_pdf: 'Save PDF',
        result_btn_start_over: 'Start Over',
        kiosk_title: 'Finished reading?',
        kiosk_desc: 'This page will reset automatically in {0} seconds so it is ready for the next person.',
        kiosk_wait: 'Wait',
        kiosk_done: 'Done',
        kiosk_hint: '"Wait" adds 1 more minute · "Done" starts over right away',
        mc_facts_badge: 'Medical Facts',
        mc_combo_badge: 'Facts + Screening',
        mc_patient_header: 'For Patient / General Public',
        mc_self_care_header: 'Self-Care Steps',
        mc_recommended_doctor: 'Recommended Doctor:',
        mc_pathophysiology: 'Pathophysiology',
        mc_workup: 'Recommended Workup',
        mc_drug_regimen: 'Drug Regimen Considerations',
        mc_facts_brief: 'Medical Facts Brief',
        mc_facts_in_screening: 'Educational context from your query',
        mc_mode_clinician: 'Clinician Mode (Doctor / Healthcare Professional)',
        mc_emergency_title: 'Immediate Emergency Care Required',
        mc_emergency_detected: 'Critical Triage Alert',
        mc_emergency_call_119: 'Call Emergency Services',
        mc_return_assessment: 'Return to Assessment & Edit',
        mc_copy_emergency: 'Copy Emergency Guidance',
        mc_back: 'Back',
        mc_extra_screening_notice: 'Additional screening questions are being prepared below ↓',
        mc_disclaimer_notice: '⚠️ This information is educational and does not replace consultation with a licensed healthcare professional.',
        preloader_loading_text: 'Changing language...',
        routing_analyzing: 'Analyzing your input...',
        routing_classifying: 'Classifying medical intent...',
        routing_routing: 'Routing to the right pipeline...',
        routing_processing: 'Processing medical knowledge...',
        routing_preparing: 'Preparing results for you...',
    },

    // ── 2. INDONESIAN ──
    id: {
        partner_concept: "Kemitraan fasilitas kesehatan",
        partner_supported: "Didukung oleh",
        partner_pending: "Konsep kemitraan · Belum ada mitra yang diumumkan",
        partner_hospitals: "Rumah sakit",
        partner_clinics: "Klinik layanan primer",
        partner_pharmacies: "Apotek",
        partner_health_centres: "Pusat kesehatan masyarakat",
        partner_pause: "Jeda",
        partner_resume: "Lanjutkan",
        med_repo_original_language: "Teks referensi medis ditampilkan dalam bahasa sumber aslinya.",
        med_repo_reference_only: "Kutipan referensi. Belum tervalidasi klinis.",
        med_repo_no_reference: "Informasi referensi belum tersedia",

        hero_step_1: 'Jelaskan keluhan Anda',
        hero_step_2: 'Jawab skrining AI',
        hero_step_3: "Tinjau catatan konsultasi",
        hero_tab_type: 'Ketik',
        hero_tab_voice: 'Suara',
        hero_tab_search: 'Cari Obat',
        nav_home: 'Beranda',
        nav_interactions: 'Interaksi Obat',
        nav_browse: 'Direktori Obat',
        nav_facilities: "Fasilitas",
        nav_search_placeholder: 'Cari obat, generik, golongan obat…',
        nav_search_mobile: 'Cari obat…',
        nav_see_all: 'Lihat semua hasil untuk',
        nav_no_result: 'Obat tidak ditemukan untuk',
        
        hero_badge: 'Kecerdasan Klinis Generasi Baru',
        hero_title_1: "Pahami keluhan Anda",
        hero_title_2: "sebelum berkonsultasi.",
        hero_desc: "Ceritakan gejala yang Anda rasakan. MediCore membantu menata keluhan, mengajukan pertanyaan lanjutan yang relevan, dan menyiapkan ringkasan untuk didiskusikan dengan tenaga kesehatan.",
        hero_placeholder: 'Jelaskan keluhan Anda secara detail... Contoh: Saya mengalami batuk kering dan demam 38°C sejak 2 hari lalu disertai sakit kepala dan badan lemas.',
        hero_hint: 'Jelaskan gejala Anda... Tekan Enter untuk memulai skrining.',
        hero_btn_start: 'Mulai Skrining AI',
        hero_quick_chips: 'Pencarian Klinis Cepat:',

        inquiries_badge: 'Ikhtisar Konsultasi Klinis',
        inquiries_title: 'Studi Kasus Gejala & Triase Real-Time',
        inquiries_desc: 'Pelajari berbagai presentasi klinis pasien yang diproses melalui mesin verifikasi bertingkat MediCore.',
        inquiries_card_tab: 'PROTOKOL KLINIS',
        inquiries_reported: 'Gejala Dilaporkan',
        inquiries_action: 'Mulai Penilaian AI',

        med_repo_badge: "Referensi obat",
        med_repo_title_1: "Jelajahi direktori",
        med_repo_title_2: "referensi obat",
        fallback_title: 'Belum dapat dilanjutkan',
        fallback_retry: 'Coba lagi',
        catalog_toast_title: 'Status katalog obat',
        catalog_toast_fallback: 'Katalog lokal belum tersedia. Menampilkan referensi OpenFDA sebagai alternatif.',
        catalog_toast_unavailable: 'Katalog lokal belum tersedia. Referensi alternatif belum berhasil diperoleh.',
        catalog_source_label: 'Sumber referensi: OpenFDA',
        catalog_source_limited: 'Katalog lokal belum tersedia; cakupan dapat terbatas.',
        catalog_source_caution: 'Referensi label obat AS tidak memastikan izin edar lokal atau kesesuaian untuk individu.',
        catalog_source_empty: 'Referensi obat belum tersedia',
        catalog_source_retry: 'Katalog lokal belum tersedia dan referensi alternatif belum diperoleh. Silakan coba kembali nanti.',
        med_repo_desc: 'Arahkan kursor ke katalog untuk menjeda dan memeriksa detail formulasi obat.',
        med_repo_autoscroll: 'Bergulir Otomatis · Arahkan untuk Jeda',
        med_repo_browse_btn: 'Jelajahi Direktori Lengkap',
        med_repo_quick_info: 'Info Ringkas',
        med_repo_monograph: 'Monograf',
        med_repo_indications: 'Indikasi Terapeutik',
        med_repo_adverse: 'Efek Samping & Perhatian Khusus',
        med_repo_analyze_btn: 'Analisis dengan MediCheck',
        med_repo_open_monograph: 'Buka Monograf Lengkap',
        med_repo_ai_badge: 'Ringkasan Dihumanisasi AI',
        med_repo_context_lang: 'Bahasa Konteks Data',
        med_repo_switch_lang_btn: 'Ubah Bahasa Detail',
        med_repo_generic: 'Generik',
        med_repo_standard_formulation: 'Formulasi Standar',

        arch_badge: 'Arsitektur & Mesin Analisis',
        arch_title: 'Arsitektur Klinis MediCore',
        arch_desc: 'Tiga lapisan terspesialisasi yang dirancang untuk mengubah keluhan subjektif menjadi wawasan klinis tervalidasi.',
        tab_medifacts_name: 'MediFacts',
        tab_medifacts_desc: 'Mesin Farmakologi & Interaksi',
        tab_medicheck_name: 'MediCheck',
        tab_medicheck_desc: 'Triase Gejala Multi-Tahap',
        tab_medicombo_name: 'MediCombo',
        tab_medicombo_desc: 'Kompatibilitas Multi-Obat Kompleks',

        dossier_query_title: '01 / Pertanyaan Sampel & Entri Klinis',
        dossier_pipeline_title: '02 / Alur Eksekusi Sistem',
        dossier_output_title: '03 / Pratinjau Luaran Klinis',

        case1_query: 'Pasien usia 50-an tahun mengonsumsi Lisinopril jangka panjang untuk hipertensi mengeluhkan batuk kering menetap selama 4 minggu.',
        case1_patient_out: 'Batuk kering merupakan efek samping non-alergi dari obat golongan ACE inhibitor pada 10-20% pasien akibat penumpukan bradikinin. Bukan infeksi.',
        case1_clinician_out: "Diskusikan contoh ini dengan tenaga kesehatan. Jangan mengubah obat berdasarkan contoh ilustratif.",

        case2_query: 'Wanita 42 tahun mengeluhkan nyeri perut kanan atas progresif pasca-makan selama 3 hari, mual ringan, dan demam subfebris.',
        case2_patient_out: 'Gejala mengarah pada radang kantung empedu (kolik bilier atau kolesistitis). Memerlukan pemeriksaan fisik dan USG abdomen langsung.',
        case2_clinician_out: 'Diagnosis banding: Kolesistitis akut vs kolelitiasis simtomatik. Usulan lab: Darah lengkap, fungsi hati, lipase, dan USG abdomen kanan atas.',

        case3_query: 'Pria 70 tahun pengguna Warfarin untuk fibrilasi atrium baru saja diresepkan Flukonazol dosis tinggi untuk kandidiasis oral.',
        case3_patient_out: 'Peringatan interaksi kritis: Flukonazol meningkatkan efek pengencer darah Warfarin secara drastis, memicu risiko perdarahan berbahaya.',
        case3_clinician_out: "Diskusikan contoh ini dengan tenaga kesehatan. Jangan mengubah obat berdasarkan contoh ilustratif.",

        mission_badge: 'Integritas Klinis',
        mission_title: "Pendekatan kami terhadap integritas klinis",
        mission_desc: "Pharmasis membantu pengguna mempersiapkan konsultasi kesehatan dan menelusuri referensi obat. Fokus kami adalah informasi yang jelas, sumber yang dapat ditelusuri, dan penggunaan AI yang bertanggung jawab. Keputusan klinis tetap berada di tangan tenaga kesehatan.",
        pillar_1_title: "Sumber referensi terlacak",
        pillar_1_desc: "~16.000 entri historis WebMD dan ~67.000 rekam label OpenFDA; ~83.000 entri mentah menunggu deduplikasi, peninjauan lisensi dan apoteker.",
        pillar_2_title: "Draf skrining keselamatan",
        pillar_2_desc: "Skrining urgensi masih berupa draf dan memerlukan tinjauan klinisi.",
        pillar_3_title: 'Sintesis Dua Format',
        pillar_3_desc: 'Menghasilkan bahasa yang ramah dipahami pasien sekaligus ringkasan profesional untuk dokter pemeriksa.',
        metric_1_label: "Entri referensi mentah",
        metric_2_label: "Status validasi triase",
        metric_3_label: "Bahasa inti teruji",

        cta_badge: 'Navigasi Kesehatan Langsung',
        cta_title: "Temukan informasi kesehatan dan obat",
        cta_desc: "Cari referensi obat, tinjau potensi interaksi, dan persiapkan konsultasi.",
        cta_btn: 'Mulai Skrining MediCore',

        
        voice_tap_to_speak: 'Ketuk untuk bicara (semua bahasa)',
        voice_recording_tap_stop: 'Merekam: ketuk untuk berhenti',
        voice_preparing_questions: 'Menyiapkan pertanyaan klinis...',
        voice_active_transcription: 'Transkripsi suara aktif',
        voice_recording_badge: 'Merekam',
        search_medicine_placeholder: 'Cari berdasarkan nama obat...',
        search_button: 'Cari',
        screening_header_title: 'Skrining Gejala',
        screening_question_of: 'Pertanyaan {0} dari {1}',
        screening_your_symptoms: 'Gejala Anda',
        screening_select_multiple: 'Anda dapat memilih lebih dari satu',
        screening_freetext_placeholder: 'Tambahkan detail Anda di sini (opsional)...',
        screening_btn_back: 'Kembali',
        screening_btn_continue: 'Lanjutkan',
        screening_btn_skip: 'Lewati',
        screening_final_step: 'Langkah terakhir',
        screening_doctor_card_title: 'Dokter / Tenaga Medis',
        screening_doctor_card_desc: 'Kesimpulan klinis mendalam: diagnosis banding, regimen obat, interaksi, dan tata laksana.',
        screening_patient_card_title: 'Pasien / Masyarakat Umum',
        screening_patient_card_desc: 'Penjelasan menenangkan, langkah mandiri, anjuran gaya hidup, dan rujukan dokter.',
        concluding_building: 'Menyusun kesimpulan...',
        concluding_step1_label: 'Merangkum jawaban skrining',
        concluding_step1_detail: 'Menyusun transkrip skrining · mengenali entitas klinis',
        concluding_step2_label: 'Menganalisis kemungkinan kondisi',
        concluding_step2_detail: 'Diagnosis banding · penalaran klinis',
        concluding_step3_label: 'Menyusun rekomendasi',
        concluding_step3_detail: 'Rekomendasi obat / perawatan · keamanan · langkah berikutnya',
        concluding_step4_label: 'Kesimpulan siap ditampilkan',
        concluding_step4_detail: 'JSON tervalidasi · laporan disesuaikan dengan peran Anda',
        concluding_wait: 'Mohon tunggu, menyiapkan kesimpulan yang disesuaikan dengan peran Anda...',
        result_report_clinical: 'Laporan Klinis',
        result_report_health: 'Laporan Kesehatan',
        result_new_analysis: 'Analisis Baru',
        result_symptoms_described: 'Gejala yang Anda deskripsikan',
        result_differential_title: 'Diagnosis Banding',
        result_differential_desc: 'Kemungkinan diagnosis banding berdasarkan hasil skrining',
        result_regimen_title: 'Regimen Farmakologis',
        result_regimen_desc: 'Ketuk nama obat untuk melihat detail lengkap',
        result_interactions_title: 'Interaksi Obat',
        result_management_title: 'Tata Laksana',
        result_redflags_title: 'Tanda Bahaya (Red Flags)',
        result_summary_title: 'Ringkasan Klinis',
        result_export_pdf_title: 'Dokumen Klinis',
        result_export_pdf_desc: 'Ekspor ringkasan formal ini untuk rekam medis atau rujukan.',
        result_export_pdf_btn: 'PDF Klinis',
        result_likely_condition: 'Kemungkinan Kondisi',
        result_selfcare_title: 'Perawatan Mandiri',
        result_lifestyle_title: 'Penyesuaian Gaya Hidup',
        result_seek_care_title: 'Kapan Harus ke Dokter',
        result_should_see_title: 'Dokter yang Disarankan',
        result_what_to_ask_title: 'Pertanyaan untuk Dokter Anda',
        result_facilities_title: 'Fasilitas Kesehatan Terdekat',
        result_disclaimer: 'Laporan ini hanya untuk tujuan edukasi. Selalu konsultasikan dengan tenaga medis profesional.',
        result_btn_copy: 'Salin Laporan',
        result_btn_copied: 'Tersalin ke Clipboard!',
        result_btn_share: 'Bagikan',
        result_btn_save_pdf: 'Simpan PDF',
        result_btn_start_over: 'Mulai Ulang',
        kiosk_title: 'Selesai membaca?',
        kiosk_desc: 'Halaman ini akan direset otomatis dalam {0} detik agar siap untuk orang berikutnya.',
        kiosk_wait: 'Tunggu',
        kiosk_done: 'Selesai',
        kiosk_hint: '"Tunggu" menambah 1 menit · "Selesai" langsung mereset sekarang',
        mc_facts_badge: 'Fakta Medis',
        mc_combo_badge: 'Fakta + Skrining',
        mc_patient_header: 'Untuk Pasien / Masyarakat Umum',
        mc_self_care_header: 'Langkah Perawatan Mandiri',
        mc_recommended_doctor: 'Dokter yang disarankan:',
        mc_pathophysiology: 'Patofisiologi',
        mc_workup: 'Rekomendasi Workup',
        mc_drug_regimen: 'Pertimbangan Regimen Obat',
        mc_facts_brief: 'Ringkasan Fakta Medis',
        mc_facts_in_screening: 'Konteks edukasi dari pertanyaan Anda',
        mc_mode_clinician: 'Mode Klinisi (Dokter / Tenaga Medis)',
        mc_emergency_title: 'Penanganan Gawat Darurat Diperlukan',
        mc_emergency_detected: 'Peringatan Triase Darurat',
        mc_emergency_call_119: 'Hubungi Layanan Darurat',
        mc_return_assessment: 'Kembali & Ubah Jawaban',
        mc_copy_emergency: 'Salin Panduan Darurat',
        mc_back: 'Kembali',
        mc_extra_screening_notice: 'Pertanyaan skrining tambahan sedang disiapkan di bawah ↓',
        mc_disclaimer_notice: '⚠️ Informasi ini bersifat edukatif dan tidak menggantikan konsultasi dengan tenaga kesehatan profesional.',
        preloader_loading_text: 'Memperbarui bahasa...',
        routing_analyzing: 'Menganalisis input Anda...',
        routing_classifying: 'Mengklasifikasi maksud medis...',
        routing_routing: 'Merutekan ke pipeline yang tepat...',
        routing_processing: 'Memproses pengetahuan medis...',
        routing_preparing: 'Menyiapkan hasil untuk Anda...',
    },

    // ── 3. JAPANESE ──
    ja: {
        partner_concept: "医療機関との連携",
        partner_supported: "協力機関",
        partner_pending: "連携構想 · 提携先未発表",
        partner_hospitals: "病院",
        partner_clinics: "診療所",
        partner_pharmacies: "薬局",
        partner_health_centres: "地域保健センター",
        partner_pause: "一時停止",
        partner_resume: "再開",
        nav_facilities: "医療施設",
        med_repo_original_language: "医療参考資料は原文で表示されます。",
        med_repo_reference_only: "参考資料の抜粋。臨床検証済みではありません。",
        med_repo_no_reference: "参考情報はありません",

        hero_step_1: '症状を入力する',
        hero_step_2: 'AI問診に回答する',
        hero_step_3: "診察用メモを確認",
        hero_tab_type: 'テキスト入力',
        hero_tab_voice: '音声入力',
        hero_tab_search: '医薬品検索',
        nav_home: 'ホーム',
        nav_interactions: '薬物相互作用',
        nav_browse: '医薬品ディレクトリ',
        nav_search_placeholder: '医薬品名、一般名、薬効分類を検索…',
        nav_search_mobile: '医薬品を検索…',
        nav_see_all: 'すべての検索結果を表示:',
        nav_no_result: '該当する医薬品は見つかりませんでした:',
        
        hero_badge: '次世代臨床インテリジェンス',
        hero_title_1: "症状を理解し、",
        hero_title_2: "診察に備えましょう。",
        hero_desc: "感じている症状を入力してください。MediCoreは症状を整理し、関連する質問を提示して、医療専門家に相談するための要約を作成します。",
        hero_placeholder: '症状を詳しく入力してください... 例: 2日前から38度の発熱と乾いた咳が続き、頭痛と全身の倦怠感があります。',
        hero_hint: '症状を入力し、Enterキーでスクリーニングを開始します。',
        hero_btn_start: 'AIスクリーニング開始',
        hero_quick_chips: 'よくある症状の検索:',

        inquiries_badge: '臨床問診ケーススタディ',
        inquiries_title: '症例スタディとリアルタイムトリアージ',
        inquiries_desc: 'MediCoreのマルチレイヤー臨床検証エンジンによって処理された実際の患者症例を確認できます。',
        inquiries_card_tab: '臨床プロトコル',
        inquiries_reported: '報告された主訴',
        inquiries_action: 'AI評価を開始',

        med_repo_badge: "医薬品の参考資料",
        med_repo_title_1: "医薬品参考情報の",
        med_repo_title_2: "ディレクトリを探索",
        med_repo_desc: 'カタログの上にカーソルを置くと一時停止し、詳細な製剤情報を確認できます。',
        med_repo_autoscroll: '自動スクロール・ホバーで停止',
        med_repo_browse_btn: 'すべての医薬品を表示',
        med_repo_quick_info: 'クイック情報',
        med_repo_monograph: 'モノグラフ',
        med_repo_indications: '適応症・主な効能',
        med_repo_adverse: '副作用および注意事項',
        med_repo_analyze_btn: 'MediCheckで分析',
        med_repo_open_monograph: '詳細モノグラフを開く',
        med_repo_ai_badge: 'AI最適化臨床要約',
        med_repo_context_lang: 'データ表示言語',
        med_repo_switch_lang_btn: '言語を切り替える',
        med_repo_generic: '一般名',
        med_repo_standard_formulation: '標準製剤',

        arch_badge: 'アーキテクチャ＆エンジン',
        arch_title: 'MediCore臨床アーキテクチャ',
        arch_desc: '非構造化な主観的症状を検証済みの臨床洞察へと変換する3つの専門レイヤー。',
        tab_medifacts_name: 'MediFacts',
        tab_medifacts_desc: '薬理・相互作用エンジン',
        tab_medicheck_name: 'MediCheck',
        tab_medicheck_desc: '多段階トリアージエンジン',
        tab_medicombo_name: 'MediCombo',
        tab_medicombo_desc: '多剤併用適合性解析',

        dossier_query_title: '01 / サンプル症例入力',
        dossier_pipeline_title: '02 / システム実行パイプライン',
        dossier_output_title: '03 / 臨床出力プレビュー',

        case1_query: '高血圧でリシノプリルを長期服用中の50代患者。4週間持続する空咳を主訴に来院。',
        case1_patient_out: '空咳はACE阻害薬の既知の非アレルギー性副作用（ブラジキニン蓄積による）であり、10〜20%の患者に生じます。感染症ではありません。',
        case1_clinician_out: "この例は医療専門家に相談してください。例示だけを理由に薬を変更しないでください。",

        case2_query: '42歳女性。食後に増悪する右季肋部痛が3日間持続、軽度の悪心および微熱を伴う。',
        case2_patient_out: '胆嚢の炎症（胆石疝痛または胆嚢炎）が強く疑われます。医師による直接の触診および超音波検査が必要です。',
        case2_clinician_out: '鑑別診断: 急性胆嚢炎 vs 有症状胆嚢結石。推奨検査: 血算、肝機能、リパーゼ、腹部超音波。',

        case3_query: '心房細動でワルファリン服用中の70歳男性。口腔カンジダ症に対しフルコナゾール高用量が処方された。',
        case3_patient_out: '重大な相互作用警告: フルコナゾールがワルファリンの抗凝固作用を著しく増強し、危険な出血リスクを引き起こします。',
        case3_clinician_out: "この例は医療専門家に相談してください。例示だけを理由に薬を変更しないでください。",

        mission_badge: '臨床的完全性',
        mission_title: "臨床的誠実さへの取り組み",
        mission_desc: "Pharmasisは診察の準備や医薬品の参考情報の検索を支援します。明確な情報、追跡可能な出典、責任あるAI利用を重視しています。臨床判断は資格のある医療専門家が行います。",
        pillar_1_title: "追跡可能な参考資料",
        pillar_1_desc: "WebMD由来の過去の約16,000件とOpenFDAの約67,000件のラベル記録。合計約83,000件の原データは重複排除、利用権、薬剤師の確認が必要です。",
        pillar_2_title: "安全性スクリーニング案",
        pillar_2_desc: "緊急度判定は試案であり、臨床専門家による確認が必要です。",
        pillar_3_title: 'デュアルフォーマット出力',
        pillar_3_desc: '患者向けの平易な説明文と医師向けの専門的サマリーを同時に生成。',
        metric_1_label: "参考原データ件数",
        metric_2_label: "トリアージ検証状況",
        metric_3_label: "検証対象の主要言語",

        cta_badge: 'ヘルスケアナビゲーション',
        cta_title: "健康と医薬品の情報を探す",
        cta_desc: "医薬品参考情報を検索し、相互作用の可能性を確認し、診察の準備をします。",
        cta_btn: 'MediCoreスクリーニングを開始',

        
        voice_tap_to_speak: 'タップして話す（多言語対応）',
        voice_recording_tap_stop: '録音中: タップで停止',
        voice_preparing_questions: '臨床問診を生成しています...',
        voice_active_transcription: '音声認識が有効です',
        voice_recording_badge: '録音中',
        search_medicine_placeholder: '医薬品名で検索...',
        search_button: '検索',
        screening_header_title: '症状スクリーニング',
        screening_question_of: '質問 {0} / {1}',
        screening_your_symptoms: 'ご入力いただいた症状',
        screening_select_multiple: '複数選択が可能です',
        screening_freetext_placeholder: '詳しい状況を追加（任意）...',
        screening_btn_back: '戻る',
        screening_btn_continue: '次へ進む',
        screening_btn_skip: 'スキップ',
        screening_final_step: '最終ステップ',
        screening_doctor_card_title: '医師・医療従事者向け',
        screening_doctor_card_desc: '鑑別診断、推奨処方薬、相互作用、臨床管理指針を含む詳細な医療レポート。',
        screening_patient_card_title: '患者・一般の方向け',
        screening_patient_card_desc: '分かりやすい解説、セルフケア、生活習慣のアドバイス、受診の目安。',
        concluding_building: '臨床評価を作成中...',
        concluding_step1_label: '回答内容の要約と整理',
        concluding_step1_detail: '問診ログの構築 · 臨床エンティティの認識',
        concluding_step2_label: '考えられる疾患の臨床推論',
        concluding_step2_detail: '鑑別診断の立案 · 重症度評価',
        concluding_step3_label: '治療・ケア方針の策定',
        concluding_step3_detail: '推奨医薬品 / ケア · 安全性確認 · 次のステップ',
        concluding_step4_label: '臨床評価の準備完了',
        concluding_step4_detail: '検証済みJSON · 選択された役割に応じたレポート',
        concluding_wait: '役割に合わせた評価レポートを作成しています。少々お待ちください...',
        result_report_clinical: '臨床レポート',
        result_report_health: '健康レポート',
        result_new_analysis: '新しい分析を開始',
        result_symptoms_described: '入力された症状の内容',
        result_differential_title: '鑑別診断',
        result_differential_desc: 'スクリーニングに基づく可能性のある鑑別疾患',
        result_regimen_title: '薬物療法レジメン',
        result_regimen_desc: '医薬品名をタップして詳細情報を確認',
        result_interactions_title: '薬物相互作用',
        result_management_title: '臨床マネジメント方針',
        result_redflags_title: '注意すべき警戒兆候 (Red Flags)',
        result_summary_title: '臨床サマリー',
        result_export_pdf_title: '臨床文書エクスポート',
        result_export_pdf_desc: '診療録や紹介状向けにフォーマルなサマリーを出力できます。',
        result_export_pdf_btn: '臨床PDF出力',
        result_likely_condition: '可能性のある病状',
        result_selfcare_title: 'セルフケアと対処法',
        result_lifestyle_title: '生活習慣の改善点',
        result_seek_care_title: '医療機関を受診すべきタイミング',
        result_should_see_title: '推奨される診療科',
        result_what_to_ask_title: '医師への質問リスト',
        result_facilities_title: '近隣の医療機関',
        result_disclaimer: '本レポートは教育・情報提供を目的としています。医療上の判断は必ず医師にご相談ください。',
        result_btn_copy: 'レポートをコピー',
        result_btn_copied: 'クリップボードにコピーしました！',
        result_btn_share: '共有する',
        result_btn_save_pdf: 'PDFを保存',
        result_btn_start_over: '最初からやり直す',
        kiosk_title: '確認が終わりましたか？',
        kiosk_desc: '次の利用者のために、このページは {0} 秒後に自動的にリセットされます。',
        kiosk_wait: '延長する',
        kiosk_done: '完了',
        kiosk_hint: '「延長する」で1分延長 · 「完了」で直ちにリセット',
        mc_facts_badge: '医学的事実',
        mc_combo_badge: '事実 + スクリーニング',
        mc_patient_header: '患者・一般の方向け情報',
        mc_self_care_header: 'セルフケアの手引き',
        mc_recommended_doctor: '推奨される診療科:',
        mc_mode_clinician: '臨床医モード (医師・医療従事者)',
        mc_emergency_title: '緊急性の高い医療状態',
        mc_emergency_detected: 'MediCore AIにより検出',
        mc_emergency_call_119: '緊急通報 (119)',
        mc_back: '戻る',
        mc_extra_screening_notice: '追加のスクリーニング問診を準備しています ↓',
        mc_disclaimer_notice: '⚠️ この情報は教育目的であり、専門医療機関での診断に代わるものではありません。',
        preloader_loading_text: '言語を切り替えています...',
        routing_analyzing: '入力内容を分析しています...',
        routing_classifying: '医療の意図を分類しています...',
        routing_routing: '適切なパイプラインにルーティングしています...',
        routing_processing: '医療知識を処理しています...',
        routing_preparing: '結果を準備しています...'
    },

    // ── 4. SPANISH ──
    es: {
        partner_concept: "Alianzas sanitarias",
        partner_supported: "Con el apoyo de",
        partner_pending: "Proyecto de colaboración · Sin socios anunciados",
        partner_hospitals: "Hospitales",
        partner_clinics: "Clínicas de atención primaria",
        partner_pharmacies: "Farmacias",
        partner_health_centres: "Centros comunitarios de salud",
        partner_pause: "Pausar",
        partner_resume: "Reanudar",
        nav_facilities: "Centros de salud",
        med_repo_original_language: "El texto de referencia médica se muestra en su idioma original.",
        med_repo_reference_only: "Extracto de referencia. Sin validación clínica.",
        med_repo_no_reference: "Información de referencia no disponible",

        hero_step_1: 'Describe lo que sientes',
        hero_step_2: 'Responde al triaje AI',
        hero_step_3: "Revisa tus notas para la consulta",
        hero_tab_type: 'Escribir',
        hero_tab_voice: 'Voz',
        hero_tab_search: 'Buscar Medicamento',
        nav_home: 'Inicio',
        nav_interactions: 'Interacciones',
        nav_browse: 'Directorio Médico',
        nav_search_placeholder: 'Buscar medicamentos, genéricos, clases…',
        nav_search_mobile: 'Buscar medicamentos…',
        nav_see_all: 'Ver todos los resultados para',
        nav_no_result: 'No se encontraron medicamentos para',
        
        hero_badge: 'Inteligencia Clínica de Próxima Generación',
        hero_title_1: "Comprende tus síntomas",
        hero_title_2: "antes de tu consulta.",
        hero_desc: "Describe lo que estás sintiendo. MediCore organiza los síntomas, plantea preguntas pertinentes y prepara un resumen para comentar con un profesional sanitario.",
        hero_placeholder: 'Describe tus síntomas detalladamente... Ejemplo: Tengo tos seca y 38°C de fiebre desde hace 2 días, junto con dolor de cabeza y fatiga.',
        hero_hint: 'Describe tus síntomas... Presiona Enter para iniciar el triaje.',
        hero_btn_start: 'Iniciar Evaluación AI',
        hero_quick_chips: 'Consultas Clínicas Rápidas:',

        inquiries_badge: 'Resumen de Consultas Clínicas',
        inquiries_title: 'Casos de Estudio y Triaje en Tiempo Real',
        inquiries_desc: 'Explora presentaciones reales de pacientes procesadas mediante el motor de verificación clínica MediCore.',
        inquiries_card_tab: 'PROTOCOLO CLÍNICO',
        inquiries_reported: 'Síntomas Notificados',
        inquiries_action: 'Iniciar Triaje AI',

        med_repo_badge: "Referencias de medicamentos",
        med_repo_title_1: "Explora el directorio",
        med_repo_title_2: "de medicamentos",
        med_repo_desc: 'Pasa el cursor sobre el catálogo para pausar e inspeccionar las formulaciones en detalle.',
        med_repo_autoscroll: 'Desplazamiento automático · Pausar al pasar el ratón',
        med_repo_browse_btn: 'Explorar Directorio Completo',
        med_repo_quick_info: 'Info Rápida',
        med_repo_monograph: 'Monografía',
        med_repo_indications: 'Indicaciones Terapéuticas',
        med_repo_adverse: 'Efectos Adversos y Precauciones',
        med_repo_analyze_btn: 'Analizar con MediCheck',
        med_repo_open_monograph: 'Abrir Monografía Completa',
        med_repo_ai_badge: 'Resumen Humanizado por IA',
        med_repo_context_lang: 'Idioma del Contexto',
        med_repo_switch_lang_btn: 'Cambiar Idioma de Datos',
        med_repo_generic: 'Genérico',
        med_repo_standard_formulation: 'Formulación Estándar',

        arch_badge: 'Arquitectura y Motor Clínico',
        arch_title: 'Arquitectura Clínica MediCore',
        arch_desc: 'Tres capas especializadas diseñadas para convertir síntomas humanos en conocimientos clínicos validados.',
        tab_medifacts_name: 'MediFacts',
        tab_medifacts_desc: 'Motor de Farmacología e Interacciones',
        tab_medicheck_name: 'MediCheck',
        tab_medicheck_desc: 'Triaje de Síntomas Multietapa',
        tab_medicombo_name: 'MediCombo',
        tab_medicombo_desc: 'Compatibilidad Polifarmacéutica Compleja',

        dossier_query_title: '01 / Consulta de Muestra y Entrada',
        dossier_pipeline_title: '02 / Canal de Ejecución',
        dossier_output_title: '03 / Vista Previa de Salida Clínica',

        case1_query: 'Paciente de 50 años en tratamiento prolongado con Lisinopril para la hipertensión presenta tos seca persistente de 4 semanas.',
        case1_patient_out: 'La tos seca es un efecto secundario no alérgico conocido de los inhibidores de la ECA en 10-20% de pacientes por acumulación de bradicinina. No es infeccioso.',
        case1_clinician_out: "Comenta este ejemplo con un profesional sanitario. No cambies medicamentos basándote en un caso ilustrativo.",

        case2_query: 'Mujer de 42 años con dolor progresivo en hipocondrio derecho posprandial de 3 días, náuseas leves y febrícula.',
        case2_patient_out: 'Los síntomas sugieren inflamación de la vesícula biliar (cólico biliar o colecistitis). Requiere exploración física y ecografía.',
        case2_clinician_out: 'Diagnóstico diferencial: Colecistitis aguda vs colelitiasis sintomática. Pruebas: Hemograma, perfil hepático, ecografía abdominal.',

        case3_query: 'Varón de 70 años en tratamiento con Warfarina al que se le prescribe Fluconazol a dosis altas para candidiasis oral.',
        case3_patient_out: 'Alerta grave de interacción: El fluconazol incrementa fuertemente el efecto anticoagulante de la warfarina, elevando el riesgo de hemorragia.',
        case3_clinician_out: "Comenta este ejemplo con un profesional sanitario. No cambies medicamentos basándote en un caso ilustrativo.",

        mission_badge: 'Integridad Clínica',
        mission_title: "Nuestro enfoque de integridad clínica",
        mission_desc: "Pharmasis ayuda a preparar consultas sanitarias y explorar referencias de medicamentos. Priorizamos información clara, fuentes rastreables y un uso responsable de la IA. Las decisiones clínicas corresponden a profesionales cualificados.",
        pillar_1_title: "Fuentes de referencia rastreables",
        pillar_1_desc: "Unas 16.000 entradas históricas de WebMD y 67.000 registros de etiquetas de OpenFDA; unas 83.000 entradas sin depurar, pendientes de revisión de derechos y farmacéutica.",
        pillar_2_title: "Cribado de seguridad preliminar",
        pillar_2_desc: "La evaluación de urgencia es preliminar y necesita revisión clínica.",
        pillar_3_title: 'Síntesis Dual',
        pillar_3_desc: 'Genera lenguaje comprensible para el paciente y resúmenes estructurados para el médico.',
        metric_1_label: "Entradas de referencia brutas",
        metric_2_label: "Estado de validación del triaje",
        metric_3_label: "Idiomas principales evaluados",

        cta_badge: 'Navegación Médica Directa',
        cta_title: "Encuentra información de salud y medicamentos",
        cta_desc: "Busca referencias de medicamentos, revisa posibles interacciones y prepara tu consulta.",
        cta_btn: 'Iniciar Triaje MediCore',

        
        voice_tap_to_speak: 'Toca para hablar (cualquier idioma)',
        voice_recording_tap_stop: 'Grabando: toca para detener',
        voice_preparing_questions: 'Preparando preguntas clínicas...',
        voice_active_transcription: 'Transcripción de voz activa',
        voice_recording_badge: 'Grabando',
        search_medicine_placeholder: 'Buscar por nombre de medicamento...',
        search_button: 'Buscar',
        screening_header_title: 'Evaluación de Síntomas',
        screening_question_of: 'Pregunta {0} de {1}',
        screening_your_symptoms: 'Tus síntomas',
        screening_select_multiple: 'Puedes seleccionar más de una opción',
        screening_freetext_placeholder: 'Añade más detalles aquí (opcional)...',
        screening_btn_back: 'Atrás',
        screening_btn_continue: 'Continuar',
        screening_btn_skip: 'Omitir',
        screening_final_step: 'Paso final',
        screening_doctor_card_title: 'Médico / Profesional de la Salud',
        screening_doctor_card_desc: 'Conclusión clínica detallada: diagnóstico diferencial, régimen farmacológico, interacciones y manejo.',
        screening_patient_card_title: 'Paciente / Público General',
        screening_patient_card_desc: 'Explicación clara y tranquilizadora, autocuidado, estilo de vida y orientación médica.',
        concluding_building: 'Generando conclusión...',
        concluding_step1_label: 'Resumiendo tus respuestas',
        concluding_step1_detail: 'Construyendo transcripción · reconociendo entidades clínicas',
        concluding_step2_label: 'Evaluando posible condición',
        concluding_step2_detail: 'Diagnóstico diferencial · razonamiento clínico',
        concluding_step3_label: 'Elaborando recomendaciones',
        concluding_step3_detail: 'Medicamentos / cuidados · seguridad · próximos pasos',
        concluding_step4_label: 'Conclusión lista para mostrar',
        concluding_step4_detail: 'JSON validado · informe adaptado a tu rol',
        concluding_wait: 'Por favor espera, preparando una conclusión adaptada a tu rol...',
        result_report_clinical: 'Informe Clínico',
        result_report_health: 'Informe de Salud',
        result_new_analysis: 'Nuevo Análisis',
        result_symptoms_described: 'Los síntomas que describiste',
        result_differential_title: 'Diagnóstico Diferencial',
        result_differential_desc: 'Posibles diagnósticos basados en los resultados del triaje',
        result_regimen_title: 'Régimen Farmacológico',
        result_regimen_desc: 'Toca un medicamento para ver todos los detalles',
        result_interactions_title: 'Interacciones Farmacológicas',
        result_management_title: 'Manejo Clínico',
        result_redflags_title: 'Signos de Alarma (Red Flags)',
        result_summary_title: 'Resumen Clínico',
        result_export_pdf_title: 'Documento Clínico',
        result_export_pdf_desc: 'Exporta este resumen formal para historias clínicas o derivaciones.',
        result_export_pdf_btn: 'PDF Clínico',
        result_likely_condition: 'Condición Probable',
        result_selfcare_title: 'Autocuidado',
        result_lifestyle_title: 'Ajustes de Estilo de Vida',
        result_seek_care_title: 'Cuándo Consultar al Médico',
        result_should_see_title: 'Especialista Recomendado',
        result_what_to_ask_title: 'Qué Preguntarle a tu Médico',
        result_facilities_title: 'Centros de Salud Cercanos',
        result_disclaimer: 'Este informe es solo para fines educativos. Consulta siempre a un profesional de la salud.',
        result_btn_copy: 'Copiar Informe',
        result_btn_copied: '¡Copiado al portapapeles!',
        result_btn_share: 'Compartir',
        result_btn_save_pdf: 'Guardar PDF',
        result_btn_start_over: 'Comenzar de Nuevo',
        kiosk_title: '¿Terminaste de leer?',
        kiosk_desc: 'Esta página se restablecerá automáticamente en {0} segundos para el siguiente usuario.',
        kiosk_wait: 'Esperar',
        kiosk_done: 'Listo',
        kiosk_hint: '"Esperar" añade 1 minuto más · "Listo" reinicia de inmediato',
        mc_facts_badge: 'Datos Médicos',
        mc_combo_badge: 'Datos + Evaluación',
        mc_patient_header: 'Para Pacientes / Público General',
        mc_self_care_header: 'Pasos de Autocuidado',
        mc_recommended_doctor: 'Médico recomendado:',
        mc_mode_clinician: 'Modo Clínico (Médicos / Profesionales)',
        mc_emergency_title: 'Condición de Emergencia Médica',
        mc_emergency_detected: 'Detectado por MediCore AI',
        mc_emergency_call_119: 'Llamar a Emergencias',
        mc_back: 'Volver',
        mc_extra_screening_notice: 'Se están preparando preguntas de triaje adicionales a continuación ↓',
        mc_disclaimer_notice: '⚠️ Esta información es educativa y no sustituye la consulta con un profesional médico colegiado.',
        preloader_loading_text: 'Cambiando idioma...',
        routing_analyzing: 'Analizando tu entrada...',
        routing_classifying: 'Clasificando la intención médica...',
        routing_routing: 'Redirigiendo al pipeline correcto...',
        routing_processing: 'Procesando conocimiento médico...',
        routing_preparing: 'Preparando resultados para ti...'
    },

    // ── 5. CHINESE ──
    zh: {
        partner_concept: "医疗合作",
        partner_supported: "支持机构",
        partner_pending: "合作构想 · 尚未公布合作方",
        partner_hospitals: "医院",
        partner_clinics: "基层诊所",
        partner_pharmacies: "药房",
        partner_health_centres: "社区卫生中心",
        partner_pause: "暂停",
        partner_resume: "继续",
        nav_facilities: "医疗机构",
        med_repo_original_language: "医学参考文本以原文语言显示。",
        med_repo_reference_only: "参考摘录。未经临床验证。",
        med_repo_no_reference: "参考信息不可用",

        hero_step_1: '描述身体感受',
        hero_step_2: '回答 AI 问诊',
        hero_step_3: "查看就诊准备记录",
        hero_tab_type: '文字输入',
        hero_tab_voice: '语音输入',
        hero_tab_search: '药品搜索',
        nav_home: '首页',
        nav_interactions: '药物相互作用',
        nav_browse: '药品目录',
        nav_search_placeholder: '搜索药品名、通用名、药物分类…',
        nav_search_mobile: '搜索药品…',
        nav_see_all: '查看所有搜索结果：',
        nav_no_result: '未找到相关药品：',
        
        hero_badge: '新一代临床智能系统',
        hero_title_1: "了解你的症状，",
        hero_title_2: "为就诊做好准备。",
        hero_desc: "描述你正在经历的症状。MediCore帮助整理症状、提出相关的后续问题，并准备可与医护人员讨论的摘要。",
        hero_placeholder: '请详细描述您的症状... 例如：两天前开始出现干咳和38°C发烧，伴随头痛和全身乏力。',
        hero_hint: '描述您的症状... 按 Enter 键开始 AI 筛查。',
        hero_btn_start: '开始 AI 问诊筛查',
        hero_quick_chips: '快速临床检索：',

        inquiries_badge: '临床问诊概览',
        inquiries_title: '症状案例研究与实时分诊',
        inquiries_desc: '探索经过 MediCore 多层级临床验证引擎处理的真实患者主诉案例。',
        inquiries_card_tab: '临床方案',
        inquiries_reported: '报告的主诉症状',
        inquiries_action: '启动 AI 评估',

        med_repo_badge: "药品参考",
        med_repo_title_1: "浏览药品",
        med_repo_title_2: "参考目录",
        med_repo_desc: '将光标悬停在目录上可暂停滚动并详细查看制剂信息。',
        med_repo_autoscroll: '自动滚动 · 悬停暂停',
        med_repo_browse_btn: '浏览完整目录',
        med_repo_quick_info: '快速信息',
        med_repo_monograph: '专业说明书',
        med_repo_indications: '主要适应症与药效',
        med_repo_adverse: '不良反应与注意事项',
        med_repo_analyze_btn: '使用 MediCheck 分析',
        med_repo_open_monograph: '打开完整药品说明书',
        med_repo_ai_badge: 'AI 通俗化临床摘要',
        med_repo_context_lang: '数据展示语言',
        med_repo_switch_lang_btn: '切换数据语言',
        med_repo_generic: '通用名',
        med_repo_standard_formulation: '标准剂型',

        arch_badge: '系统架构与引擎',
        arch_title: 'MediCore 临床架构',
        arch_desc: '三层专业技术架构，旨在将主观描述转化为经过临床验证的专业洞见。',
        tab_medifacts_name: 'MediFacts',
        tab_medifacts_desc: '药理与相互作用引擎',
        tab_medicheck_name: 'MediCheck',
        tab_medicheck_desc: '多轮症状分诊系统',
        tab_medicombo_name: 'MediCombo',
        tab_medicombo_desc: '复杂多药联用兼容性',

        dossier_query_title: '01 / 样本病例与临床输入',
        dossier_pipeline_title: '02 / 核心执行流程',
        dossier_output_title: '03 / 临床输出预览',

        case1_query: '50多岁高血压患者，长期服用赖诺普利，主诉出现持续4周的干咳。',
        case1_patient_out: '干咳是 ACEI 类降压药已知的非过敏性副作用（缓激肽积聚引起），见于10-20%的患者。非感染所致。',
        case1_clinician_out: "请与医疗专业人员讨论此示例，不要因示例而更改用药。",

        case2_query: '42岁女性，进食后右上腹部持续加重疼痛3天，伴轻度恶心及低烧。',
        case2_patient_out: '症状高度提示胆囊炎症（胆绞痛或胆囊炎）。建议尽快进行面对面腹部触诊及超声检查。',
        case2_clinician_out: '鉴别诊断：急性胆囊炎 vs 症状性胆石症。建议检查：血常规、肝功能、脂肪酶及右上腹超声。',

        case3_query: '70岁男性，因房颤服用华法林，近期因口腔念珠菌病加用大剂量氟康唑。',
        case3_patient_out: '重大药物相互作用警报：氟康唑会极大增强华法林的抗凝作用，造成极高出血危险。',
        case3_clinician_out: "请与医疗专业人员讨论此示例，不要因示例而更改用药。",

        mission_badge: '临床诚信',
        mission_title: "我们的临床诚信理念",
        mission_desc: "Pharmasis帮助用户准备就诊并查阅药品参考资料。我们重视清晰的信息、可追溯的来源和负责任的人工智能应用。临床决策由合格的医疗专业人员作出。",
        pillar_1_title: "可追溯的参考来源",
        pillar_1_desc: "约16,000条WebMD历史记录与约67,000条OpenFDA药品标签记录；约83,000条原始参考条目尚待去重、版权及药师审查。",
        pillar_2_title: "安全筛查草案",
        pillar_2_desc: "紧急程度筛查仍为草案，需要临床人员审核。",
        pillar_3_title: '双向格式输出',
        pillar_3_desc: '同时生成通俗易懂的患者健康指南与严谨的医师临床摘要。',
        metric_1_label: "原始参考条目",
        metric_2_label: "分诊验证状态",
        metric_3_label: "已测试核心语言",

        cta_badge: '精准健康导航',
        cta_title: "查找健康与药品信息",
        cta_desc: "查询药品参考信息、了解潜在相互作用并准备就诊。",
        cta_btn: '启动 MediCore 智能分诊',

        
        voice_tap_to_speak: '点击开始说话（支持多语言）',
        voice_recording_tap_stop: '正在录音：点击停止',
        voice_preparing_questions: '正在生成临床问诊问题...',
        voice_active_transcription: '语音转文字已开启',
        voice_recording_badge: '录音中',
        search_medicine_placeholder: '输入药品名称搜索...',
        search_button: '搜索',
        screening_header_title: '症状智能问诊',
        screening_question_of: '第 {0} 题，共 {1} 题',
        screening_your_symptoms: '您描述的症状',
        screening_select_multiple: '支持多选',
        screening_freetext_placeholder: '在此补充详细情况（选填）...',
        screening_btn_back: '上一题',
        screening_btn_continue: '继续',
        screening_btn_skip: '跳过',
        screening_final_step: '最后一步',
        screening_doctor_card_title: '医生 / 医护人员模式',
        screening_doctor_card_desc: '详细临床结论：鉴别诊断、药物方案、相互作用及管理建议。',
        screening_patient_card_title: '患者 / 大众模式',
        screening_patient_card_desc: '通俗易懂的病情解析、自我护理、生活建议及就医指导。',
        concluding_building: '正在生成临床评估结论...',
        concluding_step1_label: '汇总问诊回答',
        concluding_step1_detail: '整理问诊记录 · 识别临床实体',
        concluding_step2_label: '临床推论分析',
        concluding_step2_detail: '鉴别诊断 · 严重程度分级',
        concluding_step3_label: '制定建议方案',
        concluding_step3_detail: '用药指导 / 护理 · 安全性 · 后续步骤',
        concluding_step4_label: '临床评估准备就绪',
        concluding_step4_detail: '已验证JSON · 专为您定制的评估报告',
        concluding_wait: '请稍候，正在为您生成针对性的评估报告...',
        result_report_clinical: '临床专业报告',
        result_report_health: '健康评估报告',
        result_new_analysis: '开始新评估',
        result_symptoms_described: '您所描述的症状',
        result_differential_title: '鉴别诊断',
        result_differential_desc: '基于问诊结果推测的可能疾病',
        result_regimen_title: '药物治疗方案',
        result_regimen_desc: '点击药品名称查看完整详情',
        result_interactions_title: '药物相互作用',
        result_management_title: '临床处置与管理',
        result_redflags_title: '危险预警信号 (Red Flags)',
        result_summary_title: '临床总结',
        result_export_pdf_title: '临床文档导出',
        result_export_pdf_desc: '导出正式总结报告，供医疗记录或转诊使用。',
        result_export_pdf_btn: '导出临床PDF',
        result_likely_condition: '疑似病症',
        result_selfcare_title: '自我护理',
        result_lifestyle_title: '生活方式调整',
        result_seek_care_title: '就医时机指引',
        result_should_see_title: '建议就诊科室',
        result_what_to_ask_title: '问诊医生参考问题',
        result_facilities_title: '就近医疗机构',
        result_disclaimer: '本报告仅供健康教育参考，切勿替代执业医师的面诊与诊断。',
        result_btn_copy: '复制报告',
        result_btn_copied: '已复制到剪贴板！',
        result_btn_share: '分享',
        result_btn_save_pdf: '保存PDF',
        result_btn_start_over: '重新开始',
        kiosk_title: '阅读完成了吗？',
        kiosk_desc: '为了方便下一位使用者，本页面将在 {0} 秒后自动重置。',
        kiosk_wait: '稍等',
        kiosk_done: '完成',
        kiosk_hint: '“稍等”延长1分钟 · “完成”立即重置页面',
        mc_facts_badge: '医学事实',
        mc_combo_badge: '事实 + 问诊',
        mc_patient_header: '患者 / 大众健康指引',
        mc_self_care_header: '自我护理步骤',
        mc_recommended_doctor: '建议就诊科室：',
        mc_mode_clinician: '临床医生模式 (医生 / 医务工作者)',
        mc_emergency_title: '紧急医疗状况',
        mc_emergency_detected: '由 MediCore AI 识别',
        mc_emergency_call_119: '呼叫急救电话 (120/119)',
        mc_back: '返回',
        mc_extra_screening_notice: '正在下方为您准备补充问诊问题 ↓',
        mc_disclaimer_notice: '⚠️ 本信息仅供参考，不能替代专业医师的临床诊断与治疗。',
        preloader_loading_text: '正在切换语言...',
        routing_analyzing: '正在分析您的输入...',
        routing_classifying: '正在分类医疗意图...',
        routing_routing: '正在路由到正确的处理管道...',
        routing_processing: '正在处理医学知识...',
        routing_preparing: '正在为您准备结果...'
    },

    // ── 6. ARABIC ──
    ar: {
        partner_concept: "شراكات الرعاية الصحية",
        partner_supported: "بدعم من",
        partner_pending: "تصور للشراكة · لم يُعلن عن شركاء",
        partner_hospitals: "المستشفيات",
        partner_clinics: "عيادات الرعاية الأولية",
        partner_pharmacies: "الصيدليات",
        partner_health_centres: "مراكز الصحة المجتمعية",
        partner_pause: "إيقاف مؤقت",
        partner_resume: "متابعة",
        nav_facilities: "المرافق الصحية",
        med_repo_original_language: "يُعرض النص المرجعي الطبي بلغته الأصلية.",
        med_repo_reference_only: "مقتطف مرجعي. لم يُعتمد سريريًا.",
        med_repo_no_reference: "المعلومات المرجعية غير متاحة",

        hero_step_1: 'صف ما تشعر به',
        hero_step_2: 'أجب عن فحص الذكاء الاصطناعي',
        hero_step_3: "راجع ملاحظات الاستشارة",
        hero_tab_type: 'كتابة',
        hero_tab_voice: 'صوت',
        hero_tab_search: 'البحث عن دواء',
        nav_home: 'الرئيسية',
        nav_interactions: 'التفاعلات الدوائية',
        nav_browse: 'دليل الأدوية',
        nav_search_placeholder: 'ابحث عن الأدوية، الأسماء العلمية، الفئات…',
        nav_search_mobile: 'ابحث عن الأدوية…',
        nav_see_all: 'عرض كافة النتائج لـ',
        nav_no_result: 'لم يتم العثور على أدوية لـ',
        
        hero_badge: 'ذكاء سريري من الجيل القادم',
        hero_title_1: "افهم أعراضك",
        hero_title_2: "قبل استشارتك الطبية.",
        hero_desc: "صف الأعراض التي تشعر بها. يساعد MediCore على تنظيمها وطرح أسئلة متابعة مناسبة وإعداد ملخص لمناقشته مع مختص صحي.",
        hero_placeholder: 'صف أعراضك بالتفصيل... مثال: أعاني من سعال جاف وحرارة 38 مئوية منذ يومين مع صداع وإرهاق عام.',
        hero_hint: 'صف أعراضك... اضغط Enter لبدء الفحص السريري.',
        hero_btn_start: 'بدء الفحص بالذكاء الاصطناعي',
        hero_quick_chips: 'استفسارات سريرية شائعة:',

        inquiries_badge: 'نظرة عامة على الاستشارات السريرية',
        inquiries_title: 'دراسات الحالات والفرز الطبي الفوري',
        inquiries_desc: 'استكشف حالات المرضى المعالجة عبر محرك التحقق السريري متعدد الطبقات MediCore.',
        inquiries_card_tab: 'البروتوكول السريري',
        inquiries_reported: 'الأعراض المسجلة',
        inquiries_action: 'بدء التقييم الطبي',

        med_repo_badge: "مراجع الأدوية",
        med_repo_title_1: "استكشف دليل",
        med_repo_title_2: "مراجع الأدوية",
        med_repo_desc: 'مرر المؤشر فوق الدليل للإيقاف المؤقت وفحص التركيبات الصيدلانية بالتفصيل.',
        med_repo_autoscroll: 'تمرير تلقائي · توقف عند التحويم',
        med_repo_browse_btn: 'تصفح الدليل الكامل',
        med_repo_quick_info: 'معلومات سريعة',
        med_repo_monograph: 'النشرة الطبية',
        med_repo_indications: 'دواعي الاستعمال العلاجية',
        med_repo_adverse: 'الآثار الجانبية والتحذيرات',
        med_repo_analyze_btn: 'تحليل عبر MediCheck',
        med_repo_open_monograph: 'فتح النشرة الكاملة',
        med_repo_ai_badge: 'ملخص طبي مبسط بالذكاء الاصطناعي',
        med_repo_context_lang: 'لغة بيانات الدواء',
        med_repo_switch_lang_btn: 'تغيير لغة الشرح',
        med_repo_generic: 'الاسم العلمي',
        med_repo_standard_formulation: 'تركيبة قياسية',

        arch_badge: 'البنية الهندسية والمحرك',
        arch_title: 'الهندسة السريرية لـ MediCore',
        arch_desc: 'ثلاث طبقات متخصصة مصممة لتحويل الأعراض البشرية إلى رؤى طبية موثوقة.',
        tab_medifacts_name: 'MediFacts',
        tab_medifacts_desc: 'محرك الصيدلة والتفاعلات',
        tab_medicheck_name: 'MediCheck',
        tab_medicheck_desc: 'فرز الأعراض متعدد المراحل',
        tab_medicombo_name: 'MediCombo',
        tab_medicombo_desc: 'توافق الأدوية المتعددة المعقدة',

        dossier_query_title: '01 / نموذج الاستشارة والمدخلات السريرية',
        dossier_pipeline_title: '02 / مسار التنفيذ والمعالجة',
        dossier_output_title: '03 / معاينة المخرجات السريرية',

        case1_query: 'مريض في منتصف الخمسينيات يتناول ليسينوبريل لضغط الدم يعاني من سعال جاف مستمر منذ 4 أسابيع.',
        case1_patient_out: 'السعال الجاف هو أثر جانبي غير تحسسي معروف لمثبطات ACE يصيب 10-20% من المرضى بسبب تراكم مادة البراديكينين. ليس عدوى.',
        case1_clinician_out: "ناقش المثال مع مختص صحي ولا تغيّر الدواء استنادًا إلى مثال توضيحي.",

        case2_query: 'سيدة تبلغ 42 عاماً تعاني من ألم متصاعد في الجزء العلوي الأيمن من البطن بعد الأكل منذ 3 أيام مع غثيان وحمى خفيفة.',
        case2_patient_out: 'تشير الأعراض إلى التهاب المرارة. تتطلب الحالة فحصاً سريرياً مباشراً وموجات فوق صوتية للبطن.',
        case2_clinician_out: 'التشخيص التفريقي: التهاب المرارة الحاد مقابل حصوات المرارة المصحوبة بأعراض. الفحوصات: صورة دم كاملة، وظائف كبد، سونار بطن.',

        case3_query: 'مريض عمره 70 عاماً يتناول وارفارين ورُصف له فلوكونازول بجرعة عالية لعلاج داء المبيضات الفموي.',
        case3_patient_out: 'تحذير تفاعل دوائي خطير: يزيد فلوكونازول من فاعلية الوارفارين في سيولة الدم بشكل كبير مما يشكل خطراً شديداً للنزيف.',
        case3_clinician_out: "ناقش المثال مع مختص صحي ولا تغيّر الدواء استنادًا إلى مثال توضيحي.",

        mission_badge: 'النزاهة السريرية',
        mission_title: "نهجنا للنزاهة السريرية",
        mission_desc: "يساعد Pharmasis على التحضير للاستشارات الصحية واستكشاف مراجع الأدوية. نركز على المعلومات الواضحة والمصادر القابلة للتتبع والاستخدام المسؤول للذكاء الاصطناعي. تبقى القرارات السريرية للمختصين المؤهلين.",
        pillar_1_title: "مصادر مرجعية قابلة للتتبع",
        pillar_1_desc: "نحو 16,000 مدخل تاريخي من WebMD و67,000 سجل ملصق دوائي من OpenFDA؛ نحو 83,000 مدخل خام بانتظار إزالة التكرار ومراجعة الحقوق والصيدلي.",
        pillar_2_title: "مسودة فحص السلامة",
        pillar_2_desc: "فحص الاستعجال مسودة تتطلب مراجعة مختص سريري.",
        pillar_3_title: 'توليف ثنائي الصيغة',
        pillar_3_desc: 'صيغة واضحة ومبسطة للمريض وملخص علمي دقيق للطبيب المعالج.',
        metric_1_label: "المدخلات المرجعية الخام",
        metric_2_label: "حالة التحقق من الفرز",
        metric_3_label: "اللغات الأساسية المختبرة",

        cta_badge: 'توجيه صحي مباشر',
        cta_title: "اعثر على معلومات الصحة والأدوية",
        cta_desc: "ابحث عن مراجع الأدوية وراجع التفاعلات المحتملة واستعد للاستشارة.",
        cta_btn: 'بدء فحص MediCore الذكي',

        
        voice_tap_to_speak: 'انقر للتحدث (بأي لغة)',
        voice_recording_tap_stop: 'جارٍ التسجيل: انقر للإيقاف',
        voice_preparing_questions: 'جارٍ إعداد الأسئلة السريرية...',
        voice_active_transcription: 'النسخ الصوتي نشط',
        voice_recording_badge: 'تسجيل',
        search_medicine_placeholder: 'ابحث باسم الدواء...',
        search_button: 'بحث',
        screening_header_title: 'فرز الأعراض',
        screening_question_of: 'السؤال {0} من {1}',
        screening_your_symptoms: 'الأعراض التي وصفتها',
        screening_select_multiple: 'يمكنك اختيار أكثر من إجابة',
        screening_freetext_placeholder: 'أضف تفاصيل إضافية هنا (اختياري)...',
        screening_btn_back: 'رجوع',
        screening_btn_continue: 'متابعة',
        screening_btn_skip: 'تخطي',
        screening_final_step: 'الخطوة الأخيرة',
        screening_doctor_card_title: 'طبيب / ممارس صحي',
        screening_doctor_card_desc: 'خلاصة سريرية تفصيلية: التشخيص التفريقي، النظام الدوائي، التفاعلات، وخطة العلاج.',
        screening_patient_card_title: 'مريض / الجمهور العام',
        screening_patient_card_desc: 'شرح مبسط ومطمئن، نصائح العناية الذاتية، نمط الحياة، والتوجيه لزيارة الطبيب.',
        concluding_building: 'جارٍ بناء الخلاصة السريرية...',
        concluding_step1_label: 'تلخيص إجابات الفرز',
        concluding_step1_detail: 'بناء سجل الفرز · تحديد الكيانات السريرية',
        concluding_step2_label: 'تحليل الحالة المحتملة',
        concluding_step2_detail: 'التشخيص التفريقي · التفكير السريري',
        concluding_step3_label: 'صياغة التوصيات',
        concluding_step3_detail: 'الأدوية / الرعاية · السلامة · الخطوات التالية',
        concluding_step4_label: 'التقرير جاهز للعرض',
        concluding_step4_detail: 'تقرير مصمم خصيصاً لدورك وموثوق سريرياً',
        concluding_wait: 'يرجى الانتظار، جارٍ تحضير الخلاصة المخصصة لدورك...',
        result_report_clinical: 'تقرير سريري',
        result_report_health: 'تقرير صحي',
        result_new_analysis: 'تحليل جديد',
        result_symptoms_described: 'الأعراض التي وصفتها',
        result_differential_title: 'التشخيص التفريقي',
        result_differential_desc: 'التشخيصات المحتملة بناءً على نتائج الفرز',
        result_regimen_title: 'النظام الدوائي',
        result_regimen_desc: 'انقر على اسم الدواء لعرض التفاصيل الكاملة',
        result_interactions_title: 'التفاعلات الدوائية',
        result_management_title: 'التدبير العلاجي',
        result_redflags_title: 'علامات الخطر (Red Flags)',
        result_summary_title: 'الملخص السريري',
        result_export_pdf_title: 'تصدير المستند السريري',
        result_export_pdf_desc: 'تصدير هذا الملخص الرسمي للسجلات الطبية أو الإحالات.',
        result_export_pdf_btn: 'تحميل PDF السريري',
        result_likely_condition: 'الحالة المحتملة',
        result_selfcare_title: 'العناية الذاتية',
        result_lifestyle_title: 'تعديلات نمط الحياة',
        result_seek_care_title: 'متى يجب مراجعة الطبيب',
        result_should_see_title: 'التخصص الطبي الموصى به',
        result_what_to_ask_title: 'أسئلة مقترحة لطبيبك',
        result_facilities_title: 'المنشآت الصحية القريبة',
        result_disclaimer: 'هذا التقرير للأغراض التعليمية فقط ولا يغني عن استشارة الطبيب المختص.',
        result_btn_copy: 'نسخ التقرير',
        result_btn_copied: 'تم النسخ إلى الحافظة!',
        result_btn_share: 'مشاركة',
        result_btn_save_pdf: 'حفظ PDF',
        result_btn_start_over: 'البدء من جديد',
        kiosk_title: 'هل انتهيت من القراءة؟',
        kiosk_desc: 'ستتم إعادة ضبط هذه الصفحة تلقائياً خلال {0} ثانية لتكون جاهزة للشخص التالي.',
        kiosk_wait: 'انتظار',
        kiosk_done: 'تم',
        kiosk_hint: '"انتظار" يضيف دقيقة واحدة · "تم" يعيد الضبط فوراً',
        mc_facts_badge: 'حقائق طبية',
        mc_combo_badge: 'حقائق + فرز',
        mc_patient_header: 'للمرضى / الجمهور العام',
        mc_self_care_header: 'خطوات الرعاية الذاتية',
        mc_recommended_doctor: 'الطبيب الموصى به:',
        mc_mode_clinician: 'وضع الممارس الصحي (طبيب / كادر طبي)',
        mc_emergency_title: 'حالة طوارئ طبية',
        mc_emergency_detected: 'تم الكشف بواسطة MediCore AI',
        mc_emergency_call_119: 'اتصل بالطوارئ',
        mc_back: 'رجوع',
        mc_extra_screening_notice: 'جارٍ إعداد أسئلة فرز إضافية بالأسفل ↓',
        mc_disclaimer_notice: '⚠️ هذه المعلومات للأغراض التعليمية ولا تحل محل الاستشارة الطبية المتخصصة.',
        preloader_loading_text: 'جاري تغيير اللغة...',
        routing_analyzing: 'جاري تحليل مدخلاتك...',
        routing_classifying: 'جاري تصنيف النية الطبية...',
        routing_routing: 'جاري التوجيه إلى المسار الصحيح...',
        routing_processing: 'جاري معالجة المعرفة الطبية...',
        routing_preparing: 'جاري تحضير النتائج لك...'
    },

    // ── 7. FRENCH ──
    fr: {
        partner_concept: "Partenariats de santé",
        partner_supported: "Avec le soutien de",
        partner_pending: "Projet de partenariat · Aucun partenaire annoncé",
        partner_hospitals: "Hôpitaux",
        partner_clinics: "Centres de soins primaires",
        partner_pharmacies: "Pharmacies",
        partner_health_centres: "Centres de santé communautaires",
        partner_pause: "Pause",
        partner_resume: "Reprendre",
        nav_facilities: "Établissements de santé",
        med_repo_original_language: "Le texte de référence médicale est affiché dans sa langue originale.",
        med_repo_reference_only: "Extrait de référence. Non validé cliniquement.",
        med_repo_no_reference: "Informations de référence indisponibles",

        hero_step_1: 'Décrivez ce que vous ressentez',
        hero_step_2: 'Répondez au triage IA',
        hero_step_3: "Revoyez vos notes de consultation",
        hero_tab_type: 'Saisir',
        hero_tab_voice: 'Voix',
        hero_tab_search: 'Rechercher un médicament',
        nav_home: 'Accueil',
        nav_interactions: 'Interactions',
        nav_browse: 'Directoire Médical',
        nav_search_placeholder: 'Rechercher médicaments, génériques, classes…',
        nav_search_mobile: 'Rechercher un médicament…',
        nav_see_all: 'Voir tous les résultats pour',
        nav_no_result: 'Aucun médicament trouvé pour',
        
        hero_badge: 'Intelligence Clinique de Nouvelle Génération',
        hero_title_1: "Comprenez vos symptômes",
        hero_title_2: "avant votre consultation.",
        hero_desc: "Décrivez ce que vous ressentez. MediCore organise les symptômes, pose des questions pertinentes et prépare un résumé à discuter avec un professionnel de santé.",
        hero_placeholder: 'Décrivez vos symptômes en détail... Exemple : Toux sèche et fièvre à 38°C depuis 2 jours accompagnées de maux de tête et de fatigue.',
        hero_hint: 'Décrivez vos symptômes... Appuyez sur Entrée pour lancer le tri.',
        hero_btn_start: 'Lancer le Tri IA',
        hero_quick_chips: 'Consultations Cliniques Rapides :',

        inquiries_badge: 'Aperçu des Consultations Cliniques',
        inquiries_title: 'Études de Cas et Triage en Temps Réel',
        inquiries_desc: 'Explorez des présentations cliniques réelles traitées par le moteur de vérification MediCore.',
        inquiries_card_tab: 'PROTOCOLE CLINIQUE',
        inquiries_reported: 'Symptômes Notifiés',
        inquiries_action: 'Initier le Triage IA',

        med_repo_badge: "Références de médicaments",
        med_repo_title_1: "Explorez le répertoire",
        med_repo_title_2: "des médicaments",
        med_repo_desc: 'Survolez le catalogue pour mettre en pause et examiner les formulations en détail.',
        med_repo_autoscroll: 'Défilement automatique · Pause au survol',
        med_repo_browse_btn: 'Parcourir le Directoire Complet',
        med_repo_quick_info: 'Info Rapide',
        med_repo_monograph: 'Monographie',
        med_repo_indications: 'Indications Thérapeutiques',
        med_repo_adverse: 'Effets Indésirables et Précautions',
        med_repo_analyze_btn: 'Analyser avec MediCheck',
        med_repo_open_monograph: 'Ouvrir la Monographie Complète',
        med_repo_ai_badge: 'Synthèse Humanisée par IA',
        med_repo_context_lang: 'Langue du Contexte',
        med_repo_switch_lang_btn: 'Modifier la Langue',
        med_repo_generic: 'Générique',
        med_repo_standard_formulation: 'Formulation Standard',

        arch_badge: 'Architecture & Moteur Clinique',
        arch_title: 'Architecture Clinique MediCore',
        arch_desc: 'Trois couches spécialisées conçues pour convertir les plaintes subjectives en conclusions médicales validées.',
        tab_medifacts_name: 'MediFacts',
        tab_medifacts_desc: 'Moteur Pharmacologique & Interactions',
        tab_medicheck_name: 'MediCheck',
        tab_medicheck_desc: 'Triage de Symptômes Multi-Étapes',
        tab_medicombo_name: 'MediCombo',
        tab_medicombo_desc: 'Compatibilité Polymédicamenteuse',

        dossier_query_title: '01 / Exemple de Requête & Entrée Clinique',
        dossier_pipeline_title: '02 / Pipeline de Traitement',
        dossier_output_title: '03 / Aperçu de la Synthèse Clinique',

        case1_query: 'Patient d’une cinquantaine d’années sous Lisinopril au long cours pour HTA, présentant une toux sèche depuis 4 semaines.',
        case1_patient_out: 'La toux sèche est un effet indésirable non allergique fréquent des IEC (10-20% des patients) par accumulation de bradykinine. Non infectieux.',
        case1_clinician_out: "Discutez de cet exemple avec un professionnel de santé. Ne modifiez pas un traitement sur la base d’un exemple.",

        case2_query: 'Femme de 42 ans se plaignant de douleurs de l’hypochondre droit postprandiales depuis 3 jours avec nausées et fébricule.',
        case2_patient_out: 'Les symptômes évoquent une inflammation biliaire (colique hépatique ou cholécystite). Examen physique et échographie requis.',
        case2_clinician_out: 'Diagnostic différentiel : Cholécystite aiguë vs lithiase biliaire symptomatique. Bilan : NFS, bilan hépatique, échographie abdominale.',

        case3_query: 'Homme de 70 ans sous Warfarine pour FA chez qui on prescrit du Fluconazole à forte dose pour candidose buccale.',
        case3_patient_out: 'Alerte d’interaction majeure : Le fluconazole décuple l’effet anticoagulant de la warfarine, entraînant un risque hémorragique sévère.',
        case3_clinician_out: "Discutez de cet exemple avec un professionnel de santé. Ne modifiez pas un traitement sur la base d’un exemple.",

        mission_badge: 'Intégrité Clinique',
        mission_title: "Notre approche de l’intégrité clinique",
        mission_desc: "Pharmasis aide à préparer les consultations et à explorer les références sur les médicaments. Nous privilégions une information claire, des sources traçables et un usage responsable de l’IA. Les décisions cliniques relèvent des professionnels qualifiés.",
        pillar_1_title: "Sources de référence traçables",
        pillar_1_desc: "Environ 16 000 entrées historiques WebMD et 67 000 notices OpenFDA ; environ 83 000 entrées brutes en attente de dédoublonnage, revue des droits et revue pharmaceutique.",
        pillar_2_title: "Dépistage de sécurité préliminaire",
        pillar_2_desc: "Le triage est préliminaire et nécessite une revue clinique.",
        pillar_3_title: 'Double Format de Sortie',
        pillar_3_desc: 'Génère des explications simples pour le patient et des synthèses structurées pour le médecin.',
        metric_1_label: "Entrées de référence brutes",
        metric_2_label: "État de validation du triage",
        metric_3_label: "Langues principales testées",

        cta_badge: 'Navigation Santé Directe',
        cta_title: "Trouvez des informations sur la santé et les médicaments",
        cta_desc: "Recherchez des références, examinez les interactions potentielles et préparez votre consultation.",
        cta_btn: 'Lancer le Triage MediCore',

        
        voice_tap_to_speak: 'Appuyez pour parler (toutes langues)',
        voice_recording_tap_stop: 'Enregistrement en cours: appuyez pour arrêter',
        voice_preparing_questions: 'Préparation des questions cliniques...',
        voice_active_transcription: 'Transcription vocale active',
        voice_recording_badge: 'Enregistrement',
        search_medicine_placeholder: 'Rechercher par nom de médicament...',
        search_button: 'Rechercher',
        screening_header_title: 'Triage des Symptômes',
        screening_question_of: 'Question {0} sur {1}',
        screening_your_symptoms: 'Vos symptômes',
        screening_select_multiple: 'Vous pouvez sélectionner plusieurs options',
        screening_freetext_placeholder: 'Ajoutez des détails ici (facultatif)...',
        screening_btn_back: 'Retour',
        screening_btn_continue: 'Continuer',
        screening_btn_skip: 'Passer',
        screening_final_step: 'Dernière étape',
        screening_doctor_card_title: 'Médecin / Professionnel de Santé',
        screening_doctor_card_desc: 'Conclusion clinique approfondie: diagnostic différentiel, schéma posologique, interactions et prise en charge.',
        screening_patient_card_title: 'Patient / Grand Public',
        screening_patient_card_desc: 'Explications rassurantes, conseils d’autosoins, hygiène de vie et orientation vers un médecin.',
        concluding_building: 'Élaboration de la conclusion...',
        concluding_step1_label: 'Synthèse de vos réponses',
        concluding_step1_detail: 'Transcription du triage · reconnaissance des entités cliniques',
        concluding_step2_label: 'Analyse des pathologies suspectées',
        concluding_step2_detail: 'Diagnostic différentiel · raisonnement clinique',
        concluding_step3_label: 'Élaboration des recommandations',
        concluding_step3_detail: 'Traitements / soins · sécurité · étapes suivantes',
        concluding_step4_label: 'Conclusion prête à afficher',
        concluding_step4_detail: 'JSON validé · rapport adapté à votre profil',
        concluding_wait: 'Veuillez patienter, préparation d’une conclusion adaptée à votre profil...',
        result_report_clinical: 'Rapport Clinique',
        result_report_health: 'Rapport de Santé',
        result_new_analysis: 'Nouvelle Analyse',
        result_symptoms_described: 'Les symptômes que vous avez décrits',
        result_differential_title: 'Diagnostic Différentiel',
        result_differential_desc: 'Diagnostics possibles basés sur les résultats du triage',
        result_regimen_title: 'Schéma Thérapeutique',
        result_regimen_desc: 'Appuyez sur un médicament pour afficher les détails',
        result_interactions_title: 'Interactions Médicamenteuses',
        result_management_title: 'Prise en Charge Clinique',
        result_redflags_title: 'Signaux d’Alarme (Red Flags)',
        result_summary_title: 'Résumé Clinique',
        result_export_pdf_title: 'Document Clinique',
        result_export_pdf_desc: 'Exportez ce résumé formel pour les dossiers médicaux ou orientations.',
        result_export_pdf_btn: 'PDF Clinique',
        result_likely_condition: 'Pathologie Probable',
        result_selfcare_title: 'Autosoins et Précautions',
        result_lifestyle_title: 'Ajustements du Mode de Vie',
        result_seek_care_title: 'Quand Consulter un Médecin',
        result_should_see_title: 'Spécialiste Recommandé',
        result_what_to_ask_title: 'Questions à Poser à Votre Médecin',
        result_facilities_title: 'Établissements de Santé Proches',
        result_disclaimer: 'Ce rapport est fourni à titre éducatif uniquement. Consultez toujours un professionnel de santé.',
        result_btn_copy: 'Copier le Rapport',
        result_btn_copied: 'Copié dans le presse-papier !',
        result_btn_share: 'Partager',
        result_btn_save_pdf: 'Enregistrer en PDF',
        result_btn_start_over: 'Recommencer',
        kiosk_title: 'Avez-vous terminé ?',
        kiosk_desc: 'Cette page se réinitialisera automatiquement dans {0} secondes pour le prochain utilisateur.',
        kiosk_wait: 'Attendre',
        kiosk_done: 'Terminé',
        kiosk_hint: '« Attendre » ajoute 1 minute · « Terminé » réinitialise immédiatement',
        mc_facts_badge: 'Faits Médicaux',
        mc_combo_badge: 'Faits + Triage',
        mc_patient_header: 'Pour le Patient / Grand Public',
        mc_self_care_header: 'Étapes d’Autosoins',
        mc_recommended_doctor: 'Médecin recommandé :',
        mc_mode_clinician: 'Mode Clinicien (Médecins / Soignants)',
        mc_emergency_title: 'Urgence Médicale',
        mc_emergency_detected: 'Détecté par MediCore AI',
        mc_emergency_call_119: 'Appeler les Urgences (15/112)',
        mc_back: 'Retour',
        mc_extra_screening_notice: 'Des questions de triage supplémentaires sont préparées ci-dessous ↓',
        mc_disclaimer_notice: '⚠️ Cette information est éducative et ne remplace pas une consultation médicale.',
        preloader_loading_text: 'Changement de langue en cours...',
        routing_analyzing: 'Analyse de votre saisie...',
        routing_classifying: 'Classification de l\'intention médicale...',
        routing_routing: 'Orientation vers le bon pipeline...',
        routing_processing: 'Traitement des connaissances médicales...',
        routing_preparing: 'Préparation des résultats pour vous...'
    },

    // ── 8. GERMAN ──
    de: {
        partner_concept: "Gesundheitspartnerschaften",
        partner_supported: "Unterstützt von",
        partner_pending: "Partnerschaftskonzept · Noch keine Partner bekanntgegeben",
        partner_hospitals: "Krankenhäuser",
        partner_clinics: "Hausarztpraxen",
        partner_pharmacies: "Apotheken",
        partner_health_centres: "Gemeindegesundheitszentren",
        partner_pause: "Pause",
        partner_resume: "Fortsetzen",
        nav_facilities: "Gesundheitseinrichtungen",
        med_repo_original_language: "Der medizinische Referenztext wird in seiner Originalsprache angezeigt.",
        med_repo_reference_only: "Referenzauszug. Nicht klinisch validiert.",
        med_repo_no_reference: "Referenzinformationen nicht verfügbar",

        hero_step_1: 'Beschreiben Sie Ihre Symptome',
        hero_step_2: 'Beantworten Sie die AI-Fragen',
        hero_step_3: "Konsultationsnotizen prüfen",
        hero_tab_type: 'Tippen',
        hero_tab_voice: 'Sprache',
        hero_tab_search: 'Medikament suchen',
        nav_home: 'Startseite',
        nav_interactions: 'Interaktionen',
        nav_browse: 'Arzneimittelverzeichnis',
        nav_search_placeholder: 'Medikamente, Wirkstoffe, Wirkstoffklassen suchen…',
        nav_search_mobile: 'Medikamente suchen…',
        nav_see_all: 'Alle Ergebnisse anzeigen für',
        nav_no_result: 'Keine Medikamente gefunden für',
        
        hero_badge: 'Klinische Intelligenz der nächsten Generation',
        hero_title_1: "Verstehe deine Symptome",
        hero_title_2: "vor der Konsultation.",
        hero_desc: "Beschreibe deine Beschwerden. MediCore hilft, Symptome zu ordnen, relevante Rückfragen zu stellen und eine Zusammenfassung für das Gespräch mit medizinischem Fachpersonal vorzubereiten.",
        hero_placeholder: 'Beschreiben Sie Ihre Beschwerden im Detail... Beispiel: Ich habe seit 2 Tagen trockenen Husten und 38°C Fieber mit Kopfschmerzen und Abgeschlagenheit.',
        hero_hint: 'Symptome beschreiben... Enter drücken, um das Screening zu starten.',
        hero_btn_start: 'KI-Screening starten',
        hero_quick_chips: 'Häufige klinische Anfragen:',

        inquiries_badge: 'Klinische Fallübersicht',
        inquiries_title: 'Symptom-Fallstudien & Echtzeit-Triage',
        inquiries_desc: 'Entdecken Sie authentische Patientenfälle, verarbeitet durch die mehrstufige MediCore Verifizierungs-Engine.',
        inquiries_card_tab: 'KLINISCHES PROTOKOLL',
        inquiries_reported: 'Gemeldete Symptome',
        inquiries_action: 'KI-Beurteilung starten',

        med_repo_badge: "Arzneimittelreferenzen",
        med_repo_title_1: "Das Arzneimittelverzeichnis",
        med_repo_title_2: "erkunden",
        med_repo_desc: 'Fahren Sie mit der Maus über den Katalog, um das Scrollen zu pausieren und Details zu prüfen.',
        med_repo_autoscroll: 'Automatischer Bildlauf · Anhalten bei Hover',
        med_repo_browse_btn: 'Gesamtes Verzeichnis durchsuchen',
        med_repo_quick_info: 'Kurzinfo',
        med_repo_monograph: 'Monographie',
        med_repo_indications: 'Therapeutische Indikationen',
        med_repo_adverse: 'Wichtige Nebenwirkungen & Vorsichtsmaßnahmen',
        med_repo_analyze_btn: 'Mit MediCheck analysieren',
        med_repo_open_monograph: 'Vollständige Monographie öffnen',
        med_repo_ai_badge: 'KI-optimierte klinische Zusammenfassung',
        med_repo_context_lang: 'Kontext-Sprache',
        med_repo_switch_lang_btn: 'Sprache anpassen',
        med_repo_generic: 'Generikum',
        med_repo_standard_formulation: 'Standard-Formulierung',

        arch_badge: 'Architektur & Engine',
        arch_title: 'Klinische MediCore Architektur',
        arch_desc: 'Drei spezialisierte Ebenen wandeln subjektive Patientenerfahrungen in validierte klinische Erkenntnisse um.',
        tab_medifacts_name: 'MediFacts',
        tab_medifacts_desc: 'Pharmakologie- & Interaktions-Engine',
        tab_medicheck_name: 'MediCheck',
        tab_medicheck_desc: 'Mehrstufige Symptomtriage',
        tab_medicombo_name: 'MediCombo',
        tab_medicombo_desc: 'Komplexe Polypharmazie-Kompatibilität',

        dossier_query_title: '01 / Beispielanfrage & Klinische Eingabe',
        dossier_pipeline_title: '02 / Ausführungspipeline',
        dossier_output_title: '03 / Klinische Ergebnisvorschau',

        case1_query: 'Patient (Mitte 50) unter Lisinopril-Dauertherapie wegen Hypertonie klagt über seit 4 Wochen anhaltenden trockenen Reizhusten.',
        case1_patient_out: 'Trockener Husten ist eine bekannte, nicht-allergische Nebenwirkung von ACE-Hemmern (10-20% der Patienten) durch Bradykinin-Akkumulation. Nicht infektiös.',
        case1_clinician_out: "Besprich dieses Beispiel mit medizinischem Fachpersonal. Ändere Medikamente nicht aufgrund eines illustrativen Beispiels.",

        case2_query: '42-jährige Frau berichtet über seit 3 Tagen progrediente postprandiale Schmerzen im rechten Oberbauch mit Übelkeit und subfebrilen Temperaturen.',
        case2_patient_out: 'Symptome weisen auf Gallenblasenentzündung (Gallenkolik/Cholezystitis) hin. Körperliche Untersuchung und Oberbauchsonografie erforderlich.',
        case2_clinician_out: 'Differenzialdiagnose: Akute Cholezystitis vs symptomatische Cholezystolithiasis. Labor/Diagnostik: Blutbild, Leberwerte, Sonografie.',

        case3_query: '70-jähriger Mann unter Warfarin-Therapie erhält hochdosiertes Fluconazol wegen oraler Candidose.',
        case3_patient_out: 'Schwere Interaktionswarnung: Fluconazol verstärkt die gerinnungshemmende Wirkung von Warfarin massiv – extremes Blutungsrisiko.',
        case3_clinician_out: "Besprich dieses Beispiel mit medizinischem Fachpersonal. Ändere Medikamente nicht aufgrund eines illustrativen Beispiels.",

        mission_badge: 'Klinische Integrität',
        mission_title: "Unser Ansatz zur klinischen Integrität",
        mission_desc: "Pharmasis unterstützt die Vorbereitung auf Konsultationen und die Suche nach Arzneimittelreferenzen. Wir stehen für klare Informationen, nachvollziehbare Quellen und verantwortungsvollen KI-Einsatz. Klinische Entscheidungen treffen qualifizierte Fachkräfte.",
        pillar_1_title: "Nachvollziehbare Referenzquellen",
        pillar_1_desc: "Rund 16.000 historische WebMD-Einträge und rund 67.000 OpenFDA-Labeldatensätze; rund 83.000 Rohdaten stehen zur Deduplizierung sowie Rechte- und pharmazeutischen Prüfung aus.",
        pillar_2_title: "Vorläufige Sicherheitsprüfung",
        pillar_2_desc: "Die Dringlichkeitseinschätzung ist ein Entwurf und erfordert klinische Prüfung.",
        pillar_3_title: 'Duales Ausgabeformat',
        pillar_3_desc: 'Verständliche Erklärungen für Patienten und präzise strukturierte Zusammenfassungen für Ärzte.',
        metric_1_label: "Referenz-Rohdaten",
        metric_2_label: "Triage-Validierungsstatus",
        metric_3_label: "Getestete Kernsprachen",

        cta_badge: 'Direkte Gesundheitsnavigation',
        cta_title: "Gesundheits- und Arzneimittelinformationen finden",
        cta_desc: "Suche Arzneimittelreferenzen, prüfe mögliche Wechselwirkungen und bereite dich auf die Konsultation vor.",
        cta_btn: 'MediCore Triage starten',

        
        voice_tap_to_speak: 'Tippen zum Sprechen (jede Sprache)',
        voice_recording_tap_stop: 'Aufnahme läuft: Tippen zum Beenden',
        voice_preparing_questions: 'Klinische Fragen werden vorbereitet...',
        voice_active_transcription: 'Sprachtranskription aktiv',
        voice_recording_badge: 'Aufnahme',
        search_medicine_placeholder: 'Nach Medikamentennamen suchen...',
        search_button: 'Suchen',
        screening_header_title: 'Symptom-Triage & Screening',
        screening_question_of: 'Frage {0} von {1}',
        screening_your_symptoms: 'Ihre Symptome',
        screening_select_multiple: 'Mehrfachauswahl möglich',
        screening_freetext_placeholder: 'Zusätzliche Details eingeben (optional)...',
        screening_btn_back: 'Zurück',
        screening_btn_continue: 'Weiter',
        screening_btn_skip: 'Überspringen',
        screening_final_step: 'Letzter Schritt',
        screening_doctor_card_title: 'Arzt / Medizinisches Fachpersonal',
        screening_doctor_card_desc: 'Detaillierte klinische Schlussfolgerung: Differentialdiagnose, Medikation, Interaktionen und Management.',
        screening_patient_card_title: 'Patient / Allgemeine Öffentlichkeit',
        screening_patient_card_desc: 'Verständliche Erklärung, Selbstfürsorge, Lebensstil-Tipps und Empfehlungen zum Arztbesuch.',
        concluding_building: 'Klinische Beurteilung wird erstellt...',
        concluding_step1_label: 'Zusammenfassung Ihrer Antworten',
        concluding_step1_detail: 'Triage-Protokoll · Erkennung klinischer Entitäten',
        concluding_step2_label: 'Analyse möglicher Erkrankungen',
        concluding_step2_detail: 'Differentialdiagnose · klinische Evidenz',
        concluding_step3_label: 'Erstellung von Empfehlungen',
        concluding_step3_detail: 'Medikamente / Pflege · Sicherheit · nächste Schritte',
        concluding_step4_label: 'Abschlussbericht bereit',
        concluding_step4_detail: 'Validiertes JSON · auf Ihre Rolle zugeschnittener Bericht',
        concluding_wait: 'Bitte warten, die auf Ihre Rolle abgestimmte Zusammenfassung wird vorbereitet...',
        result_report_clinical: 'Klinischer Bericht',
        result_report_health: 'Gesundheitsbericht',
        result_new_analysis: 'Neue Analyse',
        result_symptoms_described: 'Ihre geschilderten Symptome',
        result_differential_title: 'Differentialdiagnose',
        result_differential_desc: 'Mögliche Differentialdiagnosen basierend auf dem Screening',
        result_regimen_title: 'Pharmakologisches Regime',
        result_regimen_desc: 'Tippen Sie auf ein Medikament für vollständige Details',
        result_interactions_title: 'Arzneimittel-Interaktionen',
        result_management_title: 'Klinisches Management',
        result_redflags_title: 'Warnsignale (Red Flags)',
        result_summary_title: 'Klinische Zusammenfassung',
        result_export_pdf_title: 'Klinisches Dokument',
        result_export_pdf_desc: 'Exportieren Sie diese Zusammenfassung für Krankenakten oder Überweisungen.',
        result_export_pdf_btn: 'Klinisches PDF',
        result_likely_condition: 'Wahrscheinliches Krankheitsbild',
        result_selfcare_title: 'Selbstfürsorge & Maßnahmen',
        result_lifestyle_title: 'Lebensstilanpassungen',
        result_seek_care_title: 'Wann ein Arzt aufzusuchen ist',
        result_should_see_title: 'Empfohlener Facharzt',
        result_what_to_ask_title: 'Fragen für das Arztgespräch',
        result_facilities_title: 'Medizinische Einrichtungen in der Nähe',
        result_disclaimer: 'Dieser Bericht dient ausschließlich zu Bildungszwecken. Konsultieren Sie immer einen Arzt.',
        result_btn_copy: 'Bericht kopieren',
        result_btn_copied: 'In die Zwischenablage kopiert!',
        result_btn_share: 'Teilen',
        result_btn_save_pdf: 'PDF speichern',
        result_btn_start_over: 'Neu starten',
        kiosk_title: 'Fertig gelesen?',
        kiosk_desc: 'Diese Seite wird in {0} Sekunden automatisch für die nächste Person zurückgesetzt.',
        kiosk_wait: 'Warten',
        kiosk_done: 'Fertig',
        kiosk_hint: '„Warten“ verlängert um 1 Minute · „Fertig“ setzt sofort zurück',
        mc_facts_badge: 'Medizinische Fakten',
        mc_combo_badge: 'Fakten + Screening',
        mc_patient_header: 'Für Patienten / Allgemeinheit',
        mc_self_care_header: 'Schritte zur Selbstpflege',
        mc_recommended_doctor: 'Empfohlener Facharzt:',
        mc_mode_clinician: 'Klinikermodus (Ärzte / Fachpersonal)',
        mc_emergency_title: 'Medizinischer Notfall',
        mc_emergency_detected: 'Erkannt durch MediCore AI',
        mc_emergency_call_119: 'Notruf wählen (112)',
        mc_back: 'Zurück',
        mc_extra_screening_notice: 'Zusätzliche Screening-Fragen werden unten vorbereitet ↓',
        mc_disclaimer_notice: '⚠️ Diese Informationen dienen der Orientierung und ersetzen keine ärztliche Konsultation.',
        preloader_loading_text: 'Sprache wird gewechselt...',
        routing_analyzing: 'Ihre Eingabe wird analysiert...',
        routing_classifying: 'Medizinische Absicht wird klassifiziert...',
        routing_routing: 'Wird zur richtigen Pipeline weitergeleitet...',
        routing_processing: 'Medizinisches Wissen wird verarbeitet...',
        routing_preparing: 'Ergebnisse werden für Sie vorbereitet...'
    },

    // ── 9. KOREAN ──
    ko: {
        partner_concept: "의료기관 협력",
        partner_supported: "지원 기관",
        partner_pending: "협력 구상 · 발표된 파트너 없음",
        partner_hospitals: "병원",
        partner_clinics: "일차 진료기관",
        partner_pharmacies: "약국",
        partner_health_centres: "지역 보건센터",
        partner_pause: "일시 정지",
        partner_resume: "계속",
        nav_facilities: "의료기관",
        med_repo_original_language: "의학 참고 텍스트는 원문 언어로 표시됩니다.",
        med_repo_reference_only: "참고 자료 발췌. 임상 검증되지 않음.",
        med_repo_no_reference: "참고 정보 없음",

        hero_step_1: '증상 설명하기',
        hero_step_2: 'AI 문진 답변하기',
        hero_step_3: "상담 준비 기록 확인",
        hero_tab_type: '직접 입력',
        hero_tab_voice: '음성 입력',
        hero_tab_search: '의약품 검색',
        nav_home: '홈',
        nav_interactions: '약물 상호작용',
        nav_browse: '의약품 디렉토리',
        nav_search_placeholder: '의약품명, 성분명, 약효 분류 검색…',
        nav_search_mobile: '의약품 검색…',
        nav_see_all: '전체 검색 결과 보기:',
        nav_no_result: '일치하는 의약품이 없습니다:',
        
        hero_badge: '차세대 임상 인텔리전스',
        hero_title_1: "증상을 이해하고",
        hero_title_2: "상담을 준비하세요.",
        hero_desc: "느끼는 증상을 설명하세요. MediCore는 증상을 정리하고 관련 후속 질문을 제시하며 의료 전문가와 논의할 요약을 준비합니다.",
        hero_placeholder: '증상을 상세히 입력해 주세요... 예: 이틀 전부터 마른기침과 38°C 발열이 있고 두통과 피로감이 심합니다.',
        hero_hint: '증상을 입력한 후 Enter 키를 눌러 스크리닝을 시작하세요.',
        hero_btn_start: 'AI 스크리닝 시작',
        hero_quick_chips: '빠른 증상 검색:',

        inquiries_badge: '임상 문진 사례 개요',
        inquiries_title: '증상 사례 연구 및 실시간 트리아지',
        inquiries_desc: 'MediCore의 다층 임상 검증 엔진으로 처리된 실제 환자 진료 사례를 확인하세요.',
        inquiries_card_tab: '임상 프로토콜',
        inquiries_reported: '보고된 주요 증상',
        inquiries_action: 'AI 평가 시작',

        med_repo_badge: "의약품 참고 자료",
        med_repo_title_1: "의약품 참고",
        med_repo_title_2: "디렉터리 탐색",
        med_repo_desc: '카탈로그 위에 마우스를 올리면 스크롤이 일시 정지되어 상세 정보를 확인할 수 있습니다.',
        med_repo_autoscroll: '자동 스크롤 · 마우스 오버 시 일시정지',
        med_repo_browse_btn: '전체 의약품 디렉토리 탐색',
        med_repo_quick_info: '빠른 정보',
        med_repo_monograph: '모노그래프',
        med_repo_indications: '주요 치료 적응증',
        med_repo_adverse: '주요 부작용 및 주의사항',
        med_repo_analyze_btn: 'MediCheck로 분석',
        med_repo_open_monograph: '전체 모노그래프 열기',
        med_repo_ai_badge: 'AI 이해하기 쉬운 임상 요약',
        med_repo_context_lang: '데이터 표시 언어',
        med_repo_switch_lang_btn: '언어 전환하기',
        med_repo_generic: '성분명',
        med_repo_standard_formulation: '표준 제형',

        arch_badge: '아키텍처 및 분석 엔진',
        arch_title: 'MediCore 임상 아키텍처',
        arch_desc: '주관적인 환자 증상을 검증된 임상적 통찰로 변환하는 세 가지 전문 계층.',
        tab_medifacts_name: 'MediFacts',
        tab_medifacts_desc: '약리학 및 상호작용 엔진',
        tab_medicheck_name: 'MediCheck',
        tab_medicheck_desc: '다단계 증상 트리아지',
        tab_medicombo_name: 'MediCombo',
        tab_medicombo_desc: '복합 다제약물 병용 적합성',

        dossier_query_title: '01 / 샘플 문진 및 입력 데이터',
        dossier_pipeline_title: '02 / 실행 파이프라인',
        dossier_output_title: '03 / 임상 출력 미리보기',

        case1_query: '고혈압으로 리시노프릴을 장기 복용 중인 50대 환자가 4주간 지속되는 마른기침을 호소.',
        case1_patient_out: '마른기침은 ACE 억제제의 알려진 비알레르기성 부작용(브라디키닌 축적)으로 환자의 10-20%에서 발생합니다. 감염이 아닙니다.',
        case1_clinician_out: "이 예시는 의료 전문가와 상담하세요. 예시만으로 약을 변경하지 마세요.",

        case2_query: '42세 여성이 3일간 식후 우상복부 통증 악화, 미열 및 경미한 구역감을 호소.',
        case2_patient_out: '담낭염 또는 담석증 가능성이 높습니다. 대면 신체 진찰 및 복부 초음파 검사가 필요합니다.',
        case2_clinician_out: '감별 진단: 급성 담낭염 vs 유증상 담석증. 추천 검사: 일반혈액검사, 간기능검사, 우상복부 초음파.',

        case3_query: '심방세동으로 와파린을 복용 중인 70세 남성에게 구강 칸디다증 치료를 위한 고용량 플루코나졸이 처방됨.',
        case3_patient_out: '중대한 약물 상호작용 경고: 플루코나졸이 와파린의 혈액 희석 효과를 급격히 증가시켜 심각한 출혈 위험을 유발합니다.',
        case3_clinician_out: "이 예시는 의료 전문가와 상담하세요. 예시만으로 약을 변경하지 마세요.",

        mission_badge: '임상적 무결성',
        mission_title: "임상적 신뢰에 대한 접근",
        mission_desc: "Pharmasis는 진료 상담 준비와 의약품 참고 자료 탐색을 돕습니다. 명확한 정보, 추적 가능한 출처, 책임 있는 AI 사용을 중시합니다. 임상 결정은 자격을 갖춘 의료 전문가가 내립니다.",
        pillar_1_title: "추적 가능한 참고 출처",
        pillar_1_desc: "WebMD의 과거 기록 약 16,000건과 OpenFDA의 의약품 라벨 약 67,000건, 총 약 83,000건의 원자료는 중복 제거, 권리 및 약사 검토가 필요합니다.",
        pillar_2_title: "안전 선별 초안",
        pillar_2_desc: "긴급도 선별은 초안이며 의료진 검토가 필요합니다.",
        pillar_3_title: '맞춤형 이중 포맷',
        pillar_3_desc: '환자용 알기 쉬운 설명과 의료진용 전문 임상 요약을 동시에 생성.',
        metric_1_label: "원본 참고 항목",
        metric_2_label: "분류 검증 상태",
        metric_3_label: "시험된 핵심 언어",

        cta_badge: '직관적 헬스케어 내비게이션',
        cta_title: "건강 및 의약품 정보 찾기",
        cta_desc: "의약품 참고 자료와 잠재적 상호작용을 확인하고 상담을 준비하세요.",
        cta_btn: 'MediCore 스크리닝 시작',

        
        voice_tap_to_speak: '탭하여 음성으로 입력 (모든 언어 지원)',
        voice_recording_tap_stop: '녹음 중: 탭하여 중지',
        voice_preparing_questions: '임상 질문을 준비 중입니다...',
        voice_active_transcription: '음성 인식 활성화',
        voice_recording_badge: '녹음 중',
        search_medicine_placeholder: '의약품명으로 검색...',
        search_button: '검색',
        screening_header_title: '증상 AI 문진',
        screening_question_of: '질문 {0} / {1}',
        screening_your_symptoms: '입력하신 증상',
        screening_select_multiple: '복수 선택이 가능합니다',
        screening_freetext_placeholder: '추가 증상이나 세부사항 입력 (선택)...',
        screening_btn_back: '이전',
        screening_btn_continue: '다음 단계',
        screening_btn_skip: '건너뛰기',
        screening_final_step: '마지막 단계',
        screening_doctor_card_title: '의사 / 의료진 모드',
        screening_doctor_card_desc: '감별 진단, 약물 요법, 상호작용 및 관리 지침을 포함한 상세 임상 소견서.',
        screening_patient_card_title: '환자 / 일반인 모드',
        screening_patient_card_desc: '이해하기 쉬운 설명, 자가 관리법, 생활 습관 안내 및 권장 진료과.',
        concluding_building: '임상 평가를 작성하고 있습니다...',
        concluding_step1_label: '문진 응답 정리 및 요약',
        concluding_step1_detail: '문진 기록 구성 · 임상 엔터티 인식',
        concluding_step2_label: '의심 질환 임상 추론',
        concluding_step2_detail: '감별 진단 도출 · 중증도 평가',
        concluding_step3_label: '치료 및 관리 권고사항 작성',
        concluding_step3_detail: '추천 약물 / 케어 · 안전성 검토 · 다음 조치',
        concluding_step4_label: '임상 평가 준비 완료',
        concluding_step4_detail: '검증된 JSON · 역할에 맞춘 맞춤형 리포트',
        concluding_wait: '선택하신 역할에 최적화된 평가서를 작성 중입니다. 잠시만 기다려주세요...',
        result_report_clinical: '임상 소견서',
        result_report_health: '건강 평가서',
        result_new_analysis: '새로운 분석 시작',
        result_symptoms_described: '입력하신 증상 요약',
        result_differential_title: '감별 진단',
        result_differential_desc: '문진 결과에 기반한 가능성 있는 질환군',
        result_regimen_title: '약물 치료 요법',
        result_regimen_desc: '약물명을 탭하여 상세 정보를 확인하세요',
        result_interactions_title: '약물 상호작용',
        result_management_title: '임상 처치 및 관리',
        result_redflags_title: '위험 징후 (Red Flags)',
        result_summary_title: '임상 요약',
        result_export_pdf_title: '임상 문서 내보내기',
        result_export_pdf_desc: '진료 기록 또는 의뢰서용 정식 소견서를 PDF로 다운로드합니다.',
        result_export_pdf_btn: '임상 PDF 저장',
        result_likely_condition: '의심 질환',
        result_selfcare_title: '자가 관리 요령',
        result_lifestyle_title: '생활 습관 개선안',
        result_seek_care_title: '병원 방문이 필요한 시점',
        result_should_see_title: '추천 진료과',
        result_what_to_ask_title: '담당 의사에게 질문할 항목',
        result_facilities_title: '인근 의료기관',
        result_disclaimer: '본 리포트는 교육 및 참고용이며, 전문의의 진단과 치료를 대신할 수 없습니다.',
        result_btn_copy: '결과 복사',
        result_btn_copied: '클립보드에 복사되었습니다!',
        result_btn_share: '공유하기',
        result_btn_save_pdf: 'PDF 저장',
        result_btn_start_over: '처음부터 다시',
        kiosk_title: '확인을 완료하셨습니까?',
        kiosk_desc: '다음 이용자를 위해 이 페이지는 {0}초 후 자동으로 초기화됩니다.',
        kiosk_wait: '연장',
        kiosk_done: '완료',
        kiosk_hint: '“연장”은 1분 추가 · “완료”는 즉시 초기화',
        mc_facts_badge: '의학 정보',
        mc_combo_badge: '정보 + 문진',
        mc_patient_header: '환자 / 일반인 가이드',
        mc_self_care_header: '자가 관리 지침',
        mc_recommended_doctor: '추천 진료과:',
        mc_mode_clinician: '의료진 모드 (의사 / 전문 의료진)',
        mc_emergency_title: '응급 의료 상태',
        mc_emergency_detected: 'MediCore AI 감지',
        mc_emergency_call_119: '119 응급 전화',
        mc_back: '뒤로가기',
        mc_extra_screening_notice: '추가 문진 질문이 아래에 준비되고 있습니다 ↓',
        mc_disclaimer_notice: '⚠️ 본 정보는 참고용이며 전문 의료진의 진료를 대신할 수 없습니다.',
        preloader_loading_text: '언어를 변경하는 중입니다...',
        routing_analyzing: '입력 내용을 분석하는 중입니다...',
        routing_classifying: '의료 의도를 분류하는 중입니다...',
        routing_routing: '올바른 파이프라인으로 라우팅하는 중입니다...',
        routing_processing: '의료 지식을 처리하는 중입니다...',
        routing_preparing: '결과를 준비하는 중입니다...'
    },

    // ── 10. PORTUGUESE ──
    pt: {
        partner_concept: "Parcerias de saúde",
        partner_supported: "Com o apoio de",
        partner_pending: "Conceito de parceria · Nenhum parceiro anunciado",
        partner_hospitals: "Hospitais",
        partner_clinics: "Clínicas de atenção primária",
        partner_pharmacies: "Farmácias",
        partner_health_centres: "Centros de saúde comunitários",
        partner_pause: "Pausar",
        partner_resume: "Retomar",
        nav_facilities: "Unidades de saúde",
        med_repo_original_language: "O texto de referência médica é exibido no idioma original.",
        med_repo_reference_only: "Trecho de referência. Sem validação clínica.",
        med_repo_no_reference: "Informações de referência indisponíveis",

        hero_step_1: 'Descreva o que sente',
        hero_step_2: 'Responda à triagem IA',
        hero_step_3: "Revise suas anotações da consulta",
        hero_tab_type: 'Digitar',
        hero_tab_voice: 'Voz',
        hero_tab_search: 'Buscar Medicamento',
        nav_home: 'Início',
        nav_interactions: 'Interações',
        nav_browse: 'Diretório de Medicamentos',
        nav_search_placeholder: 'Buscar medicamentos, genéricos, classes…',
        nav_search_mobile: 'Buscar medicamentos…',
        nav_see_all: 'Ver todos os resultados para',
        nav_no_result: 'Nenhum medicamento encontrado para',
        
        hero_badge: 'Inteligência Clínica de Próxima Geração',
        hero_title_1: "Entenda seus sintomas",
        hero_title_2: "antes da consulta.",
        hero_desc: "Descreva o que está sentindo. O MediCore organiza os sintomas, faz perguntas pertinentes e prepara um resumo para conversar com um profissional de saúde.",
        hero_placeholder: 'Descreva seus sintomas detalhadamente... Exemplo: Estou com tosse seca e febre de 38°C há 2 dias, além de dor de cabeça e fadiga.',
        hero_hint: 'Descreva seus sintomas... Pressione Enter para iniciar a triagem.',
        hero_btn_start: 'Iniciar Triagem IA',
        hero_quick_chips: 'Consultas Clínicas Rápidas:',

        inquiries_badge: 'Visão Geral das Consultas Clínicas',
        inquiries_title: 'Estudos de Casos e Triagem em Tempo Real',
        inquiries_desc: 'Conheça apresentações reais de pacientes processadas pelo motor de verificação MediCore.',
        inquiries_card_tab: 'PROTOCOLO CLÍNICO',
        inquiries_reported: 'Sintomas Relatados',
        inquiries_action: 'Iniciar Avaliação IA',

        med_repo_badge: "Referências de medicamentos",
        med_repo_title_1: "Explore o diretório",
        med_repo_title_2: "de medicamentos",
        med_repo_desc: 'Passe o mouse sobre o catálogo para pausar e inspecionar detalhes das formulações.',
        med_repo_autoscroll: 'Rolagem Automática · Pause ao passar o mouse',
        med_repo_browse_btn: 'Explorar Diretório Completo',
        med_repo_quick_info: 'Informações Rápidas',
        med_repo_monograph: 'Monografia',
        med_repo_indications: 'Indicações Terapêuticas',
        med_repo_adverse: 'Efeitos Adversos e Precauções',
        med_repo_analyze_btn: 'Analisar com MediCheck',
        med_repo_open_monograph: 'Abrir Monografia Completa',
        med_repo_ai_badge: 'Resumo Humanizado por IA',
        med_repo_context_lang: 'Idioma dos Dados',
        med_repo_switch_lang_btn: 'Alterar Idioma',
        med_repo_generic: 'Genérico',
        med_repo_standard_formulation: 'Formulação Padrão',

        arch_badge: 'Arquitetura e Motor Clínico',
        arch_title: 'Arquitetura Clínica MediCore',
        arch_desc: 'Três camadas especializadas desenvolvidas para transformar relatos subjetivos em evidências clínicas validadas.',
        tab_medifacts_name: 'MediFacts',
        tab_medifacts_desc: 'Motor de Farmacologia e Interações',
        tab_medicheck_name: 'MediCheck',
        tab_medicheck_desc: 'Triagem de Sintomas em Múltiplas Etapas',
        tab_medicombo_name: 'MediCombo',
        tab_medicombo_desc: 'Compatibilidade em Polifarmácia Complexa',

        dossier_query_title: '01 / Consulta de Amostra e Entrada Clínica',
        dossier_pipeline_title: '02 / Fluxo de Execução',
        dossier_output_title: '03 / Pré-visualização do Relatório Clínico',

        case1_query: 'Paciente de 55 anos em uso contínuo de Lisinopril para hipertensão relata tosse seca persistente há 4 semanas.',
        case1_patient_out: 'A tosse seca é um efeito adverso não alérgico comum dos inibidores da ECA (10-20% dos pacientes) por acúmulo de bradicinina. Não é infeccioso.',
        case1_clinician_out: "Discuta este exemplo com um profissional de saúde. Não altere medicamentos com base em um caso ilustrativo.",

        case2_query: 'Mulher de 42 anos relata dor progressiva em hipocôndrio direito após refeições há 3 dias, náuseas leves e febre baixa.',
        case2_patient_out: 'Sintomas indicam inflamação na vesícula biliar (cólica biliar ou colecistite). Requer exame físico direto e ultrassonografia.',
        case2_clinician_out: 'Diagnóstico diferencial: Colecistite aguda vs colelitíase sintomática. Exames: Hemograma, função hepática e ultrassom de abdome.',

        case3_query: 'Homem de 70 anos em uso de Varfarina para fibrilação atrial inicia tratamento com Fluconazol em alta dose para candidíase oral.',
        case3_patient_out: 'Alerta grave de interação: O fluconazol intensifica a ação anticoagulante da varfarina, gerando alto risco de sangramento.',
        case3_clinician_out: "Discuta este exemplo com um profissional de saúde. Não altere medicamentos com base em um caso ilustrativo.",

        mission_badge: 'Integridade Clínica',
        mission_title: "Nossa abordagem de integridade clínica",
        mission_desc: "O Pharmasis ajuda a preparar consultas e explorar referências de medicamentos. Priorizamos informações claras, fontes rastreáveis e uso responsável da IA. As decisões clínicas cabem aos profissionais qualificados.",
        pillar_1_title: "Fontes de referência rastreáveis",
        pillar_1_desc: "Cerca de 16.000 entradas históricas do WebMD e 67.000 registros de rótulos OpenFDA; cerca de 83.000 entradas brutas aguardam desduplicação, revisão de direitos e farmacêutica.",
        pillar_2_title: "Triagem de segurança preliminar",
        pillar_2_desc: "A triagem de urgência é preliminar e requer revisão clínica.",
        pillar_3_title: 'Síntese em Dois Formatos',
        pillar_3_desc: 'Gera explicações acessíveis para o paciente e resumos técnicos para o médico.',
        metric_1_label: "Entradas de referência brutas",
        metric_2_label: "Estado de validação da triagem",
        metric_3_label: "Idiomas principais testados",

        cta_badge: 'Navegação em Saúde Direta',
        cta_title: "Encontre informações de saúde e medicamentos",
        cta_desc: "Pesquise referências de medicamentos, reveja possíveis interações e prepare a consulta.",
        cta_btn: 'Iniciar Triagem MediCore',

        
        voice_tap_to_speak: 'Toque para falar (qualquer idioma)',
        voice_recording_tap_stop: 'Gravando: toque para parar',
        voice_preparing_questions: 'Preparando perguntas clínicas...',
        voice_active_transcription: 'Transcrição de voz ativa',
        voice_recording_badge: 'Gravando',
        search_medicine_placeholder: 'Buscar por nome do medicamento...',
        search_button: 'Buscar',
        screening_header_title: 'Triagem de Sintomas',
        screening_question_of: 'Pergunta {0} de {1}',
        screening_your_symptoms: 'Seus sintomas',
        screening_select_multiple: 'Você pode selecionar mais de uma opção',
        screening_freetext_placeholder: 'Adicione seus detalhes aqui (opcional)...',
        screening_btn_back: 'Voltar',
        screening_btn_continue: 'Continuar',
        screening_btn_skip: 'Pular',
        screening_final_step: 'Etapa final',
        screening_doctor_card_title: 'Médico / Profissional de Saúde',
        screening_doctor_card_desc: 'Conclusão clínica detalhada: diagnóstico diferencial, regime de medicamentos, interações e conduta.',
        screening_patient_card_title: 'Paciente / Público Geral',
        screening_patient_card_desc: 'Explicação clara e tranquilizadora, autocuidado, estilo de vida e orientação para consulta.',
        concluding_building: 'Gerando conclusão clínica...',
        concluding_step1_label: 'Sintetizando suas respostas',
        concluding_step1_detail: 'Estruturação do relatório · reconhecimento de entidades clínicas',
        concluding_step2_label: 'Análise de condições prováveis',
        concluding_step2_detail: 'Diagnóstico diferencial · raciocínio clínico',
        concluding_step3_label: 'Elaboração de recomendações',
        concluding_step3_detail: 'Medicamentos / cuidados · segurança · próximos passos',
        concluding_step4_label: 'Conclusão pronta para exibição',
        concluding_step4_detail: 'JSON validado · relatório adaptado ao seu perfil',
        concluding_wait: 'Aguarde, preparando uma conclusão personalizada para o seu perfil...',
        result_report_clinical: 'Relatório Clínico',
        result_report_health: 'Relatório de Saúde',
        result_new_analysis: 'Nova Análise',
        result_symptoms_described: 'Os sintomas que você descreveu',
        result_differential_title: 'Diagnóstico Diferencial',
        result_differential_desc: 'Possíveis hipóteses diagnósticas com base na triagem',
        result_regimen_title: 'Regime Farmacológico',
        result_regimen_desc: 'Toque no nome do medicamento para ver os detalhes completos',
        result_interactions_title: 'Interações Medicamentosas',
        result_management_title: 'Conduta e Manejo',
        result_redflags_title: 'Sinais de Alerta (Red Flags)',
        result_summary_title: 'Resumo Clínico',
        result_export_pdf_title: 'Documento Clínico',
        result_export_pdf_desc: 'Exporte este resumo formal para prontuários ou encaminhamentos.',
        result_export_pdf_btn: 'PDF Clínico',
        result_likely_condition: 'Condição Provável',
        result_selfcare_title: 'Autocuidado',
        result_lifestyle_title: 'Ajustes no Estilo de Vida',
        result_seek_care_title: 'Quando Procurar Atendimento Médico',
        result_should_see_title: 'Especialista Recomendado',
        result_what_to_ask_title: 'O que Perguntar ao seu Médico',
        result_facilities_title: 'Unidades de Saúde Próximas',
        result_disclaimer: 'Este relatório é apenas para fins educativos. Consulte sempre um profissional de saúde.',
        result_btn_copy: 'Copiar Relatório',
        result_btn_copied: 'Copiado para a área de transferência!',
        result_btn_share: 'Compartilhar',
        result_btn_save_pdf: 'Salvar PDF',
        result_btn_start_over: 'Recomeçar',
        kiosk_title: 'Terminou a leitura?',
        kiosk_desc: 'Esta página será redefinida automaticamente em {0} segundos para a próxima pessoa.',
        kiosk_wait: 'Aguardar',
        kiosk_done: 'Concluído',
        kiosk_hint: '"Aguardar" adiciona mais 1 minuto · "Concluído" reinicia agora',
        mc_facts_badge: 'Fatos Médicos',
        mc_combo_badge: 'Fatos + Triagem',
        mc_patient_header: 'Para Pacientes / Público Geral',
        mc_self_care_header: 'Passos de Autocuidado',
        mc_recommended_doctor: 'Médico recomendado:',
        mc_mode_clinician: 'Modo Clínico (Médicos / Profissionais de Saúde)',
        mc_emergency_title: 'Emergência Médica',
        mc_emergency_detected: 'Detectado pelo MediCore AI',
        mc_emergency_call_119: 'Ligue para Emergência (192)',
        mc_back: 'Voltar',
        mc_extra_screening_notice: 'Perguntas adicionais de triagem estão sendo preparadas abaixo ↓',
        mc_disclaimer_notice: '⚠️ Esta informação é educativa e não substitui a consulta com um profissional de saúde.',
        preloader_loading_text: 'Alterando idioma...',
        routing_analyzing: 'Analisando sua entrada...',
        routing_classifying: 'Classificando a intenção médica...',
        routing_routing: 'Roteando para o pipeline correto...',
        routing_processing: 'Processando conhecimento médico...',
        routing_preparing: 'Preparando resultados para você...'
    },

    // ── 11. RUSSIAN ──
    ru: {
        partner_concept: "Партнёрства в здравоохранении",
        partner_supported: "При поддержке",
        partner_pending: "Концепция партнёрства · Партнёры пока не объявлены",
        partner_hospitals: "Больницы",
        partner_clinics: "Клиники первичной помощи",
        partner_pharmacies: "Аптеки",
        partner_health_centres: "Общественные центры здоровья",
        partner_pause: "Пауза",
        partner_resume: "Продолжить",
        nav_facilities: "Медицинские учреждения",
        med_repo_original_language: "Медицинский справочный текст отображается на языке оригинала.",
        med_repo_reference_only: "Справочный отрывок. Без клинической валидации.",
        med_repo_no_reference: "Справочная информация недоступна",

        hero_step_1: 'Опишите ваши симптомы',
        hero_step_2: 'Ответьте на вопросы ИИ',
        hero_step_3: "Просмотрите заметки для консультации",
        hero_tab_type: 'Ввод текста',
        hero_tab_voice: 'Голос',
        hero_tab_search: 'Поиск лекарств',
        nav_home: 'Главная',
        nav_interactions: 'Взаимодействия',
        nav_browse: 'Справочник лекарств',
        nav_search_placeholder: 'Поиск лекарств, действующих веществ, групп…',
        nav_search_mobile: 'Поиск лекарств…',
        nav_see_all: 'Все результаты для',
        nav_no_result: 'Лекарства не найдены для',
        
        hero_badge: 'Клинический интеллект нового поколения',
        hero_title_1: "Разберитесь в симптомах",
        hero_title_2: "перед консультацией.",
        hero_desc: "Опишите свои симптомы. MediCore помогает их систематизировать, задаёт уточняющие вопросы и готовит краткое описание для обсуждения с медицинским специалистом.",
        hero_placeholder: 'Опишите симптомы подробно... Пример: Сухой кашель и температура 38°C на протяжении 2 дней, головная боль и выраженная слабость.',
        hero_hint: 'Опишите симптомы... Нажмите Enter для запуска скрининга.',
        hero_btn_start: 'Начать AI-скрининг',
        hero_quick_chips: 'Популярные клинические запросы:',

        inquiries_badge: 'Клинические консультации',
        inquiries_title: 'Клинические случаи и триаж в реальном времени',
        inquiries_desc: 'Изучите реальные клинические примеры, обработанные многоуровневым механизмом верификации MediCore.',
        inquiries_card_tab: 'КЛИНИЧЕСКИЙ ПРОТОКОЛ',
        inquiries_reported: 'Заявленные симптомы',
        inquiries_action: 'Запустить AI-оценку',

        med_repo_badge: "Справка о лекарствах",
        med_repo_title_1: "Изучите справочник",
        med_repo_title_2: "лекарств",
        med_repo_desc: 'Наведите курсор на каталог, чтобы приостановить прокрутку и изучить характеристики препаратов.',
        med_repo_autoscroll: 'Автопрокрутка · Наведите для паузы',
        med_repo_browse_btn: 'Открыть весь справочник',
        med_repo_quick_info: 'Кратко',
        med_repo_monograph: 'Монография',
        med_repo_indications: 'Терапевтические показания',
        med_repo_adverse: 'Побочные эффекты и предостережения',
        med_repo_analyze_btn: 'Анализ в MediCheck',
        med_repo_open_monograph: 'Открыть полную монографию',
        med_repo_ai_badge: 'Клиническое резюме от AI',
        med_repo_context_lang: 'Язык данных',
        med_repo_switch_lang_btn: 'Сменить язык описания',
        med_repo_generic: 'Действующее вещество',
        med_repo_standard_formulation: 'Стандартная форма выпуска',

        arch_badge: 'Архитектура и механизмы',
        arch_title: 'Клиническая архитектура MediCore',
        arch_desc: 'Три специализированных уровня, преобразующих субъективные жалобы в проверенные медицинские выводы.',
        tab_medifacts_name: 'MediFacts',
        tab_medifacts_desc: 'Фармакология и взаимодействие',
        tab_medicheck_name: 'MediCheck',
        tab_medicheck_desc: 'Многоэтапный триаж симптомов',
        tab_medicombo_name: 'MediCombo',
        tab_medicombo_desc: 'Совместимость сложной полипрагмазии',

        dossier_query_title: '01 / Пример запроса и первичные данные',
        dossier_pipeline_title: '02 / Процесс обработки данных',
        dossier_output_title: '03 / Предварительный просмотр отчета',

        case1_query: 'Пациент в возрасте 50+ лет, принимающий Лизиноприл от гипертонии, жалуется на сухой кашель в течение 4 недель.',
        case1_patient_out: 'Сухой кашель может быть связан с приёмом некоторых лекарств. Обсудите симптомы с медицинским специалистом.',
        case1_clinician_out: "Обсудите пример с медицинским специалистом. Не меняйте лекарства на основании иллюстративного случая.",

        case2_query: 'Женщина 42 лет с прогрессирующей болью в правом подреберье после еды в течение 3 дней, тошнотой и субфебрилитетом.',
        case2_patient_out: 'Симптомы указывают на воспаление желчного пузыря (желчная колика или холецистит). Необходим осмотр врача и УЗИ.',
        case2_clinician_out: 'Дифференциальный диагноз: Острый холецистит vs симптоматический холелитиаз. Анализы: ОАК, печеночные пробы, УЗИ ОБП.',

        case3_query: 'Мужчина 70 лет, принимающий Варфарин при фибрилляции предсердий, начал прием высоких доз Флуконазола при кандидозе полости рта.',
        case3_patient_out: 'Критическое лекарственное взаимодействие: Флуконазол резко усиливает действие варфарина, создавая опасность тяжелых кровотечений.',
        case3_clinician_out: "Обсудите пример с медицинским специалистом. Не меняйте лекарства на основании иллюстративного случая.",

        mission_badge: 'Клиническая ответственность',
        mission_title: "Наш подход к клинической добросовестности",
        mission_desc: "Pharmasis помогает подготовиться к консультации и найти справочные сведения о лекарствах. Мы стремимся к ясной информации, отслеживаемым источникам и ответственному применению ИИ. Клинические решения принимают квалифицированные специалисты.",
        pillar_1_title: "Отслеживаемые справочные источники",
        pillar_1_desc: "Около 16 000 исторических записей WebMD и 67 000 записей инструкций OpenFDA; около 83 000 необработанных записей требуют устранения дублей, проверки прав и фармацевтической оценки.",
        pillar_2_title: "Черновой скрининг безопасности",
        pillar_2_desc: "Оценка срочности предварительная и требует клинической проверки.",
        pillar_3_title: 'Двойной формат вывода',
        pillar_3_desc: 'Доступные пояснения для пациента и профессиональная структурированная сводка для врача.',
        metric_1_label: "Необработанные справочные записи",
        metric_2_label: "Статус валидации сортировки",
        metric_3_label: "Проверенные основные языки",

        cta_badge: 'Прямая медицинская навигация',
        cta_title: "Найдите сведения о здоровье и лекарствах",
        cta_desc: "Ищите справочные сведения о лекарствах, изучайте возможные взаимодействия и готовьтесь к консультации.",
        cta_btn: 'Запустить MediCore скрининг',

        
        voice_tap_to_speak: 'Нажмите, чтобы говорить (любой язык)',
        voice_recording_tap_stop: 'Запись: нажмите для остановки',
        voice_preparing_questions: 'Подготовка клинических вопросов...',
        voice_active_transcription: 'Голосовая расшифровка активна',
        voice_recording_badge: 'Запись',
        search_medicine_placeholder: 'Поиск по названию препарата...',
        search_button: 'Найти',
        screening_header_title: 'Скрининг Симптомов',
        screening_question_of: 'Вопрос {0} из {1}',
        screening_your_symptoms: 'Ваши симптомы',
        screening_select_multiple: 'Можно выбрать несколько вариантов',
        screening_freetext_placeholder: 'Добавьте детали здесь (необязательно)...',
        screening_btn_back: 'Назад',
        screening_btn_continue: 'Продолжить',
        screening_btn_skip: 'Пропустить',
        screening_final_step: 'Завершающий шаг',
        screening_doctor_card_title: 'Врач / Медицинский специалист',
        screening_doctor_card_desc: 'Подробное клиническое заключение: дифференциальный диагноз, схема терапии, взаимодействия и тактика ведения.',
        screening_patient_card_title: 'Пациент / Общая информация',
        screening_patient_card_desc: 'Понятное и взвешенное объяснение, рекомендации по уходу, образу жизни и направлению к врачу.',
        concluding_building: 'Формирование клинического заключения...',
        concluding_step1_label: 'Сводка ответов скрининга',
        concluding_step1_detail: 'Формирование транскрипта · распознавание клинических сущностей',
        concluding_step2_label: 'Анализ вероятных состояний',
        concluding_step2_detail: 'Дифференциальный диагноз · клиническое обоснование',
        concluding_step3_label: 'Формирование рекомендаций',
        concluding_step3_detail: 'Препараты / уход · безопасность · следующие шаги',
        concluding_step4_label: 'Заключение готово к просмотру',
        concluding_step4_detail: 'Проверенный JSON · отчет, адаптированный под вашу роль',
        concluding_wait: 'Пожалуйста, подождите, формируется отчет, адаптированный под вашу роль...',
        result_report_clinical: 'Клинический отчет',
        result_report_health: 'Медицинский отчет',
        result_new_analysis: 'Новый анализ',
        result_symptoms_described: 'Описанные вами симптомы',
        result_differential_title: 'Дифференциальный диагноз',
        result_differential_desc: 'Возможные заболевания на основе результатов скрининга',
        result_regimen_title: 'Фармакологический режим',
        result_regimen_desc: 'Нажмите на название препарата для подробностей',
        result_interactions_title: 'Лекарственные взаимодействия',
        result_management_title: 'Клинический менеджмент',
        result_redflags_title: 'Тревожные признаки (Red Flags)',
        result_summary_title: 'Клиническое резюме',
        result_export_pdf_title: 'Клинический документ',
        result_export_pdf_desc: 'Экспортируйте официальное заключение для амбулаторной карты или направления.',
        result_export_pdf_btn: 'Клинический PDF',
        result_likely_condition: 'Вероятное заболевание',
        result_selfcare_title: 'Самопомощь и уход',
        result_lifestyle_title: 'Коррекция образа жизни',
        result_seek_care_title: 'Когда обратиться к врачу',
        result_should_see_title: 'Рекомендуемый специалист',
        result_what_to_ask_title: 'Что спросить у врача',
        result_facilities_title: 'Ближайшие медицинские учреждения',
        result_disclaimer: 'Этот отчет носит исключительно ознакомительный характер. Всегда консультируйтесь с врачом.',
        result_btn_copy: 'Копировать отчет',
        result_btn_copied: 'Скопировано в буфер обмена!',
        result_btn_share: 'Поделиться',
        result_btn_save_pdf: 'Сохранить PDF',
        result_btn_start_over: 'Начать сначала',
        kiosk_title: 'Завершили ознакомление?',
        kiosk_desc: 'Эта страница автоматически перезагрузится через {0} сек для следующего пользователя.',
        kiosk_wait: 'Подождать',
        kiosk_done: 'Готово',
        kiosk_hint: '«Подождать» добавит 1 минуту · «Готово» перезагрузит сразу',
        mc_facts_badge: 'Медицинские факты',
        mc_combo_badge: 'Факты + Скрининг',
        mc_patient_header: 'Для пациентов и широкой аудитории',
        mc_self_care_header: 'Рекомендации по самопомощи',
        mc_recommended_doctor: 'Рекомендуемый врач:',
        mc_mode_clinician: 'Режим клинициста (Врачи / Медперсонал)',
        mc_emergency_title: 'Неотложное медицинское состояние',
        mc_emergency_detected: 'Определено MediCore AI',
        mc_emergency_call_119: 'Вызов скорой помощи (112/103)',
        mc_back: 'Назад',
        mc_extra_screening_notice: 'Дополнительные вопросы скрининга подготавливаются ниже ↓',
        mc_disclaimer_notice: '⚠️ Данная информация носит образовательный характер и не заменяет консультацию врача.',
        preloader_loading_text: 'Переключение языка...',
        routing_analyzing: 'Анализируем ваш ввод...',
        routing_classifying: 'Классифицируем медицинский запрос...',
        routing_routing: 'Направляем в нужный конвейер...',
        routing_processing: 'Обрабатываем медицинские знания...',
        routing_preparing: 'Подготавливаем результаты для вас...'
    }
};

/**
 * AI Multilingual Drug Knowledge Humanizer
 * Translates raw medical monograph definitions into humanized, clinically structured patient summaries
 * across all 11 supported languages.
 */
// Shared intake labels are static for every supported interface language.
const intakeUiTranslations = @json(json_decode(file_get_contents(resource_path('intake-ui-localized.json')), true));
Object.entries(intakeUiTranslations).forEach(([lang, labels]) => Object.assign(PHARMASIS_TRANSLATIONS[lang] || {}, labels));

// Report strings are complete static catalogs; reportLabel selects the actual result locale.
const reportUiTranslations = @json(json_decode(file_get_contents(resource_path('report-ui-localized.json')), true));
Object.entries(reportUiTranslations).forEach(([lang, labels]) => Object.assign(PHARMASIS_TRANSLATIONS[lang] || {}, labels));

const footerTranslations = {"en": {"footer_tagline": "Know your medicine.", "footer_desc": "Clear reference information to prepare for consultation.", "footer_reference": "Reference database", "footer_preconsult": "Pre-consultation support", "footer_links": "Quick links", "footer_home": "Home", "footer_disclaimer": "Disclaimer", "footer_disclaimer_text": "This platform provides educational information only and does not replace professional medical advice. Consult a licensed healthcare professional before making medical decisions.", "footer_educational": "For educational purposes only.", "footer_sources": "Historical WebMD entries and OpenFDA drug-label records; review pending. Not for diagnosis or treatment."}, "id": {"footer_tagline": "Kenali obat Anda.", "footer_desc": "Informasi referensi yang jelas untuk mempersiapkan konsultasi.", "footer_reference": "Basis data referensi", "footer_preconsult": "Dukungan pra-konsultasi", "footer_links": "Tautan cepat", "footer_home": "Beranda", "footer_disclaimer": "Penafian", "footer_disclaimer_text": "Platform ini menyediakan informasi edukatif dan tidak menggantikan nasihat medis profesional. Konsultasikan keputusan medis dengan tenaga kesehatan berlisensi.", "footer_educational": "Hanya untuk tujuan edukasi.", "footer_sources": "Entri historis WebMD dan rekam label obat OpenFDA; masih dalam peninjauan. Bukan untuk diagnosis atau pengobatan."}, "ja": {"footer_tagline": "薬について知る。", "footer_desc": "診察の準備に役立つ分かりやすい参考情報。", "footer_reference": "参考データベース", "footer_preconsult": "診察前のサポート", "footer_links": "クイックリンク", "footer_home": "ホーム", "footer_disclaimer": "免責事項", "footer_disclaimer_text": "当プラットフォームは教育目的の情報を提供し、専門家の医学的助言に代わるものではありません。医療上の判断は資格を持つ医療専門家にご相談ください。", "footer_educational": "教育目的のみ。", "footer_sources": "WebMD由来の過去の記録とOpenFDAの医薬品ラベル。確認作業中。診断や治療を目的としません。"}, "es": {"footer_tagline": "Conoce tus medicamentos.", "footer_desc": "Información de referencia clara para preparar tu consulta.", "footer_reference": "Base de datos de referencia", "footer_preconsult": "Apoyo previo a la consulta", "footer_links": "Enlaces rápidos", "footer_home": "Inicio", "footer_disclaimer": "Aviso legal", "footer_disclaimer_text": "Esta plataforma ofrece información educativa y no sustituye el asesoramiento médico profesional. Consulta a un profesional sanitario cualificado antes de tomar decisiones médicas.", "footer_educational": "Solo con fines educativos.", "footer_sources": "Entradas históricas de WebMD y etiquetas de OpenFDA, pendientes de revisión. No para diagnóstico ni tratamiento."}, "zh": {"footer_tagline": "了解你的药物。", "footer_desc": "清晰的参考信息，帮助准备就诊。", "footer_reference": "参考数据库", "footer_preconsult": "就诊前支持", "footer_links": "快速链接", "footer_home": "首页", "footer_disclaimer": "免责声明", "footer_disclaimer_text": "本平台仅提供教育性信息，不能替代专业医疗建议。作出医疗决定前请咨询持证医疗专业人员。", "footer_educational": "仅供教育用途。", "footer_sources": "WebMD 历史条目及 OpenFDA 药品标签记录，尚待审核。不用于诊断或治疗。"}, "ar": {"footer_tagline": "تعرّف على أدويتك.", "footer_desc": "معلومات مرجعية واضحة للتحضير للاستشارة.", "footer_reference": "قاعدة بيانات مرجعية", "footer_preconsult": "دعم ما قبل الاستشارة", "footer_links": "روابط سريعة", "footer_home": "الرئيسية", "footer_disclaimer": "إخلاء المسؤولية", "footer_disclaimer_text": "تقدم المنصة معلومات تعليمية فقط ولا تغني عن المشورة الطبية المهنية. استشر مختصًا صحيًا مرخصًا قبل اتخاذ قرارات طبية.", "footer_educational": "لأغراض تعليمية فقط.", "footer_sources": "مدخلات WebMD التاريخية وملصقات OpenFDA الدوائية قيد المراجعة. ليست للتشخيص أو العلاج."}, "fr": {"footer_tagline": "Connaissez vos médicaments.", "footer_desc": "Des informations de référence claires pour préparer une consultation.", "footer_reference": "Base de références", "footer_preconsult": "Aide avant consultation", "footer_links": "Liens rapides", "footer_home": "Accueil", "footer_disclaimer": "Avertissement", "footer_disclaimer_text": "Cette plateforme fournit uniquement des informations éducatives et ne remplace pas un avis médical professionnel. Consultez un professionnel de santé qualifié avant toute décision médicale.", "footer_educational": "À des fins éducatives uniquement.", "footer_sources": "Entrées historiques WebMD et notices OpenFDA en attente de revue. Non destiné au diagnostic ou au traitement."}, "de": {"footer_tagline": "Kenne deine Medikamente.", "footer_desc": "Verständliche Referenzinformationen zur Vorbereitung auf eine Konsultation.", "footer_reference": "Referenzdatenbank", "footer_preconsult": "Unterstützung vor der Konsultation", "footer_links": "Schnelllinks", "footer_home": "Startseite", "footer_disclaimer": "Haftungsausschluss", "footer_disclaimer_text": "Diese Plattform bietet nur Bildungsinformationen und ersetzt keine professionelle medizinische Beratung. Konsultiere qualifiziertes medizinisches Fachpersonal vor medizinischen Entscheidungen.", "footer_educational": "Nur zu Bildungszwecken.", "footer_sources": "Historische WebMD-Einträge und OpenFDA-Arzneimittellabel; Prüfung ausstehend. Nicht zur Diagnose oder Behandlung."}, "ko": {"footer_tagline": "복용하는 약을 알아보세요.", "footer_desc": "상담 준비에 도움이 되는 명확한 참고 정보.", "footer_reference": "참고 데이터베이스", "footer_preconsult": "상담 전 지원", "footer_links": "빠른 링크", "footer_home": "홈", "footer_disclaimer": "면책 안내", "footer_disclaimer_text": "이 플랫폼은 교육 정보만 제공하며 전문적인 의학적 조언을 대체하지 않습니다. 의료 결정을 내리기 전에 면허가 있는 의료 전문가와 상담하세요.", "footer_educational": "교육 목적으로만 사용.", "footer_sources": "과거 WebMD 항목과 OpenFDA 의약품 라벨 기록은 검토 중입니다. 진단 또는 치료 목적이 아닙니다."}, "pt": {"footer_tagline": "Conheça seus medicamentos.", "footer_desc": "Informações de referência claras para preparar uma consulta.", "footer_reference": "Base de dados de referência", "footer_preconsult": "Apoio pré-consulta", "footer_links": "Links rápidos", "footer_home": "Início", "footer_disclaimer": "Aviso legal", "footer_disclaimer_text": "Esta plataforma fornece apenas informações educativas e não substitui orientação médica profissional. Consulte um profissional de saúde qualificado antes de tomar decisões médicas.", "footer_educational": "Apenas para fins educativos.", "footer_sources": "Entradas históricas WebMD e rótulos OpenFDA, com revisão pendente. Não destinado a diagnóstico ou tratamento."}, "ru": {"footer_tagline": "Знайте свои лекарства.", "footer_desc": "Понятная справочная информация для подготовки к консультации.", "footer_reference": "Справочная база данных", "footer_preconsult": "Поддержка перед консультацией", "footer_links": "Быстрые ссылки", "footer_home": "Главная", "footer_disclaimer": "Отказ от ответственности", "footer_disclaimer_text": "Платформа предоставляет только образовательную информацию и не заменяет консультацию специалиста. Перед медицинскими решениями обращайтесь к лицензированному медицинскому работнику.", "footer_educational": "Только в образовательных целях.", "footer_sources": "Исторические записи WebMD и инструкции OpenFDA ожидают проверки. Не для диагностики или лечения."}};
Object.entries(footerTranslations).forEach(([lang, labels]) => Object.assign(PHARMASIS_TRANSLATIONS[lang] || {}, labels));

// Official company channels; only the heading is localized. Handles stay canonical.
const footerContactTranslations = {
    en: 'Contact & social',
    id: 'Kontak & media sosial',
    ja: 'お問い合わせ・SNS',
    es: 'Contacto y redes sociales',
    zh: '联系方式与社交媒体',
    ar: 'التواصل ووسائل التواصل الاجتماعي',
    fr: 'Contact et réseaux sociaux',
    de: 'Kontakt und soziale Medien',
    ko: '연락처 및 소셜 미디어',
    pt: 'Contato e redes sociais',
    ru: 'Контакты и социальные сети',
};
Object.entries(footerContactTranslations).forEach(([lang, label]) => {
    PHARMASIS_TRANSLATIONS[lang].footer_contact = label;
});

const PHARMASIS_DRUG_HUMANIZER = {
    // Drug class translations across all 11 supported languages
    classTranslations: {
        'Analgesic / Antipyretic': {
            en: 'Analgesic & Antipyretic', id: 'Analgesik & Antipiretik', ja: '解熱鎮痛薬',
            es: 'Analgésico y Antipirético', zh: '解热镇痛药', ar: 'مسكن ومخفف للحرارة',
            fr: 'Analgésique et antipyrétique', de: 'Analgetikum & Antipyretikum', ko: '해열진통제',
            pt: 'Analgésico e Antipirético', ru: 'Обезболивающее и жаропонижающее'
        },
        'Antibiotic': {
            en: 'Antibacterial / Antibiotic', id: 'Antibiotik / Antibakteri', ja: '抗生物質・抗菌薬',
            es: 'Antibiótico Antibacteriano', zh: '抗生素 / 抗菌药', ar: 'مضاد حيوي ومضاد للبكتيريا',
            fr: 'Antibiotique antibactérien', de: 'Antibiotikum / Antibakteriell', ko: '항생제 / 항균제',
            pt: 'Antibiótico Antibacteriano', ru: 'Антибиотик широкого спектра'
        },
        'Antihypertensive': {
            en: 'Antihypertensive / Blood Pressure', id: 'Antihipertensi / Penurun Tekanan Darah', ja: '降圧薬・血圧降下剤',
            es: 'Antihipertensivo / Presión Arterial', zh: '降压药 / 控制血压', ar: 'خافض لضغط الدم',
            fr: 'Antihypertenseur', de: 'Antihypertensivum / Blutdrucksenker', ko: '혈압강하제 / 항고혈압제',
            pt: 'Anti-hipertensivo', ru: 'Гипотензивный препарат'
        },
        'Antidiabetic': {
            en: 'Antidiabetic / Blood Glucose Control', id: 'Antidiabetes / Pengontrol Gula Darah', ja: '経口血糖降下薬・糖尿病用剤',
            es: 'Antidiabético / Control Glucémico', zh: '降糖药 / 糖尿病用药', ar: 'مضاد لمرض السكري',
            fr: 'Antidiabétique', de: 'Antidiabetikum / Blutzuckersenker', ko: '경구 혈당강하제',
            pt: 'Antidiabético', ru: 'Гипогликемическое средство'
        },
        'Proton Pump Inhibitor': {
            en: 'Proton Pump Inhibitor (Gastric Acid Reducer)', id: 'Inhibitor Pompa Proton (Penurun Asam Lambung)', ja: 'プロトンポンプ阻害薬 (胃酸分泌抑制)',
            es: 'Inhibidor de la Bomba de Protones', zh: '质子泵抑制剂（抑制胃酸）', ar: 'مثبط مضخة البروتون (مخفض لحموضة المعدة)',
            fr: 'Inhibiteur de la pompe à protons', de: 'Protonenpumpenhemmer (Magensäureblocker)', ko: '프로톤 펌프 억제제 (위산분비 억제)',
            pt: 'Inibidor da Bomba de Prótons', ru: 'Ингибитор протонной помпы'
        },
        'HMG-CoA Reductase Inhibitor': {
            en: 'Statin / Lipid-Lowering Agent', id: 'Statin / Penurun Kolesterol & Lipid', ja: 'スタチン系・脂質異常症治療薬',
            es: 'Estatina / Hipolipemiante', zh: '他汀类降脂药', ar: 'ستاتين / مخفض للكوليسترول والدهون',
            fr: 'Statine / Hypolipémiant', de: 'Statin / Lipidsenker', ko: '스타틴계 고지혈증 치료제',
            pt: 'Estatina / Hipolipemiante', ru: 'Статин / Гиполипидемическое средство'
        },
        'Antihistamine': {
            en: 'Antihistamine / Allergy Relief', id: 'Antihistamin / Pereda Alergi', ja: '抗ヒスタミン薬・アレルギー用薬',
            es: 'Antihistamínico / Alivio de Alergias', zh: '抗组胺药 / 抗过敏', ar: 'مضاد للهستامين ومخفف للحساسية',
            fr: 'Antihistaminique / Antiallergique', de: 'Antihistaminikum / Allergiemittel', ko: '항히스타민제 / 알레르기 완화',
            pt: 'Anti-histamínico / Alívio de Alergia', ru: 'Антигистаминный препарат'
        },
        'NSAID': {
            en: 'Nonsteroidal Anti-inflammatory (NSAID)', id: 'Anti-inflamasi Non-Steroid (OAINS)', ja: '非ステロイド性抗炎症薬 (NSAIDs)',
            es: 'Antiinflamatorio No Esteroideo (AINE)', zh: '非甾体抗炎药 (NSAID)', ar: 'مضاد التهاب غير ستيرويدي',
            fr: 'Anti-inflammatoire non stéroïdien (AINS)', de: 'Nichtsteroidales Antirheumatikum (NSAR)', ko: '비스테로이드성 소염진통제 (NSAIDs)',
            pt: 'Anti-inflamatório Não Esteróide (AINE)', ru: 'Нестероидный противовоспалительный препарат (НПВП)'
        },
        'Bronchodilator': {
            en: 'Bronchodilator / Respiratory Agent', id: 'Bronkodilator / Pelega Saluran Napas', ja: '気管支拡張薬・呼吸器用剤',
            es: 'Broncodilatador / Vía Respiratoria', zh: '支气管扩张剂 / 呼吸道用药', ar: 'موسع للشعب الهوائية',
            fr: 'Bronchodilatateur respiratoire', de: 'Bronchodilatator / Atemwegstherapeutikum', ko: '기관지 확장제 / 호흡기 치료제',
            pt: 'Broncodilatador Respiratório', ru: 'Бронходилататор / Препарат для дыхательных путей'
        },
        'Corticosteroid': {
            en: 'Corticosteroid / Anti-inflammatory', id: 'Kortikosteroid / Anti-inflamasi Kuat', ja: '副腎皮質ステロイド薬',
            es: 'Corticosteroide / Antiinflamatorio', zh: '糖皮质激素 / 强效抗炎', ar: 'كورتيكوستيرويد / مضاد للالتهاب',
            fr: 'Corticostéroïde anti-inflammatoire', de: 'Kortikosteroid / Entzündungshemmer', ko: '코르티코스테로이드 / 항염증제',
            pt: 'Corticosteroide / Anti-inflamatório', ru: 'Кортикостероид / Противовоспалительное'
        },
        'Diuretic': {
            en: 'Diuretic / Fluid Reduction', id: 'Diuretik / Pelancar Buang Air Kecil', ja: '利尿薬・降圧利尿剤',
            es: 'Diurético / Reducción de Líquidos', zh: '利尿剂 / 排钠排水', ar: 'مدر للبول / خافض للسوائل',
            fr: 'Diurétique', de: 'Diuretikum / Entwässerungsmittel', ko: '이뇨제 / 체액 저류 완화',
            pt: 'Diurético', ru: 'Диуретик / Мочегонное средство'
        },
        'Beta Blocker': {
            en: 'Beta-Adrenergic Blocker', id: 'Penyekat Beta (Beta Blocker)', ja: 'β遮断薬 (ベータブロッカー)',
            es: 'Betabloqueante', zh: 'β受体阻滞剂', ar: 'حاصرات بيتا',
            fr: 'Bêta-bloquant', de: 'Betablocker', ko: '베타 차단제',
            pt: 'Betabloqueador', ru: 'Бета-адреноблокатор'
        },
        'Calcium Channel Blocker': {
            en: 'Calcium Channel Blocker (CCB)', id: 'Penyekat Saluran Kalsium (CCB)', ja: 'カルシウム拮抗薬 (CCB)',
            es: 'Bloqueador de Canales de Calcio', zh: '钙通道阻滞剂 (CCB)', ar: 'حاصرات قنوات الكالسيوم',
            fr: 'Inhibiteur calcique', de: 'Calciumkanalblocker', ko: '칼슘 채널 차단제',
            pt: 'Bloqueador dos Canais de Cálcio', ru: 'Блокатор кальциевых каналов'
        },
        'ACE Inhibitor': {
            en: 'ACE Inhibitor (Renal / Cardiac)', id: 'Inhibitor ACE (Kardiovaskular & Ginjal)', ja: 'ACE阻害薬',
            es: 'Inhibidor de la ECA', zh: 'ACE抑制剂 / 血管紧张素转化酶抑制剂', ar: 'مثبط الإنزيم المحول للأنجيوتنسين',
            fr: 'Inhibiteur de l’ECA', de: 'ACE-Hemmer', ko: 'ACE 억제제',
            pt: 'Inibidor da ECA', ru: 'Ингибитор АПФ'
        },
        'ARB': {
            en: 'Angiotensin Receptor Blocker (ARB)', id: 'Antagonis Reseptor Angiotensin (ARB)', ja: 'ARB (アンジオテンシンII受容体拮抗薬)',
            es: 'Antagonista de Receptores de Angiotensina', zh: 'ARB (血管紧张素II受体拮抗剂)', ar: 'حاصرات مستقبلات الأنجيوتنسين',
            fr: 'Antagoniste des récepteurs de l’angiotensine', de: 'Angiotensin-Rezeptorblocker (AT1-Antagonist)', ko: '안지오텐신 수용체 차단제 (ARB)',
            pt: 'Bloqueador dos Receptores de Angiotensina', ru: 'Блокатор рецепторов ангиотензина II'
        }
    },

    // Comprehensive clinical monographs for major drug compounds with extensive aliases
    clinicalProfiles: {
        'paracetamol': {
            aliases: ['paracetamol', 'acetaminophen', 'panadol', 'tylenol', 'sanmol', 'biogesic', 'paramex', 'tempra', 'dolo', 'calpol'],
            generic: { en: 'Acetaminophen / Paracetamol', id: 'Parasetamol', ja: 'アセトアミノフェン', es: 'Paracetamol', zh: '对乙酰氨基酚', ar: 'باراسيتامول', fr: 'Paracétamol', de: 'Paracetamol', ko: '아세트아미노펜', pt: 'Paracetamol', ru: 'Парацетамол' },
            classKey: 'Analgesic / Antipyretic',
            uses: {
                en: 'Clinically indicated for the rapid symptomatic relief of mild-to-moderate pain (headaches, muscular aches, toothaches, dysmenorrhea) and effective reduction of elevated body temperature during febrile episodes.',
                id: 'Digunakan secara klinis untuk meredakan nyeri ringan hingga sedang (sakit kepala, nyeri otot, sakit gigi, nyeri haid) serta menurunkan demam secara cepat dan aman.',
                ja: '頭痛、筋肉痛、歯痛、月経痛などの軽度から中等度の痛みを迅速に緩和し、発熱時の体温を効果的に下げるために臨床使用されます。',
                es: 'Indicado clínicamente para el alivio rápido del dolor leve a moderado (cefaleas, dolores musculares, odontalgias) y la reducción eficaz de la fiebre.',
                zh: '临床用于快速缓解轻至中度疼痛（头痛、肌肉酸痛、牙痛、痛经），并在发热时有效降低体温。',
                ar: 'يُستعمل سريرياً لتخفيف الآلام الخفيفة إلى المتوسطة (الصداع، آلام العضلات، آلام الأسنان) وخفض درجات الحرارة المرتفعة أثناء الحمى.',
                fr: 'Indiqué cliniquement pour soulager rapidement les douleurs légères à modérées (maux de tête, courbatures, douleurs dentaires) et réduire efficacement la fièvre.',
                de: 'Klinisch indiziert zur raschen Linderung leichter bis mäßiger Schmerzen (Kopf-, Muskel- und Zahnschmerzen) sowie zur wirksamen Fiebersenkung.',
                ko: '두통, 근육통, 치통 등 경도 및 중등도의 통증을 신속히 완화하고 발열 시 체온을 효과적으로 낮추는 데 사용됩니다.',
                pt: 'Indicado clinicamente para o alívio rápido de dores leves a moderadas (cefaléias, dores musculares, dor de dente) e redução eficaz da febre.',
                ru: 'Клинически применяется для быстрого купирования болей слабой и умеренной интенсивности (головная, мышечная, зубная боль) и снижения температуры при лихорадке.'
            },
            sides: {
                en: 'Generally well-tolerated. High doses or concurrent alcohol intake can lead to hepatotoxicity (liver injury). Never exceed maximum daily limit of 4000mg.',
                id: 'Umumnya ditoleransi dengan baik. Dosis berlebih atau konsumsi alkohol bersamaan berisiko menimbulkan toksisitas hati. Jangan melebihi dosis harian 4000 mg.',
                ja: '通常は良好な耐容性を示します。過量投与やアルコールとの併用は肝機能障害のリスクを高めます。1日最大4000mgを超えないようにしてください。',
                es: 'Generalmente bien tolerado. Dosis excesivas o consumo de alcohol aumentan el riesgo de toxicidad hepática. No exceder 4000 mg al día.',
                zh: '通常耐受性良好。超剂量服用或饮酒可诱发肝毒性。每日总剂量严禁超过4000毫克。',
                ar: 'يتحمله الجسم جيداً بشكل عام. قد يؤدي الإفراط في الجرعات أو تناول الكحول إلى تلف الكبد. لا تتجاوز 4000 مجم يومياً.',
                fr: 'Généralement très bien toléré. Des doses excessives ou l’association avec de l’alcool peuvent causer une toxicité hépatique. Ne pas dépasser 4000 mg/jour.',
                de: 'Im Allgemeinen gut verträglich. Überdosierung oder gleichzeitiger Alkoholkonsum kann Leberschäden verursachen. Maximale Tagesdosis von 4000 mg nicht überschreiten.',
                ko: '일반적으로 안전하게 사용됩니다. 과다 복용 또는 음주 시 간 손상 위험이 있습니다. 하루 최대 4000mg을 초과하지 마십시오.',
                pt: 'Geralmente bem tolerado. Superdosagem ou consumo de álcool pode causar lesão hepática. Não ultrapasse 4000 mg por dia.',
                ru: 'Обычно переносится хорошо. Передозировка или сочетание с алкоголем токсичны для печени. Не превышайте максимальную суточную дозу 4000 мг.'
            }
        },
        'ibuprofen': {
            aliases: ['ibuprofen', 'advil', 'motrin', 'proris', 'nurofen', 'brufen', 'frenadol'],
            generic: { en: 'Ibuprofen', id: 'Ibuprofen', ja: 'イブプロフェン', es: 'Ibuprofeno', zh: '布洛芬', ar: 'إيبوبروفين', fr: 'Ibuprofène', de: 'Ibuprofen', ko: '이부프로펜', pt: 'Ibuprofeno', ru: 'Ибупрофен' },
            classKey: 'NSAID',
            uses: {
                en: 'Potent non-steroidal anti-inflammatory agent indicated for acute inflammatory pain, osteoarthritis flare-ups, migraine, dental pain, and fever reduction.',
                id: 'Obat anti-inflamasi non-steroid (OAINS) untuk mengatasi nyeri peradangan akut, sakit kepala migrain, sakit gigi, radang sendi, dan demam.',
                ja: '急性炎症に伴う疼痛、変形性関節症、片頭痛、歯痛の鎮痛および解熱に広く用いられる非ステロイド性抗炎症薬（NSAIDs）です。',
                es: 'Antiinflamatorio no esteroideo indicado para dolor inflamatorio agudo, artritis, migrañas, dolor dental y reducción de fiebre.',
                zh: '高效非甾体抗炎药，用于缓解急性炎性疼痛、骨关节炎、偏头痛、牙痛及发热。',
                ar: 'مضاد التهاب غير ستيرويدي فعال لتسكين آلام الالتهابات الحادة، التهاب المفاصل، الصداع النصفي، آلام الأسنان وخفض الحرارة.',
                fr: 'Anti-inflammatoire non stéroïdien (AINS) indiqué dans les douleurs inflammatoires aiguës, l’arthrose, la migraine et la fièvre.',
                de: 'Nichtsteroidales Antirheumatikum (NSAR) zur Behandlung von entzündlichen Schmerzen, Arthrose, Migräne, Zahnschmerzen und Fieber.',
                ko: '급성 염증성 통증, 관절염, 편두통, 치통 완화 및 해열에 널리 사용되는 비스테로이드성 소염진통제입니다.',
                pt: 'Anti-inflamatório não esteróide para dores inflamatórias agudas, artrite, enxaqueca, dor de dente e febre.',
                ru: 'Нестероидный противовоспалительный препарат для снятия воспалительной боли, артрита, мигрени, зубной боли и снижения жара.'
            },
            sides: {
                en: 'Gastrointestinal irritation, heartburn, and peptic ulcer risk. Always administer with meals. Use caution in chronic kidney disease and hypertension.',
                id: 'Iritasi lambung, mulas (heartburn), dan risiko tukak peptik. Konsumsi sesudah makan. Hindari pada penderita gagal ginjal dan hipertensi tidak terkontrol.',
                ja: '胃腸障害、胸やけ、胃潰瘍のリスク。必ず食後に服用してください。慢性腎臓病や高血圧の方は医師にご相談ください。',
                es: 'Irritación gastrointestinal y riesgo de úlceras. Tomar siempre con alimentos. Precaución en insuficiencia renal e hipertensión.',
                zh: '可能引起胃肠刺激、胃灼热及溃疡风险。务必随餐或餐后服用。肾功能不全及高血压患者慎用。',
                ar: 'تهيج المعدة، وحرقة الفؤاد، وخطر القرحة الهضمية. يجب تناوله دائماً بعد الوجبات. الحذر لدى مرضى الكلى وارتفاع ضغط الدم.',
                fr: 'Irritation gastrique, brûlures et risque d’ulcère. À prendre impérativement pendant les repas. Prudence en cas d’insuffisance rénale.',
                de: 'Magen-Darm-Reizungen, Sodbrennen und Ulkusrisiko. Immer zu den Mahlzeiten einnehmen. Vorsicht bei Niereninsuffizienz.',
                ko: '위장관 자극, 속쓰림, 위궤양 위험이 있습니다. 반드시 식후 복용하며, 신장 질환 및 고혈압 환자는 주의가 필요합니다.',
                pt: 'Irritação estomacal, azia e risco de úlceras. Tome sempre após as refeições. Cuidado em pacientes com problemas renais.',
                ru: 'Раздражение ЖКТ, изжога, риск эрозий и язв. Принимать строго после еды. Соблюдать осторожность при заболеваниях почек.'
            }
        },
        'aspirin': {
            aliases: ['aspirin', 'acetylsalicylic acid', 'aspilet', 'cardiprin', 'aspro', 'thrombo aspilet', 'ecotrin'],
            generic: { en: 'Acetylsalicylic Acid (Aspirin)', id: 'Asam Asetilsalisilat (Aspirin)', ja: 'アスピリン (アセチルサリチル酸)', es: 'Ácido Acetilsalicílico', zh: '阿司匹林 / 乙酰水杨酸', ar: 'حمض أسيتيل الساليسيليك (أسبرين)', fr: 'Acide acétylsalicylique', de: 'Acetylsalicylsäure (Aspirin)', ko: '아스피린 (아세틸살리실산)', pt: 'Ácido Acetilsalicílico', ru: 'Ацетилсалициловая кислота (Аспирин)' },
            classKey: 'NSAID',
            uses: {
                en: 'Antiplatelet therapy for secondary prevention of myocardial infarction and ischemic stroke, alongside analgesic/antipyretic relief in higher doses.',
                id: 'Antiplatelet/pengencer darah untuk pencegahan serangan jantung dan stroke iskemik, serta pereda nyeri dan penurun demam pada dosis lebih tinggi.',
                ja: '心筋梗塞や虚血性脳卒中の再発予防（抗血小板療法）および高用量での鎮痛・解熱に使用されます。',
                es: 'Terapia antiplaquetaria para la prevención secundaria de infarto de miocardio e ictus isquémico, además de analgésico.',
                zh: '抗血小板聚集药物，用于心肌梗死及缺血性脑卒中的二级预防；高剂量下亦具解热镇痛功效。',
                ar: 'مضاد لتجمع الصفائح الدموية للوقاية الثانوية من النوبات القلبية والسكتات الدماغية، ومسكن ومخفف للحرارة بجرعات أعلى.',
                fr: 'Antiagrégant plaquettaire en prévention des récidives d’infarctus et d’AVC ischémique, et antalgique à plus forte dose.',
                de: 'Thrombozytenaggregationshemmer zur Sekundärprävention von Herzinfarkt und Schlaganfall sowie Schmerz- und Fiebermittel.',
                ko: '심근경색 및 허혈성 뇌졸중의 2차 예방을 위한 항혈소판 요법 및 고용량에서의 해열·진통 목적으로 사용됩니다.',
                pt: 'Antiplaquetário para prevenção de infarto e AVC isquêmico, além de analgésico e antipirético em doses elevadas.',
                ru: 'Антиагрегантное средство для профилактики инфаркта миокарда и ишемического инсульта, а также анальгетик в повышенных дозах.'
            },
            sides: {
                en: 'Increased bleeding tendency, gastric mucosa erosion, and tinnitus. Contraindicated in children and adolescents with viral infections (Reye syndrome risk).',
                id: 'Risiko perdarahan meningkat, iritasi mukosa lambung, dan telinga berdenging. Kontraindikasi pada anak dan remaja dengan infeksi virus (risiko Sindrom Reye).',
                ja: '出血傾向の増大、胃粘膜障害、耳鳴り。ウイルス性感染症の小児・青年の服用はライ症候群のリスクがあるため禁忌です。',
                es: 'Mayor riesgo de hemorragia, erosión gástrica y acúfenos. Contraindicado en niños con infecciones virales (Síndrome de Reye).',
                zh: '出血倾向增加、胃黏膜损伤及耳鸣。患有病毒性感染的儿童及青少年禁用（有诱发瑞氏综合征风险）。',
                ar: 'زيادة القابلية للنزيف، تآكل بطانة المعدة، وطنين الأذن. يمنع للأطفال والمراهقين المصابين بعدوى فيروسية (خطر متلازمة راي).',
                fr: 'Risque accru de saignement, lésions gastriques, acouphènes. Contre-indiqué chez l’enfant avec infection virale (Syndrome de Reye).',
                de: 'Erhöhte Blutungsneigung, Magenschleimhautschäden, Tinnitus. Kontraindiziert bei Kindern mit Virusinfekten (Reye-Syndrom).',
                ko: '출혈 경향 증가, 위점막 손상, 이명. 바이러스 감염 소아 및 청소년에게는 라이 증후군 위험으로 복용 금기입니다.',
                pt: 'Maior risco de sangramento, irritação gástrica e zumbido. Contraindicado em crianças com infecções virais (Síndrome de Reye).',
                ru: 'Повышенная кровоточивость, эрозии слизистой желудка, шум в ушах. Противопоказан детям при вирусных инфекциях (риск синдрома Рея).'
            }
        },
        'amoxicillin': {
            aliases: ['amoxicillin', 'amoxil', 'amoxsan', 'yusimox', 'augmentin', 'clavamox', 'clamoxyl'],
            generic: { en: 'Amoxicillin Trihydrate', id: 'Amoksisilin Trihidrat', ja: 'アモキシシリン水和物', es: 'Amoxicilina', zh: '阿莫西林', ar: 'أموكسيسيلين', fr: 'Amoxicilline', de: 'Amoxicillin', ko: '아목시실린', pt: 'Amoxicilina', ru: 'Амоксициллин' },
            classKey: 'Antibiotic',
            uses: {
                en: 'Broad-spectrum aminopenicillin antibiotic prescribed for bacterial ear, nose, throat, respiratory tract, urinary, and skin infections. Inhibits bacterial cell wall synthesis.',
                id: 'Antibiotik aminopenisilin spektrum luas untuk mengatasi infeksi bakteri pada saluran pernapasan, telinga, hidung, tenggorokan, saluran kemih, dan kulit.',
                ja: '呼吸器感染症、中耳炎、咽頭炎、尿路感染症、皮膚感染症などの細菌感染症の治療に処方される広域アミノペニシリン系抗生物質です。',
                es: 'Antibiótico de amplio espectro prescrito para tratar infecciones bacterianas en vías respiratorias, oído, garganta, vías urinarias y piel.',
                zh: '广谱青霉素类抗生素，用于治疗呼吸道、耳鼻喉、泌尿道和皮肤的敏感细菌感染。',
                ar: 'مضاد حيوي واسع المجال يصف لعلاج الالتهابات البكتيرية في الجهاز التنفسي، الأذن، الحلق، المسالك البولية والجلد.',
                fr: 'Antibiotique aminopénicilline à large spectre prescrit dans les infections bactériennes ORL, respiratoires, urinaires et cutanées.',
                de: 'Breitspektrum-Antibiotikum zur Behandlung bakterieller Infektionen der Atemwege, des HNO-Bereichs, der Harnwege und der Haut.',
                ko: '호흡기 감염, 이비인후과 감염, 요로 및 피부 세균 감염 치료에 처방되는 광범위 페니실린계 항생제입니다.',
                pt: 'Antibiótico de amplo espectro prescrito no tratamento de infecções bacterianas respiratórias, otorrinolaringológicas, urinárias e cutâneas.',
                ru: 'Антибиотик широкого спектра действия группы полусинтетических пенициллинов для лечения бактериальных инфекций дыхательных и мочевыводящих путей, ЛОР-органов и кожи.'
            },
            sides: {
                en: 'Common side effects include gastrointestinal upset, diarrhea, and mild nausea. Contraindicated in individuals with true penicillin allergies.',
                id: 'Efek samping umum mencakup diare, mual, dan kram perut ringan. Kontraindikasi mutlak pada individu dengan riwayat alergi penisilin.',
                ja: '主な副作用は下痢、悪心、軟便です。ペニシリン系薬剤にアレルギーのある方は服用できません。',
                es: 'Efectos comunes incluyen diarrea, náuseas y malestar estomacal. Contraindicado en pacientes con alergia comprobada a penicilinas.',
                zh: '常见不良反应包括轻度腹泻、恶心及消化不良。青霉素过敏者绝对禁用。',
                ar: 'تشمل الآثار الجانبية الشائعة الإسهال والغثيان واضطراب المعدة. يمنع استخدامه لمن يعانون من حساسية البنسلين.',
                fr: 'Effets secondaires fréquents : troubles digestifs, diarrhée, nausées. Contre-indiqué en cas d’allergie avérée aux pénicillines.',
                de: 'Häufige Nebenwirkungen sind Durchfall, Übelkeit und Magenbeschwerden. Kontraindiziert bei Penicillinallergie.',
                ko: '흔한 부작용으로 설사, 메스꺼움, 소화불량이 있습니다. 페니실린 알레르기 환자에게는 절대 금기입니다.',
                pt: 'Efeitos comuns incluem diarreia, náuseas e desconforto abdominal. Contraindicado para quem possui alergia a penicilinas.',
                ru: 'Частые побочные эффекты: диарея, тошнота, дискомфорт в ЖКТ. Абсолютно противопоказан при аллергии на пенициллины.'
            }
        },
        'metformin': {
            aliases: ['metformin', 'glucophage', 'glumin', 'nevox', 'diabex', 'formet', 'glucomet'],
            generic: { en: 'Metformin Hydrochloride', id: 'Metformin Hidroklorida', ja: 'メトホルミン塩酸塩', es: 'Metformina', zh: '盐酸二甲双胍', ar: 'ميتفورمين هيدروكلوريد', fr: 'Metformine', de: 'Metformin-Hydrochlorid', ko: '메트포르민 염산염', pt: 'Metformina', ru: 'Метформин гидрохлорид' },
            classKey: 'Antidiabetic',
            uses: {
                en: 'First-line oral antidiabetic biguanide for Type 2 Diabetes Mellitus. Decreases hepatic glucose production, lowers intestinal absorption, and improves insulin sensitivity.',
                id: 'Terapi lini pertama untuk Diabetes Melitus Tipe 2. Bekerja menurunkan produksi glukosa oleh hati, mengurangi penyerapan gula di usus, dan meningkatkan sensitivitas insulin.',
                ja: '2型糖尿病の第一選択薬（ビグアナイド系）。肝臓での糖新生を抑制し、末梢組織でのインスリン感受性を高めて血糖値を改善します。',
                es: 'Tratamiento de primera línea para la Diabetes Mellitus Tipo 2. Reduce la producción hepática de glucosa y mejora la sensibilidad a la insulina.',
                zh: '2型糖尿病首选口服降糖药物（双胍类）。减少肝脏葡萄糖生成并提高外周组织对胰岛素的敏感性。',
                ar: 'العلاج الأولي لمرض السكري من النوع الثاني. يقلل إنتاج الجلوكوز في الكبد ويحسن حساسية خلايا الجسم للأنسولين.',
                fr: 'Traitement de première intention du diabète de type 2. Réduit la production hépatique de glucose et améliore la sensibilité à l’insuline.',
                de: 'Erstlinientherapie bei Typ-2-Diabetes. Hemmt die Glukoseproduktion in der Leber und verbessert die Insulinempfindlichkeit.',
                ko: '제2형 당뇨병의 1차 표준 치료제. 간의 포도당 생성을 억제하고 인슐린 민감성을 향상시킵니다.',
                pt: 'Medicamento de primeira escolha para Diabetes Tipo 2. Reduz a produção hepática de glicose e melhora a sensibilidade à insulina.',
                ru: 'Препарат первого ряда при сахарном диабете 2 типа (бигуанид). Снижает выработку глюкозы печенью и улучшает чувствительность тканей к инсулину.'
            },
            sides: {
                en: 'Gastrointestinal disturbances (diarrhea, abdominal cramps, metallic taste). Rare but severe risk: Lactic Acidosis. Monitor eGFR renal function regularly.',
                id: 'Gangguan saluran cerna (diare, kembung, rasa logam). Risiko langka namun serius: Asidosis Laktat. Pantau fungsi ginjal (eGFR) secara berkala.',
                ja: '下痢、腹部膨満感、金属味などの消化器症状。稀ですが重大なリスクとして乳酸アシドーシスがあるため腎機能の定期的な確認が必要です。',
                es: 'Molestias digestivas (diarrea, flatulencia, sabor metálico). Riesgo raro pero grave: acidosis láctica. Monitorear función renal.',
                zh: '常见胃肠道不适（腹泻、腹胀、金属异味感）。罕见但严重的风险为乳酸酸中毒。须定期监测肾功能指标。',
                ar: 'اضطرابات الجهاز الهضمي (إسهال، تقلصات بطنية، طعم معدني). خطر نادر ولكنه خطير: الحماض اللبني. ينصح بمراقبة وظائف الكلى.',
                fr: 'Troubles digestifs fréquents (diarrhée, nausées, goût métallique). Risque rare mais grave : acidose lactique. Surveillance rénale requise.',
                de: 'Magen-Darm-Beschwerden (Durchfall, Blähungen, metallischer Geschmack). Seltenes, schweres Risiko: Laktatazidose. Nierenwerte regelmäßig überwachen.',
                ko: '복통, 설사, 금속성 미각 등의 소화기계 불편감. 드물지만 중대한 젖산산증 위험이 있어 정기적인 신장 기능 검사가 필요합니다.',
                pt: 'Desconforto gastrointestinal (diarreia, gases, gosto metálico). Risco raro mas grave: Acidose Lática. Monitorar função renal.',
                ru: 'Диспепсические расстройства (диарея, тошнота, металлический привкус во рту). Редкий, но опасный риск: лактатацидоз. Требуется контроль функции почек.'
            }
        },
        'omeprazole': {
            aliases: ['omeprazole', 'prilosec', 'losec', 'omevell', 'ozid', 'gastrofer', 'lokit', 'omz'],
            generic: { en: 'Omeprazole Magnesium', id: 'Omeprazol', ja: 'オメプラゾール', es: 'Omeprazol', zh: '奥美拉唑', ar: 'أوميبرازول', fr: 'Oméprazole', de: 'Omeprazol', ko: '오메프라졸', pt: 'Omeprazol', ru: 'Омепразол' },
            classKey: 'Proton Pump Inhibitor',
            uses: {
                en: 'Potent proton pump inhibitor for gastroesophageal reflux disease (GERD), erosive esophagitis, peptic ulcers, and eradication of Helicobacter pylori.',
                id: 'Pereda produksi asam lambung kuat untuk mengatasi penyakit refluks asam lambung (GERD), tukak lambung/usus dua belas jari, dan radang esofagus.',
                ja: '胃食道逆流症（GERD）、胃潰瘍、十二指腸潰瘍、ピロリ菌除菌療法において胃酸分泌を強力に抑制するプロトンポンプ阻害薬です。',
                es: 'Potente inhibidor de la bomba de protones para el reflujo gastroesofágico (ERGE), úlceras pépticas y erradicación de Helicobacter pylori.',
                zh: '高效质子泵抑制剂，用于治疗胃食管反流病（GERD）、胃及十二指肠溃疡，并配合根除幽门螺杆菌。',
                ar: 'مثبط قوي لمضخة البروتون لعلاج ارتجاع المريء (GERD)، قرحة المعدة والاثني عشر، والقضاء على بكتيريا الملوية البوابية.',
                fr: 'Inhibiteur puissant de la pompe à protons prescrit dans le reflux gastro-œsophagien (RGO), les ulcères gastriques et l’éradication d’H. pylori.',
                de: 'Wirksamer Säureblocker zur Behandlung von gastroösophagealer Refluxkrankheit (GERD), Magengeschwüren und Eradikation von H. pylori.',
                ko: '위식도역류질환(GERD), 위·십이지장 궤양 치료 및 헬리코박터 파일로리 제균을 위한 강력한 위산분비 억제제입니다.',
                pt: 'Inibidor potente da acidez gástrica para refluxo gastroesofágico (DRGE), úlceras pépticas e erradicação de H. pylori.',
                ru: 'Эффективный блокатор желудочной секреции для лечения гастроэзофагеального рефлюкса (ГЭРБ), язвенной болезни желудка и эрадикации H. pylori.'
            },
            sides: {
                en: 'Headache, mild constipation or diarrhea. Long-term continuous use may reduce absorption of vitamin B12, calcium, and magnesium.',
                id: 'Sakit kepala, sembelit ringan, atau diare. Penggunaan jangka panjang dapat menurunkan penyerapan vitamin B12, kalsium, dan magnesium.',
                ja: '頭痛、便秘、軟便など。長期連用によりビタミンB12、カルシウム、マグネシウムの吸収低下が起こる可能性があります。',
                es: 'Cefalea, estreñimiento o diarrea leve. El uso a largo plazo puede reducir la absorción de vitamina B12, calcio y magnesio.',
                zh: '头痛、轻微便秘或腹泻。长期持续使用可能影响维生素B12、钙及镁的吸收。',
                ar: 'صداع، إمساك أو إسهال خفيف. الاستخدام طويل الأمد قد يقلل امتصاص فيتامين B12 والكالسيوم والمغنيسيوم.',
                fr: 'Céphalées, constipation ou diarrhée passagère. Un usage prolongé peut diminuer l’absorption de vitamine B12, calcium et magnésium.',
                de: 'Kopfschmerzen, Verstopfung oder Durchfall. Eine Langzeiteinnahme kann die Aufnahme von Vitamin B12, Calcium und Magnesium verringern.',
                ko: '두통, 변비 또는 경미한 설사. 장기 복용 시 비타민 B12, 칼슘, 마그네슘의 흡수가 저하될 수 있습니다.',
                pt: 'Dor de cabeça, constipação ou diarreia leve. O uso prolongado pode diminuir a absorção de vitamina B12, cálcio e magnésio.',
                ru: 'Головная боль, диарея или запор. Длительный бесконтрольный прием может снижать усвоение витамина B12, кальция и магния.'
            }
        },
        'atorvastatin': {
            aliases: ['atorvastatin', 'lipitor', 'atorsan', 'truvada', 'torvast', 'stator', 'lipivas'],
            generic: { en: 'Atorvastatin Calcium', id: 'Atorvastatin Kalsium', ja: 'アトルバスタチンカルシウム', es: 'Atorvastatina', zh: '阿托伐他汀钙', ar: 'أتورفاستاتين', fr: 'Atorvastatine', de: 'Atorvastatin', ko: '아토르바스타틴 칼슘', pt: 'Atorvastatina', ru: 'Аторвастатин' },
            classKey: 'HMG-CoA Reductase Inhibitor',
            uses: {
                en: 'High-intensity HMG-CoA reductase inhibitor for primary hypercholesterolemia, mixed dyslipidemia, and prevention of cardiovascular events (myocardial infarction, stroke).',
                id: 'Penurun kolesterol intensitas tinggi untuk mengendalikan kadar LDL/kolesterol jahat dan trigliserida, serta mencegah risiko serangan jantung dan stroke.',
                ja: '高コレステロール血症や脂質異常症を改善し、動脈硬化、心筋梗塞、脳卒中などの心血管イベントを予防する高強度スタチン系薬剤です。',
                es: 'Estatina de alta intensidad para hipercolesterolemia y prevención de eventos cardiovasculares como infartos y accidentes cerebrovasculares.',
                zh: '高强度他汀类降脂药，用于治疗原发性高胆固醇血症，显著降低低密度脂蛋白（LDL），预防心脑血管意外。',
                ar: 'ستاتين عالي الفعالية لخفض الكوليسترول الضار (LDL) والدهون الثلاثية، والوقاية من النوبات القلبية والسكتات الدماغية.',
                fr: 'Statine de haute intensité indiquée dans l’hypercholestérolémie et la prévention des événements cardiovasculaires majeurs (infarctus, AVC).',
                de: 'Statin zur Senkung von LDL-Cholesterin und Triglyceriden sowie zur primären und sekundären Prävention kardiovaskulärer Ereignisse.',
                ko: '혈중 나쁜 콜레스테롤(LDL)과 중성지방을 낮추고 심근경색 및 뇌졸중 발생 위험을 예방하는 스타틴계 고지혈증 치료제입니다.',
                pt: 'Estatina potente para redução do colesterol LDL e triglicerídeos, prevenindo infartos e acidentes vasculares cerebrais.',
                ru: 'Гиполипидемический препарат группы статинов для снижения уровня холестерина ЛПНП и триглицеридов, профилактики инфаркта и инсульта.'
            },
            sides: {
                en: 'Myalgia (muscle ache/weakness), mild digestive upset, and elevated transaminases. Promptly report unexplained severe muscle soreness or dark-colored urine.',
                id: 'Nyeri atau kram otot (mialgia), gangguan pencernaan ringan, dan kenaikan enzim hati. Laporkan segera jika mengalami nyeri otot hebat atau urin berwarna gelap.',
                ja: '筋肉痛（ミオパチー）、消化器の不快感、肝機能値の変動。原因不明の筋肉の痛みや赤褐色尿が現れた場合は直ちに医師へご相談ください。',
                es: 'Mialgias (dolores musculares), molestias digestivas y elevación de enzimas hepáticas. Notificar inmediatamente dolor muscular inexplicable.',
                zh: '肌肉酸痛（肌痛症）、消化系统不适及转氨酶升高。如出现不明原因的肌无力或浓茶色尿液，应立即就医。',
                ar: 'آلام عضلية (اعتلال عضلي)، اضطراب هضمي، وارتفاع إنزيمات الكبد. يجب إبلاغ الطبيب فوراً عند الشعور بألم عضلي غير مبرر أو تغير لون البول إلى الداكن.',
                fr: 'Myalgies (douleurs musculaires), troubles digestifs, élévation des enzymes hépatiques. Consulter en cas de douleurs musculaires inexpliquées.',
                de: 'Muskelschmerzen (Myalgie), Magen-Darm-Störungen, Transaminasenanstieg. Bei unerklärlichen Muskelschmerzen oder dunklem Urin sofort Arzt kontaktieren.',
                ko: '근육통, 소화기계 불편감, 간 수치 상승. 원인 불명의 극심한 근육통이나 짙은 색 소변이 나타나면 즉시 의료진과 상담해야 합니다.',
                pt: 'Dores musculares (mialgias), distúrbios digestivos e alteração nas enzimas hepáticas. Relatar imediatamente dor muscular severa.',
                ru: 'Мышечные боли (миалгия), диспепсия, повышение печеночных ферментов. При появлении выраженной мышечной слабости или темной мочи немедленно обратитесь к врачу.'
            }
        },
        'lisinopril': {
            aliases: ['lisinopril', 'zestril', 'prinivil', 'tensopril', 'inopril'],
            generic: { en: 'Lisinopril Dihydrate', id: 'Lisinopril', ja: 'リシノプリル', es: 'Lisinopril', zh: '赖诺普利', ar: 'ليزينوبريل', fr: 'Lisinopril', de: 'Lisinopril', ko: '리시노프릴', pt: 'Lisinopril', ru: 'Лизиноприл' },
            classKey: 'ACE Inhibitor',
            uses: {
                en: 'Angiotensin-Converting Enzyme (ACE) inhibitor for systemic hypertension, adjunctive therapy in congestive heart failure, and renal protection in diabetic nephropathy.',
                id: 'Inhibitor ACE untuk menurunkan tekanan darah tinggi (hipertensi), terapi gagal jantung kongestif, dan melindungi fungsi ginjal pada penderita diabetes.',
                ja: 'ACE阻害薬（アンジオテンシン変換酵素阻害薬）。高血圧症の治療、慢性心不全の補助療法、糖尿病性腎症の進行抑制に使用されます。',
                es: 'Inhibidor de la ECA para la hipertensión arterial, insuficiencia cardíaca y protección renal en nefropatía diabética.',
                zh: '血管紧张素转换酶（ACE）抑制剂，用于高血压、充血性心力衰竭及糖尿病肾病的肾脏保护。',
                ar: 'مثبط للإنزيم المحول للأنجيوتنسين (ACE) لعلاج ارتفاع ضغط الدم وفشل القلب الاحتقاني وحماية الكلى لدى مرضى السكري.',
                fr: 'Inhibiteur de l’ECA indiqué dans le traitement de l’hypertension artérielle, l’insuffisance cardiaque et la néphropathie diabétique.',
                de: 'ACE-Hemmer zur Behandlung von Bluthochdruck, Herzinsuffizienz sowie zum Nierenschutz bei diabetischer Nephropathie.',
                ko: '고혈압 치료, 만성 심부전 보조 요법 및 당뇨병성 신증 환자의 신장 보호를 위한 ACE 억제제입니다.',
                pt: 'Inibidor da ECA para hipertensão arterial, insuficiência cardíaca e proteção renal em nefropatía diabética.',
                ru: 'Ингибитор АПФ для лечения артериальной гипертензии, хронической сердечной недостаточности и диабетической нефропатии.'
            },
            sides: {
                en: 'Persistent non-productive dry cough (due to bradykinin build-up), dizziness/orthostatic hypotension, and hyperkalemia (high potassium).',
                id: 'Batuk kering terus-menerus (akibat akumulasi bradikinin), pusing saat berdiri, dan peningkatan kadar kalium darah (hiperkalemia).',
                ja: '空咳（ブラジキニン蓄積による乾性咳嗽）、起立性低血圧、めまい、高カリウム血症などが起こることがあります。',
                es: 'Tos seca persistente (por bradicinina), mareos posturales e hiperpotasemia (potasio elevado).',
                zh: '持续性刺激性干咳（缓激肽蓄积所致）、直立性头晕及血钾偏高（高钾血症）。',
                ar: 'سعال جاف مستمر (بسبب تراكم البراديكينين)، دوخة وانخفاض ضغط الدم الانتصابي، وارتفاع بوتاسيوم الدم.',
                fr: 'Toux sèche persistante (accumulation de bradykinine), vertiges orthostatiques et hyperkaliémie.',
                de: 'Hartnäckiger Reizhusten (durch Bradykinin-Akkumulation), Schwindelgefühl und Hyperkaliämie (erhöhtes Kalium).',
                ko: '지속적인 마른기침(브라디키닌 축적에 기인), 기립성 어지럼증, 고칼륨혈증 등이 나타날 수 있습니다.',
                pt: 'Tosse seca persistente (por acúmulo de bradicinina), tontura e elevação dos níveis de potássio (hipercalemia).',
                ru: 'Сухой упорный кашель (из-за накопления брадикинина), головокружение при смене позы, гиперкалиемия.'
            }
        },
        'amlodipine': {
            aliases: ['amlodipine', 'norvasc', 'tensivask', 'amlocor', 'divask', 'lodipin'],
            generic: { en: 'Amlodipine Besylate', id: 'Amlodipin Besilat', ja: 'アムロジピンベシル酸塩', es: 'Amlodipino', zh: '苯磺酸氨氯地平', ar: 'أملوديبين', fr: 'Amlodipine', de: 'Amlodipin', ko: '암로디핀 베실산염', pt: 'Anlodipino', ru: 'Амлодипин' },
            classKey: 'Calcium Channel Blocker',
            uses: {
                en: 'Long-acting dihydropyridine calcium channel blocker for systemic essential hypertension and chronic stable angina pectoris (chest pain).',
                id: 'Penyekat saluran kalsium (CCB) kerja panjang untuk menurunkan tekanan darah tinggi (hipertensi) dan mengontrol nyeri dada angina.',
                ja: '長時間作用型ジヒドロピリジン系カルシウム拮抗薬。本態性高血圧症および労作性狭心症の治療に処方されます。',
                es: 'Bloqueador de los canales de calcio de acción prolongada para la hipertensión arterial y la angina de pecho crónica estable.',
                zh: '长效二氢吡啶类钙通道阻滞剂，用于治疗高血压及慢性稳定性心绞痛。',
                ar: 'حاصرات قنوات الكالسيوم طويلة المفعول لعلاج ارتفاع ضغط الدم الأساسي والذبحة الصدرية المزمنة المستقرة.',
                fr: 'Inhibiteur calcique dihydropyridine à longue durée d’action indiqué dans l’hypertension artérielle et l’angor stable.',
                de: 'Langwirksamer Dihydropyridin-Calciumantagonist zur Behandlung von essenzieller Hypertonie und stabiler Angina pectoris.',
                ko: '고혈압 및 만성 안정형 협심증 치료에 널리 사용되는 장기 지속형 칼슘 채널 차단제입니다.',
                pt: 'Bloqueador dos canais de cálcio de longa ação para tratamento de hipertensão arterial e angina estável.',
                ru: 'Блокатор кальциевых каналов длительного действия для лечения артериальной гипертензии и стабильной стенокардии.'
            },
            sides: {
                en: 'Peripheral edema (swelling of ankles/feet), facial flushing, dizziness, and palpitations. Monitor for dependent lower extremity swelling.',
                id: 'Pembengkakan pada pergelangan kaki (edema perifer), wajah memerah (flushing), pusing, dan jantung berdebar. Pantau retensi cairan kaki.',
                ja: '足首・下肢の浮腫（むくみ）、顔面紅潮、めまい、動悸。下肢のむくみに注意してください。',
                es: 'Edema periférico (hinchazón de tobillos), rubor facial, mareos y palpitaciones. Vigilar hinchazón en extremidades.',
                zh: '下肢及踝部水肿、面部潮红、头晕及心悸。用药期间请注意观察腿部浮肿情况。',
                ar: 'وذمة محيطية (تورم الكاحلين والقدمين)، احمرار الوجه، دوخة، وخفقان القلب. راقب تورم الأطراف السفلية.',
                fr: 'Œdème périphérique (gonflement des chevilles), bouffées vasomotrices, vertiges et palpitations.',
                de: 'Periphere Ödeme (Knöchelschwellungen), Gesichtsrötung (Flushing), Schwindel und Herzklopfen.',
                ko: '발목 및 하지 부종, 안면 홍조, 어지럼증, 두근거림이 발생할 수 있습니다.',
                pt: 'Edema periférico (inchaço nos tornozelos), rubor facial, tontura e palpitações.',
                ru: 'Периферические отеки (лодыжек и стоп), приливы крови к лицу, головокружение, учащенное сердцебиение.'
            }
        },
        'cetirizine': {
            aliases: ['cetirizine', 'zyrtec', 'incidal', 'ryvel', 'cerini', 'cetrizet', 'alrigo'],
            generic: { en: 'Cetirizine Hydrochloride', id: 'Setirizin Hidroklorida', ja: 'セチリジン塩酸塩', es: 'Cetirizina', zh: '盐酸西替利嗪', ar: 'سيتريزين هيدروكلوريد', fr: 'Cétirizine', de: 'Cetirizin', ko: '세티리진 염산염', pt: 'Cetirizina', ru: 'Цетиризин гидрохлорид' },
            classKey: 'Antihistamine',
            uses: {
                en: 'Second-generation non-sedating H1-antihistamine indicated for allergic rhinitis (sneezing, runny nose), perennial allergic conjunctivitis, and chronic urticaria (hives).',
                id: 'Antihistamin generasi kedua untuk meredakan gejala rinitis alergi (bersin-bersin, hidung meler/gatal), mata berair, dan gatal biduran (urtikaria).',
                ja: 'アレルギー性鼻炎（くしゃみ、鼻水、鼻づまり）および慢性蕁麻疹、皮膚掻痒症の症状を緩和する第2世代抗ヒスタミン薬です。',
                es: 'Antihistamínico H1 de segunda generación para la rinitis alérgica, conjuntivitis y urticaria crónica (ronchas).',
                zh: '第二代非镇静抗组胺药，用于缓解过敏性鼻炎（打喷嚏、流涕）、过敏性结膜炎及慢性荨麻疹。',
                ar: 'مضاد للهستامين من الجيل الثاني لعلاج التهاب الأنف التحسسي، حكة العينين، والشرى المزمن (حساسية الجلد).',
                fr: 'Antihistaminique H1 de seconde génération indiqué dans la rhinite allergique, conjonctivite et l’urticaire chronique.',
                de: 'H1-Antihistaminikum der 2. Generation zur Linderung von Heuschnupfen, allergischer Rhinitis und chronischer Nesselsucht.',
                ko: '알레르기성 비염(재채기, 콧물), 알레르기성 결막염 및 만성 두드러기 완화를 위한 2세대 항히스타민제입니다.',
                pt: 'Anti-histamínico H1 de segunda geração para rinite alérgica, coceira nos olhos e urticária crônica.',
                ru: 'Антигистаминный препарат 2-го поколения для устранения симптомов аллергического ринита, конъюнктивита и крапивницы.'
            },
            sides: {
                en: 'Mild drowsiness or fatigue in sensitive individuals, dry mouth, and headache. Avoid operating heavy machinery if sedation occurs.',
                id: 'Rasa kantuk ringan pada individu sensitif, mulut kering, dan sakit kepala. Hindari mengemudi jika merasa mengantuk.',
                ja: '軽度の眠気、倦怠感、口渇、頭痛。眠気を感じる場合は車の運転や機械操作をお控えください。',
                es: 'Somnolencia leve en personas sensibles, sequedad de boca y cefalea. Evitar conducir si presenta sedación.',
                zh: '敏感人群可能出现轻度嗜睡、口干及头痛。服药后若有困意请勿驾驶车辆。',
                ar: 'نعاس خفيف أو إرهاق لدى بعض الأشخاص، جفاف الفم، وصداع. تجنب القيادة إذا شعرت بالنعاس.',
                fr: 'Légère somnolence chez certains patients, sécheresse buccale, maux de tête. Prudence au volant.',
                de: 'Leichte Schläfrigkeit bei empfindlichen Personen, Mundtrockenheit, Kopfschmerzen. Vorsicht im Straßenverkehr.',
                ko: '민감한 환자에게서 경미한 졸음, 구강 건조, 두통이 나타날 수 있습니다. 졸릴 경우 운전을 피하십시오.',
                pt: 'Sonolência leve em pessoas sensíveis, boca seca e dor de cabeça. Evite dirigir se sentir sono.',
                ru: 'Легкая сонливость у чувствительных пациентов, сухость во рту, головная боль. Соблюдать осторожность за рулем.'
            }
        },
        'salbutamol': {
            aliases: ['salbutamol', 'albuterol', 'ventolin', 'proair', 'proventil', 'asthalin', 'lasal'],
            generic: { en: 'Salbutamol / Albuterol Sulfate', id: 'Salbutamol Sulfat', ja: 'サルブタモール硫酸塩', es: 'Salbutamol', zh: '硫酸沙丁胺醇', ar: 'سالبوتامول', fr: 'Salbutamol', de: 'Salbutamol', ko: '살부타몰 황산염', pt: 'Salbutamol', ru: 'Сальбутамол' },
            classKey: 'Bronchodilator',
            uses: {
                en: 'Short-acting beta-2 adrenergic agonist (SABA) for rapid rescue relief and prevention of bronchospasm in asthma and COPD.',
                id: 'Bronkodilator kerja cepat (SABA) sebagai obat pelega saluran napas darurat untuk mengatasi sesak napas pada asma dan PPOK.',
                ja: '気管支喘息や慢性閉塞性肺疾患（COPD）における急性気管支痙攣・息切れを迅速に解除する短時間作用型β2刺激薬です。',
                es: 'Agonista beta-2 de acción corta para el alivio rápido del broncoespasmo en asma y enfermedad pulmonar obstructiva crónica (EPOC).',
                zh: '短效β2受体激动剂，用于支气管哮喘和慢性阻塞性肺病（COPD）急性支气管痉挛的快速平喘解痉。',
                ar: 'موسع قصبي سريع المفعول للإغاثة الفورية من ضيق التنفس والتشنج القصبي في الربو ومرض الانسداد الرئوي المزمن.',
                fr: 'Bêta-2 mimétique d’action rapide de secours pour soulager rapidement les crises d’asthme et les bronchospasmes de la BPCO.',
                de: 'Kurzwirksames Beta-2-Sympathomimetikum zur raschen Notfall-Linderung von Bronchospasmen bei Asthma bronchiale und COPD.',
                ko: '기관지 천식 및 만성 폐쇄성 폐질환(COPD) 시 급성 기관지 경련과 호흡 곤란을 신속히 완화하는 속효성 흡입 기관지 확장제입니다.',
                pt: 'Broncodilatador de ação rápida para alívio imediato do broncoespasmo na asma e DPOC.',
                ru: 'Бета-2-адреномиметик короткого действия для быстрого купирования приступов удушья и бронхоспазма при астме и ХОБЛ.'
            },
            sides: {
                en: 'Fine skeletal muscle tremor (especially hands), tachycardia, palpitations, and transient hypokalemia with high usage.',
                id: 'Gemetar halus pada tangan (tremor), detak jantung lebih cepat (takikardia), berdebar, dan sedikit gelisah.',
                ja: '手の細かなふるえ（振戦）、頻脈、動悸、一過性の血清カリウム値低下など。',
                es: 'Temblor fino en extremidades, taquicardia, palpitaciones y nerviosismo transitorio.',
                zh: '手部细微震颤、心动过速、心悸及短暂性紧张不安。',
                ar: 'رعشة خفيفة في اليدين، تسارع ضربات القلب، خفقان، وشعور مؤقت بالعصبية.',
                fr: 'Tremblements fins des extrémités, tachycardie, palpitations et nervosité passagère.',
                de: 'Feinschlägiger Tremor (Händezittern), Herzrasen (Tachykardie), Palpitationen und Unruhe.',
                ko: '손의 미세한 떨림, 빈맥, 가슴 두근거림 및 일시적 긴장감이 나타날 수 있습니다.',
                pt: 'Tremor fino nas mãos, taquicardia, palpitações e agitação passageira.',
                ru: 'Мелкий тремор рук, тахикардия, сердцебиение, кратковременное чувство тревоги.'
            }
        },
        'dexamethasone': {
            aliases: ['dexamethasone', 'decadron', 'dexona', 'kalmethasone', 'cortidex', 'indexon', 'lanadexon'],
            generic: { en: 'Dexamethasone Sodium Phosphate', id: 'Deksametason', ja: 'デキサメタゾン', es: 'Dexametasona', zh: '地塞米松', ar: 'ديكساميثازون', fr: 'Dexaméthasone', de: 'Dexamethason', ko: '덱사메타손', pt: 'Dexametasona', ru: 'Дексаметазон' },
            classKey: 'Corticosteroid',
            uses: {
                en: 'Potent synthetic glucocorticoid with powerful anti-inflammatory and immunosuppressive actions for severe allergies, autoimmune exacerbations, and cerebral edema.',
                id: 'Kortikosteroid potensi kuat dengan efek anti-inflamasi dan imunosupresif untuk mengatasi alergi berat, radang akut, dan penyakit autoimun.',
                ja: '強力な抗炎症作用および免疫抑制作用を持つ合成副腎皮質ホルモン剤。重症アレルギー、自己免疫疾患の急性増悪等に用いられます。',
                es: 'Glucocorticoide sintético potente con marcada acción antiinflamatoria e inmunosupresora para alergias graves y crisis autoinmunes.',
                zh: '高效人工合成糖皮质激素，具有强效抗炎和免疫抑制作用，用于严重过敏、自身免疫性疾病及水肿治疗。',
                ar: 'جلوكوكورتيكويد صناعي قوي ذو تأثيرات مضادة للالتهاب ومثبطة للمناعة للحساسية الشديدة ونوبات أمراض المناعة الذاتية.',
                fr: 'Glucocorticoïde puissant à action anti-inflammatoire et immunosuppressive majeure pour allergies sévères et poussées auto-immunes.',
                de: 'Hochwirksames Glukokortikoid mit starker entzündungshemmender und immunsuppressiver Wirkung bei schweren Allergien und Entzündungen.',
                ko: '강력한 항염증 및 면역 억제 작용을 지닌 합성 글루코코르티코이드로, 중증 알레르기 및 자가면역 질환 치료에 사용됩니다.',
                pt: 'Glicocorticoide sintético de alta potência com ação anti-inflamatória e imunossupressora para alergias graves.',
                ru: 'Синтетический глюкокортикостероид с мощным противовоспалительным и иммунодепрессивным действием при тяжелых аллергиях и воспалениях.'
            },
            sides: {
                en: 'Fluid retention, elevated blood glucose, insomnia, gastric irritation. Do not discontinue abruptly after prolonged use to prevent adrenal insufficiency.',
                id: 'Peningkatan gula darah, retensi cairan, insomnia, dan iritasi lambung. Jangan menghentikan obat secara mendadak setelah pemakaian lama.',
                ja: '血糖値上昇、体液貯留、不眠、胃刺激。長期連用後の急激な自己中止は副腎不全を招くため医師の指導に従って減量してください。',
                es: 'Aumento de glucemia, retención de líquidos, insomnio. No suspender bruscamente tras uso prolongado.',
                zh: '血糖升高、水钠潴留、失眠及胃部刺激。长期使用后严禁骤然停药，须遵医嘱逐渐减量。',
                ar: 'ارتفاع سكر الدم، احتباس السوائل، الأرق، وتهيج المعدة. لا تتوقف عن تناوله فجأة بعد الاستخدام لفترات طويلة.',
                fr: 'Élévation de la glycémie, rétention hydrosodée, insomnie. Ne jamais arrêter brutalement après un traitement prolongé.',
                de: 'Blutzuckeranstieg, Flüssigkeitsretention, Schlafstörungen. Nach längerer Einnahme niemals abrupt absetzen (ausschleichen).',
                ko: '혈당 상승, 체액 저류, 불면증, 위장 자극. 장기 복용 후에는 부신 기능 유지를 위해 갑자기 중단하지 마십시오.',
                pt: 'Aumento da glicemia, retenção de líquidos e insônia. Nunca interrompa abruptamente após uso prolongado.',
                ru: 'Повышение уровня сахара в крови, задержка жидкости, бессонница. Не прекращайте прием резко во избежание синдрома отмены.'
            }
        },
        'ciprofloxacin': {
            aliases: ['ciprofloxacin', 'cipro', 'ciproxin', 'baquinor', 'ciflox', 'cpro', 'renator'],
            generic: { en: 'Ciprofloxacin Hydrochloride', id: 'Siprofloksasin', ja: 'シプロフロキサシン', es: 'Ciprofloxacino', zh: '环丙沙星', ar: 'سيبروفلوكساسين', fr: 'Ciprofloxacine', de: 'Ciprofloxacin', ko: '시프로플록사신', pt: 'Ciprofloxacino', ru: 'Ципрофлоксацин' },
            classKey: 'Antibiotic',
            uses: {
                en: 'Broad-spectrum fluoroquinolone antibiotic targeting severe urinary tract infections, infectious diarrhea, bone/joint infections, and typhoid fever.',
                id: 'Antibiotik fluorokuinolon spektrum luas untuk mengatasi infeksi saluran kemih berat, diare infeksius/tifus, infeksi tulang, dan saluran cerna.',
                ja: '難治性尿路感染症、感染性腸炎、骨関節感染症、チフス等の治療に用いられる広域フルオロキノロン系抗菌薬です。',
                es: 'Antibiótico fluoroquinolona de amplio espectro para infecciones urinarias complicadas, diarrea infecciosa e infecciones óseas.',
                zh: '广谱氟喹诺酮类抗菌药物，用于治疗复杂的泌尿道感染、感染性腹泻、伤寒及骨关节感染。',
                ar: 'مضاد حيوي واسع النطاق من مجموعة الفلوروكينولون لعلاج التهابات المسالك البولية الشديدة، الإسهال المعدي وحمى التيفوئيد.',
                fr: 'Antibiotique fluoroquinolone à large spectre indiqué dans les infections urinaires sévères, diarrhées infectieuses et ostéoarticulaires.',
                de: 'Fluorchinolon-Antibiotikum zur Behandlung komplizierter Harnwegsinfektionen, infektiöser Diarrhö und Knocheninfektionen.',
                ko: '복합 요로 감염, 감염성 설사, 골관절 감염 및 장티푸스 치료에 사용되는 광범위 플루오로퀴놀론계 항생제입니다.',
                pt: 'Antibiótico fluoroquinolona de amplo espectro para infecções urinárias complicadas, diarreia infecciosa e febre tifoide.',
                ru: 'Фторхинолоновый антибиотик широкого спектра действия для лечения тяжелых инфекций мочевыводящих путей, кишечника и суставов.'
            },
            sides: {
                en: 'Tendonitis and tendon rupture risk (especially Achilles), QT prolongation, and photosensitivity. Avoid taking concurrently with calcium/iron supplements.',
                id: 'Risiko peradangan/cedera tendon (terutama tendon Achilles), sensitivitas terhadap sinar matahari, dan pusing. Hindari minum bersamaan dengan susu atau suplemen kalsium/zat besi.',
                ja: '腱炎および腱断裂（アキレス腱など）のリスク、光線過敏症、QT延長。カルシウムや鉄剤との同時服用は避けてください。',
                es: 'Riesgo de tendinitis y rotura de tendones (Aquiles), fotosensibilidad y prolongación del QT. Separar de lácteos y antiácidos.',
                zh: '肌腱炎与跟腱断裂风险、光敏反应及心电图QT延长。避免与钙剂、铁剂或含铝镁抗酸药同时服用。',
                ar: 'خطر التهاب وتمزق الأوتار (خاصة وتر العرقوب)، حساسية للضوء، واضطراب كهربية القلب. تجنب تناوله مع مكملات الكالسيوم أو الحديد.',
                fr: 'Risque de tendinite et de rupture tendineuse (tendon d’Achille), photosensibilité. Éviter la prise simultanée de calcium ou fer.',
                de: 'Risiko für Sehnenerkrankungen/Sehnenriss (Achillessehne), Photosensibilität. Nicht gleichzeitig mit Milch, Calcium oder Eisen einnehmen.',
                ko: '건염 및 아킬레스건 파열 위험, 광과민 반응이 있습니다. 칼슘, 철분 보충제 또는 유제품과 함께 복용하지 마십시오.',
                pt: 'Risco de tendinite e ruptura de tendão (Aquiles), fotossensibilidade. Não tome junto com antiácidos, leite ou ferro.',
                ru: 'Риск тендинита и разрыва сухожилий (особенно ахиллова), фотосенсибилизация. Не принимать одновременно с препаратами кальция и железа.'
            }
        },
        'losartan': {
            aliases: ['losartan', 'cozaar', 'acetensa', 'angioten', 'losartan potassium', 'insaar'],
            generic: { en: 'Losartan Potassium', id: 'Losartan Kalium', ja: 'ロサルタンカリウム', es: 'Losartán', zh: '氯沙坦钾', ar: 'لوسارتان بوتاسيوم', fr: 'Losartan', de: 'Losartan-Kalium', ko: '로사르탄 칼륨', pt: 'Losartana Potássica', ru: 'Лозартан калия' },
            classKey: 'ARB',
            uses: {
                en: 'Angiotensin II Receptor Blocker (ARB) for essential hypertension, cardiovascular risk reduction in left ventricular hypertrophy, and diabetic nephropathy.',
                id: 'Antagonis Reseptor Angiotensin (ARB) untuk menurunkan tekanan darah tinggi (hipertensi) dan melindungi ginjal pada penderita diabetes mellitus tipe 2.',
                ja: 'アンジオテンシンII受容体拮抗薬（ARB）。本態性高血圧症の降圧、心肥大を伴う高血圧、糖尿病性腎症の進行遅延に使用されます。',
                es: 'Bloqueador de receptores de angiotensina II para hipertensión arterial, reducción del riesgo vascular y protección renal.',
                zh: '血管紧张素II受体拮抗剂（ARB），用于原发性高血压治疗、降低心血管事件风险及保护2型糖尿病患者肾功能。',
                ar: 'حاصرات مستقبلات الأنجيوتنسين 2 لعلاج ارتفاع ضغط الدم الأساسي وحماية الكلى لدى مرضى السكري من النوع الثاني.',
                fr: 'Antagoniste des récepteurs de l’angiotensine II (ARA-II) pour l’hypertension artérielle et la protection rénale du diabétique.',
                de: 'Angiotensin-II-Rezeptorantagonist zur Behandlung von Bluthochdruck und zur Nephroprotektion bei Typ-2-Diabetes.',
                ko: '고혈압 치료, 좌심실 비대 환자의 뇌졸중 위험 감소 및 제2형 당뇨병 환자의 신장 보호를 위한 ARB 제제입니다.',
                pt: 'Bloqueador dos receptores de angiotensina II para hipertensão arterial e proteção renal no diabetes tipo 2.',
                ru: 'Антагонист рецепторов ангиотензина II для терапии артериальной гипертензии и защиты функции почек при сахарном диабете.'
            },
            sides: {
                en: 'Dizziness, fatigue, hypotension, and potential hyperkalemia. Excellent alternative for patients experiencing ACE-inhibitor induced dry cough.',
                id: 'Pusing, rasa lelah, dan potensi kenaikan kalium darah. Merupakan alternatif ideal bagi pasien yang mengalami batuk kering akibat obat ACE-inhibitor.',
                ja: 'めまい、立ちくらみ、倦怠感、高カリウム血症。ACE阻害薬による空咳が生じる患者様への優れた代替薬となります。',
                es: 'Mareos, fatiga e hiperpotasemia leve. Excelente alternativa para pacientes que sufren tos seca por IECA.',
                zh: '头晕、乏力及轻度血钾偏高。对于因服用ACE抑制剂而产生顽固性干咳的患者，为极佳替代方案。',
                ar: 'دوخة، تعب، واحتمال ارتفاع بوتاسيوم الدم. بديل ممتاز للمرضى الذين يعانون من السعال الجاف بسبب مثبطات ACE.',
                fr: 'Vertiges, fatigue et risque d’hyperkaliémie. Excellente alternative en cas de toux sèche sous IEC.',
                de: 'Schwindel, Müdigkeit, Hyperkaliämie. Sehr gute Alternative für Patienten mit ACE-Hemmer-bedingtem Reizhusten.',
                ko: '어지럼증, 피로감, 고칼륨혈증. ACE 억제제 복용 시 마른기침 부작용이 나타나는 환자에게 이상적인 대체제입니다.',
                pt: 'Tontura, fadiga e risco de hipercalemia. Excelente alternativa para quem apresenta tosse seca com inibidores da ECA.',
                ru: 'Головокружение, утомляемость, гиперкалиемия. Идеальная замена для пациентов с сухим кашлем от ингибиторов АПФ.'
            }
        },
        'simvastatin': {
            aliases: ['simvastatin', 'zocor', 'mersikol', 'sinova', 'valemia', 'simvotin'],
            generic: { en: 'Simvastatin', id: 'Simvastatin', ja: 'シンバスタチン', es: 'Simvastatina', zh: '辛伐他汀', ar: 'سيمفاستاتين', fr: 'Simvastatine', de: 'Simvastatin', ko: '심바스타틴', pt: 'Sinvastatina', ru: 'Симвастатин' },
            classKey: 'HMG-CoA Reductase Inhibitor',
            uses: {
                en: 'Lipid-lowering statin indicated for hypercholesterolemia, hypertriglyceridemia, and long-term reduction of coronary heart disease events.',
                id: 'Statin penurun kolesterol untuk mengontrol hiperkolesterolemia, trigliserida tinggi, dan menurunkan risiko serangan jantung koroner.',
                ja: '高コレステロール血症および家族性高脂血症の改善、冠動脈疾患イベントの抑制に使用されるスタチン系脂質異常症治療薬です。',
                es: 'Estatina hipolipemiante indicada para la hipercolesterolemia y la prevención a largo plazo de cardiopatía coronaria.',
                zh: '他汀类降脂药，用于治疗高胆固醇血症、混合型高脂血症及降低冠心病发病风险。',
                ar: 'ستاتين خافض للدهون لعلاج ارتفاع الكوليسترول في الدم والدهون الثلاثية والوقاية من أمراض القلب التاجية.',
                fr: 'Statine hypolipémiante indiquée dans les hypercholestérolémies et la prévention des accidents coronariens.',
                de: 'Lipidsenker aus der Gruppe der Statine zur Behandlung von Hypercholesterinämie und Prävention koronarer Herzkrankheiten.',
                ko: '고콜레스테롤혈증 및 이상지질혈증 개선과 관상동맥 심장질환 위험 감소를 위한 스타틴계 약물입니다.',
                pt: 'Estatina para tratamento de hipercolesterolemia e prevenção de eventos coronarianos.',
                ru: 'Гиполипидемический препарат группы статинов для снижения уровня общего холестерина и профилактики ИБС.'
            },
            sides: {
                en: 'Muscle pain or weakness (myopathy), elevated liver enzymes. Avoid grapefruit juice during therapy due to CYP3A4 interaction.',
                id: 'Nyeri atau lemah otot (miopati), peningkatan enzim hati. Hindari konsumsi jus grapefruit (jeruk bali merah) karena interaksi obat.',
                ja: '筋肉痛（ミオパチー）、肝酵素上昇。CYP3A4代謝阻害による副作用増大を防ぐためグレープフルーツジュースの摂取はお控えください。',
                es: 'Dolor muscular, alteración de enzimas hepáticas. Evitar el zumo de pomelo por interacción farmacológica.',
                zh: '肌痛、肌无力及肝酶升高。服药期间应避免饮用西柚汁（葡萄柚汁），以防血药浓度异常升高。',
                ar: 'آلام أو ضعف العضلات، وارتفاع إنزيمات الكبد. تجنب تناول عصير الجريب فروت أثناء العلاج.',
                fr: 'Myalgies, élévation des transaminases. Éviter le jus de pamplemousse pendant le traitement.',
                de: 'Muskelschmerzen (Myopathie), Transaminasenerhöhung. Grapefruitsaft wegen Wechselwirkungen strikt meiden.',
                ko: '근육통, 간 효소 수치 상승. 상호작용으로 인한 부작용 위험을 방지하기 위해 자몽 주스 섭취를 피하십시오.',
                pt: 'Dores musculares, alteração nas enzimas do fígado. Evite suco de toranja (grapefruit) durante o tratamento.',
                ru: 'Мышечные боли (миопатия), повышение ферментов печени. Избегайте грейпфрутового сока из-за лекарственного взаимодействия.'
            }
        },
        'pantoprazole': {
            aliases: ['pantoprazole', 'protonix', 'pantozol', 'panloc', 'pepzol', 'pantocid'],
            generic: { en: 'Pantoprazole Sodium', id: 'Pantoprazol', ja: 'パントプラゾール', es: 'Pantoprazol', zh: '泮托拉唑', ar: 'بانتوبرازول', fr: 'Pantoprazole', de: 'Pantoprazol', ko: '판토프라졸', pt: 'Pantoprazol', ru: 'Пантопразол' },
            classKey: 'Proton Pump Inhibitor',
            uses: {
                en: 'Targeted proton pump inhibitor for erosive esophagitis, gastroesophageal reflux disease (GERD), and pathological hypersecretory conditions.',
                id: 'Inhibitor pompa proton terarah untuk meredakan nyeri ulu hati karena GERD, mengobati radang esofagus erosif, dan tukak lambung.',
                ja: '胃酸分泌を特異的に抑制し、逆流性食道炎、胃潰瘍、十二指腸潰瘍の治癒を促進するプロトンポンプ阻害薬です。',
                es: 'Inhibidor de la bomba de protones para la esofagitis erosiva, reflujo gastroesofágico (ERGE) y úlcera péptica.',
                zh: '靶向质子泵抑制剂，用于治疗糜烂性食管炎、胃食管反流病（GERD）及胃十二指肠溃疡。',
                ar: 'مثبط مضخة البروتون لعلاج التهاب المريء التآكلي، ارتجاع المريء، وقرحة الجهاز الهضمي.',
                fr: 'Inhibiteur de la pompe à protons prescrit dans l’œsophagite par reflux, le RGO et les ulcères gastroduodénaux.',
                de: 'Protonenpumpenhemmer zur Behandlung von Refluxösophagitis, GERD und Magengeschwüren.',
                ko: '역류성 식도염, 위식도역류질환(GERD) 및 소화성 궤양 치료를 위한 표적 위산분비 억제제입니다.',
                pt: 'Inibidor da bomba de prótons para esofagite erosiva, refluxo gastroesofágico (DRGE) e úlceras.',
                ru: 'Ингибитор протонной помпы для лечения эрозивного эзофагита, рефлюкс-эзофагита и язвенной болезни.'
            },
            sides: {
                en: 'Mild diarrhea, flatulence, headache, abdominal pain. Highly favorable drug-drug interaction profile among PPIs.',
                id: 'Diare ringan, perut kembung, sakit kepala, atau kram perut. Memiliki profil interaksi obat yang relatif sangat aman di antara golongan PPI.',
                ja: '軟便、腹部膨満感、頭痛、腹痛。他のPPIと比較して薬物相互作用が少ない特徴があります。',
                es: 'Diarrea leve, dolor de cabeza, flatulencia. Excelente perfil de tolerancia e interacción baja.',
                zh: '轻度腹泻、腹胀、头痛及腹部不适。在质子泵抑制剂中具有极佳的药物相互作用安全性。',
                ar: 'إسهال خفيف، انتفاخ البطن، صداع، وآلام في البطن. يتميز بقلة التفاعلات الدوائية مقارنة بمثبطات البروتون الأخرى.',
                fr: 'Diarrhée passagère, flatulences, céphalées. Faible potentiel d’interactions médicamenteuses.',
                de: 'Leichte Diarrhö, Blähungen, Kopfschmerzen. Geringes Wechselwirkungspotenzial unter den PPI.',
                ko: '경미한 설사, 복부 팽만, 두통. 다른 PPI 계열 약물 대비 약물 상호작용 위험이 적어 안전성이 우수합니다.',
                pt: 'Diarreia leve, gases, dor de cabeça. Baixo potencial de interações medicamentosas.',
                ru: 'Легкая диарея, метеоризм, головная боль. Характеризуется минимальным риском лекарственных взаимодействий среди ИПП.'
            }
        },
        'furosemide': {
            aliases: ['furosemide', 'lasix', 'uresix', 'farsix', 'frusemide'],
            generic: { en: 'Furosemide', id: 'Furosemid', ja: 'フロセミド', es: 'Furosemida', zh: '呋塞米', ar: 'فوروسيميد', fr: 'Furosémide', de: 'Furosemid', ko: '푸로세미드', pt: 'Furosemida', ru: 'Фуросемид' },
            classKey: 'Diuretic',
            uses: {
                en: 'High-ceiling loop diuretic for rapid removal of fluid retention (edema) associated with congestive heart failure, hepatic cirrhosis, and renal disease.',
                id: 'Diuretik loop potensi kuat untuk membuang kelebihan cairan tubuh (edema/bengkak) pada gagal jantung, sirosis hati, dan gangguan ginjal.',
                ja: 'うっ血性心不全、肝硬変、腎疾患に伴う浮腫（むくみ）および高血圧症を改善する強力なループ利尿薬です。',
                es: 'Diurético de asa de alta potencia para el tratamiento rápido del edema en insuficiencia cardíaca, cirrosis y enfermedad renal.',
                zh: '强效袢利尿剂，用于快速消除充血性心力衰竭、肝硬化及肾脏疾病引起的水肿及体液潴留。',
                ar: 'مدر للبول عالي الفعالية للتخلص السريع من احتباس السوائل (الوذمة) المرتبطة بقصور القلب، وتليف الكبد، وأمراض الكلى.',
                fr: 'Diurétique de l’anse puissant indiqué dans le traitement rapide des œdèmes liés à l’insuffisance cardiaque ou rénale.',
                de: 'Stark wirksames Schleifendiuretikum zur raschen Ausschwemmung von Ödemen bei Herzinsuffizienz und Nierenerkrankungen.',
                ko: '울혈성 심부전, 간경변 및 신장 질환에 동반된 부종과 체액 저류를 신속히 배출하는 고효능 루프 이뇨제입니다.',
                pt: 'Diurético de alça potente para alívio rápido do edema associado à insuficiência cardíaca e doença renal.',
                ru: 'Мощный петлевой диуретик для быстрого выведения избытка жидкости (отеков) при сердечной, печеночной и почечной недостаточности.'
            },
            sides: {
                en: 'Electrolyte depletion (hypokalemia, hyponatremia), dehydration, and orthostatic dizziness. Potassium monitoring is recommended.',
                id: 'Penurunan kadar elektrolit tubuh (kalium rendah/hipokalemia), dehidrasi, dan pusing saat berdiri. Disarankan pantau kadar kalium.',
                ja: '電解質喪失（低カリウム血症、低ナトリウム血症）、脱水症状、立ちくらみ。定期的なカリウム濃度の確認が推奨されます。',
                es: 'Pérdida de electrolitos (hipopotasemia), deshidratación y mareo postural. Se recomienda control de potasio.',
                zh: '易引起电解质紊乱（低钾血症、低钠血症）、脱水及体位性头晕。用药期间建议定期监测血钾。',
                ar: 'نقص الشوارد (انخفاض البوتاسيوم والصوديوم)، الجفاف، وهبوط الضغط الانتصابي. ينصح بفحص مستوى البوتاسيوم.',
                fr: 'Perte d’électrolytes (hypokaliémie), déshydratation, hypotension orthostatique. Contrôle du potassium conseillé.',
                de: 'Elektrolytverlust (Hypokaliämie), Dehydratation, Schwindel beim Aufstehen. Kaliumspiegel regelmäßig prüfen.',
                ko: '전해질 불균형(저칼륨혈증, 저나트륨혈증), 탈수 및 기립성 어지럼증. 혈중 칼륨 수치 모니터링이 권장됩니다.',
                pt: 'Perda de eletrólitos (hipocalemia), desidratação e tontura ao se levantar. Acompanhar níveis de potássio.',
                ru: 'Потеря электролитов (гипокалиемия, гипонатриемия), обезвоживание, ортостатическое головокружение. Необходим контроль калия.'
            }
        }
    },

    // Generalized clinical descriptions per drug class for automatic high-quality humanization
    classFallbacks: {
        'Analgesic / Antipyretic': {
            uses: {
                en: 'Clinically indicated to relieve mild to moderate pain (headaches, muscular aches, body pain) and reduce elevated body temperature during fever episodes.',
                id: 'Diindikasikan secara klinis untuk meredakan nyeri ringan hingga sedang (sakit kepala, nyeri otot, sakit badan) serta menurunkan demam secara efektif.',
                ja: '頭痛、筋肉痛などの軽度から中等度の痛みの鎮痛、および発熱時の解熱を目的として臨床使用されます。',
                es: 'Indicado para el alivio del dolor leve a moderado y la reducción eficaz de la temperatura corporal en cuadros febriles.',
                zh: '临床用于缓解轻至中度疼痛（头痛、肌肉酸痛等）并有效降低发热体温。',
                ar: 'يُستعمل لتخفيف الآلام الخفيفة إلى المتوسطة وخفض درجة حرارة الجسم المرتفعة أثناء الحمى.',
                fr: 'Indiqué pour le soulagement des douleurs légères à modérées et la réduction de la fièvre.',
                de: 'Indiziert zur Linderung leichter bis mäßiger Schmerzen und zur wirksamen Senkung von Fieber.',
                ko: '경도 및 중등도의 통증 완화와 발열 시 체온 강하를 위해 처방됩니다.',
                pt: 'Indicado para o alívio de dores leves a moderadas e redução eficaz da febre.',
                ru: 'Применяется для купирования умеренной боли и снижения повышенной температуры тела при лихорадке.'
            },
            sides: {
                en: 'Generally well-tolerated when used at recommended doses. Do not exceed maximum daily limits and avoid heavy alcohol consumption.',
                id: 'Umumnya ditoleransi dengan baik pada dosis anjuran. Jangan melebihi dosis harian maksimal dan hindari alkohol.',
                ja: '推奨用量では良好な耐容性を示します。1日最大用量を超えないようにし、飲酒時の服用は避けてください。',
                es: 'Bien tolerado en dosis recomendadas. No exceder el límite diario ni combinar con alcohol.',
                zh: '在推荐剂量下耐受良好。严禁超量服用，服药期间避免大量饮酒。',
                ar: 'يتحمله الجسم جيداً عند الالتزام بالجرعة الموصى بها. تجنب الإفراط في الجرعة أو تناول الكحول.',
                fr: 'Bien toléré aux doses recommandées. Ne pas dépasser la dose maximale et éviter l’alcool.',
                de: 'In empfohlener Dosierung gut verträglich. Maximale Tagesdosis nicht überschreiten.',
                ko: '권장 용량에서는 안전하게 복용 가능합니다. 일일 최대 복용량을 초과하지 마십시오.',
                pt: 'Bem tolerado nas doses recomendadas. Não ultrapasse a dose máxima diária.',
                ru: 'Хорошо переносится в терапевтических дозах. Не превышайте максимальную суточную норму.'
            }
        },
        'Antibiotic': {
            uses: {
                en: 'Antibacterial medication prescribed to eliminate susceptible bacterial infections and inhibit microbial growth across targeted organ systems.',
                id: 'Obat antibakteri yang diresepkan untuk membasmi infeksi bakteri sensitif dan menghentikan perkembangbiakan mikroorganisme patogen.',
                ja: '感受性細菌による感染症を治療し、病原微生物の増殖を抑制するために処方される抗菌・抗生物質製剤です。',
                es: 'Medicamento antibacteriano prescrito para eliminar infecciones bacterianas y frenar el crecimiento microbiano.',
                zh: '用于治疗敏感细菌引起的各类细菌感染，抑制并清除体内病原微生物。',
                ar: 'دواء مضاد للبكتيريا يصف للقضاء على الالتهابات البكتيرية ومنع تكاثر الميكروبات.',
                fr: 'Médicament antibactérien prescrit pour éliminer les infections bactériennes sensibles.',
                de: 'Antibakterielles Arzneimittel zur Beseitigung bakterieller Infektionen und Hemmung des mikrobiellen Wachstums.',
                ko: '감수성 원인균에 의한 세균성 감염증을 치료하고 미생물 증식을 억제하는 항생제입니다.',
                pt: 'Medicamento antibacteriano prescrito para combater infecções bacterianas e inibir microrganismos.',
                ru: 'Антибактериальный препарат для эрадикации чувствительных бактериальных инфекций.'
            },
            sides: {
                en: 'Digestive discomfort, mild nausea, or loose stools. Complete full prescribed course to prevent bacterial resistance.',
                id: 'Gangguan pencernaan ringan, mual, atau tinja cair. Wajib dihabiskan sesuai resep dokter guna mencegah resistensi bakteri.',
                ja: '軟便、下痢、軽度の吐き気など。耐性菌の出現を防ぐため医師の指示通り最後まで服用してください。',
                es: 'Molestias digestivas o diarrea leve. Completar el tratamiento completo para evitar resistencias bacterianas.',
                zh: '可能出现轻度腹泻、恶心等消化道反应。请务必按疗程服完以防细菌耐药。',
                ar: 'اضطراب معوي خفيف أو إسهال. يجب إكمال كامل فترة العلاج الموصوفة لمنع مقاومة البكتيريا.',
                fr: 'Troubles digestifs légers ou diarrhée. Poursuivre le traitement jusqu’au bout pour éviter toute résistance.',
                de: 'Leichte Magen-Darm-Beschwerden oder Durchfall. Behandlung immer vollständig abschließen.',
                ko: '경미한 소화불량이나 설사. 내성균 발생을 방지하기 위해 처방된 복용 기간을 반드시 완료하십시오.',
                pt: 'Desconforto digestivo ou diarreia leve. Complete todo o tratamento prescrito para evitar resistência.',
                ru: 'Диспепсия, диарея, тошнота. Принимайте полный назначенный курс для предотвращения устойчивости бактерий.'
            }
        },
        'Antihypertensive': {
            uses: {
                en: 'Cardiovascular medication indicated to lower elevated blood pressure, reduce arterial vascular resistance, and protect vital target organs.',
                id: 'Obat kardiovaskular untuk menurunkan tekanan darah tinggi, mengurangi beban kerja jantung, dan melindungi organ vital dari komplikasi.',
                ja: '高血圧症において血圧を安定的に降圧し、動脈壁の負担を軽減して心血管および臓器障害を予防します。',
                es: 'Medicamento cardiovascular indicado para reducir la presión arterial elevada y proteger órganos diana.',
                zh: '用于平稳降低高血压水平，减轻血管阻力并保护心脏及脑血管等重要器官。',
                ar: 'دواء للقلب والأوعية الدموية لخفض ضغط الدم المرتفع وتقليل العبء على الشرايين وحماية الأعضاء الحيوية.',
                fr: 'Médicament cardiovasculaire pour abaisser la pression artérielle et protéger les organes cibles.',
                de: 'Kardiovaskuläres Medikament zur verlässlichen Blutdrucksenkung und zum Schutz der Zielorgane.',
                ko: '혈압을 정상 범위로 안정화하고 심혈관계 부담을 줄여 합병증을 예방하는 혈압강하제입니다.',
                pt: 'Medicamento cardiovascular indicado para controlar a pressão alta e proteger os órgãos vitais.',
                ru: 'Препарат для снижения повышенного артериального давления и защиты органов-мишеней от осложнений.'
            },
            sides: {
                en: 'Dizziness upon standing, lightheadedness, and mild fatigue. Regularly monitor blood pressure readings.',
                id: 'Pusing saat berdiri mendadak (hipotensi ortostatik) dan rasa lelah. Lakukan pemeriksaan tekanan darah secara berkala.',
                ja: '立ちくらみ、めまい、軽度の疲労感。血圧を定期的に測定・記録してください。',
                es: 'Mareos posturales y fatiga leve. Se aconseja monitoreo regular de la presión.',
                zh: '起立时轻微头晕、乏力感。服药期间请坚持定期监测血压指标。',
                ar: 'دوخة عند الوقوف وشعور بالخمول. يوصى بمراقبة قياسات ضغط الدم بانتظام.',
                fr: 'Vertiges au lever et fatigue passagère. Surveillance régulière de la tension requise.',
                de: 'Schwindel beim Aufstehen und leichte Müdigkeit. Regelmäßige Blutdruckkontrolle empfohlen.',
                ko: '기립성 어지럼증 및 피로감이 있을 수 있으므로 정기적으로 혈압을 측정하십시오.',
                pt: 'Tontura ao se levantar e fadiga leve. Monitore a pressão arterial regularmente.',
                ru: 'Головокружение при резкой смене положения тела, слабость. Регулярно контролируйте АД.'
            }
        },
        'Antidiabetic': {
            uses: {
                en: 'Metabolic therapy designed to optimize glycemic control, improve insulin sensitivity, and lower risks of microvascular complications.',
                id: 'Terapi metabolik untuk mengontrol kadar glukosa darah, meningkatkan sensitivitas insulin, dan mencegah komplikasi diabetes.',
                ja: '血糖値を良好にコントロールし、インスリン作用を改善して糖尿病性合併症を予防する代謝性治療薬です。',
                es: 'Tratamiento metabólico para optimizar el control glucémico y prevenir complicaciones microvasculares.',
                zh: '用于调控血糖水平，改善胰岛素敏感性并预防糖尿病慢性微血管并发症。',
                ar: 'علاج أيضي لضبط مستوى السكر في الدم وتحسين حساسية الأنسولين والوقاية من مضاعفات السكري.',
                fr: 'Traitement métabolique pour équilibrer la glycémie et prévenir les complications du diabète.',
                de: 'Stoffwechseltherapie zur optimalen Blutzuckerkontrolle und Vermeidung von Folgeschäden.',
                ko: '혈당을 조절하고 인슐린 반응성을 개선하여 당뇨 합병증을 예방하는 경구용 치료제입니다.',
                pt: 'Terapia para controle glicêmico adequado e prevenção de complicações do diabetes.',
                ru: 'Препарат для нормализации уровня сахара в крови и профилактики диабетических осложнений.'
            },
            sides: {
                en: 'Potential gastrointestinal changes or hypoglycemia risk if meals are delayed. Maintain consistent meal schedules.',
                id: 'Gangguan pencernaan ringan atau risiko hipoglikemia jika telat makan. Pertahankan pola makan teratur.',
                ja: '消化器不快感や、食事遅延時の低血糖リスク。規則正しい食事摂取を心がけてください。',
                es: 'Molestias digestivas o riesgo de hipoglucemia si se saltan comidas. Mantener horarios regulares.',
                zh: '可能出现肠胃不适，若进餐不及时需防范低血糖。请保持规律饮食习惯。',
                ar: 'اضطرابات معوية أو خطر انخفاض السكر عند تأخر الوجبات. حافظ على مواعيد طعام منتظمة.',
                fr: 'Troubles digestifs ou hypoglycémie en cas de repas différé. Conserver des horaires réguliers.',
                de: 'Magen-Darm-Reaktionen oder Unterzuckerungsgefahr bei unregelmäßigen Mahlzeiten.',
                ko: '소화기계 불편감이나 식사를 거를 경우 저혈당 위험이 있으므로 규칙적인 식사를 유지하십시오.',
                pt: 'Desconforto digestivo ou hipoglicemia se houver atraso nas refeições.',
                ru: 'Диспепсия или риск гипогликемии при пропуске приема пищи. Соблюдайте режим питания.'
            }
        },
        'Proton Pump Inhibitor': {
            uses: {
                en: 'Gastric acid suppressing therapy indicated for gastroesophageal reflux (GERD), heartburn, erosive esophagitis, and peptic ulcer disease.',
                id: 'Pereda produksi asam lambung untuk mengatasi refluks asam lambung (GERD), rasa perih panas di dada (heartburn), dan tukak lambung.',
                ja: '胃酸分泌を強力に抑制し、胃食道逆流症（GERD）、胸やけ、胃・十二指腸潰瘍の治癒を促します。',
                es: 'Supresor de ácido gástrico para reflujo gastroesofágico, acidez estomacal y úlceras pépticas.',
                zh: '强效抑制胃酸分泌，用于治疗胃食管反流病、烧心烧灼感及消化性溃疡。',
                ar: 'دواء لتثبيط إفراز حمض المعدة وعلاج ارتجاع المريء، حموضة المعدة، والقرحة الهضمية.',
                fr: 'Inhibiteur d’acidité gastrique pour le reflux gastro-œsophagien, les brûlures d’estomac et ulcères.',
                de: 'Magensäureblocker zur Behandlung von Refluxkrankheit, Sodbrennen und Magengeschwüren.',
                ko: '위산 분비를 억제하여 위식도 역류질환, 속쓰림 및 위궤양을 치료합니다.',
                pt: 'Inibidor de acidez gástrica para refluxo gastroesofágico, azia e úlceras pépticas.',
                ru: 'Препарат для снижения секреции кислоты при рефлюксе (ГЭРБ), изжоге и язве желудка.'
            },
            sides: {
                en: 'Headache, minor changes in bowel habits. Take before the first meal of the day as directed.',
                id: 'Sakit kepala ringan, kembung atau perubahan pola buang air besar. Sebaiknya diminum sebelum makan pagi.',
                ja: '頭痛、便秘または軟便。医師の指示に従い朝食前に服用することが推奨されます。',
                es: 'Cefalea, diarrea o estreñimiento leve. Tomar preferentemente antes del desayuno.',
                zh: '头痛、轻微便秘或腹泻。建议于清晨早餐前半小时按医嘱服用。',
                ar: 'صداع خفيف أو اضطراب في حركة الأمعاء. يُفضل تناوله قبل وجبة الإفطار.',
                fr: 'Maux de tête, légers troubles du transit. Prendre de préférence avant le premier repas.',
                de: 'Kopfschmerzen, leichte Stuhlunregelmäßigkeiten. Vorzugsweise vor dem Frühstück einnehmen.',
                ko: '두통, 경미한 배변 변화. 대개 아침 식전에 복용하는 것이 효과적입니다.',
                pt: 'Dor de cabeça, alteração intestinal leve. Tome preferencialmente antes do café da manhã.',
                ru: 'Головная боль, диспепсия. Рекомендуется принимать за 30 минут до завтрака.'
            }
        },
        'HMG-CoA Reductase Inhibitor': {
            uses: {
                en: 'Statin lipid regulator prescribed to lower low-density lipoprotein (LDL) cholesterol and protect cardiovascular arterial health.',
                id: 'Obat statin untuk menurunkan kadar kolesterol jahat (LDL), trigliserida, dan menjaga kesehatan pembuluh darah jantung.',
                ja: '悪玉コレステロール（LDL-C）を低下させ、動脈硬化の進展を防いで心血管疾患を予防します。',
                es: 'Estatina para reducir el colesterol LDL y proteger la salud arterial cardiovascular.',
                zh: '他汀类降脂药，有效降低低密度脂蛋白胆固醇（LDL），保护心脑血管健康。',
                ar: 'ستاتين خافض للدهون لتقليل الكوليسترول الضار وحماية الشرايين والقلب.',
                fr: 'Statine pour réduire le cholestérol LDL et protéger la santé des artères cardiovasculaires.',
                de: 'Statin zur Senkung des LDL-Cholesterins und zum Schutz der arteriellen Gefäße.',
                ko: '나쁜 콜레스테롤(LDL)을 낮추고 혈관 건강을 지켜 심혈관 질환을 예방합니다.',
                pt: 'Estatina para reduzir o colesterol LDL e proteger a saúde das artérias.',
                ru: 'Препарат для снижения «плохого» холестерина (ЛПНП) и профилактики атеросклероза.'
            },
            sides: {
                en: 'Mild muscular soreness or fatigue. Report unexplained severe muscle pain or tea-colored urine promptly.',
                id: 'Nyeri atau pegal otot ringan. Segera beritahu dokter jika timbul nyeri otot parah atau urin berwarna gelap.',
                ja: '筋肉の張りや違和感。強い筋肉痛や赤褐色尿が現れた場合は速やかに医師へご相談ください。',
                es: 'Molestias musculares leves. Notificar al médico si nota dolores musculares intensos.',
                zh: '轻微肌肉酸痛。若出现持续性剧烈肌肉疼痛或深褐色尿液，请及时咨询医生。',
                ar: 'آلام عضلية خفيفة. أبلغ الطبيب فوراً في حال حدوث ألم عضلي شديد أو تغير لون البول.',
                fr: 'Douleurs musculaires modérées. Signaler toute douleur musculaire inhabituelle et persistante.',
                de: 'Leichte Muskelschmerzen. Bei starken Schmerzen oder dunklem Urin sofort Arzt aufsuchen.',
                ko: '경미한 근육통. 원인 불명의 심한 근육 통증이나 진한 소변이 나타나면 즉시 진료를 받으십시오.',
                pt: 'Dores musculares leves. Avise o médico se sentir dores musculares intensas.',
                ru: 'Мышечный дискомфорт. При выраженных болях в мышцах или темной моче срочно обратитесь к врачу.'
            }
        },
        'Antihistamine': {
            uses: {
                en: 'Antiallergic agent to suppress histamine release, relieving allergic rhinitis, sneezing, itchy watery eyes, and skin hives.',
                id: 'Pereda reaksi alergi untuk meredakan hidung mampet/meler, bersin-bersin, mata gatal berair, dan bentol biduran pada kulit.',
                ja: 'ヒスタミン受容体を遮断し、アレルギー性鼻炎、くしゃみ、目のかゆみ、皮膚の蕁麻疹を鎮めます。',
                es: 'Antialérgico para aliviar la rinitis, estornudos, picor ocular y urticaria cutánea.',
                zh: '抗过敏用药，阻断组胺释放，有效缓解过敏性鼻炎、打喷嚏、眼痒流泪及皮肤风疹块。',
                ar: 'مضاد للحساسية لتخفيف أعراض التهاب الأنف التحسسي، العطس، حكة العين، وطفح الجلد.',
                fr: 'Antiallergique pour soulager la rhinite, les éternuements, démangeaisons oculaires et urticaire.',
                de: 'Allergiemittel zur Linderung von Heuschnupfen, Niesreiz, juckenden Augen und Nesselsucht.',
                ko: '알레르기 비염, 재채기, 눈 가려움증 및 피부 두드러기 증상을 완화합니다.',
                pt: 'Antialérgico para aliviar rinite, espirros, coceira nos olhos e urticária na pele.',
                ru: 'Противоаллергическое средство для снятия заложенности носа, чихания, зуда в глазах и крапивницы.'
            },
            sides: {
                en: 'Mild drowsiness or dry mouth in some individuals. Avoid alcoholic drinks or tasks requiring sharp alertness if drowsy.',
                id: 'Rasa kantuk ringan atau mulut kering pada sebagian orang. Hindari mengemudi jika merasa mengantuk.',
                ja: '軽度の眠気や口の渇き。眠気を感じる場合は運転や集中を要する作業を避けてください。',
                es: 'Somnolencia leve o sequedad bucal. Evitar conducir si siente adormecimiento.',
                zh: '部分患者可能出现轻度困倦或口干。若有倦意，应避免驾驶或操作精密机械。',
                ar: 'نعاس خفيف أو جفاف في الفم. تجنب القيادة إذا شعرت بالنعاس.',
                fr: 'Somnolence légère ou bouche sèche. Éviter la conduite en cas de somnolence.',
                de: 'Leichte Schläfrigkeit oder Mundtrockenheit. Bei Müdigkeit nicht Auto fahren.',
                ko: '경미한 졸림이나 입마름이 있을 수 있으니 졸릴 경우 운전을 피하십시오.',
                pt: 'Sonolência leve ou boca seca. Evite dirigir caso sinta sonolência.',
                ru: 'Возможна легкая сонливость или сухость во рту. При сонливости воздержитесь от вождения.'
            }
        },
        'General': {
            uses: {
                en: 'Clinically formulated therapeutic medication indicated for targeted symptom management, disease modification, and patient wellness.',
                id: 'Obat terapeutik terstandar yang diformulasikan secara klinis untuk penanganan gejala dan mendukung pemulihan kesehatan pasien.',
                ja: '病態の改善、症状の緩和、および患者様の健康回復を目的として処方される医療用医薬品です。',
                es: 'Medicamento formulado clínicamente para el manejo sintomático y la recuperación de la salud.',
                zh: '经过临床验证的药物制剂，用于针对性治疗、缓解临床症状及促进机体康复。',
                ar: 'دواء علاجي مصمم سريرياً لتخفيف الأعراض ودعم الشفاء وتحسين الحالة الصحية.',
                fr: 'Médicament thérapeutique formulé pour la prise en charge clinique et le rétablissement du patient.',
                de: 'Klinisch formuliertes Arzneimittel zur gezielten Linderung von Beschwerden und Förderung der Genesung.',
                ko: '질환의 치료, 임상 증상 완화 및 환자의 빠른 회복을 위해 처방되는 표준 의약품입니다.',
                pt: 'Medicamento formulado clinicamente para o alívio de sintomas e recuperação da saúde.',
                ru: 'Клинически одобренный лекарственный препарат для эффективной терапии и улучшения самочувствия.'
            },
            sides: {
                en: 'Use strictly as prescribed by a licensed healthcare provider. Review active health conditions with your pharmacist.',
                id: 'Gunakan secara teratur sesuai anjuran dokter atau apoteker. Konsultasikan jika timbul reaksi tidak biasa.',
                ja: '医師・薬剤師の指示通り正しく服用してください。気になる体調変化がある場合はご相談ください。',
                es: 'Utilizar estrictamente según las indicaciones de su médico. Consulte con su farmacéutico.',
                zh: '请严格遵医嘱服用。如出现任何异常身体不适反应，请及时向医师或药师咨询。',
                ar: 'يُستخدم بدقة وفقاً لتعليمات الطبيب أو الصيدلي. راجع طبيبك عند ظهور أي أعراض غير معتادة.',
                fr: 'À utiliser selon la prescription médicale. Demandez conseil à votre médecin ou pharmacien.',
                de: 'Streng nach ärztlicher Anweisung anwenden. Bei Fragen wenden Sie sich an Ihren Apotheker.',
                ko: '의사 또는 약사의 지도에 따라 정확히 복용하십시오. 이상 반응이 있을 경우 상담하십시오.',
                pt: 'Utilize conforme a orientação médica. Consulte o farmacêutico em caso de dúvidas.',
                ru: 'Применяйте строго по назначению врача. При возникновении вопросов проконсультируйтесь с фармацевтом.'
            }
        }
    },

    // Clean dense / boilerplate raw FDA text for English mode
    cleanRawEnglish(text, maxLen = 240) {
        if (!text) return '';
        let cleaned = text
            .replace(/^INDICATIONS\s+AND\s+USAGE:?\s*/i, '')
            .replace(/^ADVERSE\s+REACTIONS:?\s*/i, '')
            .replace(/^WARNINGS\s+AND\s+PRECAUTIONS:?\s*/i, '')
            .replace(/^CONTRAINDICATIONS:?\s*/i, '')
            .replace(/\s+/g, ' ')
            .trim();
        
        if (cleaned.length > maxLen) {
            const cut = cleaned.substring(0, maxLen);
            const lastDot = cut.lastIndexOf('.');
            if (lastDot > 80) {
                return cut.substring(0, lastDot + 1);
            }
            return cut.trim() + '...';
        }
        return cleaned;
    },

    // Intelligent transformer for any drug input across 11 languages
    humanize(drug, lang = 'en') {
        if (!drug) return null;
        const name = (drug.name || '').trim();
        const generic = (drug.generic || drug.generic_name || '').trim();
        const rawClass = (drug.class || drug.drug_class || 'Therapeutic Agent').trim();
        const rawUses = (drug.uses || '').trim();
        const rawSides = (drug.side_effects || '').trim();
        const rawWarnings = (drug.warnings || '').trim();
        const rawDosage = (drug.dosage || '').trim();
        const rawInteractions = (drug.interactions || '').trim();

        const dict = (typeof PHARMASIS_TRANSLATIONS !== 'undefined' && PHARMASIS_TRANSLATIONS[lang]) 
            ? PHARMASIS_TRANSLATIONS[lang] 
            : (typeof PHARMASIS_TRANSLATIONS !== 'undefined' ? PHARMASIS_TRANSLATIONS['en'] : {});
            
        const genericPrefix = dict.med_repo_generic || 'Generic';
        const lowerName = name.toLowerCase();
        const lowerGeneric = generic.toLowerCase();

        // 1. Check exact or alias match in comprehensive clinical profiles (20+ drugs)
        let matchedKey = null;
        for (const [key, profile] of Object.entries(this.clinicalProfiles)) {
            if (lowerName.includes(key) || lowerGeneric.includes(key)) {
                matchedKey = key;
                break;
            }
            if (profile.aliases && profile.aliases.some(alias => lowerName.includes(alias) || lowerGeneric.includes(alias))) {
                matchedKey = key;
                break;
            }
        }

        if (matchedKey) {
            const profile = this.clinicalProfiles[matchedKey];
            const localizedClass = this.classTranslations[profile.classKey]?.[lang] || profile.classKey;
            const localizedGenericName = profile.generic[lang] || profile.generic['en'] || generic;

            return {
                ...drug,
                name: name,
                displayClass: localizedClass,
                displayGeneric: localizedGenericName ? `${genericPrefix}: ${localizedGenericName}` : (dict.med_repo_standard_formulation || 'Standard Formulation'),
                displayUses: profile.uses[lang] || profile.uses['en'],
                displaySideEffects: profile.sides[lang] || profile.sides['en'],
                displayWarnings: profile.warnings?.[lang] || profile.warnings?.['en'] || rawWarnings,
                displayDosage: profile.dosage?.[lang] || profile.dosage?.['en'] || rawDosage,
                displayInteractions: profile.interactions?.[lang] || profile.interactions?.['en'] || rawInteractions,
                contextLang: lang
            };
        }

        // 2. Class Translation & Inference
        let matchedClassKey = null;
        let translatedClass = rawClass;
        
        for (const [classKey, transMap] of Object.entries(this.classTranslations)) {
            if (rawClass.toLowerCase().includes(classKey.toLowerCase()) ||
                lowerName.includes(classKey.toLowerCase()) ||
                lowerGeneric.includes(classKey.toLowerCase())) {
                matchedClassKey = classKey;
                translatedClass = transMap[lang] || transMap['en'];
                break;
            }
        }

        // Additional heuristic matching for drug classes
        if (!matchedClassKey) {
            if (/pain|analgesic|fever|antipyretic/i.test(rawClass)) matchedClassKey = 'Analgesic / Antipyretic';
            else if (/antibiotic|antibacterial|penicillin|cillin|mycin|floxacin/i.test(rawClass) || /cillin|mycin|floxacin/i.test(lowerName)) matchedClassKey = 'Antibiotic';
            else if (/hypertension|blood pressure|antihypertensive|pril|sartan|olol/i.test(rawClass) || /pril|sartan|olol/i.test(lowerName)) matchedClassKey = 'Antihypertensive';
            else if (/diabetic|glucose|insulin|glitazone|gliptin/i.test(rawClass) || /formin|glip|glim/i.test(lowerName)) matchedClassKey = 'Antidiabetic';
            else if (/statin|cholesterol|lipid/i.test(rawClass) || /statin/i.test(lowerName)) matchedClassKey = 'HMG-CoA Reductase Inhibitor';
            else if (/pump|prazole|acid|ulcer|gerd/i.test(rawClass) || /prazole/i.test(lowerName)) matchedClassKey = 'Proton Pump Inhibitor';
            else if (/allergy|histamine|rhinitis|urticaria/i.test(rawClass) || /adine|irizine/i.test(lowerName)) matchedClassKey = 'Antihistamine';
            else if (/respiratory|asthma|bronch/i.test(rawClass) || /terol/i.test(lowerName)) matchedClassKey = 'Bronchodilator';
            else if (/steroid|cortis|dexameth|prednis/i.test(rawClass) || /sone|onide/i.test(lowerName)) matchedClassKey = 'Corticosteroid';
            else if (/diuretic|water pill/i.test(rawClass) || /semide|thiazide/i.test(lowerName)) matchedClassKey = 'Diuretic';
            
            if (matchedClassKey && this.classTranslations[matchedClassKey]) {
                translatedClass = this.classTranslations[matchedClassKey][lang] || this.classTranslations[matchedClassKey]['en'];
            }
        }

        const fallbackData = this.classFallbacks[matchedClassKey] || this.classFallbacks['General'];
        const displayGeneric = generic ? `${genericPrefix}: ${generic}` : (dict.med_repo_standard_formulation || 'Standard Formulation');

        // 3. Humanize and Translate Indications (Therapeutic Uses)
        let displayUses = '';
        if (lang === 'en') {
            if (rawUses && rawUses !== 'Clinical monograph details available upon inspection.') {
                displayUses = this.cleanRawEnglish(rawUses, 240);
            } else {
                displayUses = fallbackData.uses['en'];
            }
        } else {
            // For non-English languages, provide high-quality localized AI humanized summary
            displayUses = fallbackData.uses[lang] || fallbackData.uses['en'];
        }

        // 4. Humanize and Translate Adverse Effects & Precautions
        let displaySideEffects = '';
        if (lang === 'en') {
            if (rawSides && rawSides.length > 5) {
                displaySideEffects = this.cleanRawEnglish(rawSides, 220);
            } else {
                displaySideEffects = fallbackData.sides['en'];
            }
        } else {
            // For non-English languages, provide clear translated adverse reaction precautions
            displaySideEffects = fallbackData.sides[lang] || fallbackData.sides['en'];
        }

        return {
            ...drug,
            name: name,
            displayClass: translatedClass,
            displayGeneric,
            displayUses,
            displaySideEffects,
            displayWarnings: rawWarnings || fallbackData.sides[lang] || fallbackData.sides['en'],
            displayDosage: rawDosage,
            displayInteractions: rawInteractions,
            contextLang: lang
        };
    }
};

/**
 * Core I18n Manager
 */

const PHARMASIS_PLACEHOLDER_EXAMPLES = {
    "en": [
        "Example: \"I've had a dry cough and a 38°C fever since yesterday...\"",
        "Example: \"My lower right abdomen hurts badly, I feel nauseous, and I vomited twice...\"",
        "Example: \"Blocked nose, sneezing every morning, with a history of mild asthma...\"",
        "Example: \"My head spins when I get out of bed and my ears are ringing...\""
    ],
    "id": [
        "Contoh: \"Saya mengalami batuk kering dan demam 38°C sejak kemarin...\"",
        "Contoh: \"Perut kanan bawah sangat nyeri, mual, dan muntah dua kali...\"",
        "Contoh: \"Hidung tersumbat, bersin tiap pagi, riwayat asma ringan...\"",
        "Contoh: \"Kepala terasa berputar saat bangun tidur dan telinga berdenging...\""
    ],
    "ja": [
        "例: 「昨日から38度の熱と乾いた咳が続いています...」",
        "例: 「右下腹部が激しく痛み、吐き気がして2回嘔吐しました...」",
        "例: 「毎朝鼻づまりとくしゃみがあり、軽い喘息の既往歴があります...」",
        "例: 「朝起き上がると天井がぐるぐる回り、耳鳴りがします...」"
    ],
    "es": [
        "Ejemplo: \"Tengo tos seca y fiebre de 38°C desde ayer...\"",
        "Ejemplo: \"Me duele mucho el abdomen inferior derecho, tengo náuseas y vomité dos veces...\"",
        "Ejemplo: \"Nariz tapada, estornudos cada mañana, con antecedentes de asma leve...\"",
        "Ejemplo: \"Siento que todo gira al levantarme de la cama y me zumban los oídos...\""
    ],
    "zh": [
        "示例：“从昨天开始持续干咳，并且体温达到38°C……”",
        "示例：“右下腹剧烈疼痛，伴有恶心并呕吐了两次……”",
        "示例：“每天早晨鼻塞打喷嚏，既往有轻度哮喘病史……”",
        "示例：“早晨起床时感到天旋地转，并伴有耳鸣……”"
    ],
    "ar": [
        "مثال: \"أعاني من سعال جاف وحمى 38 درجة مئوية منذ يوم أمس...\"",
        "مثال: \"ألم شديد أسفل يمين البطن مع غثيان وتقيأت مرتين...\"",
        "مثال: \"انسداد في الأنف وعطاس كل صباح مع تاريخ من الربو الخفيف...\"",
        "مثال: \"أشعر بدوار شديد عند النهوض من السرير مع طنين في الأذن...\""
    ],
    "fr": [
        "Exemple : \"J'ai une toux sèche et 38°C de fièvre depuis hier...\"",
        "Exemple : \"Forte douleur au bas-ventre droit, nausées et j'ai vomi deux fois...\"",
        "Exemple : \"Nez bouché, éternuements chaque matin, antécédent d'asthme léger...\"",
        "Exemple : \"Vertiges au lever du lit et bourdonnements d'oreilles...\""
    ],
    "de": [
        "Beispiel: \"Ich habe seit gestern Reizhusten und 38°C Fieber...\"",
        "Beispiel: \"Starke Schmerzen im rechten Unterbauch, Übelkeit und zweimal erbrochen...\"",
        "Beispiel: \"Verstopfte Nase, Niesen jeden Morgen, leichte Asthma-Vorgeschichte...\"",
        "Beispiel: \"Drehschwindel beim Aufstehen und Ohrensausen...\""
    ],
    "ko": [
        "예시: \"어제부터 마른 기침이 나고 38도 열이 납니다...\"",
        "예시: \"오른쪽 아랫배가 심하게 아프고 메스꺼우며 두 번 구토했습니다...\"",
        "예시: \"매일 아침 코가 막히고 재채기가 나며, 가벼운 천식 병력이 있습니다...\"",
        "예시: \"아침에 일어날 때 머리가 핑 돌고 귀에서 삐 소리가 납니다...\""
    ],
    "pt": [
        "Exemplo: \"Estou com tosse seca e febre de 38°C desde ontem...\"",
        "Exemplo: \"Dor forte no abdômen inferior direito, náuseas e vomitei duas vezes...\"",
        "Exemplo: \"Nariz entupido, espirros todas as manhãs e histórico de asma leve...\"",
        "Exemplo: \"Sinto tontura ao levantar da cama e zumbido nos ouvidos...\""
    ],
    "ru": [
        "Пример: «Со вчерашнего дня сухой кашель и температура 38°C...»",
        "Пример: «Сильная боль внизу живота справа, тошнота и дважды была рвота...»",
        "Пример: «Заложенность носа, чихание по утрам, в анамнезе легкая астма...»",
        "Пример: «Головокружение при подъеме с постели и шум в ушах...»"
    ]
};

window.PharmasisI18n = {
    placeholderExamples: PHARMASIS_PLACEHOLDER_EXAMPLES,
    languages: PHARMASIS_LANGUAGES,
    translations: PHARMASIS_TRANSLATIONS,
    humanizer: PHARMASIS_DRUG_HUMANIZER,
    currentLang: 'en',
    isChanging: false,

    init() {
        const urlParams = new URLSearchParams(window.location.search);
        const urlLang = urlParams.get('lang');
        const saved = localStorage.getItem('pharmasis_lang');
        const cookieMatch = document.cookie.match(/(?:^|;\s*)pharmasis_lang=([^;]+)/);
        const cookieLang = cookieMatch ? cookieMatch[1] : null;
        const validCodes = PHARMASIS_LANGUAGES.map(l => l.code);
        
        if (urlLang && validCodes.includes(urlLang.toLowerCase())) {
            this.currentLang = urlLang.toLowerCase();
            localStorage.setItem('pharmasis_lang', this.currentLang);
            document.cookie = 'pharmasis_lang=' + this.currentLang + ';path=/;max-age=31536000';
        } else if (saved && validCodes.includes(saved)) {
            this.currentLang = saved;
        } else if (cookieLang && validCodes.includes(cookieLang)) {
            this.currentLang = cookieLang;
        } else {
            // Default directly to the user device's language if matching
            const browserLang = (navigator.language || navigator.userLanguage || '').slice(0, 2).toLowerCase();
            if (validCodes.includes(browserLang)) {
                this.currentLang = browserLang;
            } else {
                this.currentLang = 'en';
            }
        }

        this.applyLanguage(this.currentLang, false);
    },

    getLanguage() {
        return this.currentLang;
    },

    getLangMeta(code = this.currentLang) {
        return PHARMASIS_LANGUAGES.find(l => l.code === code) || PHARMASIS_LANGUAGES[0];
    },

    t(key, fallback = '') {
        const dict = PHARMASIS_TRANSLATIONS[this.currentLang] || PHARMASIS_TRANSLATIONS['en'];
        return dict[key] || PHARMASIS_TRANSLATIONS['en'][key] || fallback || key;
    },

    humanizeDrug(drug, lang = this.currentLang) {
        // Localize interface/class terminology only. Do not replace medicine-specific
        // source text with a guessed class profile and label it translated evidence.
        const dict = PHARMASIS_TRANSLATIONS[lang] || PHARMASIS_TRANSLATIONS.en;
        const absent = dict.med_repo_no_reference || PHARMASIS_TRANSLATIONS.en.med_repo_no_reference;
        const rawClass = String(drug.class || drug.drug_class || '');
        const classMap = PHARMASIS_DRUG_HUMANIZER.classTranslations[rawClass];
        return {
            ...drug,
            displayClass: classMap?.[lang] || rawClass || absent,
            displayGeneric: drug.generic || drug.generic_name || absent,
            displayUses: drug.uses || absent,
            displaySideEffects: drug.side_effects || absent,
            displayWarnings: drug.warnings || absent,
            displayDosage: drug.dosage || absent,
            displayInteractions: drug.interactions || absent,
            contextLang: lang,
            sourceTextNotLocalized: lang !== 'en' && !!(drug.uses || drug.side_effects || drug.warnings),
        };
    },

    setLanguage(targetCode) {
        if (this.currentLang === targetCode || this.isChanging) return;
        const validCodes = PHARMASIS_LANGUAGES.map(l => l.code);
        if (!validCodes.includes(targetCode)) return;

        const fromLang = this.getLangMeta(this.currentLang);
        const toLang = this.getLangMeta(targetCode);

        this.isChanging = true;
        this.showPreloader(fromLang, toLang, () => {
            this.currentLang = targetCode;
            localStorage.setItem('pharmasis_lang', targetCode);
            document.cookie = 'pharmasis_lang=' + targetCode + ';path=/;max-age=31536000';
            this.applyLanguage(targetCode, true);
            this.isChanging = false;
        });
    },

    applyLanguage(langCode, isInteractive = false) {
        const dict = PHARMASIS_TRANSLATIONS[langCode] || PHARMASIS_TRANSLATIONS['en'];
        const meta = this.getLangMeta(langCode);

        document.documentElement.lang = langCode;
        if (meta.dir === 'rtl') {
            document.documentElement.setAttribute('dir', 'rtl');
        } else {
            document.documentElement.removeAttribute('dir');
        }

        document.querySelectorAll('[data-i18n]').forEach(el => {
            const key = el.getAttribute('data-i18n');
            const value = dict[key] || PHARMASIS_TRANSLATIONS.en[key];
            if (value) el.innerHTML = value;
        });

        document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
            const key = el.getAttribute('data-i18n-placeholder');
            const value = dict[key] || PHARMASIS_TRANSLATIONS.en[key];
            if (value) el.setAttribute('placeholder', value);
        });

        document.querySelectorAll('[data-i18n-title]').forEach(el => {
            const key = el.getAttribute('data-i18n-title');
            const value = dict[key] || PHARMASIS_TRANSLATIONS.en[key];
            if (value) el.setAttribute('title', value);
        });

        document.querySelectorAll('[data-i18n-aria]').forEach(el => {
            const key = el.getAttribute('data-i18n-aria');
            const value = dict[key] || PHARMASIS_TRANSLATIONS.en[key];
            if (value) el.setAttribute('aria-label', value);
        });

        window.dispatchEvent(new CustomEvent('pharmasis:languageChanged', {
            detail: { lang: langCode, meta, isInteractive }
        }));
    },

    /**
     * Minimalist iOS-style Frosted Glass Preloader (~150ms duration)
     */
    showPreloader(fromLang, toLang, onComplete) {
        const overlay = document.getElementById('pharmasis-lang-preloader');
        if (!overlay) {
            if (onComplete) onComplete();
            return;
        }

        const textEl = document.getElementById('pharmasis-preloader-text');
        if (textEl) {
            const targetCode = (toLang && toLang.code) ? toLang.code : (typeof toLang === 'string' ? toLang : 'en');
            const dict = PHARMASIS_TRANSLATIONS[targetCode] || PHARMASIS_TRANSLATIONS['en'];
            textEl.textContent = dict.preloader_loading_text || 'Changing language...';
        }

        overlay.classList.remove('hidden');
        overlay.style.opacity = '0';
        overlay.style.pointerEvents = 'auto';

        requestAnimationFrame(() => {
            overlay.style.transition = 'opacity 120ms ease-out';
            overlay.style.opacity = '1';
        });

        setTimeout(() => {
            if (onComplete) onComplete();

            setTimeout(() => {
                overlay.style.transition = 'opacity 150ms ease';
                overlay.style.opacity = '0';

                setTimeout(() => {
                    overlay.classList.add('hidden');
                    overlay.style.pointerEvents = 'none';
                }, 150);
            }, 30);
        }, 120);
    },

    getExamples(lang = this.currentLang) {
        return PHARMASIS_PLACEHOLDER_EXAMPLES[lang] || PHARMASIS_PLACEHOLDER_EXAMPLES['en'] || [];
    }
};

// Initialize immediately so Alpine.js and inline scripts have instant access
window.PharmasisI18n.init();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => window.PharmasisI18n.applyLanguage(window.PharmasisI18n.getLanguage(), false));
}
</script>
