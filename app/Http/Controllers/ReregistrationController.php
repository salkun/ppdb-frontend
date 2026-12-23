<?php

namespace App\Http\Controllers;

use App\Models\PpdbRegistration;
use App\Services\GraduationService;
use App\Support\Reregistration;
use App\Support\SchoolName;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReregistrationController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $request)
    {
        $filters = [
            'search' => trim((string) $request->query('search')),
            'major' => (string) $request->query('major'),
            'status' => (string) $request->query('status'),
            'missing' => (string) $request->query('missing'),
        ];

        // Ratusan baris: cukup disaring di PHP, sekaligus dipakai untuk ringkasan dan grafik.
        $passed = PpdbRegistration::with('account')
            ->where('graduation_status', 'lulus')
            ->get()
            ->map(fn (PpdbRegistration $registration) => $this->row($registration))
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $rows = $passed->filter(fn (array $row) => $this->matches($row, $filters))->values();
        $page = max(1, min((int) $request->query('page', 1), (int) ceil($rows->count() / self::PER_PAGE)));
        $students = new LengthAwarePaginator(
            $rows->forPage($page, self::PER_PAGE)->values(),
            $rows->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $registered = $passed->where('status', '!=', 'belum')->values();

        return view('admin.ppdb.daftar-ulang', [
            'students' => $students,
            'filters' => $filters,
            'majors' => GraduationService::MAJORS,
            'documents' => Reregistration::DOCUMENTS,
            'statuses' => Reregistration::STATUSES,
            'stats' => [
                'passed' => $passed->count(),
                'registered' => $registered->count(),
                'complete' => $passed->where('status', 'lengkap')->count(),
                'incomplete' => $passed->where('status', 'kurang')->count(),
            ],
            'charts' => ['lulus' => $this->charts($passed), 'registrasi' => $this->charts($registered)],
        ]);
    }

    /**
     * Hanya ceklis yang diubah di halaman ini yang disimpan (dibandingkan dengan
     * keadaan saat halaman dibuka), supaya tidak menimpa ceklis admin lain.
     */
    public function save(Request $request)
    {
        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.was' => ['nullable', 'string', 'max:200'],
            'items.*.checks' => ['nullable', 'array'],
        ]);

        $by = session('admin_user.username') ?? 'Admin';
        $keys = Reregistration::keys();

        $changed = DB::transaction(function () use ($data, $by, $keys) {
            $changed = 0;
            $registrations = PpdbRegistration::where('graduation_status', 'lulus')
                ->whereIn('id', array_keys($data['items']))
                ->lockForUpdate()
                ->get();

            foreach ($registrations as $registration) {
                $item = $data['items'][$registration->id];
                $was = array_intersect($keys, explode(',', (string) ($item['was'] ?? '')));
                $now = array_intersect($keys, array_keys($item['checks'] ?? []));
                $checks = $registration->reregistration ?? [];
                $before = $checks;

                foreach (array_diff($now, $was) as $key) {
                    $checks[$key] ??= ['at' => now()->format('Y-m-d H:i'), 'by' => $by];
                }
                foreach (array_diff($was, $now) as $key) {
                    unset($checks[$key]);
                }

                if ($checks !== $before) {
                    $registration->update(['reregistration' => $checks ?: null]);
                    $changed++;
                }
            }

            return $changed;
        });

        return back()->with('success', "Ceklis {$changed} siswa diperbarui.");
    }

    private function row(PpdbRegistration $registration): array
    {
        $form = is_array($registration->form_data) ? $registration->form_data : [];
        $checks = $registration->reregistration ?? [];
        $gender = strtolower(trim((string) ($form['identity']['gender'] ?? $form['gender'] ?? '')));

        return [
            'registration' => $registration,
            'name' => $registration->account?->full_name ?? $form['full_name'] ?? 'Calon Siswa',
            'nik' => (string) ($registration->account?->nik ?? $form['nik'] ?? ''),
            'school' => SchoolName::normalize($form['school_origin'] ?? null),
            'major' => $registration->graduation_major,
            'gender' => match (true) {
                in_array($gender, ['laki-laki', 'l', 'pria', 'male'], true) => 'Laki-laki',
                in_array($gender, ['perempuan', 'p', 'wanita', 'female'], true) => 'Perempuan',
                default => 'Belum diisi',
            },
            'checks' => $checks,
            'status' => Reregistration::status($checks),
        ];
    }

    private function matches(array $row, array $filters): bool
    {
        if ($filters['search'] !== ''
            && mb_stripos($row['name'] . ' ' . $row['nik'] . ' ' . $row['school'], $filters['search']) === false) {
            return false;
        }
        if (isset(GraduationService::MAJORS[$filters['major']]) && $row['major'] !== $filters['major']) {
            return false;
        }
        if (isset(Reregistration::STATUSES[$filters['status']]) && $row['status'] !== $filters['status']) {
            return false;
        }

        return !isset(Reregistration::DOCUMENTS[$filters['missing']]) || !isset($row['checks'][$filters['missing']]);
    }

    /** Setiap grafik: daftar pasangan [label, jumlah]. */
    private function charts(Collection $rows): array
    {
        $pairs = fn (Collection $counts) => $counts->map(fn ($total, $label) => [(string) $label, $total])->values()->all();

        $byMajor = $rows->countBy(fn ($row) => (string) $row['major']);
        $byGender = $rows->countBy('gender');
        $schools = $rows->countBy(fn ($row) => $row['school'] ?? 'Belum diisi')->sortDesc();

        return [
            'major' => $pairs(collect(GraduationService::MAJORS)
                ->mapWithKeys(fn ($label, $key) => [$label => $byMajor[$key] ?? 0])),
            'gender' => $pairs(collect(['Laki-laki', 'Perempuan', 'Belum diisi'])
                ->mapWithKeys(fn ($label) => [$label => $byGender[$label] ?? 0])
                ->filter(fn ($total, $label) => $total > 0 || $label !== 'Belum diisi')),
            'school' => $pairs($schools),
        ];
    }
}
