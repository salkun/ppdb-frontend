<?php

namespace App\Http\Controllers;

use App\Models\ExamAttempt;
use App\Models\PpdbAccount;
use App\Models\PpdbRegistration;
use App\Services\GraduationService;
use App\Support\GraduationSetting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GraduationController extends Controller
{
    public function __construct(private GraduationService $graduation)
    {
    }

    public function studentIndex()
    {
        $registration = PpdbAccount::currentRegistration();
        $taken = $registration && $this->graduation->hasTakenTest($registration);

        return response()->view('ppdb.graduation', [
            'taken' => $taken,
            'releaseAt' => GraduationSetting::releaseAt(),
            'released' => GraduationSetting::isReleased(),
            'result' => $this->graduation->resultFor($registration),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function markSeen()
    {
        $registration = PpdbAccount::currentRegistration();

        if ($this->graduation->resultFor($registration) && !$registration->graduation_seen_at) {
            $registration->update(['graduation_seen_at' => now()]);
        }

        // Pop-up tidak boleh muncul lagi dari data session yang lama.
        session()->forget('graduation_popup');

        return response()->noContent();
    }

    public function adminIndex(Request $request)
    {
        $filters = [
            'test' => $request->query('test') === 'belum' ? 'belum' : 'sudah',
            'search' => trim((string) $request->query('search')),
            'major' => (string) $request->query('major'),
            'decision' => (string) $request->query('decision'),
        ];

        $query = $this->graduation->participants(
            PpdbRegistration::query()->with('account'),
            $filters['test'] === 'sudah'
        );

        if ($filters['search'] !== '') {
            $term = '%' . $filters['search'] . '%';
            $query->whereHas('account', fn ($account) => $account
                ->where('full_name', 'like', $term)
                ->orWhere('email', 'like', $term)
                ->orWhere('nik', 'like', $term));
        }
        if (array_key_exists($filters['major'], GraduationService::MAJORS)) {
            $query->where('form_data->major', $filters['major']);
        }
        if (in_array($filters['decision'], ['lulus', 'tidak_lulus'], true)) {
            $query->where('graduation_status', $filters['decision']);
        } elseif ($filters['decision'] === 'belum') {
            $query->whereNull('graduation_status');
        }

        $students = $query->orderBy(
            PpdbAccount::select('full_name')->whereColumn('ppdb_accounts.id', 'ppdb_registrations.account_id')
        )->paginate(25)->withQueryString();

        $scores = ExamAttempt::with('exam')
            ->whereIn('account_id', $students->pluck('account_id'))
            ->whereNotNull('score')
            ->get()
            ->groupBy('account_id');

        $participants = $this->graduation->participants(PpdbRegistration::query())->get();

        return view('admin.ppdb.graduation', [
            'students' => $students,
            'scores' => $scores,
            'filters' => $filters,
            'majors' => GraduationService::MAJORS,
            'setting' => GraduationSetting::get(),
            'releaseAt' => GraduationSetting::releaseAt(),
            'released' => GraduationSetting::isReleased(),
            'stats' => [
                'participants' => $participants->count(),
                'undecided' => $participants->whereNull('graduation_status')->count(),
                'failed' => $participants->where('graduation_status', 'tidak_lulus')->count(),
                'placements' => $participants->where('graduation_status', 'lulus')->countBy('graduation_major'),
            ],
        ]);
    }

    public function saveSchedule(Request $request)
    {
        $data = $request->validate(['release_at' => ['required', 'date']], [
            'release_at.required' => 'Tanggal dan jam pengumuman wajib diisi.',
        ]);

        GraduationSetting::save(['release_at' => \Carbon\Carbon::parse($data['release_at'])->format('Y-m-d H:i')]);

        return back()->with('success', 'Jadwal pengumuman kelulusan disimpan.');
    }

    public function cancelSchedule()
    {
        GraduationSetting::save(['release_at' => null]);

        return back()->with('success', 'Jadwal dibatalkan. Hasil kelulusan disembunyikan dari siswa.');
    }

    public function saveMessages(Request $request)
    {
        $data = $request->validate([
            'message_sesuai' => ['nullable', 'string', 'max:2000'],
            'message_alih' => ['nullable', 'string', 'max:2000'],
            'message_tidak' => ['nullable', 'string', 'max:2000'],
        ]);

        GraduationSetting::save(array_map(fn ($message) => trim((string) $message), $data));

        return back()->with('success', 'Pesan pengumuman disimpan.');
    }

    public function saveDecisions(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:save,pass_chosen'],
            'items' => ['required', 'array'],
            'items.*.status' => ['nullable', 'in:lulus,tidak_lulus'],
            'items.*.major' => ['nullable', Rule::in(array_keys(GraduationService::MAJORS))],
            'items.*.note' => ['nullable', 'string', 'max:500'],
            'selected' => ['required_if:action,pass_chosen', 'array'],
        ], [
            'selected.required_if' => 'Centang minimal satu siswa.',
        ]);

        $bulk = $data['action'] === 'pass_chosen';
        $ids = $bulk ? $data['selected'] : array_keys($data['items']);
        $by = session('admin_user.username') ?? 'Admin';
        $changed = 0;
        $skipped = [];

        foreach ($this->graduation->participants(PpdbRegistration::query()->with('account'))->whereIn('id', $ids)->get() as $registration) {
            $item = $data['items'][$registration->id] ?? [];
            $status = $bulk ? 'lulus' : ($item['status'] ?? null);
            $major = $bulk ? $registration->major : ($item['major'] ?? null);

            if ($status === 'lulus' && !array_key_exists((string) $major, GraduationService::MAJORS)) {
                $skipped[] = $registration->account?->full_name ?? $registration->id;
                continue;
            }

            $changed += (int) $this->graduation->decide($registration, $status, $major, $item['note'] ?? null, $by);
        }

        $response = back()->with('success', "{$changed} keputusan diperbarui.");

        return $skipped
            ? $response->with('error', 'Jurusan penempatan belum dipilih, tidak disimpan: ' . implode(', ', $skipped))
            : $response;
    }

    public function setTestOverride(Request $request, PpdbRegistration $registration)
    {
        $taken = $request->boolean('taken');
        $registration->update(['graduation_test_override' => $taken]);

        if (!$taken && !$this->graduation->hasTakenTest($registration)) {
            $this->graduation->decide($registration, null, null, null, 'Admin');
        }

        return back()->with('success', $taken ? 'Siswa ditandai sudah mengikuti tes.' : 'Tanda ikut tes susulan dibatalkan.');
    }

    public function preview(PpdbRegistration $registration)
    {
        abort_unless($registration->graduation_status, 404);

        return view('admin.ppdb.graduation-preview', ['result' => $this->graduation->describe($registration)]);
    }
}
