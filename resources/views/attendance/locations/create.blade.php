@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    <div class="flex items-center justify-between pb-2 border-b border-slate-200">
        <div>
            <h1 class="text-xl font-black text-slate-900 tracking-tight">Register New Location</h1>
            <p class="text-xs text-slate-500">Add an office or shop branch with GPS geofencing.</p>
        </div>
        <a href="{{ route('attendance.locations.index') }}" class="text-xs font-bold text-slate-600 hover:text-slate-900">
            ← Cancel
        </a>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-xs">
        <form method="POST" action="{{ route('attendance.locations.store') }}" class="space-y-5 text-xs">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Location Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Saparito Bandra Shop"
                           class="w-full p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Location Code <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" value="{{ old('code') }}" required placeholder="e.g. SHS-SHP-01"
                           class="w-full p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <!-- Company Mapping (Supports multi-company shared assignment e.g. Highbrow & aRIPL) -->
            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Assign Companies to this Location <span class="text-rose-500">*</span></label>
                <p class="text-[11px] text-slate-400 mb-2">Select one or more companies. For example, Highbrow Technologies and aRIPL can share the same physical Head Office.</p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    @foreach ($companies as $comp)
                        <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                            <input type="checkbox" name="company_ids[]" value="{{ $comp->id }}" class="rounded text-blue-600 focus:ring-blue-500"
                                   {{ is_array(old('company_ids')) && in_array($comp->id, old('company_ids')) ? 'checked' : '' }}>
                            <span class="font-bold text-slate-800">{{ $comp->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Street Address</label>
                    <input type="text" name="address" value="{{ old('address') }}" placeholder="Shop / Building, Road, Area"
                           class="w-full p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-800">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">City</label>
                    <input type="text" name="city" value="{{ old('city', 'Mumbai') }}" placeholder="City"
                           class="w-full p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-800">
                </div>
            </div>

            <!-- GPS Geofence Coordinates -->
            <div class="p-4 rounded-2xl bg-blue-50/60 border border-blue-200/80 space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="font-bold text-blue-900 text-xs">GPS Coordinates & Geofencing</h4>
                        <p class="text-[11px] text-blue-700/80">Desktop kiosk attendance verifies employees within this geofenced radius.</p>
                    </div>
                    <button type="button" onclick="getCurrentCoordinates()" class="px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] shadow-xs cursor-pointer">
                        📍 Auto-detect GPS
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Latitude</label>
                        <input type="number" step="any" id="latInput" name="latitude" value="{{ old('latitude') }}" placeholder="e.g. 19.0596"
                               class="w-full p-2.5 rounded-xl bg-white border border-slate-200 text-slate-800 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Longitude</label>
                        <input type="number" step="any" id="lngInput" name="longitude" value="{{ old('longitude') }}" placeholder="e.g. 72.8295"
                               class="w-full p-2.5 rounded-xl bg-white border border-slate-200 text-slate-800 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Geofence Radius (meters) <span class="text-rose-500">*</span></label>
                        <input type="number" name="geofence_radius_meters" value="{{ old('geofence_radius_meters', 100) }}" required min="20" max="5000"
                               class="w-full p-2.5 rounded-xl bg-white border border-slate-200 text-slate-800 font-bold">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3">
                <a href="{{ route('attendance.locations.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-md shadow-blue-500/20">
                    Save Location
                </button>
            </div>
        </form>
    </div>

</div>

<script>
    function getCurrentCoordinates() {
        if (!navigator.geolocation) {
            alert('Geolocation not supported in this browser.');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                document.getElementById('latInput').value = pos.coords.latitude.toFixed(7);
                document.getElementById('lngInput').value = pos.coords.longitude.toFixed(7);
            },
            (err) => {
                alert('Could not retrieve coordinates: ' + err.message);
            },
            { enableHighAccuracy: true }
        );
    }
</script>
@endsection
