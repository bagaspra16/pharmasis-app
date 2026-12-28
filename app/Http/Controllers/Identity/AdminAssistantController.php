<?php

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Models\AdminAiConversationTurn;
use App\Services\Billing\UsageGuardService;
use App\Services\GroqService;
use App\Services\Identity\AdminOverviewService;
use App\Services\Identity\AuditLogger;
use App\Support\RequestBudget;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class AdminAssistantController extends Controller
{
    public function __construct(private AdminOverviewService $overview, private GroqService $groq, private AuditLogger $audit) {}

    public function history(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(),403);
        $data=$request->validate(['before'=>['nullable','integer','min:1']]);
        $query=AdminAiConversationTurn::where('owner_user_id',$request->user()->id)
            ->where('scope',AdminAiConversationTurn::SCOPE)->orderByDesc('id');
        if(!empty($data['before']))$query->where('id','<',$data['before']);
        $rows=$query->limit(41)->get();
        $hasMore=$rows->count()>40;
        $page=$rows->take(40);
        $messages=$page->reverse()->values()->map(function(AdminAiConversationTurn $turn){
            return array_merge($this->formatted($turn->answer,$turn->locale,null),[
                'id'=>$turn->id,'question'=>$turn->question,'created_at'=>$turn->created_at?->toIso8601String(),
            ]);
        });
        return response()->json(['success'=>true,'turns'=>$messages,'next_before'=>$hasMore?$page->last()->id:null])
            ->header('Cache-Control','private, no-store');
    }

    public function clearHistory(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(),403);
        $request->validate(['confirm'=>['required','accepted']]);
        AdminAiConversationTurn::where('owner_user_id',$request->user()->id)
            ->where('scope',AdminAiConversationTurn::SCOPE)->delete();
        $this->audit->record('ops.admin_assistant_history_cleared',$request->user(),null,'allowed','admin_assistant');
        return response()->json(['success'=>true])->header('Cache-Control','private, no-store');
    }

    private function storeTurn(Request $request, string $question, string $answer, string $locale, string $source, ?array $usage): array
    {
        $turn=AdminAiConversationTurn::create([
            'owner_user_id'=>$request->user()->id,'scope'=>AdminAiConversationTurn::SCOPE,
            'question'=>$question,'answer'=>$answer,'locale'=>$locale,'source'=>$source,'created_at'=>now(),
        ]);
        return array_merge($this->formatted($answer,$locale,$usage),['id'=>$turn->id,'created_at'=>$turn->created_at->toIso8601String()]);
    }

    public function transcribe(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(),403);
        $request->validate([
            'context'=>['required','in:admin_operations'],
            'consent'=>['required','accepted'],
            'audio'=>['required','file','mimes:webm,ogg,mp4,wav,m4a,mp3','max:3072'],
        ]);
        try {
            $file=$request->file('audio');
            $mime=match($file->getMimeType()) {
                'video/webm'=>'audio/webm','video/mp4'=>'audio/mp4',
                'application/ogg'=>'audio/ogg','audio/x-wav','audio/vnd.wave'=>'audio/wav',
                default=>$file->getMimeType() ?: 'audio/webm',
            };
            // Explicit consent covers dictation of aggregate operational questions only.
            // Do not store audio or transcript, call clinical processing, or submit chat automatically.
            $transcript=RequestBudget::within(20,2,fn()=>$this->groq->transcribe($file->getPathname(),$mime));
            $text=trim((string)$transcript);
            if($text==='')throw new \RuntimeException('Empty transcription');
            $this->audit->record('ops.admin_assistant_transcribed',$request->user(),null,'allowed','admin_assistant');
            app(UsageGuardService::class)->recordEvent($request->user(),'mediops_transcribe','bypassed_admin',0,'groq','whisper-large-v3-turbo');
            return response()->json(['success'=>true,'text'=>mb_substr($text,0,600),'review_required'=>true])->header('Cache-Control','private, no-store');
        } catch(Throwable $exception) {
            $this->audit->record('ops.admin_assistant_transcription_unavailable',$request->user(),null,'failed','admin_assistant');
            return response()->json(['success'=>false,'code'=>'unavailable'],503)->header('Cache-Control','private, no-store');
        }
    }

    public function ask(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        $data = $request->validate(['message'=>['required','string','max:600'],'context'=>['required','in:admin_operations']]);
        $question = trim($data['message']);
        // The administrator authorized aggregate operational questions only. Block recognizable
        // identifiers, credentials, case details, and non-operational inputs before provider use.
        if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}|(?:https?:\/\/|www\.)|\b(?:\d[ -]?){10,}\b|\b(?:bearer|api[_ -]?key|client[_ -]?secret|password|kata sandi)\s*[:=]\s*\S+|\b(?:diagnos[ie]|gejala|symptoms?|dosis|medical record|rekam medis|patient name|nama pasien|NIK|STR number|nomor STR|nomor SIP)\b/iu', $question)) {
            return response()->json(['code'=>'private_input','message'=>__('auth_ui.admin_ai_private_input')],422);
        }
        // Map the question locally to a constrained operational intent. The provider
        // never receives the raw free-text input, even when a name or identifier
        // slips through the obvious-pattern checks above.
        $intents = [
            'verification' => ['verifikasi','verification','clinic','klinisi','credential','kredensial','review','antrean','queue','expired','expire','kedaluwarsa','確認','审核','التحقق','검증','verific','überprüf','провер'],
            'audit' => ['audit','denied','failed','ditolak','gagal','security','keamanan','suspicious','監査','审计','التدقيق','감사','prüfaktiv','аудит'],
            'users' => ['akun','user','account','pengguna','registr','email','active','aktif','role','アカウント','账户','الحساب','계정','utilisateur','benutzer','аккаунт'],
            'priorities' => ['prioritas','urgent','priority','attention','perhatian','mendesak','tindak lanjut','action','recommend','rekomendasi','優先','优先','الأولو','우선','priorit','приоритет'],
            'settings' => ['pengaturan','setting','password','kata sandi','sesi','session','bahasa','language','oauth','google','mfa','multifaktor','設定','设置','الإعدادات','설정','paramètre','einstellung','настрой','configur'],
            'system' => ['sistem','system','pharmasis','fitur','feature','kapabilitas','capabilit','akses','access','peran','role','permission','kuota','quota','token','billing','langganan','subscription','patient','pasien','doctor','dokter'],
            'overview' => ['dashboard','ringkas','overview','summary','summar','operasional','operation','analitik','analytic','概要','概览','الإدارة','개요','resumen','übersicht','обзор'],
        ];
        $matched = [];
        $queryLower = mb_strtolower($question);
        foreach ($intents as $intent => $words) {
            foreach ($words as $word) {
                if (str_contains($queryLower, $word)) { $matched[]=$intent; break; }
            }
        }
        if (!$matched) {
            return response()->json(['code'=>'out_of_scope','message'=>__('auth_ui.admin_ai_scope_error')],422);
        }
        $locale = app()->getLocale();
        // Detect clear Indonesian/English phrasing without transmitting the original question.
        if (preg_match('/\b(?:apa|bagaimana|kenapa|mengapa|tolong|berapa|saya|kamu|untuk|yang|dan|bisa|pengguna|klinisi|verifikasi|pengaturan|akun|antrean|ringkas|jelaskan|prioritas|perhatian)\b/iu', $question)) {
            $locale = 'id';
        } elseif (preg_match('/\b(?:how|what|why|where|please|show|explain|summarize|review|which|should|can|the|and)\b/iu', $question)) {
            $locale = 'en';
        }
        $languages = ['id'=>'Bahasa Indonesia','en'=>'English','ja'=>'Japanese','es'=>'Spanish','zh'=>'Simplified Chinese','ar'=>'Arabic','fr'=>'French','de'=>'German','ko'=>'Korean','pt'=>'Portuguese','ru'=>'Russian'];
        $language = $languages[$locale] ?? 'English';
        $workflow = preg_match('/\b(?:cara|bagaimana|how|where|di mana|langkah|tutorial|panduan|fitur|capabilit\w*|kapabilitas)\b/iu', $question);
        // Detailed internal product knowledge stays local. Do not include it in provider context.
        if ($workflow && in_array($locale,['id','en'],true)) {
            $guide=$this->localGuide($matched,$locale);
            if ($guide !== '') {
                $this->audit->record('ops.admin_assistant_used',$request->user(),null,'allowed','admin_assistant',null,['usage'=>null,'quota_exempt'=>true,'source'=>'local_guide']);
                return response()->json($this->storeTurn($request,$question,$guide,$locale,'local_guide',null))->header('Cache-Control','private, no-store');
            }
        }
        $canonicalRequest = 'Analyze these requested administrative topics: '.implode(', ', $matched).'. Summarize relevant verified aggregate counts, urgent operational review items, and non-destructive next steps.';
        try {
            // Explicit allowlist: counts and dated aggregates only. Do not forward event records,
            // identities, user-entered medical information, or model-visible account identifiers.
            $raw = $this->overview->snapshot();
            $snapshot = array_intersect_key($raw, array_flip([
                'total','active','suspended','verified','pending','roles','registrations',
                'email_verification','queue_aging','priorities','verification_counts','audit_daily','audit_outcomes','updated_at'
            ]));
            $system = "You are the read-only Pharmasis Admin Assistant. The authenticated role is Super Admin, scope is admin_operations. Reply entirely in {$language} (locale {$locale}); do not switch languages. Use only the aggregate operational snapshot and report the timestamp. Summarize priorities regarding backlog, reviews, credential expiry and account/audit counts. Denied/failed activity indicates review, not proof of a security incident. Never disclose identities or secrets, diagnose, discuss patient records, approve, suspend, edit or claim to execute any action. Use concise paragraphs, meaningful Markdown **bold**, short headings and bullet or numbered lists when useful. Never use raw HTML, emojis, tables, links or decorative symbols. State that unavailable data is not known. Aggregates: ".json_encode($snapshot, JSON_UNESCAPED_UNICODE);
            $result = RequestBudget::within(20,2,fn()=> $this->groq->chatWithUsage(
                (string)config('services.groq.model','openai/gpt-oss-120b'),
                [['role'=>'system','content'=>$system],['role'=>'user','content'=>$canonicalRequest]],
                ['temperature'=>0.2,'max_tokens'=>950,'reasoning_effort'=>'low']
            ));
            if (!is_string($result['content']) || trim($result['content'])==='') throw new \RuntimeException('Empty answer');
            $usage = $result['usage'];
            $this->audit->record('ops.admin_assistant_used',$request->user(),null,'allowed','admin_assistant',null,[
                'usage' => $usage, 'quota_exempt'=>true,
            ]);
            app(UsageGuardService::class)->recordEvent(
                $request->user(),
                'mediops_assistant',
                'bypassed_admin',
                0,
                'groq',
                (string)config('services.groq.model','openai/gpt-oss-120b'),
                is_array($usage) ? $usage : null
            );
            return response()->json($this->storeTurn($request,$question,mb_substr($result['content'],0,6000),$locale,'groq', $usage))
                ->header('Cache-Control','private, no-store');
        } catch (Throwable $exception) {
            $this->audit->record('ops.admin_assistant_unavailable',$request->user(),null,'failed','admin_assistant');
            return response()->json(['code'=>'unavailable','message'=>__('auth_ui.admin_ai_unavailable')],503)
                ->header('Cache-Control','private, no-store');
        }
    }

    private function formatted(string $answer, string $locale, ?array $usage): array
    {
        return ['success'=>true,'answer'=>$answer,
            'answer_html'=>Str::markdown($answer,['html_input'=>'strip','allow_unsafe_links'=>false,'max_nesting_level'=>12]),
            'language'=>$locale,'usage'=>$usage];
    }

    /** Local, verified product guide. Never transmitted to external AI. */
    private function localGuide(array $topics, string $locale): string
    {
        $guides = $locale === 'id' ? [
            'verification'=>"## Verifikasi klinisi\n1. Buka **Verifikasi klinisi** dan filter pengajuan yang menunggu atau memerlukan informasi.\n2. Tinjau identitas, lisensi profesi, dan validitas registrasi/izin praktik melalui sumber resmi wilayahnya. Unggahan dokumen saja tidak cukup.\n3. Berikan keputusan manusia beserta alasan dan konfirmasi keamanan. Akses klinisi hanya aktif setelah verifikasi sah.\n4. Gunakan tab **Audit** untuk meninjau aktivitas; indikator antrean dan masa berlaku membantu memprioritaskan pemeriksaan.",
            'users'=>"## Pengelolaan pengguna\n1. Buka **Pengguna**, cari akun, lalu filter peran atau status.\n2. Periksa status akun dan verifikasi klinisi.\n3. Untuk menangguhkan atau mengaktifkan kembali akun yang memenuhi syarat, masukkan alasan dan konfirmasi identitas admin. Akun Super Admin tidak dapat diubah melalui tindakan biasa.",
            'audit'=>"## Aktivitas dan audit\nBuka **Verifikasi klinisi → Audit** untuk melihat kategori aktivitas. Grafik tujuh hari menunjukkan tren, sedangkan aksi gagal atau ditolak dalam 24 jam adalah sinyal untuk diperiksa, bukan bukti insiden keamanan.",
            'settings'=>"## Pengaturan dan keamanan\n- Ubah bahasa melalui **Pengaturan → Preferensi**; perubahan tersimpan otomatis.\n- Perubahan kata sandi dan pencabutan sesi lain memerlukan kata sandi saat ini.\n- Penautan Google untuk admin dinonaktifkan. MFA belum tersedia; gunakan kredensial unik dan jangan bagikan akses.",
            'system'=>"## Kapabilitas Super Admin\n- **Ringkasan:** angka pengguna, verifikasi, dan aktivitas operasional dari data nyata.\n- **Pengguna:** kelola status akun dengan alasan dan konfirmasi keamanan.\n- **Verifikasi klinisi:** tinjau kredensial dan ambil keputusan secara manual.\n- **Pengaturan:** preferensi, keamanan akun, dan sesi.\nPasien hanya melihat perspektif pasien. Klinisi terverifikasi dan Super Admin dapat melihat dua perspektif; ini bukan izin membaca sembarang rekam medis. Asisten hanya memberikan panduan. Billing dan metrik kuota global belum terintegrasi.",
            'overview'=>"## Dashboard manajemen\nRingkasan diperbarui berkala dari server tanpa reload. Gunakan grafik akun baru dan audit tujuh hari, distribusi peran, status verifikasi email, progres dan umur antrean, serta prioritas kedaluwarsa. Umur antrean dihitung sejak pembaruan terakhir."
        ] : [
            'verification'=>"## Clinician verification\n1. Open **Clinician verification** and filter pending or information-required applications.\n2. Check identity, professional registration and practice authorization through official jurisdictional sources; uploaded credentials alone are not sufficient.\n3. Record a human decision and reason, with security confirmation.\n4. Review activity in the **Audit** tab.",
            'users'=>"## User management\n1. Open **Users**. Search and filter by role or status.\n2. Review account and clinician verification status.\n3. Suspend or reactivate eligible accounts only with a documented reason and reauthentication. Super Admin accounts are excluded from ordinary changes.",
            'audit'=>"## Audit\nOpen **Clinician verification → Audit**. Review activity categories and trend; denied or failed requests are signals for review, not proof of an incident.",
            'settings'=>"## Account security\nUse **Settings** for language, password changes, and revoking other sessions. Password and session controls require your current password. Admin Google linking is disabled; MFA is not implemented.",
            'system'=>"## Super Admin capabilities\n**Overview** summarizes real operational metrics. **Users** manages eligible account status. **Clinician verification** supports human credential decisions. **Settings** manages your account and sessions. Patients have patient-only perspectives; verified clinicians and Super Admins may use both, without granting arbitrary access to patient records. Billing and global quota metrics are not integrated.",
            'overview'=>"## Management overview\nThe dashboard refreshes server aggregates periodically: seven-day registrations and audits, roles, email coverage, verification pipeline, queue age and upcoming credential expiry. Queue age is measured since the last update."
        ];
        // Guide by the specific matching topic, not an exhaustive disclosure.
        $specific=array_values(array_intersect($topics,['verification','users','audit','settings','overview','system']));
        return implode("\n\n",array_map(fn($topic)=>$guides[$topic],array_slice($specific,0,2)));
    }
}
