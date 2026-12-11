@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    <div class="flex items-center justify-between pb-2 border-b border-slate-200">
        <div>
            <h1 class="text-xl font-black text-slate-900 tracking-tight">Edit Work Shift</h1>
            <p class="text-xs text-slate-500">Update shift timings, grace allowances, and weekly offs.</p>
        </div>
        <a href="{{ route('attendance.shifts.index') }}" class="text-xs font-bold text-slate-600 hover:text-slate-900">
            ← Cancel
        </a>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-xs">
        <form method="POST" action="{{ route('attendance.shifts.update', $shift) }}" class="space-y-5 text-xs">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Company <span class="text-rose-500">*</span></label>
                    <select name="company_id" required class="w-full p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-semibold">
                        @foreach ($companies as $comp)
                            <option value="{{ $comp->id }}" {{ $comp->id == old('company_id', $shift->company_id) ? 'selected' : '' }}>
                                {{ $comp->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Applicable Location / Shop</label>
                    <select name="location_id" class="w-full p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-semibold">
                        <option value="">All Company Locations (Company-wide)</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}" {{ $loc->id == old('location_id', $shift->location_id) ? 'selected' : '' }}>
                                {{ $loc->name }} ({{ $loc->code }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Shift Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $shift->name) }}" required
                           class="w-full p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-semibold">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Shift Code <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" value="{{ old('code', $shift->code) }}" required
                           class="w-full p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-mono uppercase">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Shift Start Time (12-hour format) -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1">
                        Shift Start Time <span class="text-rose-500">*</span>
                    </label>
                    <div x-data="timePicker12('{{ old('start_time', $shift->formatted_start_time) }}')" class="space-y-1.5">
                        <div class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200 focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-500 focus-within:bg-white transition-all">
                            <div class="flex-1">
                                <span class="block text-[10px] uppercase font-extrabold text-slate-400 tracking-wider mb-0.5">Hour</span>
                                <select x-model="hour" @change="sync()" class="w-full py-1.5 px-2 font-mono font-bold text-sm text-slate-900 bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500">
                                    @foreach(['01','02','03','04','05','06','07','08','09','10','11','12'] as $h)
                                        <option value="{{ $h }}">{{ $h }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <span class="font-bold text-slate-400 font-mono text-lg pt-3">:</span>

                            <div class="flex-1">
                                <span class="block text-[10px] uppercase font-extrabold text-slate-400 tracking-wider mb-0.5">Minute</span>
                                <select x-model="minute" @change="sync()" class="w-full py-1.5 px-2 font-mono font-bold text-sm text-slate-900 bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500">
                                    @for($m = 0; $m < 60; $m++)
                                        @php $mm = sprintf('%02d', $m); @endphp
                                        <option value="{{ $mm }}">{{ $mm }}</option>
                                    @endfor
                                </select>
                            </div>

                            <div class="pt-3">
                                <div class="inline-flex p-0.5 bg-slate-200/80 rounded-lg border border-slate-200">
                                    <button type="button" @click="period = 'AM'; sync()"
                                            :class="period === 'AM' ? 'bg-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                                            class="px-2.5 py-1 text-xs rounded-md transition-all cursor-pointer">
                                        AM
                                    </button>
                                    <button type="button" @click="period = 'PM'; sync()"
                                            :class="period === 'PM' ? 'bg-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                                            class="px-2.5 py-1 text-xs rounded-md transition-all cursor-pointer">
                                        PM
                                    </button>
                                </div>
                            </div>
                        </div>

                        <input type="hidden" name="start_time" :value="formatted12">

                        <div class="flex items-center justify-between px-1 text-[11px]">
                            <span class="text-slate-400 font-medium">12-hr format:</span>
                            <span class="font-extrabold text-blue-600 font-mono" x-text="formatted12"></span>
                        </div>
                    </div>
                </div>

                <!-- Shift End Time (12-hour format) -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1">
                        Shift End Time <span class="text-rose-500">*</span>
                    </label>
                    <div x-data="timePicker12('{{ old('end_time', $shift->formatted_end_time) }}')" class="space-y-1.5">
                        <div class="flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200 focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-500 focus-within:bg-white transition-all">
                            <div class="flex-1">
                                <span class="block text-[10px] uppercase font-extrabold text-slate-400 tracking-wider mb-0.5">Hour</span>
                                <select x-model="hour" @change="sync()" class="w-full py-1.5 px-2 font-mono font-bold text-sm text-slate-900 bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500">
                                    @foreach(['01','02','03','04','05','06','07','08','09','10','11','12'] as $h)
                                        <option value="{{ $h }}">{{ $h }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <span class="font-bold text-slate-400 font-mono text-lg pt-3">:</span>

                            <div class="flex-1">
                                <span class="block text-[10px] uppercase font-extrabold text-slate-400 tracking-wider mb-0.5">Minute</span>
                                <select x-model="minute" @change="sync()" class="w-full py-1.5 px-2 font-mono font-bold text-sm text-slate-900 bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500">
                                    @for($m = 0; $m < 60; $m++)
                                        @php $mm = sprintf('%02d', $m); @endphp
                                        <option value="{{ $mm }}">{{ $mm }}</option>
                                    @endfor
                                </select>
                            </div>

                            <div class="pt-3">
                                <div class="inline-flex p-0.5 bg-slate-200/80 rounded-lg border border-slate-200">
                                    <button type="button" @click="period = 'AM'; sync()"
                                            :class="period === 'AM' ? 'bg-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                                            class="px-2.5 py-1 text-xs rounded-md transition-all cursor-pointer">
                                        AM
                                    </button>
                                    <button type="button" @click="period = 'PM'; sync()"
                                            :class="period === 'PM' ? 'bg-blue-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                                            class="px-2.5 py-1 text-xs rounded-md transition-all cursor-pointer">
                                        PM
                                    </button>
                                </div>
                            </div>
                        </div>

                        <input type="hidden" name="end_time" :value="formatted12">

                        <div class="flex items-center justify-between px-1 text-[11px]">
                            <span class="text-slate-400 font-medium">12-hr format:</span>
                            <span class="font-extrabold text-blue-600 font-mono" x-text="formatted12"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Grace Period (mins)</label>
                    <input type="number" name="grace_period_minutes" value="{{ old('grace_period_minutes', $shift->grace_period_minutes) }}" required min="0" max="120"
                           class="w-full p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-bold">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Break Duration (mins)</label>
                    <input type="number" name="break_duration_minutes" value="{{ old('break_duration_minutes', $shift->break_duration_minutes) }}" required min="0" max="180"
                           class="w-full p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-bold">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Half Day Hours</label>
                    <input type="number" step="0.5" name="half_day_hours" value="{{ old('half_day_hours', $shift->half_day_hours) }}" required min="1" max="12"
                           class="w-full p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-bold">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Full Day Hours</label>
                    <input type="number" step="0.5" name="full_day_hours" value="{{ old('full_day_hours', $shift->full_day_hours) }}" required min="4" max="16"
                           class="w-full p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 font-bold">
                </div>
            </div>

            <!-- Overnight Flag -->
            <div class="p-3.5 rounded-2xl bg-purple-50/70 border border-purple-200/80">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_overnight" value="1" class="rounded text-purple-600 focus:ring-purple-500"
                           {{ old('is_overnight', $shift->is_overnight) ? 'checked' : '' }}>
                    <div>
                        <span class="font-bold text-purple-900 block text-xs">Overnight Shift (Crosses Midnight)</span>
                        <span class="text-[11px] text-purple-700 block">Check this for night shifts (e.g. 10:00 PM to 06:00 AM) so next morning's checkout assigns to the correct start date.</span>
                    </div>
                </label>
            </div>

            <!-- Weekly Offs Selection -->
            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Weekly Off Days <span class="text-rose-500">*</span></label>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    @foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $day)
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer text-xs">
                            <input type="checkbox" name="weekly_offs[]" value="{{ $day }}" class="rounded text-blue-600 focus:ring-blue-500"
                                   {{ in_array($day, old('weekly_offs', $shift->weekly_offs ?? ['Sunday'])) ? 'checked' : '' }}>
                            <span class="font-semibold text-slate-800">{{ $day }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3">
                <a href="{{ route('attendance.shifts.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-md shadow-blue-500/20">
                    Update Shift
                </button>
            </div>
        </form>
    </div>

</div>

<script>
    function timePicker12(initialValue) {
        let defaultH = '09';
        let defaultM = '00';
        let defaultP = 'AM';

        if (initialValue) {
            const raw = String(initialValue).trim().toUpperCase();
            if (raw.includes('AM') || raw.includes('PM')) {
                const isPM = raw.includes('PM');
                const clean = raw.replace('AM', '').replace('PM', '').trim();
                const parts = clean.split(':');
                if (parts.length >= 1 && parts[0]) {
                    defaultH = String(parseInt(parts[0], 10) || 12).padStart(2, '0');
                }
                if (parts.length >= 2 && parts[1]) {
                    defaultM = String(parseInt(parts[1], 10) || 0).padStart(2, '0');
                }
                defaultP = isPM ? 'PM' : 'AM';
            } else {
                const parts = raw.split(':');
                const h24 = parseInt(parts[0], 10);
                if (!isNaN(h24)) {
                    if (h24 >= 12) {
                        defaultP = 'PM';
                        defaultH = String(h24 === 12 ? 12 : h24 - 12).padStart(2, '0');
                    } else {
                        defaultP = 'AM';
                        defaultH = String(h24 === 0 ? 12 : h24).padStart(2, '0');
                    }
                    defaultM = String(parseInt(parts[1] || '0', 10) || 0).padStart(2, '0');
                }
            }
        }

        return {
            hour: defaultH,
            minute: defaultM,
            period: defaultP,
            sync() {},
            get value24() {
                let h = parseInt(this.hour, 10);
                if (this.period === 'PM' && h < 12) h += 12;
                if (this.period === 'AM' && h === 12) h = 0;
                return String(h).padStart(2, '0') + ':' + String(this.minute).padStart(2, '0');
            },
            get formatted12() {
                return this.hour + ':' + this.minute + ' ' + this.period;
            }
        };
    }
</script>
@endsection
