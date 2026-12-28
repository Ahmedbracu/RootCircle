<?php

namespace App\Http\Controllers;

use App\Models\HealthCase;
use App\Models\Plant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class HealthCaseController extends Controller
{
    /**
     * Browse community plant health cases with status filters and search.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all'); // all | open | resolved | mine
        $query  = trim((string) $request->query('q', ''));

        $cases = HealthCase::with(['user', 'plant', 'updates'])
            ->withCount(['updates', 'replies'])
            ->when($status === 'open', fn ($q) => $q->where('status', 'open'))
            ->when($status === 'resolved', fn ($q) => $q->where('status', 'resolved'))
            ->when($status === 'mine', fn ($q) => $q->where('user_id', Auth::id()))
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('title', 'like', "%{$query}%")
                        ->orWhere('symptoms', 'like', "%{$query}%");
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $counts = [
            'all'      => HealthCase::count(),
            'open'     => HealthCase::where('status', 'open')->count(),
            'resolved' => HealthCase::where('status', 'resolved')->count(),
            'mine'     => HealthCase::where('user_id', Auth::id())->count(),
        ];

        return view('health-cases.index', compact('cases', 'status', 'query', 'counts'));
    }

    /**
     * Show form to report a new plant health case.
     */
    public function create(Request $request): View
    {
        $plants = Auth::user()->plants()->orderBy('name')->get();
        $selectedPlantId = $request->query('plant_id');

        if ($selectedPlantId && !$plants->contains('id', (int) $selectedPlantId)) {
            $selectedPlantId = null;
        }

        return view('health-cases.create', compact('plants', 'selectedPlantId'));
    }

    /**
     * Store a newly reported health case (and optional initial update photo/note).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'plant_id'    => ['nullable', 'integer', 'exists:plants,id'],
            'symptoms'    => ['required', 'string', 'max:3000'],
            'photo'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'update_note' => ['nullable', 'string', 'max:2000'],
        ]);

        if (!empty($validated['plant_id'])) {
            $plant = Plant::findOrFail($validated['plant_id']);
            if ($plant->user_id !== Auth::id()) {
                abort(403);
            }
        }

        $healthCase = DB::transaction(function () use ($request, $validated): HealthCase {
            $case = HealthCase::create([
                'user_id'  => Auth::id(),
                'plant_id' => $validated['plant_id'] ?? null,
                'title'    => $validated['title'],
                'symptoms' => $validated['symptoms'],
                'status'   => 'open',
            ]);

            if ($request->hasFile('photo') || !empty($validated['update_note'])) {
                $photoUrl = null;
                if ($request->hasFile('photo')) {
                    $uploadDir = public_path('uploads/health_cases');
                    if (!File::isDirectory($uploadDir)) {
                        File::makeDirectory($uploadDir, 0755, true);
                    }
                    $file     = $request->file('photo');
                    $filename = uniqid('hc_', true) . '.' . $file->getClientOriginalExtension();
                    $file->move($uploadDir, $filename);
                    $photoUrl = 'uploads/health_cases/' . $filename;
                }

                $case->updates()->create([
                    'photo_url' => $photoUrl,
                    'note'      => $validated['update_note'] ?? 'Initial photo of the symptoms.',
                ]);
            }

            return $case;
        });

        return redirect()->route('health-cases.show', $healthCase)
            ->with('success', 'Health case reported! The community can now share advice.');
    }

    /**
     * Show a health case with its progress updates and advice replies.
     */
    public function show(HealthCase $healthCase): View
    {
        $healthCase->load([
            'user.nurseryProfile',
            'plant',
            'updates' => fn ($q) => $q->latest(),
            'replies' => fn ($q) => $q->with('user.nurseryProfile')->latest(),
        ]);

        $isOwner = $healthCase->user_id === Auth::id();

        return view('health-cases.show', compact('healthCase', 'isOwner'));
    }

    /**
     * Show edit form for a health case (owner only).
     */
    public function edit(HealthCase $healthCase): View
    {
        $this->authoriseOwner($healthCase);

        $plants = Auth::user()->plants()->orderBy('name')->get();

        return view('health-cases.edit', compact('healthCase', 'plants'));
    }

    /**
     * Update a health case (owner only).
     */
    public function update(Request $request, HealthCase $healthCase): RedirectResponse
    {
        $this->authoriseOwner($healthCase);

        $validated = $request->validate([
            'title'    => ['required', 'string', 'max:255'],
            'plant_id' => ['nullable', 'integer', 'exists:plants,id'],
            'symptoms' => ['required', 'string', 'max:3000'],
            'status'   => ['required', 'in:open,resolved'],
        ]);

        if (!empty($validated['plant_id'])) {
            $plant = Plant::findOrFail($validated['plant_id']);
            if ($plant->user_id !== Auth::id()) {
                abort(403);
            }
        }

        $healthCase->update([
            'title'    => $validated['title'],
            'plant_id' => $validated['plant_id'] ?? null,
            'symptoms' => $validated['symptoms'],
            'status'   => $validated['status'],
        ]);

        return redirect()->route('health-cases.show', $healthCase)
            ->with('success', 'Health case updated.');
    }

    /**
     * Quickly toggle or set a health case's status (owner only).
     */
    public function updateStatus(Request $request, HealthCase $healthCase): RedirectResponse
    {
        $this->authoriseOwner($healthCase);

        $validated = $request->validate([
            'status' => ['required', 'in:open,resolved'],
        ]);

        $healthCase->update(['status' => $validated['status']]);

        $message = $validated['status'] === 'resolved'
            ? 'Health case marked as resolved!'
            : 'Health case reopened.';

        return back()->with('success', $message);
    }

    /**
     * Delete a health case and its uploaded update photos (owner or admin).
     */
    public function destroy(HealthCase $healthCase): RedirectResponse
    {
        if ($healthCase->user_id !== Auth::id() && Auth::user()->role !== 'admin') {
            abort(403);
        }

        foreach ($healthCase->updates as $update) {
            if ($update->photo_url && File::exists(public_path($update->photo_url))) {
                File::delete(public_path($update->photo_url));
            }
        }

        $healthCase->delete();

        return redirect()->route('health-cases.index')
            ->with('success', 'Health case deleted.');
    }

    private function authoriseOwner(HealthCase $healthCase): void
    {
        if ($healthCase->user_id !== Auth::id()) {
            abort(403);
        }
    }
}
