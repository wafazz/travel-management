<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PackageController extends Controller
{
    // Whitelisted, per-type detail fields (column => validation rule).
    private array $detailFields = [
        'umrah' => [
            'departure_date' => 'nullable|date',
            'return_date' => 'nullable|date',
            'airline' => 'nullable|string|max:255',
            'hotel_makkah' => 'nullable|string|max:255',
            'hotel_madinah' => 'nullable|string|max:255',
            'nights' => 'nullable|integer|min:0',
        ],
        'flight' => [
            'origin' => 'nullable|string|max:255',
            'destination' => 'nullable|string|max:255',
            'airline' => 'nullable|string|max:255',
            'depart_at' => 'nullable|date',
            'return_at' => 'nullable|date',
            'baggage_kg' => 'nullable|integer|min:0',
        ],
        'hotel' => [
            'hotel_name' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'check_in' => 'nullable|date',
            'check_out' => 'nullable|date',
            'room_type' => 'nullable|string|max:255',
            'star_rating' => 'nullable|integer|min:1|max:5',
        ],
        'tour' => [
            'destination' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'duration_days' => 'nullable|integer|min:0',
            'itinerary' => 'nullable|string',
        ],
    ];

    public function index()
    {
        $packages = Package::latest()->get();

        return view('admin.packages.index', compact('packages'));
    }

    public function create()
    {
        $package = new Package(['type' => 'umrah', 'is_active' => true]);

        return view('admin.packages.form', [
            'package' => $package,
            'detailFields' => $this->detailFields,
            'details' => [],
        ]);
    }

    public function store(Request $request)
    {
        $type = $request->input('type');
        $data = $this->validatePackage($request, $type);

        $package = new Package($data['base']);
        if ($request->hasFile('image')) {
            $package->image = $request->file('image')->store('packages', 'public');
        }
        $package->save();

        $this->saveDetails($package, $type, $data['details']);

        return redirect()->route('admin.packages.index')->with('status', 'Package created.');
    }

    public function edit(Package $package)
    {
        return view('admin.packages.form', [
            'package' => $package,
            'detailFields' => $this->detailFields,
            'details' => optional($package->details())->toArray() ?? [],
        ]);
    }

    public function update(Request $request, Package $package)
    {
        // Type is immutable after creation to keep the detail row consistent.
        $type = $package->type;
        $data = $this->validatePackage($request, $type, $package->id);

        $package->fill($data['base']);
        if ($request->hasFile('image')) {
            if ($package->image) {
                Storage::disk('public')->delete($package->image);
            }
            $package->image = $request->file('image')->store('packages', 'public');
        }
        $package->save();

        $this->saveDetails($package, $type, $data['details']);

        return redirect()->route('admin.packages.index')->with('status', 'Package updated.');
    }

    public function destroy(Package $package)
    {
        if ($package->image) {
            Storage::disk('public')->delete($package->image);
        }
        $package->delete(); // cascades detail row

        return back()->with('status', 'Package deleted.');
    }

    private function validatePackage(Request $request, string $type, ?int $ignoreId = null): array
    {
        $base = $request->validate([
            'type' => 'required|in:'.implode(',', Package::TYPES),
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'commission_override_pct' => 'nullable|numeric|min:0|max:100',
            'is_active' => 'nullable|boolean',
            'image' => 'nullable|image|max:2048',
        ]);
        $base['is_active'] = $request->boolean('is_active');
        unset($base['image']); // handled separately

        $details = $request->validate($this->detailFields[$type] ?? []);

        return ['base' => $base, 'details' => $details];
    }

    private function saveDetails(Package $package, string $type, array $details): void
    {
        $relation = $package->$type();
        $relation->updateOrCreate(['package_id' => $package->id], $details);
    }
}
